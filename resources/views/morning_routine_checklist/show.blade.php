@extends('layouts.master')

@section('title')
    {{ __('Morning Routine Day Log') }} - {{ date('d-m-Y', strtotime($checklist->date)) }}
@endsection

@section('content')
    <div class="content-wrapper">
        <div class="page-header">
            <h3 class="page-title">
                <i class="fa fa-file-text-o mr-2 text-primary"></i> {{ __('Morning Routine Protocol & Inspection Log') }}
            </h3>
            <nav aria-label="breadcrumb">
                <a href="{{ route('morning-routine-checklist.print', $checklist->id) }}" target="_blank" class="btn btn-dark btn-sm mr-1">
                    <i class="fa fa-print"></i> {{ __('Print Sheet') }}
                </a>
                <a href="{{ route('morning-routine-checklist.pdf', $checklist->id) }}" class="btn btn-success btn-sm mr-1">
                    <i class="fa fa-file-pdf-o"></i> {{ __('Download PDF') }}
                </a>
                @can('morning-routine-checklist-edit')
                    @if($checklist->status !== 'approved')
                        <a href="{{ route('morning-routine-checklist.edit', $checklist->id) }}" class="btn btn-primary btn-sm mr-1">
                            <i class="fa fa-edit"></i> {{ __('Edit Log') }}
                        </a>
                    @endif
                @endcan
                <a href="{{ route('morning-routine-checklist.index') }}" class="btn btn-secondary btn-sm">
                    <i class="fa fa-arrow-left"></i> {{ __('Back to List') }}
                </a>
            </nav>
        </div>

        {{-- Status Notification Card --}}
        <div class="card mb-4 {{ $checklist->status == 'approved' ? 'border-success' : ($checklist->status == 'rejected' ? 'border-danger' : 'border-info') }}">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-1 font-weight-bold">
                        {{ __('Status:') }} 
                        @if($checklist->status == 'approved')
                            <span class="badge badge-success px-3 py-2"><i class="fa fa-check-circle"></i> {{ __('Approved by Principal / Unit Head') }}</span>
                        @elseif($checklist->status == 'rejected')
                            <span class="badge badge-danger px-3 py-2"><i class="fa fa-times-circle"></i> {{ __('Rejected') }}</span>
                        @else
                            <span class="badge badge-warning px-3 py-2 text-dark"><i class="fa fa-clock-o"></i> {{ __('Submitted — Pending Principal Review') }}</span>
                        @endif
                    </h5>
                    <p class="mb-0 text-muted small">
                        <strong>{{ __('Date:') }}</strong> {{ date('d-m-Y', strtotime($checklist->date)) }} ({{ $checklist->day }}) &nbsp;|&nbsp;
                        <strong>{{ __('Duty In-Charge (7:00 AM):') }}</strong> {{ $checklist->duty_in_charge ? $checklist->duty_in_charge->full_name : '-' }} &nbsp;|&nbsp;
                        <strong>{{ __('Shift Start:') }}</strong> {{ \Carbon\Carbon::parse($checklist->shift_start_time)->format('h:i A') }}
                    </p>
                </div>
                <div>
                    @can('morning-routine-checklist-review')
                        <button type="button" class="btn btn-theme btn-sm font-weight-bold" data-toggle="modal" data-target="#reviewModal">
                            <i class="fa fa-gavel"></i> {{ __('Principal Review / Approval') }}
                        </button>
                    @endcan
                </div>
            </div>
        </div>

        {{-- Reviewer Details if available --}}
        @if($checklist->reviewed_by)
            <div class="alert alert-{{ $checklist->status == 'approved' ? 'success' : 'danger' }} mb-4">
                <h6 class="font-weight-bold mb-1">
                    <i class="fa fa-user-check"></i> {{ __('Reviewed by Principal / Unit Head:') }} {{ $checklist->reviewer ? $checklist->reviewer->full_name : '-' }}
                    <span class="small font-weight-normal float-right">{{ $checklist->reviewed_at ? \Carbon\Carbon::parse($checklist->reviewed_at)->format('d-m-Y h:i A') : '' }}</span>
                </h6>
                @if($checklist->principal_remarks)
                    <p class="mb-0 mt-2"><strong>{{ __('Remarks:') }}</strong> {{ $checklist->principal_remarks }}</p>
                @endif
            </div>
        @endif

        {{-- SHEET 1 --}}
        <div class="card mb-4">
            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0 text-white font-weight-bold">
                    <i class="fa fa-shield mr-2"></i> {{ __('DAY LOG • SHEET 1 — SECURITY & CARETAKER OPERATIONS (7:00 AM)') }}
                </h5>
            </div>
            <div class="card-body">
                
                {{-- 1. Security Sweep --}}
                <h6 class="font-weight-bold text-primary mb-2">1. {{ __('SECURITY PERSONNEL & CAMPUS SAFETY SWEEP — REPORTING TIME: 7:00 AM') }}</h6>
                <div class="table-responsive mb-4">
                    <table class="table table-bordered table-sm">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 5%;">#</th>
                                <th style="width: 25%;">{{ __('Inspection Item / Task') }}</th>
                                <th style="width: 35%;">{{ __('Verification Parameters') }}</th>
                                <th style="width: 12%;">{{ __('Log Time') }}</th>
                                <th style="width: 23%;">{{ __('Status / Observation') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($checklist->security_sweep_items ?? [] as $item)
                                <tr>
                                    <td class="font-weight-bold">{{ $item['id'] ?? '-' }}</td>
                                    <td><strong>{{ $item['task'] ?? '-' }}</strong></td>
                                    <td class="text-muted small">{{ $item['parameters'] ?? '-' }}</td>
                                    <td><span class="badge badge-light border">{{ $item['log_time'] ?? '-' }}</span></td>
                                    <td>
                                        <span class="badge badge-{{ in_array($item['status'] ?? '', ['On Time', 'Clear', 'Safe', 'Zero Stray', 'Clean', 'Smooth Flow', 'At Gate', 'Orderly']) ? 'success' : 'danger' }}">
                                            {{ $item['status'] ?? '-' }}
                                        </span>
                                        @if(!empty($item['remarks']))
                                            <div class="small text-muted mt-1 font-italic">{{ $item['remarks'] }}</div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- 2. Caretaker Operations --}}
                <h6 class="font-weight-bold text-primary mb-2">2. {{ __('CARETAKER & HOUSEKEEPING OPERATIONS — REPORTING TIME: 7:00 AM') }}</h6>
                <div class="table-responsive mb-4">
                    <table class="table table-bordered table-sm">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 5%;">#</th>
                                <th style="width: 25%;">{{ __('Inspection Item / Task') }}</th>
                                <th style="width: 35%;">{{ __('Verification Parameters') }}</th>
                                <th style="width: 12%;">{{ __('Log Time') }}</th>
                                <th style="width: 23%;">{{ __('Status / Observation') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($checklist->housekeeping_items ?? [] as $item)
                                <tr>
                                    <td class="font-weight-bold">{{ $item['id'] ?? '-' }}</td>
                                    <td><strong>{{ $item['task'] ?? '-' }}</strong></td>
                                    <td class="text-muted small">{{ $item['parameters'] ?? '-' }}</td>
                                    <td><span class="badge badge-light border">{{ $item['log_time'] ?? '-' }}</span></td>
                                    <td>
                                        <span class="badge badge-{{ in_array($item['status'] ?? '', ['On Time', 'Ready', 'Clean & Dry']) ? 'success' : 'danger' }}">
                                            {{ $item['status'] ?? '-' }}
                                        </span>
                                        @if(!empty($item['remarks']))
                                            <div class="small text-muted mt-1 font-italic">{{ $item['remarks'] }}</div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Remarks & Planning --}}
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="border p-3 rounded bg-light h-100">
                            <strong class="text-dark d-block mb-1">{{ __('Hazards / Perimeter Action:') }}</strong>
                            <p class="mb-0 text-muted">{{ $checklist->hazards_perimeter_notes ?: __('None logged.') }}</p>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="border p-3 rounded bg-light h-100">
                            <strong class="text-dark d-block mb-1">{{ __('Gate / Parking Flow Notes:') }}</strong>
                            <p class="mb-0 text-muted">{{ $checklist->gate_parking_notes ?: __('None logged.') }}</p>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="border border-warning p-3 rounded bg-light">
                            <strong class="text-dark d-block mb-1"><i class="fa fa-calendar-check-o text-warning"></i> {{ __('Mandatory Previous-Day Teacher Absence Planning:') }}</strong>
                            <p class="mb-0 text-muted">{{ $checklist->teacher_absence_planning ?: __('None logged.') }}</p>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        {{-- SHEET 2 --}}
        <div class="card mb-4">
            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0 text-white font-weight-bold">
                    <i class="fa fa-users mr-2"></i> {{ __('DAY LOG • SHEET 2 — TEACHER ATTENDANCE, ASSEMBLY & GROOMING') }}
                </h5>
            </div>
            <div class="card-body">
                
                {{-- 3. Teacher Attendance --}}
                <h6 class="font-weight-bold text-primary mb-2">3. {{ __('TEACHER ATTENDANCE, GATE STANDBY & HALLWAY VIGILANCE — 7:10 AM - 7:35 AM') }}</h6>
                <div class="table-responsive mb-4">
                    <table class="table table-bordered table-sm">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 5%;">#</th>
                                <th style="width: 25%;">{{ __('Inspection Item / Task') }}</th>
                                <th style="width: 35%;">{{ __('Verification Parameters') }}</th>
                                <th style="width: 12%;">{{ __('Log Time') }}</th>
                                <th style="width: 23%;">{{ __('Status / Observation') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($checklist->teacher_attendance_items ?? [] as $item)
                                <tr>
                                    <td class="font-weight-bold">{{ $item['id'] ?? '-' }}</td>
                                    <td><strong>{{ $item['task'] ?? '-' }}</strong></td>
                                    <td class="text-muted small">{{ $item['parameters'] ?? '-' }}</td>
                                    <td><span class="badge badge-light border">{{ $item['log_time'] ?? '-' }}</span></td>
                                    <td>
                                        <span class="badge badge-{{ in_array($item['status'] ?? '', ['Completed', 'Deposited', 'Stationed & Checked', 'Active', 'Monitored']) ? 'success' : 'danger' }}">
                                            {{ $item['status'] ?? '-' }}
                                        </span>
                                        @if(!empty($item['remarks']))
                                            <div class="small text-muted mt-1 font-italic">{{ $item['remarks'] }}</div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- 4. Assembly & Grooming --}}
                <h6 class="font-weight-bold text-primary mb-2">4. {{ __('ASSEMBLY DISCIPLINE & STUDENT GROOMING CHECK') }}</h6>
                <div class="table-responsive mb-4">
                    <table class="table table-bordered table-sm">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 5%;">#</th>
                                <th style="width: 25%;">{{ __('Inspection Item / Task') }}</th>
                                <th style="width: 35%;">{{ __('Verification Parameters') }}</th>
                                <th style="width: 12%;">{{ __('Log Time') }}</th>
                                <th style="width: 23%;">{{ __('Status / Observation') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($checklist->assembly_grooming_items ?? [] as $item)
                                <tr>
                                    <td class="font-weight-bold">{{ $item['id'] ?? '-' }}</td>
                                    <td><strong>{{ $item['task'] ?? '-' }}</strong></td>
                                    <td class="text-muted small">{{ $item['parameters'] ?? '-' }}</td>
                                    <td><span class="badge badge-light border">{{ $item['log_time'] ?? '-' }}</span></td>
                                    <td>
                                        <span class="badge badge-{{ in_array($item['status'] ?? '', ['In Line', 'Checked', 'Orderly']) ? 'success' : 'danger' }}">
                                            {{ $item['status'] ?? '-' }}
                                        </span>
                                        @if(!empty($item['remarks']))
                                            <div class="small text-muted mt-1 font-italic">{{ $item['remarks'] }}</div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Summary --}}
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <div class="border p-3 rounded bg-light h-100">
                            <strong class="text-dark d-block mb-1">{{ __('Late Staff / Missing Punch:') }}</strong>
                            <p class="mb-0 text-muted">{{ $checklist->late_staff_missing_punch ?: __('None.') }}</p>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="border p-3 rounded bg-light h-100">
                            <strong class="text-dark d-block mb-1">{{ __('Uniform / Grooming Defaulters:') }}</strong>
                            <p class="mb-0 text-muted">{{ $checklist->uniform_grooming_defaulters ?: __('None.') }}</p>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="border p-3 rounded bg-light h-100">
                            <strong class="text-dark d-block mb-1">{{ __('Corrective Action / Escalation:') }}</strong>
                            <p class="mb-0 text-muted">{{ $checklist->corrective_action_notes ?: __('None.') }}</p>
                        </div>
                    </div>
                </div>

                {{-- Signature Box --}}
                <div class="row mt-4 pt-3 border-top">
                    <div class="col-md-6">
                        <div class="border p-3 rounded bg-white">
                            <h6 class="font-weight-bold text-dark mb-1">{{ __('Duty In-Charge Handover:') }}</h6>
                            <p class="mb-0"><strong>{{ __('Signed By:') }}</strong> {{ $checklist->duty_in_charge_sign ?: ($checklist->duty_in_charge ? $checklist->duty_in_charge->full_name : '-') }}</p>
                            @if($checklist->duty_in_charge_emp_id)
                                <p class="mb-0 small text-muted"><strong>{{ __('Emp ID:') }}</strong> {{ $checklist->duty_in_charge_emp_id }}</p>
                            @endif
                            @if($checklist->duty_in_charge_signed_at)
                                <p class="mb-0 small text-muted"><strong>{{ __('Signed At:') }}</strong> {{ \Carbon\Carbon::parse($checklist->duty_in_charge_signed_at)->format('d-m-Y h:i A') }}</p>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border p-3 rounded bg-white">
                            <h6 class="font-weight-bold text-dark mb-1">{{ __('Principal / Unit Head Review:') }}</h6>
                            <p class="mb-0"><strong>{{ __('Reviewed By:') }}</strong> {{ $checklist->reviewer ? $checklist->reviewer->full_name : __('Pending Review') }}</p>
                            @if($checklist->reviewed_at)
                                <p class="mb-0 small text-muted"><strong>{{ __('Date & Stamp:') }}</strong> {{ \Carbon\Carbon::parse($checklist->reviewed_at)->format('d-m-Y h:i A') }}</p>
                            @endif
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    {{-- Review Modal --}}
    @can('morning-routine-checklist-review')
        <div class="modal fade" id="reviewModal" tabindex="-1" role="dialog" aria-labelledby="reviewModalLabel" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title font-weight-bold" id="reviewModalLabel">
                            <i class="fa fa-gavel text-primary mr-1"></i> {{ __('Principal Review / Approval') }}
                        </h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <form action="{{ route('morning-routine-checklist.review', $checklist->id) }}" method="POST">
                        @csrf
                        <div class="modal-body">
                            <div class="form-group">
                                <label class="font-weight-bold">{{ __('Review Decision') }} <span class="text-danger">*</span></label>
                                <select name="status" class="form-control" required>
                                    <option value="approved" {{ $checklist->status == 'approved' ? 'selected' : '' }}>{{ __('Approve Checklist') }}</option>
                                    <option value="rejected" {{ $checklist->status == 'rejected' ? 'selected' : '' }}>{{ __('Reject / Need Action') }}</option>
                                    <option value="submitted" {{ $checklist->status == 'submitted' ? 'selected' : '' }}>{{ __('Keep as Submitted (Pending)') }}</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="font-weight-bold">{{ __('Principal Remarks / Instructions') }}</label>
                                <textarea name="principal_remarks" rows="4" class="form-control" placeholder="{{ __('Enter remarks, instructions or corrective orders...') }}">{{ $checklist->principal_remarks }}</textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('Close') }}</button>
                            <button type="submit" class="btn btn-theme font-weight-bold">{{ __('Save Review') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endcan
@endsection
