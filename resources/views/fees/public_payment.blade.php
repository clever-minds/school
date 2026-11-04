<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $schoolName }} - Online Fee Payment</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    @if($paymentConfig && strtolower($paymentConfig->payment_method) === 'razorpay')
        <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    @endif

    <style>
        :root {
            --primary-color: #2e59d9;
            --primary-gradient: linear-gradient(135deg, #4e73df 0%, #224abe 100%);
            --accent-green: #1cc88a;
        }
        body {
            background: #f0f2f5;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            min-height: 100vh;
            color: #333;
            padding: 20px 10px 40px;
        }
        .payment-container {
            max-width: 650px;
            margin: 0 auto;
        }
        .school-header-card {
            background: #fff;
            border-radius: 16px 16px 0 0;
            padding: 24px;
            text-align: center;
            border-bottom: 2px dashed #e3e6f0;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
        }
        .school-logo {
            max-height: 60px;
            max-width: 220px;
            object-fit: contain;
            margin-bottom: 12px;
        }
        .school-name {
            font-size: 20px;
            font-weight: 800;
            color: #2e384d;
            margin-bottom: 4px;
        }
        .school-sub {
            font-size: 12px;
            color: #718096;
        }
        .main-card {
            background: #fff;
            border-radius: 0 0 16px 16px;
            padding: 24px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.06);
            margin-bottom: 25px;
        }
        .student-badge-card {
            background: #f8faff;
            border: 1px solid #e2e8f0;
            border-left: 5px solid #4e73df;
            border-radius: 10px;
            padding: 16px;
            margin-bottom: 20px;
        }
        .student-name {
            font-size: 17px;
            font-weight: 700;
            color: #1a202c;
            margin-bottom: 6px;
        }
        .student-meta {
            font-size: 13px;
            color: #4a5568;
        }
        .fee-breakdown-table {
            width: 100%;
            margin-bottom: 20px;
            border-collapse: collapse;
        }
        .fee-breakdown-table th, .fee-breakdown-table td {
            padding: 10px 8px;
            font-size: 14px;
            border-bottom: 1px solid #edf2f7;
        }
        .fee-breakdown-table th {
            color: #718096;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.5px;
        }
        .amount-highlight {
            background: #f7fafc;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 18px;
            text-align: center;
            margin-bottom: 24px;
        }
        .amount-highlight-label {
            font-size: 12px;
            font-weight: 600;
            color: #718096;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }
        .amount-highlight-val {
            font-size: 32px;
            font-weight: 800;
            color: #2b6cb0;
        }
        .btn-pay-now {
            background: var(--primary-gradient);
            border: none;
            color: #fff;
            padding: 16px 24px;
            font-size: 17px;
            font-weight: 700;
            border-radius: 10px;
            width: 100%;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(78, 115, 223, 0.35);
            transition: all 0.2s ease;
        }
        .btn-pay-now:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(78, 115, 223, 0.45);
            color: #fff;
        }
        .btn-pay-now:disabled {
            background: #a0aec0;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        .success-box {
            text-align: center;
            padding: 20px 10px;
        }
        .success-icon {
            width: 80px;
            height: 80px;
            line-height: 80px;
            background: #e6fffa;
            color: #38a169;
            border-radius: 50%;
            font-size: 38px;
            margin: 0 auto 16px;
        }
        .trust-badge {
            text-align: center;
            font-size: 12px;
            color: #a0aec0;
            margin-top: 20px;
        }
        .trust-badge i {
            color: #38a169;
            margin-right: 4px;
        }
    </style>
</head>
<body>

<div class="payment-container">
    <!-- School Header -->
    <div class="school-header-card">
        @if($schoolLogo)
            <img src="{{ $schoolLogo }}" alt="{{ $schoolName }}" class="school-logo">
        @endif
        <div class="school-name">{{ $schoolName }}</div>
        @if($schoolAddress)
            <div class="school-sub"><i class="fa fa-map-marker text-muted mr-1"></i> {{ $schoolAddress }}</div>
        @endif
        @if($schoolPhone)
            <div class="school-sub"><i class="fa fa-phone text-muted mr-1"></i> {{ $schoolPhone }}</div>
        @endif
    </div>

    <!-- Main Payment Card -->
    <div class="main-card">
        <!-- Student Details -->
        <div class="student-badge-card">
            <div class="student-name">
                <i class="fa fa-user-circle text-primary mr-1"></i> {{ $studentUser->full_name }}
            </div>
            <div class="student-meta">
                <strong>Class:</strong> {{ $studentUser->student->class_section->class->name ?? '' }} - {{ $studentUser->student->class_section->section->name ?? '' }}
                @if($studentUser->email)
                    &nbsp;|&nbsp; <strong>GR No:</strong> {{ $studentUser->email }}
                @endif
                @if($studentUser->student->guardian)
                    <br><strong>Parent / Guardian:</strong> {{ $studentUser->student->guardian->full_name }}
                    @if($studentUser->student->guardian->mobile)
                        ({{ $studentUser->student->guardian->mobile }})
                    @endif
                @endif
            </div>
        </div>

        @if($remainingAmount <= 0)
            <!-- Fully Paid View -->
            <div class="success-box">
                <div class="success-icon">
                    <i class="fa fa-check"></i>
                </div>
                <h4 class="font-weight-bold text-success mb-2">Fees Fully Paid!</h4>
                <p class="text-muted mb-4">
                    All compulsory fees for <strong>{{ $studentUser->full_name }}</strong> have been received and fully settled. No payment is pending.
                </p>
                @if($lastCompulsoryFee)
                    <a href="{{ route('fees.public.receipt', ['token' => $token, 'feesPaidId' => $lastCompulsoryFee->id]) }}" target="_blank" class="btn btn-outline-success font-weight-bold px-4 py-2">
                        <i class="fa fa-file-pdf-o mr-1"></i> Download Fee Receipt (PDF)
                    </a>
                @endif
            </div>
        @else
            <!-- Pending Payment View -->
            <div id="payment_form_container">
                <h6 class="font-weight-bold text-dark mb-3">
                    <i class="fa fa-list-alt text-primary mr-1"></i> Fee Breakdown - {{ $fee->name }}
                </h6>

                <table class="fee-breakdown-table">
                    <thead>
                        <tr>
                            <th>Particulars</th>
                            <th class="text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if($fee->fees_class_type && $fee->fees_class_type->count() > 0)
                            @foreach($fee->fees_class_type as $fType)
                                <tr>
                                    <td>{{ $fType->fees_type->name ?? 'Fee Type' }}</td>
                                    <td class="text-right">{{ $currencySymbol }} {{ number_format($fType->amount, 2) }}</td>
                                </tr>
                            @endforeach
                        @endif
                        <tr style="background:#fcfcfc;">
                            <td><strong>Total Fees</strong></td>
                            <td class="text-right"><strong>{{ $currencySymbol }} {{ number_format($totalCompulsoryFees, 2) }}</strong></td>
                        </tr>
                        @if($paidAmount > 0)
                            <tr class="text-success">
                                <td>Already Paid Amount</td>
                                <td class="text-right">- {{ $currencySymbol }} {{ number_format($paidAmount, 2) }}</td>
                            </tr>
                        @endif
                        <tr class="font-weight-bold text-danger" style="font-size: 15px; background: #fff5f5;">
                            <td>Pending Balance</td>
                            <td class="text-right">{{ $currencySymbol }} {{ number_format($remainingAmount, 2) }}</td>
                        </tr>
                    </tbody>
                </table>

                <div class="amount-highlight">
                    <div class="amount-highlight-label">Amount Payable Now</div>
                    <div class="amount-highlight-val">{{ $currencySymbol }} {{ number_format($targetAmount, 2) }}</div>
                    @if($targetAmount < $remainingAmount)
                        <div class="small text-muted mt-1">(Partial / Installment Payment)</div>
                    @endif
                </div>

                <div id="payment_error_alert" class="alert alert-danger" style="display: none;"></div>

                @if(!$paymentConfig)
                    <div class="alert alert-warning text-center">
                        <i class="fa fa-info-circle mr-1"></i> Online payment gateway is currently unavailable for this school. Please contact the school office to complete payment.
                    </div>
                @else
                    <button id="pay_now_btn" class="btn btn-pay-now">
                        <i class="fa fa-lock mr-2"></i> Pay {{ $currencySymbol }} {{ number_format($targetAmount, 2) }} Securely
                    </button>
                    <div class="text-center mt-2 small text-muted">
                        <i class="fa fa-shield text-success mr-1"></i> Supports UPI (Google Pay, PhonePe, Paytm), Debit/Credit Cards & NetBanking
                    </div>
                @endif
            </div>

            <!-- Post-Payment Instant Success State (revealed via JS) -->
            <div id="payment_success_container" style="display: none;">
                <div class="success-box">
                    <div class="success-icon">
                        <i class="fa fa-check"></i>
                    </div>
                    <h3 class="font-weight-bold text-success mb-1">Payment Successful!</h3>
                    <p class="text-muted">Your fee payment has been successfully recorded in the school records.</p>
                    
                    <div class="card p-3 my-3 text-left" style="background:#f8f9fa;">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Student:</span>
                            <span class="font-weight-bold">{{ $studentUser->full_name }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Transaction ID:</span>
                            <span class="font-weight-bold text-primary" id="success_tx_id">-</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Amount Paid:</span>
                            <span class="font-weight-bold text-success">{{ $currencySymbol }} <span id="success_amt">-</span></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Date:</span>
                            <span class="font-weight-bold">{{ date('d M, Y') }}</span>
                        </div>
                    </div>

                    <a id="receipt_download_btn" href="#" target="_blank" class="btn btn-success btn-lg font-weight-bold px-4 py-2 mt-2">
                        <i class="fa fa-file-pdf-o mr-1"></i> Download Official Receipt (PDF)
                    </a>
                </div>
            </div>
        @endif

        <div class="trust-badge">
            <i class="fa fa-lock"></i> 256-bit Encrypted & Verified School Payment Portal
        </div>
    </div>
</div>

<script>
$(document).ready(function () {
    const token = @json($token);
    const targetAmount = @json($targetAmount);

    $('#pay_now_btn').on('click', function (e) {
        e.preventDefault();
        const btn = $(this);
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin mr-2"></i> Initializing Payment...');
        $('#payment_error_alert').hide().text('');

        // Step 1: Create Order via Backend
        $.ajax({
            url: "{{ route('fees.public.order', ['token' => $token]) }}",
            type: "POST",
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                amount: targetAmount
            },
            success: function (res) {
                if (res.error) {
                    btn.prop('disabled', false).html('<i class="fa fa-lock mr-2"></i> Pay Securely');
                    $('#payment_error_alert').text(res.message).slideDown();
                    return;
                }

                if (res.gateway === 'razorpay') {
                    // Open Razorpay Checkout Modal
                    const options = {
                        key: res.key,
                        amount: res.amount,
                        currency: res.currency || "INR",
                        name: res.school_name,
                        description: "Fee Payment for " + res.student_name,
                        order_id: res.order_id,
                        prefill: {
                            name: res.student_name,
                            email: res.email,
                            contact: res.mobile
                        },
                        theme: {
                            color: res.theme_color || "#4e73df"
                        },
                        handler: function (response) {
                            btn.html('<i class="fa fa-spinner fa-spin mr-2"></i> Verifying Payment...');
                            
                            // Step 2: Verify Payment via Backend
                            $.ajax({
                                url: "{{ route('fees.public.verify', ['token' => $token]) }}",
                                type: "POST",
                                data: {
                                    _token: $('meta[name="csrf-token"]').attr('content'),
                                    razorpay_order_id: response.razorpay_order_id,
                                    razorpay_payment_id: response.razorpay_payment_id,
                                    razorpay_signature: response.razorpay_signature
                                },
                                success: function (vRes) {
                                    if (vRes.error) {
                                        btn.prop('disabled', false).html('<i class="fa fa-lock mr-2"></i> Pay Securely');
                                        $('#payment_error_alert').text(vRes.message).slideDown();
                                        return;
                                    }

                                    // Display celebration success view!
                                    $('#payment_form_container').slideUp();
                                    $('#success_tx_id').text(vRes.transaction_id || response.razorpay_payment_id);
                                    $('#success_amt').text(vRes.amount || res.display_amount);
                                    if (vRes.receipt_url) {
                                        $('#receipt_download_btn').attr('href', vRes.receipt_url);
                                    } else {
                                        $('#receipt_download_btn').hide();
                                    }
                                    $('#payment_success_container').slideDown();
                                },
                                error: function (xhr) {
                                    btn.prop('disabled', false).html('<i class="fa fa-lock mr-2"></i> Pay Securely');
                                    let errMsg = 'Payment verification failed. If your money was deducted, please contact the school with transaction reference: ' + response.razorpay_payment_id;
                                    if (xhr.responseJSON && xhr.responseJSON.message) {
                                        errMsg = xhr.responseJSON.message;
                                    }
                                    $('#payment_error_alert').text(errMsg).slideDown();
                                }
                            });
                        },
                        modal: {
                            ondismiss: function () {
                                btn.prop('disabled', false).html('<i class="fa fa-lock mr-2"></i> Pay Securely');
                            }
                        }
                    };
                    const rzp = new Razorpay(options);
                    rzp.on('payment.failed', function (fRes) {
                        btn.prop('disabled', false).html('<i class="fa fa-lock mr-2"></i> Pay Securely');
                        $('#payment_error_alert').text(fRes.error.description || 'Payment was cancelled or failed. Please try again.').slideDown();
                    });
                    rzp.open();
                } else {
                    btn.prop('disabled', false).html('<i class="fa fa-lock mr-2"></i> Pay Securely');
                    $('#payment_error_alert').text('Gateway ' + res.gateway + ' is not yet integrated for public link.').slideDown();
                }
            },
            error: function (xhr) {
                btn.prop('disabled', false).html('<i class="fa fa-lock mr-2"></i> Pay Securely');
                let msg = 'Failed to initialize payment order. Please try again.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
                $('#payment_error_alert').text(msg).slideDown();
            }
        });
    });
});
</script>
</body>
</html>

