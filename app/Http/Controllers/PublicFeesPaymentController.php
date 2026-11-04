<?php

namespace App\Http\Controllers;

use App\Models\CompulsoryFee;
use App\Models\Fee;
use App\Models\FeesPaid;
use App\Models\PaymentConfiguration;
use App\Models\PaymentTransaction;
use App\Models\School;
use App\Models\SchoolSetting;
use App\Models\SessionYear;
use App\Models\Students;
use App\Models\User;
use App\Services\Payment\PaymentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Razorpay\Api\Api;
use Throwable;

class PublicFeesPaymentController extends Controller
{
    /**
     * Number of days a payment link remains valid
     */
    const LINK_VALIDITY_DAYS = 30;

    /**
     * Constructor: Override parent constructor to avoid requiring unnecessary global dependencies
     */
    public function __construct()
    {
    }

    /**
     * Encode payload into a tamper-proof URL token
     */
    public function encodeToken(array $data): string
    {
        $json = json_encode($data);
        $encrypted = Crypt::encryptString($json);
        return rtrim(strtr(base64_encode($encrypted), '+/', '-_'), '=');
    }

    /**
     * Decode URL token into payload with integrity validation
     */
    public function decodeToken(string $token): ?array
    {
        try {
            $encrypted = base64_decode(strtr($token, '-_', '+/'));
            $json = Crypt::decryptString($encrypted);
            $data = json_decode($json, true);
            if (!is_array($data) || !isset($data['school_id'], $data['student_id'], $data['fees_id'])) {
                return null;
            }
            return $data;
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * Safely switch default connection to the specified tenant school database
     */
    private function switchToSchoolDatabase(School $school)
    {
        Config::set('database.connections.school.database', $school->database_name);
        DB::purge('school');
        DB::connection('school')->reconnect();
        DB::setDefaultConnection('school');
    }

    /**
     * Admin Endpoint: Generate Payment Link for a student
     * Protected by auth and 'fees-paid' permission
     */
    public function generateLink(Request $request)
    {
        if (!Auth::check() || !Auth::user()->can('fees-paid')) {
            return response()->json(['error' => true, 'message' => 'Unauthorized action. You do not have permission to generate payment links.'], 403);
        }

        try {
            $student_id = (int)$request->input('student_id');
            if (!$student_id) {
                return response()->json(['error' => true, 'message' => 'Student ID is required'], 422);
            }

            $school_id = Auth::user()->school_id;
            if (!$school_id) {
                return response()->json(['error' => true, 'message' => 'School ID not found in current session'], 400);
            }

            $studentUser = User::with([
                'student.class_section.class',
                'student.class_section.section',
                'student.guardian'
            ])->findOrFail($student_id);

            if ($studentUser->school_id && $studentUser->school_id != $school_id) {
                return response()->json(['error' => true, 'message' => 'Student belongs to a different school.'], 403);
            }

            $class_id = $studentUser->student->class_section->class_id ?? null;
            $sessionYear = SessionYear::where('default', 1)->first() ?? SessionYear::orderBy('id', 'desc')->first();

            $fees_id = $request->input('fees_id');
            if ($fees_id) {
                $fee = Fee::with('fees_class_type.fees_type')->where('id', $fees_id)->first();
            } else {
                // Find all fees for this class & session year
                $candidateFees = Fee::with('fees_class_type.fees_type')
                    ->where('class_id', $class_id)
                    ->where('session_year_id', $sessionYear->id ?? null)
                    ->get();

                $fee = null;
                // Prefer pending Tuition Fee
                foreach ($candidateFees as $candidate) {
                    $isTuition = false;
                    foreach ($candidate->fees_class_type as $fct) {
                        $typeName = strtolower($fct->fees_type->name ?? '');
                        if (str_contains($typeName, 'tuition') || str_contains($typeName, 'tution')) {
                            $isTuition = true;
                            break;
                        }
                    }
                    if ($isTuition) {
                        $fp = FeesPaid::where('student_id', $student_id)
                            ->where('fees_id', $candidate->id)
                            ->withSum('compulsory_fee', 'amount')
                            ->first();
                        $paid = $fp ? ($fp->compulsory_fee_sum_amount ?? 0) : 0;
                        $tot = $candidate->total_compulsory_fees 
                            ?? ($candidate->fees_class_type ? $candidate->fees_class_type->where('optional', 0)->sum('amount') : 0);
                        if (($tot - $paid) > 0) {
                            $fee = $candidate;
                            break;
                        }
                    }
                }

                // If all tuition fees paid or not found, fallback to first tuition fee
                if (!$fee) {
                    foreach ($candidateFees as $candidate) {
                        foreach ($candidate->fees_class_type as $fct) {
                            $typeName = strtolower($fct->fees_type->name ?? '');
                            if (str_contains($typeName, 'tuition') || str_contains($typeName, 'tution')) {
                                $fee = $candidate;
                                break 2;
                            }
                        }
                    }
                }
            }

            if (!$fee) {
                return response()->json(['error' => true, 'message' => 'No active Tuition Fee structure found for this student.'], 404);
            }

            // Verify that this fee structure is of type Tuition Fee
            $isTuitionFee = false;
            if ($fee->fees_class_type) {
                foreach ($fee->fees_class_type as $fct) {
                    $typeName = strtolower($fct->fees_type->name ?? '');
                    if (str_contains($typeName, 'tuition') || str_contains($typeName, 'tution')) {
                        $isTuitionFee = true;
                        break;
                    }
                }
            }

            if (!$isTuitionFee) {
                return response()->json(['error' => true, 'message' => 'Payment links can only be generated for Tuition Fees.'], 400);
            }

            // Calculate pending balance with reliable eager-loaded compulsory sum
            $totalCompulsory = $fee->total_compulsory_fees 
                ?? ($fee->fees_class_type ? $fee->fees_class_type->where('optional', 0)->sum('amount') : 0);

            $feesPaid = FeesPaid::where('student_id', $student_id)
                ->where('fees_id', $fee->id)
                ->withSum('compulsory_fee', 'amount')
                ->first();

            $paidAmount = $feesPaid ? ($feesPaid->compulsory_fee_sum_amount ?? 0) : 0;
            $remainingAmount = max(0, $totalCompulsory - $paidAmount);

            if ($remainingAmount <= 0) {
                return response()->json(['error' => true, 'message' => 'Fees for this student are already fully paid!'], 400);
            }

            $customAmount = $request->input('amount');
            $targetAmount = ($customAmount && (float)$customAmount > 0 && (float)$customAmount <= $remainingAmount)
                ? round((float)$customAmount, 2)
                : round((float)$remainingAmount, 2);

            $payload = [
                'school_id' => (int)$school_id,
                'student_id' => (int)$student_id,
                'fees_id' => (int)$fee->id,
                'amount' => $targetAmount,
                'created_at' => time(),
                'expires_at' => time() + (self::LINK_VALIDITY_DAYS * 86400)
            ];

            $token = $this->encodeToken($payload);
            $paymentUrl = route('fees.public.pay', ['token' => $token]);

            $studentName = $studentUser->full_name;
            $className = ($studentUser->student->class_section->class->name ?? '') . ' - ' . ($studentUser->student->class_section->section->name ?? '');
            $guardianMobile = $studentUser->student->guardian->mobile ?? $studentUser->mobile ?? '';

            // Format WhatsApp Message
            $waMessage = "Dear Parent, kindly pay school fees of ₹" . number_format($targetAmount, 2) . " for " . $studentName . " (Class: " . $className . ") using this secure official payment link:\n" . $paymentUrl . "\nThank you!";

            Log::info("Payment link generated for Student ID {$student_id} by User ID " . Auth::id() . ". Amount: ₹{$targetAmount}");

            return response()->json([
                'error' => false,
                'url' => $paymentUrl,
                'student_name' => $studentName,
                'class_name' => $className,
                'amount' => $targetAmount,
                'remaining_amount' => $remainingAmount,
                'guardian_mobile' => $guardianMobile,
                'whatsapp_url' => 'https://api.whatsapp.com/send?' . ($guardianMobile ? ('phone=' . preg_replace('/[^0-9]/', '', $guardianMobile) . '&') : '') . 'text=' . urlencode($waMessage)
            ]);
        } catch (Throwable $e) {
            Log::error('generateLink error: ' . $e->getMessage());
            return response()->json(['error' => true, 'message' => 'Failed to generate link: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Public Endpoint: Show the student fee payment page to parent
     */
    public function showPaymentPage($token)
    {
        $payload = $this->decodeToken($token);
        if (!$payload) {
            return view('fees.public_payment_error', [
                'message' => 'This fee payment link is invalid. Please request a new link from the school administration.'
            ]);
        }

        // Validate Token Expiry
        if (isset($payload['expires_at']) && time() > $payload['expires_at']) {
            return view('fees.public_payment_error', [
                'message' => 'This fee payment link has expired. Please contact the school to request a fresh payment link.'
            ]);
        }

        $school = School::on('mysql')->find($payload['school_id']);
        if (!$school) {
            return view('fees.public_payment_error', ['message' => 'School institution not found.']);
        }

        $this->switchToSchoolDatabase($school);

        $studentUser = User::with([
            'student.class_section.class',
            'student.class_section.section',
            'student.guardian'
        ])->find($payload['student_id']);

        if (!$studentUser || !$studentUser->student) {
            return view('fees.public_payment_error', ['message' => 'Student record not found in the school database.']);
        }

        // Validate School ID on student
        if ($studentUser->school_id && $studentUser->school_id != $school->id) {
            return view('fees.public_payment_error', ['message' => 'Security Error: Student institution mismatch.']);
        }

        $fee = Fee::with('fees_class_type.fees_type', 'installments')->find($payload['fees_id']);
        if (!$fee) {
            return view('fees.public_payment_error', ['message' => 'Fee structure not found or has been modified.']);
        }

        $feesPaid = FeesPaid::where('student_id', $studentUser->id)
            ->where('fees_id', $fee->id)
            ->with(['compulsory_fee' => function ($q) {
                $q->orderBy('id', 'asc');
            }])
            ->first();

        $paidAmount = $feesPaid ? $feesPaid->compulsory_fee->sum('amount') : 0;
        $totalCompulsoryFees = $fee->total_compulsory_fees 
            ?? ($fee->fees_class_type ? $fee->fees_class_type->where('optional', 0)->sum('amount') : 0);
        $remainingAmount = max(0, $totalCompulsoryFees - $paidAmount);

        // Enforce server-side target amount: Cannot exceed remaining balance
        $targetAmount = isset($payload['amount']) && $payload['amount'] > 0
            ? min((float)$payload['amount'], $remainingAmount)
            : $remainingAmount;

        // School Settings & Branding
        $schoolSettings = SchoolSetting::all()->pluck('data', 'name')->toArray();
        $schoolName = $schoolSettings['school_name'] ?? $school->name;
        $currencySymbol = $schoolSettings['currency_symbol'] ?? '₹';
        $schoolLogo = $schoolSettings['horizontal_logo'] ?? '';
        if ($schoolLogo && !Str::startsWith($schoolLogo, 'http')) {
            $schoolLogo = url(Storage::url($schoolLogo));
        }
        $schoolAddress = $schoolSettings['school_address'] ?? '';
        $schoolPhone = $schoolSettings['school_phone'] ?? '';
        $schoolEmail = $schoolSettings['school_email'] ?? '';

        // Payment Gateway
        $paymentConfig = PaymentConfiguration::where('school_id', $school->id)->where('status', 1)->first()
                         ?? PaymentConfiguration::whereNull('school_id')->where('status', 1)->first();

        $lastCompulsoryFee = $feesPaid && $feesPaid->compulsory_fee ? $feesPaid->compulsory_fee->last() : null;

        return view('fees.public_payment', compact(
            'token',
            'school',
            'studentUser',
            'fee',
            'feesPaid',
            'paidAmount',
            'totalCompulsoryFees',
            'remainingAmount',
            'targetAmount',
            'schoolName',
            'currencySymbol',
            'schoolLogo',
            'schoolAddress',
            'schoolPhone',
            'schoolEmail',
            'paymentConfig',
            'lastCompulsoryFee'
        ));
    }

    /**
     * Public Endpoint: Create Payment Order with Gateway
     * Server-side amount validation ensures zero frontend tampering
     */
    public function createPaymentOrder(Request $request, $token)
    {
        try {
            $payload = $this->decodeToken($token);
            if (!$payload) {
                return response()->json(['error' => true, 'message' => 'Invalid or tampered payment token.'], 400);
            }

            if (isset($payload['expires_at']) && time() > $payload['expires_at']) {
                return response()->json(['error' => true, 'message' => 'This payment link has expired.'], 400);
            }

            $school = School::on('mysql')->findOrFail($payload['school_id']);
            $this->switchToSchoolDatabase($school);

            $studentUser = User::with([
                'student.class_section.class',
                'student.class_section.section',
                'student.guardian'
            ])->findOrFail($payload['student_id']);

            $fee = Fee::with('fees_class_type.fees_type')->findOrFail($payload['fees_id']);

            $totalCompulsory = $fee->total_compulsory_fees 
                ?? ($fee->fees_class_type ? $fee->fees_class_type->where('optional', 0)->sum('amount') : 0);

            // Recalculate outstanding balance on server
            $feesPaid = FeesPaid::where('student_id', $studentUser->id)
                ->where('fees_id', $fee->id)
                ->withSum('compulsory_fee', 'amount')
                ->first();
            $paidAmount = $feesPaid ? ($feesPaid->compulsory_fee_sum_amount ?? 0) : 0;
            $remainingAmount = max(0, $totalCompulsory - $paidAmount);

            if ($remainingAmount <= 0) {
                return response()->json(['error' => true, 'message' => 'Fees for this student have already been fully paid!'], 400);
            }

            // CRITICAL SECURITY FIX: Never trust amount from frontend JS!
            // Enforce token-authorized amount or server-calculated remaining balance
            $authorizedAmount = isset($payload['amount']) && $payload['amount'] > 0
                ? (float)$payload['amount']
                : $remainingAmount;

            $amountToPay = min($authorizedAmount, $remainingAmount);

            if ($amountToPay < 1.00) {
                return response()->json(['error' => true, 'message' => 'Invalid payment amount. Minimum payable amount is ₹1.00.'], 422);
            }

            $paymentConfig = PaymentConfiguration::where('school_id', $school->id)->where('status', 1)->first()
                             ?? PaymentConfiguration::whereNull('school_id')->where('status', 1)->first();

            if (!$paymentConfig || empty($paymentConfig->api_key) || empty($paymentConfig->secret_key)) {
                return response()->json(['error' => true, 'message' => 'Online payment gateway is not configured for this school. Please contact the school.'], 400);
            }

            $sessionYear = SessionYear::where('default', 1)->first() ?? SessionYear::orderBy('id', 'desc')->first();
            $class_id = $studentUser->student->class_section->class_id ?? null;
            $parentId = $studentUser->student->guardian_id ?? $studentUser->id;

            // Create initial pending transaction
            $paymentTransaction = PaymentTransaction::create([
                'user_id' => $parentId,
                'amount' => $amountToPay,
                'payment_gateway' => $paymentConfig->payment_method,
                'payment_status' => 'Pending',
                'school_id' => $school->id,
                'order_id' => null
            ]);

            $schoolSettings = SchoolSetting::all()->pluck('data', 'name')->toArray();
            $schoolName = $schoolSettings['school_name'] ?? $school->name;

            // Generate Gateway Order
            $paymentIntent = PaymentService::create($paymentConfig->payment_method, $school->id)->createPaymentIntent(round($amountToPay, 2), [
                'user_id' => $studentUser->id,
                'name' => $studentUser->full_name,
                'email' => $studentUser->email ?: ($studentUser->student->guardian->email ?? 'fees@school.com'),
                'mobile' => $studentUser->mobile ?: ($studentUser->student->guardian->mobile ?? '9999999999'),
                'fees_id' => $fee->id,
                'student_id' => $studentUser->id,
                'parent_id' => $parentId,
                'session_year_id' => $sessionYear->id ?? 1,
                'payment_transaction_id' => $paymentTransaction->id,
                'total_amount' => $amountToPay,
                'advance_amount' => 0,
                'installment_details' => '',
                'school_id' => $school->id,
                'class_id' => $class_id,
                'type' => 'fees',
            ]);

            $orderId = $paymentIntent->id;
            $paymentTransaction->update([
                'order_id' => $orderId,
                'payment_id' => $orderId
            ]);

            Log::info("Razorpay Order Created: Order ID {$orderId} for Transaction ID {$paymentTransaction->id}, Student ID {$studentUser->id}, Amount: ₹{$amountToPay}");

            return response()->json([
                'error' => false,
                'gateway' => strtolower($paymentConfig->payment_method),
                'order_id' => $orderId,
                'amount' => (int)round($amountToPay * 100), // in paise
                'display_amount' => number_format($amountToPay, 2),
                'currency' => $paymentConfig->currency_code ?? 'INR',
                'key' => $paymentConfig->api_key,
                'school_name' => $schoolName,
                'student_name' => $studentUser->full_name,
                'email' => $studentUser->email ?: ($studentUser->student->guardian->email ?? ''),
                'mobile' => $studentUser->mobile ?: ($studentUser->student->guardian->mobile ?? ''),
                'theme_color' => '#2e59d9'
            ]);
        } catch (Throwable $e) {
            Log::error('createPaymentOrder error: ' . $e->getMessage());
            return response()->json(['error' => true, 'message' => 'Failed to initialize payment: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Public Endpoint: Verify payment after gateway callback and record fee
     * Features: Cryptographic signature verification, Gateway API status & amount verification,
     * lockForUpdate concurrency protection, and full duplicate settlement prevention.
     */
    public function verifyPayment(Request $request, $token)
    {
        try {
            $payload = $this->decodeToken($token);
            if (!$payload) {
                return response()->json(['error' => true, 'message' => 'Invalid payment token.'], 400);
            }

            $orderId = trim($request->input('razorpay_order_id'));
            $paymentId = trim($request->input('razorpay_payment_id'));
            $signature = trim($request->input('razorpay_signature'));

            if (empty($orderId) || empty($paymentId) || empty($signature)) {
                return response()->json(['error' => true, 'message' => 'Missing payment verification credentials from gateway.'], 422);
            }

            $school = School::on('mysql')->findOrFail($payload['school_id']);
            $this->switchToSchoolDatabase($school);

            $paymentConfig = PaymentConfiguration::where('school_id', $school->id)->where('status', 1)->first()
                             ?? PaymentConfiguration::whereNull('school_id')->where('status', 1)->first();

            if (!$paymentConfig || empty($paymentConfig->api_key) || empty($paymentConfig->secret_key)) {
                return response()->json(['error' => true, 'message' => 'Gateway configuration missing.'], 400);
            }

            // Step 1: Cryptographic signature verification
            $api = new Api($paymentConfig->api_key, $paymentConfig->secret_key);
            $api->utility->verifyPaymentSignature([
                'razorpay_order_id' => $orderId,
                'razorpay_payment_id' => $paymentId,
                'razorpay_signature' => $signature
            ]);

            // Step 2: Fetch and verify payment directly with Razorpay API (amount, order_id, status)
            $rzpPayment = $api->payment->fetch($paymentId);
            if (!$rzpPayment) {
                return response()->json(['error' => true, 'message' => 'Payment record not found on Razorpay.'], 404);
            }

            if ($rzpPayment->order_id !== $orderId) {
                return response()->json(['error' => true, 'message' => 'Security Error: Payment does not match the generated order.'], 400);
            }

            if (!in_array($rzpPayment->status, ['captured', 'authorized'])) {
                return response()->json(['error' => true, 'message' => 'Payment status is not captured or authorized. Status: ' . $rzpPayment->status], 400);
            }

            // Step 3: Concurrency Protection with Database Transactions & lockForUpdate
            DB::beginTransaction();

            $paymentTransaction = PaymentTransaction::where('order_id', $orderId)
                ->lockForUpdate()
                ->first();

            if (!$paymentTransaction) {
                DB::rollBack();
                return response()->json(['error' => true, 'message' => 'Transaction record not found for order: ' . $orderId], 404);
            }

            // Verify amount in paise
            $expectedAmountInPaise = (int)round($paymentTransaction->amount * 100);
            if ((int)$rzpPayment->amount !== $expectedAmountInPaise) {
                DB::rollBack();
                Log::critical("Payment Amount Tamper Detected! Razorpay Amount: {$rzpPayment->amount}, Expected: {$expectedAmountInPaise}");
                return response()->json(['error' => true, 'message' => 'Payment amount mismatch detected. Transaction flagged.'], 400);
            }

            // Check if already processed (Idempotency)
            if ($paymentTransaction->payment_status === 'succeed') {
                $existingCompulsory = CompulsoryFee::where('payment_transaction_id', $paymentTransaction->id)
                    ->orWhere('transaction_id', $paymentId)
                    ->first();
                DB::rollBack();
                $receiptUrl = $existingCompulsory ? route('fees.public.receipt', ['token' => $token, 'feesPaidId' => $existingCompulsory->id]) : '';
                return response()->json([
                    'error' => false,
                    'message' => 'Payment has already been verified and recorded!',
                    'transaction_id' => $paymentId,
                    'amount' => number_format($paymentTransaction->amount, 2),
                    'receipt_url' => $receiptUrl
                ]);
            }

            // Check if CompulsoryFee already exists for this payment_id
            $existingDuplicate = CompulsoryFee::where('transaction_id', $paymentId)->first();
            if ($existingDuplicate) {
                $paymentTransaction->update([
                    'payment_status' => 'succeed',
                    'payment_id' => $paymentId,
                    'payment_signature' => $signature
                ]);
                DB::commit();
                return response()->json([
                    'error' => false,
                    'message' => 'Payment already recorded in fee system.',
                    'transaction_id' => $paymentId,
                    'amount' => number_format($paymentTransaction->amount, 2),
                    'receipt_url' => route('fees.public.receipt', ['token' => $token, 'feesPaidId' => $existingDuplicate->id])
                ]);
            }

            // Update transaction to succeed
            $paymentTransaction->update([
                'payment_status' => 'succeed',
                'payment_id' => $paymentId,
                'payment_signature' => $signature
            ]);

            $studentUser = User::findOrFail($payload['student_id']);
            $fee = Fee::with('fees_class_type.fees_type')->findOrFail($payload['fees_id']);
            $totalCompulsory = $fee->total_compulsory_fees 
                ?? ($fee->fees_class_type ? $fee->fees_class_type->where('optional', 0)->sum('amount') : 0);
            $sessionYear = SessionYear::where('default', 1)->first() ?? SessionYear::orderBy('id', 'desc')->first();
            $class_id = $studentUser->student->class_section->class_id ?? null;

            // Recalculate true paid amount from existing CompulsoryFee records
            $feesPaid = FeesPaid::where([
                'fees_id' => $fee->id,
                'student_id' => $studentUser->id,
                'school_id' => $school->id
            ])->first();

            $existingCompulsorySum = $feesPaid 
                ? CompulsoryFee::where('fees_paid_id', $feesPaid->id)->sum('amount') 
                : 0;

            $newTotal = $existingCompulsorySum + $paymentTransaction->amount;
            $isFullyPaid = ($newTotal >= $totalCompulsory) ? 1 : 0;

            $feesPaid = FeesPaid::updateOrCreate(
                ['id' => $feesPaid->id ?? null],
                [
                    'fees_id' => $fee->id,
                    'student_id' => $studentUser->id,
                    'school_id' => $school->id,
                    'amount' => $newTotal,
                    'date' => date('Y-m-d'),
                    'is_fully_paid' => $isFullyPaid,
                    'is_used_installment' => 0
                ]
            );

            $compulsoryFee = CompulsoryFee::create([
                'student_id' => $studentUser->id,
                'class_id' => $class_id,
                'payment_transaction_id' => $paymentTransaction->id,
                'type' => $isFullyPaid ? 'Full Payment' : 'Partial Payment',
                'mode' => 'Online',
                'transaction_id' => $paymentId,
                'amount' => $paymentTransaction->amount,
                'fees_paid_id' => $feesPaid->id,
                'status' => 'Success',
                'date' => date('Y-m-d'),
                'school_id' => $school->id,
                'session_year_id' => $sessionYear->id ?? null
            ]);

            DB::commit();

            Log::info("Payment Successfully Settled: Txn ID {$paymentId}, Order ID {$orderId}, Student ID {$studentUser->id}, Amount: ₹{$paymentTransaction->amount}");

            $receiptUrl = route('fees.public.receipt', ['token' => $token, 'feesPaidId' => $compulsoryFee->id]);

            return response()->json([
                'error' => false,
                'message' => 'Payment verified and fee receipt generated successfully!',
                'transaction_id' => $paymentId,
                'amount' => number_format($paymentTransaction->amount, 2),
                'receipt_url' => $receiptUrl
            ]);
        } catch (Throwable $e) {
            DB::rollBack();
            Log::error('verifyPayment error: ' . $e->getMessage());
            return response()->json(['error' => true, 'message' => 'Payment verification failed: ' . $e->getMessage()], 400);
        }
    }

    /**
     * Public Endpoint: Download Official Fee Receipt PDF
     * Features: IDOR prevention (ensures receipt strictly belongs to the student in token)
     */
    public function downloadReceipt($token, $feesPaidId)
    {
        $payload = $this->decodeToken($token);
        if (!$payload) {
            abort(404, 'Invalid Link');
        }

        if (isset($payload['expires_at']) && time() > $payload['expires_at']) {
            abort(403, 'Payment link has expired.');
        }

        $school = School::on('mysql')->findOrFail($payload['school_id']);
        $this->switchToSchoolDatabase($school);

        $compulsoryFee = CompulsoryFee::where('id', $feesPaidId)->first();
        if (!$compulsoryFee) {
            abort(404, 'Fee receipt record not found.');
        }

        // STRICT IDOR PREVENTION: Ensure compulsory fee belongs to the student in the token
        if ($compulsoryFee->student_id != $payload['student_id']) {
            abort(403, 'Unauthorized. Receipt does not belong to the requested student.');
        }

        $feesPaid = FeesPaid::withTrashed()->where('id', $compulsoryFee->fees_paid_id)->with([
            'fees.fees_class_type.fees_type',
            'compulsory_fee' => function ($q) use ($compulsoryFee) {
                $q->where('id', $compulsoryFee->id)->with('installment_fee:id,name');
            },
            'optional_fee.fees_class_type.fees_type:id,name'
        ])->firstOrFail();

        $student = Students::with('user:id,first_name,last_name,email', 'class_section.class.stream', 'class_section.section', 'class_section.medium')
            ->where(function ($q) use ($feesPaid) {
                $q->where('id', $feesPaid->student_id)
                    ->orWhere('user_id', $feesPaid->student_id);
            })->firstOrFail();

        $schoolSettings = SchoolSetting::all()->pluck('data', 'name')->toArray();
        $data = explode("storage/", $schoolSettings['horizontal_logo'] ?? '');
        $schoolSettings['horizontal_logo'] = end($data);

        $pdf = Pdf::loadView('fees.fees_receipt', [
            'school' => $schoolSettings,
            'feesPaid' => $feesPaid,
            'student' => $student
        ]);

        return $pdf->stream('fees-receipt-' . $compulsoryFee->id . '.pdf');
    }
}
