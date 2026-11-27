@extends('layouts.master')

@section('title')
    {{ __('New Morning Routine Protocol & Inspection Log') }}
@endsection

@section('content')
    <div class="content-wrapper">
        <div class="page-header">
            <h3 class="page-title">
                {{ __('Morning Routine Protocol & Inspection Checklist') }}
            </h3>
            <nav aria-label="breadcrumb">
                <a href="{{ route('morning-routine-checklist.index') }}" class="btn btn-secondary btn-sm">
                    <i class="fa fa-arrow-left"></i> {{ __('Back to List') }}
                </a>
            </nav>
        </div>

        <form action="{{ route('morning-routine-checklist.store') }}" method="POST" id="morning_routine_form">
            @csrf

            {{-- Master Header Details --}}
            <div class="card mb-4 border-primary">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0 text-white font-weight-bold">
                        <i class="fa fa-calendar-check-o mr-2"></i> {{ __('LAURELS CLAN EDUCATIONAL GROUP — DAY LOG HEADER') }}
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 form-group">
                            <label for="date">{{ __('Date') }} <span class="text-danger">*</span></label>
                            <input type="date" name="date" id="date" value="{{ $date }}" class="form-control" required>
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="day">{{ __('Day') }} <span class="text-danger">*</span></label>
                            <input type="text" name="day" id="day" value="{{ $day }}" class="form-control" required readonly>
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="duty_in_charge_id">{{ __('Duty In-Charge (Reporting: 7:00 AM)') }} <span class="text-danger">*</span></label>
                            <select name="duty_in_charge_id" id="duty_in_charge_id" class="form-control" required>
                                @foreach($staffUsers as $user)
                                    <option value="{{ $user->id }}" {{ $user->id == Auth::id() ? 'selected' : '' }}>
                                        {{ $user->full_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label for="shift_start_time">{{ __('Shift Start Time') }} <span class="text-danger">*</span></label>
                            <input type="time" name="shift_start_time" id="shift_start_time" value="{{ $shiftStart }}" class="form-control" required>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Nav Tabs for Sheet 1 & Sheet 2 --}}
            <ul class="nav nav-tabs font-weight-bold" id="checklistTab" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" id="sheet1-tab" data-toggle="tab" href="#sheet1" role="tab" aria-controls="sheet1" aria-selected="true">
                        <i class="fa fa-shield mr-1"></i> {{ __('SHEET 1: Security & Housekeeping (7:00 AM)') }}
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="sheet2-tab" data-toggle="tab" href="#sheet2" role="tab" aria-controls="sheet2" aria-selected="false">
                        <i class="fa fa-users mr-1"></i> {{ __('SHEET 2: Teachers, Assembly & Grooming') }}
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="notes-tab" data-toggle="tab" href="#notes" role="tab" aria-controls="notes" aria-selected="false">
                        <i class="fa fa-info-circle mr-1"></i> {{ __('Operational Notes & Protocols') }}
                    </a>
                </li>
            </ul>

            <div class="tab-content border-left border-right border-bottom p-4 bg-white" id="checklistTabContent">
                
                {{-- TAB 1: SHEET 1 --}}
                <div class="tab-pane fade show active" id="sheet1" role="tabpanel" aria-labelledby="sheet1-tab">
                    
                    {{-- 1. Security Personnel & Campus Safety Sweep --}}
                    <div class="mb-4">
                        <div class="bg-light p-2 mb-3 border-left border-warning" style="border-left-width: 5px !important;">
                            <h5 class="mb-0 text-dark font-weight-bold">
                                1. {{ __('SECURITY PERSONNEL & CAMPUS SAFETY SWEEP — REPORTING TIME: 7:00 AM') }}
                            </h5>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead class="thead-dark">
                                    <tr>
                                        <th style="width: 5%;">#</th>
                                        <th style="width: 25%;">{{ __('Inspection Item / Task') }}</th>
                                        <th style="width: 35%;">{{ __('Verification Parameters') }}</th>
                                        <th style="width: 12%;">{{ __('Log Time') }}</th>
                                        <th style="width: 23%;">{{ __('Status / Observation') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($securityItems as $idx => $item)
                                        <tr>
                                            <td class="font-weight-bold">{{ $item['id'] }}</td>
                                            <td>
                                                <strong>{{ $item['task'] }}</strong>
                                                <input type="hidden" name="security_sweep_items[{{ $idx }}][id]" value="{{ $item['id'] }}">
                                                <input type="hidden" name="security_sweep_items[{{ $idx }}][task]" value="{{ $item['task'] }}">
                                                <input type="hidden" name="security_sweep_items[{{ $idx }}][parameters]" value="{{ $item['parameters'] }}">
                                            </td>
                                            <td class="text-muted small">{{ $item['parameters'] }}</td>
                                            <td>
                                                <input type="time" name="security_sweep_items[{{ $idx }}][log_time]" value="{{ $item['log_time'] }}" class="form-control form-control-sm" required>
                                            </td>
                                            <td>
                                                <select name="security_sweep_items[{{ $idx }}][status]" class="form-control form-control-sm font-weight-bold">
                                                    @foreach($item['options'] as $opt)
                                                        <option value="{{ $opt }}" {{ $opt == $item['status'] ? 'selected' : '' }}>
                                                            {{ $opt }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <input type="text" name="security_sweep_items[{{ $idx }}][remarks]" placeholder="{{ __('Remarks (Optional)') }}" class="form-control form-control-sm mt-1">
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- 2. Caretaker & Housekeeping Operations --}}
                    <div class="mb-4">
                        <div class="bg-light p-2 mb-3 border-left border-info" style="border-left-width: 5px !important;">
                            <h5 class="mb-0 text-dark font-weight-bold">
                                2. {{ __('CARETAKER & HOUSEKEEPING OPERATIONS — REPORTING TIME: 7:00 AM') }}
                            </h5>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead class="thead-dark">
                                    <tr>
                                        <th style="width: 5%;">#</th>
                                        <th style="width: 25%;">{{ __('Inspection Item / Task') }}</th>
                                        <th style="width: 35%;">{{ __('Verification Parameters') }}</th>
                                        <th style="width: 12%;">{{ __('Log Time') }}</th>
                                        <th style="width: 23%;">{{ __('Status / Observation') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($housekeepingItems as $idx => $item)
                                        <tr>
                                            <td class="font-weight-bold">{{ $item['id'] }}</td>
                                            <td>
                                                <strong>{{ $item['task'] }}</strong>
                                                <input type="hidden" name="housekeeping_items[{{ $idx }}][id]" value="{{ $item['id'] }}">
                                                <input type="hidden" name="housekeeping_items[{{ $idx }}][task]" value="{{ $item['task'] }}">
                                                <input type="hidden" name="housekeeping_items[{{ $idx }}][parameters]" value="{{ $item['parameters'] }}">
                                            </td>
                                            <td class="text-muted small">{{ $item['parameters'] }}</td>
                                            <td>
                                                <input type="time" name="housekeeping_items[{{ $idx }}][log_time]" value="{{ $item['log_time'] }}" class="form-control form-control-sm" required>
                                            </td>
                                            <td>
                                                <select name="housekeeping_items[{{ $idx }}][status]" class="form-control form-control-sm font-weight-bold">
                                                    @foreach($item['options'] as $opt)
                                                        <option value="{{ $opt }}" {{ $opt == $item['status'] ? 'selected' : '' }}>
                                                            {{ $opt }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <input type="text" name="housekeeping_items[{{ $idx }}][remarks]" placeholder="{{ __('Remarks (Optional)') }}" class="form-control form-control-sm mt-1">
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Part I Remarks & Absence Planning --}}
                    <div class="card bg-light border-secondary mb-3">
                        <div class="card-body">
                            <h6 class="font-weight-bold text-dark border-bottom pb-2">
                                {{ __('PART I: EARLY MORNING SECURITY & READINESS REMARKS — LOG DEFECTS OR URGENT ACTIONS') }}
                            </h6>
                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label class="font-weight-bold">{{ __('Hazards / Perimeter Action:') }}</label>
                                    <textarea name="hazards_perimeter_notes" rows="3" class="form-control" placeholder="{{ __('Record hazards, open boxes, loose wires or perimeter boundary issues...') }}"></textarea>
                                </div>
                                <div class="col-md-6 form-group">
                                    <label class="font-weight-bold">{{ __('Gate / Parking Flow Notes:') }}</label>
                                    <textarea name="gate_parking_notes" rows="3" class="form-control" placeholder="{{ __('Notes on drop-off flow, vehicle alignment, outside road cleanliness...') }}"></textarea>
                                </div>
                            </div>
                            <div class="form-group mt-2 p-3 bg-white border rounded">
                                <label class="font-weight-bold text-danger">
                                    <i class="fa fa-exclamation-triangle"></i> {{ __('MANDATORY: PREVIOUS-DAY TEACHER ABSENCE PLANNING') }}
                                </label>
                                <p class="small text-muted mb-2">
                                    {{ __('At the end of each school day, Duty In-Charge must discuss next-day teacher absences and substitute-duty arrangements with the Principal. Record the Principal’s instructions and ensure the duty plan is lined up before the next school day.') }}
                                </p>
                                <textarea name="teacher_absence_planning" rows="3" class="form-control" placeholder="{{ __('Record Principal instructions, confirmed teacher absences and substitute duty allocations...') }}"></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- TAB 2: SHEET 2 --}}
                <div class="tab-pane fade" id="sheet2" role="tabpanel" aria-labelledby="sheet2-tab">
                    
                    {{-- 3. Teacher Attendance, Gate Standby & Hallway Vigilance --}}
                    <div class="mb-4">
                        <div class="bg-light p-2 mb-3 border-left border-primary" style="border-left-width: 5px !important;">
                            <h5 class="mb-0 text-dark font-weight-bold">
                                3. {{ __('TEACHER ATTENDANCE, GATE STANDBY & HALLWAY VIGILANCE — TEACHERS: 7:10 AM; GATE DUTY: 7:15–7:35 AM') }}
                            </h5>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead class="thead-dark">
                                    <tr>
                                        <th style="width: 5%;">#</th>
                                        <th style="width: 25%;">{{ __('Inspection Item / Task') }}</th>
                                        <th style="width: 35%;">{{ __('Verification Parameters') }}</th>
                                        <th style="width: 12%;">{{ __('Log Time') }}</th>
                                        <th style="width: 23%;">{{ __('Status / Observation') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($teacherAttendanceItems as $idx => $item)
                                        <tr>
                                            <td class="font-weight-bold">{{ $item['id'] }}</td>
                                            <td>
                                                <strong>{{ $item['task'] }}</strong>
                                                <input type="hidden" name="teacher_attendance_items[{{ $idx }}][id]" value="{{ $item['id'] }}">
                                                <input type="hidden" name="teacher_attendance_items[{{ $idx }}][task]" value="{{ $item['task'] }}">
                                                <input type="hidden" name="teacher_attendance_items[{{ $idx }}][parameters]" value="{{ $item['parameters'] }}">
                                            </td>
                                            <td class="text-muted small">{{ $item['parameters'] }}</td>
                                            <td>
                                                <input type="time" name="teacher_attendance_items[{{ $idx }}][log_time]" value="{{ $item['log_time'] }}" class="form-control form-control-sm" required>
                                            </td>
                                            <td>
                                                <select name="teacher_attendance_items[{{ $idx }}][status]" class="form-control form-control-sm font-weight-bold">
                                                    @foreach($item['options'] as $opt)
                                                        <option value="{{ $opt }}" {{ $opt == $item['status'] ? 'selected' : '' }}>
                                                            {{ $opt }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <input type="text" name="teacher_attendance_items[{{ $idx }}][remarks]" placeholder="{{ __('Remarks (Optional)') }}" class="form-control form-control-sm mt-1">
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- 4. Assembly Discipline & Student Grooming Check --}}
                    <div class="mb-4">
                        <div class="bg-light p-2 mb-3 border-left border-success" style="border-left-width: 5px !important;">
                            <h5 class="mb-0 text-dark font-weight-bold">
                                4. {{ __('ASSEMBLY DISCIPLINE & STUDENT GROOMING CHECK — AS PER SECTION TIMETABLE (Jr KG–Balvatika: 8:45–9:00 AM)') }}
                            </h5>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead class="thead-dark">
                                    <tr>
                                        <th style="width: 5%;">#</th>
                                        <th style="width: 25%;">{{ __('Inspection Item / Task') }}</th>
                                        <th style="width: 35%;">{{ __('Verification Parameters') }}</th>
                                        <th style="width: 12%;">{{ __('Log Time') }}</th>
                                        <th style="width: 23%;">{{ __('Status / Observation') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($assemblyGroomingItems as $idx => $item)
                                        <tr>
                                            <td class="font-weight-bold">{{ $item['id'] }}</td>
                                            <td>
                                                <strong>{{ $item['task'] }}</strong>
                                                <input type="hidden" name="assembly_grooming_items[{{ $idx }}][id]" value="{{ $item['id'] }}">
                                                <input type="hidden" name="assembly_grooming_items[{{ $idx }}][task]" value="{{ $item['task'] }}">
                                                <input type="hidden" name="assembly_grooming_items[{{ $idx }}][parameters]" value="{{ $item['parameters'] }}">
                                            </td>
                                            <td class="text-muted small">{{ $item['parameters'] }}</td>
                                            <td>
                                                <input type="time" name="assembly_grooming_items[{{ $idx }}][log_time]" value="{{ $item['log_time'] }}" class="form-control form-control-sm" required>
                                            </td>
                                            <td>
                                                <select name="assembly_grooming_items[{{ $idx }}][status]" class="form-control form-control-sm font-weight-bold">
                                                    @foreach($item['options'] as $opt)
                                                        <option value="{{ $opt }}" {{ $opt == $item['status'] ? 'selected' : '' }}>
                                                            {{ $opt }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <input type="text" name="assembly_grooming_items[{{ $idx }}][remarks]" placeholder="{{ __('Remarks (Optional)') }}" class="form-control form-control-sm mt-1">
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Daily Incident & Defaulter Summary --}}
                    <div class="card bg-light border-secondary mb-3">
                        <div class="card-body">
                            <h6 class="font-weight-bold text-dark border-bottom pb-2">
                                {{ __('DAILY INCIDENT, LATE STAFF & DEFAULTER SUMMARY — ADMIN RECORDS') }}
                            </h6>
                            <div class="row">
                                <div class="col-md-4 form-group">
                                    <label class="font-weight-bold">{{ __('Late Staff / Missing Punch:') }}</label>
                                    <textarea name="late_staff_missing_punch" rows="3" class="form-control" placeholder="{{ __('List staff arriving after 7:10 AM or missing biometric punch...') }}"></textarea>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label class="font-weight-bold">{{ __('Uniform / Grooming Defaulters:') }}</label>
                                    <textarea name="uniform_grooming_defaulters" rows="3" class="form-control" placeholder="{{ __('List student/staff uniform, haircut, nails, tie, black shoes defaulters...') }}"></textarea>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label class="font-weight-bold">{{ __('Corrective Action / Escalation:') }}</label>
                                    <textarea name="corrective_action_notes" rows="3" class="form-control" placeholder="{{ __('Immediate actions taken or issues escalated to Principal / Unit Head...') }}"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Duty In-Charge Handover / Signature --}}
                    <div class="card border-primary mb-3">
                        <div class="card-body">
                            <h6 class="font-weight-bold text-primary border-bottom pb-2">
                                <i class="fa fa-pencil"></i> {{ __('INSTITUTIONAL APPROVAL & HANDOVER — DUTY IN-CHARGE') }}
                            </h6>
                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label class="font-weight-bold">{{ __('Duty In-Charge Full Name / Digital Sign') }} <span class="text-danger">*</span></label>
                                    <input type="text" name="duty_in_charge_sign" value="{{ Auth::user()->full_name }}" class="form-control" required>
                                </div>
                                <div class="col-md-6 form-group">
                                    <label class="font-weight-bold">{{ __('Employee ID') }}</label>
                                    <input type="text" name="duty_in_charge_emp_id" placeholder="e.g. EMP-101" class="form-control">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- TAB 3: OPERATIONAL NOTES --}}
                <div class="tab-pane fade" id="notes" role="tabpanel" aria-labelledby="notes-tab">
                    <div class="p-3">
                        <h5 class="font-weight-bold text-primary mb-3">
                            5. {{ __('MANDATORY OPERATIONAL NOTES') }}
                        </h5>
                        <div class="alert alert-info">
                            <h6 class="font-weight-bold"><i class="fa fa-info-circle mr-1"></i> 5.1 {{ __('Assembly as per Assembly Chart') }}</h6>
                            <p class="mb-0">{{ __('The Duty In-Charge must ensure that the morning assembly is conducted strictly according to the approved Assembly Chart. Refer to Annexure A for the assembly sequence, responsibilities, and instructions.') }}</p>
                        </div>
                        <div class="alert alert-warning">
                            <h6 class="font-weight-bold"><i class="fa fa-comments mr-1"></i> 5.2 {{ __('Parent Conversation Protocol') }}</h6>
                            <p class="mb-0">{{ __('The Duty In-Charge may communicate with parents only as permitted under the approved instructions in Annexure B. Any matter beyond the permitted scope must be referred to the Principal / Unit Head.') }}</p>
                        </div>
                        <div class="alert alert-danger">
                            <h6 class="font-weight-bold"><i class="fa fa-bell mr-1"></i> 5.3 {{ __('Bell System Management') }}</h6>
                            <p class="mb-0">{{ __('The Duty In-Charge is responsible for operating / managing the school bell system at the allotted times, in accordance with the approved school timetable. Ensure that each bell is rung on time.') }}</p>
                        </div>
                    </div>
                </div>

            </div>

            {{-- Submission Bar --}}
            <div class="card mt-3">
                <div class="card-body text-right">
                    <a href="{{ route('morning-routine-checklist.index') }}" class="btn btn-secondary mr-2">
                        {{ __('Cancel') }}
                    </a>
                    <button type="submit" class="btn btn-theme font-weight-bold px-4">
                        <i class="fa fa-check mr-1"></i> {{ __('Submit Daily Inspection Log') }}
                    </button>
                </div>
            </div>
        </form>
    </div>
@endsection

@section('script')
    <script>
        $('#date').on('change', function () {
            let selectedDate = new Date($(this).val());
            let days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
            $('#day').val(days[selectedDate.getDay()]);
        });
    </script>
@endsection
