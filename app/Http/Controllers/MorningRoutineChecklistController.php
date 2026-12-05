<?php

namespace App\Http\Controllers;

use App\Models\MorningRoutineChecklist;
use App\Models\User;
use App\Services\BootstrapTableService;
use App\Services\ResponseService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Throwable;

class MorningRoutineChecklistController extends Controller
{
    public function index(Request $request = null)
    {
        $request = $request ?? request();
        ResponseService::noAnyPermissionThenRedirect(['morning-routine-checklist-list']);

        if ($request->wantsJson() || $request->ajax() || $request->has('offset')) {
            $offset = $request->input('offset', 0);
            $limit = $request->input('limit', 10);
            $sort = $request->input('sort', 'date');
            $order = $request->input('order', 'DESC');
            $search = $request->input('search');

            $sql = MorningRoutineChecklist::Owner()
                ->with(['duty_in_charge:id,first_name,last_name,email,mobile', 'reviewer:id,first_name,last_name']);

            if ($request->filled('date')) {
                $sql->whereDate('date', date('Y-m-d', strtotime($request->date)));
            }
            if ($request->filled('status')) {
                $sql->where('status', $request->status);
            }
            if ($request->filled('duty_in_charge_id')) {
                $sql->where('duty_in_charge_id', $request->duty_in_charge_id);
            }

            if (!empty($search)) {
                $sql->where(function ($q) use ($search) {
                    $q->where('date', 'LIKE', "%$search%")
                      ->orWhere('day', 'LIKE', "%$search%")
                      ->orWhere('status', 'LIKE', "%$search%")
                      ->orWhereHas('duty_in_charge', function ($q) use ($search) {
                          $q->where('first_name', 'LIKE', "%$search%")
                            ->orWhere('last_name', 'LIKE', "%$search%");
                      });
                });
            }

            $total = $sql->count();
            $sql = $sql->orderBy($sort, $order)->skip($offset)->take($limit);
            $res = $sql->get();

            $bulkData = ['total' => $total, 'rows' => []];
            $no = $offset + 1;

            $canEdit = Auth::user()->can('morning-routine-checklist-edit');
            $canDelete = Auth::user()->can('morning-routine-checklist-delete');
            $canReview = Auth::user()->can('morning-routine-checklist-review');

            foreach ($res as $row) {
                $operate = '';
                
                // View button
                $operate .= '<a href="' . route('morning-routine-checklist.show', $row->id) . '" class="btn btn-xs btn-gradient-info btn-rounded btn-icon mr-1" title="' . __('View Log') . '"><i class="fa fa-eye"></i></a>';
                
                // Print button
                $operate .= '<a href="' . route('morning-routine-checklist.print', $row->id) . '" target="_blank" class="btn btn-xs btn-gradient-dark btn-rounded btn-icon mr-1" title="' . __('Print Sheet') . '"><i class="fa fa-print"></i></a>';
                
                // PDF Download button
                $operate .= '<a href="' . route('morning-routine-checklist.pdf', $row->id) . '" class="btn btn-xs btn-gradient-success btn-rounded btn-icon mr-1" title="' . __('Download PDF') . '"><i class="fa fa-file-pdf-o"></i></a>';

                // Edit button
                if ($canEdit && $row->status !== 'approved') {
                    $operate .= '<a href="' . route('morning-routine-checklist.edit', $row->id) . '" class="btn btn-xs btn-gradient-primary btn-rounded btn-icon mr-1" title="' . __('Edit Log') . '"><i class="fa fa-edit"></i></a>';
                }

                // Delete button
                if ($canDelete) {
                    $operate .= '<a href="' . route('morning-routine-checklist.destroy', $row->id) . '" class="btn btn-xs btn-gradient-danger btn-rounded btn-icon delete-form" title="' . __('Delete') . '"><i class="fa fa-trash"></i></a>';
                }

                // Status Badge
                $statusBadge = '<span class="badge badge-info">' . ucfirst($row->status) . '</span>';
                if ($row->status === 'approved') {
                    $statusBadge = '<span class="badge badge-success">' . __('Approved') . '</span>';
                } elseif ($row->status === 'rejected') {
                    $statusBadge = '<span class="badge badge-danger">' . __('Rejected') . '</span>';
                }

                $tempRow = $row->toArray();
                $tempRow['no'] = $no++;
                $tempRow['date_formatted'] = date('d-m-Y', strtotime($row->date));
                $tempRow['duty_in_charge_name'] = $row->duty_in_charge ? $row->duty_in_charge->full_name : '-';
                $tempRow['shift_start_formatted'] = Carbon::parse($row->shift_start_time)->format('h:i A');
                $tempRow['status_badge'] = $statusBadge;
                $tempRow['reviewer_name'] = $row->reviewer ? $row->reviewer->full_name : ($row->reviewed_at ? '-' : __('Pending Review'));
                $tempRow['reviewed_at_formatted'] = $row->reviewed_at ? Carbon::parse($row->reviewed_at)->format('d-m-Y h:i A') : '-';
                $tempRow['operate'] = $operate;

                $bulkData['rows'][] = $tempRow;
            }

            return response()->json($bulkData);
        }

        $staffUsers = $this->getStaffUsers();

        return view('morning_routine_checklist.index', compact('staffUsers'));
    }

    public function create()
    {
        ResponseService::noAnyPermissionThenRedirect(['morning-routine-checklist-create']);

        $today = Carbon::today();
        $date = $today->format('Y-m-d');
        $day = $today->format('l');
        $shiftStart = '07:00';

        $securityItems = MorningRoutineChecklist::getDefaultSecuritySweepItems();
        $housekeepingItems = MorningRoutineChecklist::getDefaultHousekeepingItems();
        $teacherAttendanceItems = MorningRoutineChecklist::getDefaultTeacherAttendanceItems();
        $assemblyGroomingItems = MorningRoutineChecklist::getDefaultAssemblyGroomingItems();

        $staffUsers = $this->getStaffUsers();

        return view('morning_routine_checklist.create', compact(
            'date',
            'day',
            'shiftStart',
            'securityItems',
            'housekeepingItems',
            'teacherAttendanceItems',
            'assemblyGroomingItems',
            'staffUsers'
        ));
    }

    public function store(Request $request)
    {
        ResponseService::noAnyPermissionThenSendJson(['morning-routine-checklist-create']);

        $validator = Validator::make($request->all(), [
            'date' => 'required|date',
            'day' => 'required|string',
            'duty_in_charge_id' => 'required|exists:users,id',
            'shift_start_time' => 'required',
        ]);

        if ($validator->fails()) {
            return ResponseService::errorResponse($validator->errors()->first());
        }

        try {
            DB::beginTransaction();

            $schoolId = Auth::user()->school_id;
            if (!$schoolId) {
                return ResponseService::errorResponse('School context is missing.');
            }

            $securityItems = $request->input('security_sweep_items', []);
            $housekeepingItems = $request->input('housekeeping_items', []);
            $teacherAttendanceItems = $request->input('teacher_attendance_items', []);
            $assemblyGroomingItems = $request->input('assembly_grooming_items', []);

            $checklist = MorningRoutineChecklist::create([
                'school_id'                   => $schoolId,
                'date'                        => date('Y-m-d', strtotime($request->date)),
                'day'                         => $request->day,
                'duty_in_charge_id'           => $request->duty_in_charge_id,
                'shift_start_time'            => date('H:i:s', strtotime($request->shift_start_time)),
                'security_sweep_items'        => $securityItems,
                'housekeeping_items'          => $housekeepingItems,
                'hazards_perimeter_notes'     => $request->hazards_perimeter_notes,
                'gate_parking_notes'          => $request->gate_parking_notes,
                'teacher_absence_planning'    => $request->teacher_absence_planning,
                'teacher_attendance_items'    => $teacherAttendanceItems,
                'assembly_grooming_items'     => $assemblyGroomingItems,
                'late_staff_missing_punch'    => $request->late_staff_missing_punch,
                'uniform_grooming_defaulters' => $request->uniform_grooming_defaulters,
                'corrective_action_notes'     => $request->corrective_action_notes,
                'duty_in_charge_sign'         => $request->duty_in_charge_sign,
                'duty_in_charge_emp_id'       => $request->duty_in_charge_emp_id,
                'duty_in_charge_signed_at'    => $request->duty_in_charge_sign ? now() : null,
                'status'                      => 'submitted',
            ]);

            DB::commit();

            $this->notifyPrincipals($checklist, 'submitted');

            if ($request->wantsJson()) {
                return ResponseService::successResponse('Morning Routine Checklist submitted successfully.');
            }

            return redirect()->route('morning-routine-checklist.show', $checklist->id)
                ->with('success', 'Morning Routine Checklist submitted successfully.');
        } catch (Throwable $e) {
            DB::rollBack();
            ResponseService::logErrorResponse($e, "MorningRoutineChecklistController -> store");
            return ResponseService::errorResponse();
        }
    }

    public function show($id)
    {
        ResponseService::noAnyPermissionThenRedirect(['morning-routine-checklist-list']);

        $checklist = MorningRoutineChecklist::Owner()
            ->with(['duty_in_charge', 'reviewer', 'school'])
            ->findOrFail($id);

        return view('morning_routine_checklist.show', compact('checklist'));
    }

    public function edit($id)
    {
        ResponseService::noAnyPermissionThenRedirect(['morning-routine-checklist-edit']);

        $checklist = MorningRoutineChecklist::Owner()->findOrFail($id);

        $staffUsers = $this->getStaffUsers();

        return view('morning_routine_checklist.edit', compact('checklist', 'staffUsers'));
    }

    public function update(Request $request, $id)
    {
        ResponseService::noAnyPermissionThenSendJson(['morning-routine-checklist-edit']);

        $validator = Validator::make($request->all(), [
            'date' => 'required|date',
            'day' => 'required|string',
            'duty_in_charge_id' => 'required|exists:users,id',
            'shift_start_time' => 'required',
        ]);

        if ($validator->fails()) {
            return ResponseService::errorResponse($validator->errors()->first());
        }

        try {
            DB::beginTransaction();

            $checklist = MorningRoutineChecklist::Owner()->findOrFail($id);

            $data = [
                'date'                        => date('Y-m-d', strtotime($request->date)),
                'day'                         => $request->day,
                'duty_in_charge_id'           => $request->duty_in_charge_id,
                'shift_start_time'            => date('H:i:s', strtotime($request->shift_start_time)),
                'security_sweep_items'        => $request->input('security_sweep_items', $checklist->security_sweep_items),
                'housekeeping_items'          => $request->input('housekeeping_items', $checklist->housekeeping_items),
                'hazards_perimeter_notes'     => $request->hazards_perimeter_notes,
                'gate_parking_notes'          => $request->gate_parking_notes,
                'teacher_absence_planning'    => $request->teacher_absence_planning,
                'teacher_attendance_items'    => $request->input('teacher_attendance_items', $checklist->teacher_attendance_items),
                'assembly_grooming_items'     => $request->input('assembly_grooming_items', $checklist->assembly_grooming_items),
                'late_staff_missing_punch'    => $request->late_staff_missing_punch,
                'uniform_grooming_defaulters' => $request->uniform_grooming_defaulters,
                'corrective_action_notes'     => $request->corrective_action_notes,
                'duty_in_charge_sign'         => $request->duty_in_charge_sign,
                'duty_in_charge_emp_id'       => $request->duty_in_charge_emp_id,
            ];

            if ($request->duty_in_charge_sign && !$checklist->duty_in_charge_signed_at) {
                $data['duty_in_charge_signed_at'] = now();
            }

            if ($checklist->status === 'rejected') {
                $data['status'] = 'submitted';
                $data['reviewed_by'] = null;
                $data['reviewed_at'] = null;
            }

            $checklist->update($data);

            DB::commit();

            $this->notifyPrincipals($checklist, 'updated');

            if ($request->wantsJson()) {
                return ResponseService::successResponse('Morning Routine Checklist updated successfully.');
            }

            return redirect()->route('morning-routine-checklist.show', $checklist->id)
                ->with('success', 'Morning Routine Checklist updated successfully.');
        } catch (Throwable $e) {
            DB::rollBack();
            ResponseService::logErrorResponse($e, "MorningRoutineChecklistController -> update");
            return ResponseService::errorResponse();
        }
    }

    public function destroy($id)
    {
        ResponseService::noAnyPermissionThenSendJson(['morning-routine-checklist-delete']);

        try {
            DB::beginTransaction();
            $checklist = MorningRoutineChecklist::Owner()->findOrFail($id);
            $checklist->delete();
            DB::commit();

            return ResponseService::successResponse('Checklist record deleted successfully.');
        } catch (Throwable $e) {
            DB::rollBack();
            ResponseService::logErrorResponse($e, "MorningRoutineChecklistController -> destroy");
            return ResponseService::errorResponse();
        }
    }

    public function review(Request $request, $id)
    {
        $isJsonRequest = $request->wantsJson() || $request->ajax();

        if ($isJsonRequest) {
            ResponseService::noAnyPermissionThenSendJson(['morning-routine-checklist-review']);
        } else {
            ResponseService::noAnyPermissionThenRedirect(['morning-routine-checklist-review']);
        }

        $validator = Validator::make($request->all(), [
            'status'            => 'required|in:approved,rejected,submitted',
            'principal_remarks' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            if ($isJsonRequest) {
                return ResponseService::errorResponse($validator->errors()->first());
            }

            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', $validator->errors()->first());
        }

        try {
            DB::beginTransaction();

            $checklist = MorningRoutineChecklist::Owner()->findOrFail($id);
            $checklist->update([
                'status'            => $request->status,
                'principal_remarks' => $request->principal_remarks,
                'reviewed_by'       => Auth::id(),
                'reviewed_at'       => now(),
            ]);

            DB::commit();

            if ($isJsonRequest) {
                return ResponseService::successResponse('Checklist review submitted successfully.');
            }

            return redirect()->route('morning-routine-checklist.show', $checklist->id)
                ->with('success', 'Checklist review submitted successfully.');
        } catch (Throwable $e) {
            DB::rollBack();
            ResponseService::logErrorResponse($e, "MorningRoutineChecklistController -> review");

            if ($isJsonRequest) {
                return ResponseService::errorResponse();
            }

            return redirect()->back()->with('error', trans('error_occured'));
        }
    }

    public function print($id)
    {
        ResponseService::noAnyPermissionThenRedirect(['morning-routine-checklist-list']);

        $checklist = MorningRoutineChecklist::Owner()
            ->with(['duty_in_charge', 'reviewer', 'school'])
            ->findOrFail($id);

        return view('morning_routine_checklist.print', compact('checklist'));
    }

    public function downloadPdf($id)
    {
        ResponseService::noAnyPermissionThenRedirect(['morning-routine-checklist-list']);

        $checklist = MorningRoutineChecklist::Owner()
            ->with(['duty_in_charge', 'reviewer', 'school'])
            ->findOrFail($id);

        $pdf = Pdf::loadView('morning_routine_checklist.pdf', compact('checklist'))
            ->setPaper('a4', 'portrait');

        $fileName = 'Morning_Routine_Checklist_' . date('Y_m_d', strtotime($checklist->date)) . '.pdf';
        return $pdf->download($fileName);
    }

    private function getStaffUsers()
    {
        return User::Owner()->whereHas('roles', function ($q) {
            $q->withoutGlobalScope('school')
                ->whereIn('name', ['School Admin', 'Teacher', 'Staff', 'Vice Principal', 'Coordinator', 'Duty Incharge']);
        })->select('id', 'first_name', 'last_name')->get();
    }

    private function notifyPrincipals(MorningRoutineChecklist $checklist, string $action): void
    {
        try {
            $recipients = User::where('school_id', $checklist->school_id)
                ->where('status', 1)
                ->where('id', '!=', Auth::id())
                ->where(function ($query) {
                    $query->whereHas('roles', function ($q) {
                        $q->withoutGlobalScope('school')
                            ->where(function ($roleQuery) {
                                $roleQuery->where('name', 'Principal')
                                    ->orWhereHas('permissions', function ($permQuery) {
                                        $permQuery->where('name', 'morning-routine-checklist-review');
                                    });
                            });
                    })->orWhereHas('permissions', function ($permQuery) {
                        $permQuery->where('name', 'morning-routine-checklist-review');
                    });
                })
                ->get(['id', 'first_name', 'last_name', 'email', 'school_id'])
                ->unique('id')
                ->values();

            if ($recipients->isEmpty()) {
                return;
            }

            $checklist->loadMissing(['duty_in_charge', 'school']);
            $dutyInChargeName = $checklist->duty_in_charge?->full_name
                ?: ($checklist->duty_in_charge_sign ?: (Auth::user()?->full_name ?? 'Duty Incharge'));
            $formattedDate = date('d-m-Y', strtotime($checklist->date));
            $shiftStartFormatted = Carbon::parse($checklist->shift_start_time)->format('h:i A');
            $schoolName = $checklist->school?->name ?: config('app.name', 'School');

            $title = $action === 'updated'
                ? 'Morning Routine Checklist Updated'
                : 'Morning Routine Checklist Submitted';

            $verb = $action === 'updated' ? 'updated and submitted' : 'submitted';
            $body = "{$dutyInChargeName} has {$verb} the Morning Routine Checklist for {$formattedDate} ({$checklist->day}).";

            $recipientIds = $recipients->pluck('id')->toArray();

            try {
                send_notification($recipientIds, $title, $body, 'Morning Routine Checklist', [
                    'school_id'    => $checklist->school_id,
                    'checklist_id' => $checklist->id,
                ]);
            } catch (Throwable $e) {
                Log::error('MorningRoutineChecklist Principal push/DB notification failed: ' . $e->getMessage());
            }

            $reviewUrl = route('morning-routine-checklist.show', $checklist->id);
            $subject = "{$title} - {$formattedDate} ({$checklist->day})";

            foreach ($recipients as $recipient) {
                if (empty($recipient->email) || !filter_var($recipient->email, FILTER_VALIDATE_EMAIL)) {
                    continue;
                }

                try {
                    $mailData = [
                        'subject'             => $subject,
                        'title'               => $title,
                        'schoolName'          => $schoolName,
                        'recipientName'       => $recipient->full_name ?: 'Principal',
                        'summaryMessage'      => $body,
                        'formattedDate'       => $formattedDate,
                        'shiftStartFormatted' => $shiftStartFormatted,
                        'dutyInChargeName'    => $dutyInChargeName,
                        'checklist'           => $checklist,
                        'reviewUrl'           => $reviewUrl,
                    ];

                    Mail::send('morning_routine_checklist.email', $mailData, static function ($message) use ($recipient, $subject) {
                        $message->to($recipient->email)->subject($subject);
                    });
                } catch (Throwable $mailEx) {
                    Log::error("MorningRoutineChecklist Principal email failed for {$recipient->email}: " . $mailEx->getMessage());
                }
            }
        } catch (Throwable $e) {
            Log::error('MorningRoutineChecklist Principal notification failed: ' . $e->getMessage());
        }
    }
}
