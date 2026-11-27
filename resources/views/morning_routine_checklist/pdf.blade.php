<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Morning Routine Protocol — Day Log {{ date('d-m-Y', strtotime($checklist->date)) }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm 12mm 10mm 12mm;
        }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 10px;
            line-height: 1.3;
            color: #111;
            margin: 0;
            padding: 0;
            background: #fff;
        }
        .page-break {
            page-break-after: always;
        }
        .header-title {
            text-align: center;
            font-weight: bold;
            font-size: 14px;
            letter-spacing: 0.5px;
            margin-bottom: 2px;
            text-transform: uppercase;
        }
        .sub-header {
            text-align: center;
            font-size: 10.5px;
            font-weight: bold;
            margin-bottom: 4px;
        }
        .sheet-badge {
            text-align: center;
            font-weight: bold;
            font-size: 10.5px;
            padding: 2px;
            background: #e9ecef;
            border: 1px solid #ced4da;
            margin-bottom: 8px;
            text-transform: uppercase;
        }
        .meta-bar {
            width: 100%;
            margin-bottom: 8px;
            border-collapse: collapse;
        }
        .meta-bar td {
            font-size: 10px;
            padding: 3px 5px;
            border-bottom: 1px dotted #333;
        }
        .section-title {
            background-color: #f1f3f5;
            font-size: 10px;
            font-weight: bold;
            padding: 3px 6px;
            border: 1px solid #333;
            border-bottom: none;
            text-transform: uppercase;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        table.data-table th, table.data-table td {
            border: 1px solid #333;
            padding: 4px 5px;
            text-align: left;
            vertical-align: top;
        }
        table.data-table th {
            background-color: #e9ecef;
            font-weight: bold;
            font-size: 9.5px;
            text-transform: uppercase;
        }
        .text-center { text-align: center !important; }
        .font-bold { font-weight: bold; }
        .remarks-box {
            border: 1px solid #333;
            padding: 5px 6px;
            margin-bottom: 6px;
            font-size: 10px;
        }
        .remarks-title {
            font-weight: bold;
            text-decoration: underline;
            margin-bottom: 3px;
            display: block;
        }
        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        .signature-table td {
            border: 1px solid #333;
            padding: 6px 8px;
            width: 50%;
            vertical-align: top;
        }
    </style>
</head>
<body>

{{-- ================= SHEET 1 ================= --}}
<div>
    <div class="header-title">{{ $checklist->school ? $checklist->school->name : 'LAURELS CLAN EDUCATIONAL GROUP' }}</div>
    <div class="sub-header">Morning Routine Protocol & Inspection Checklist — Duty In-Charge (Reporting Time: 7:00 AM) (Part I)</div>
    <div class="sheet-badge">DAY LOG • SHEET 1</div>

    <table class="meta-bar">
        <tr>
            <td style="width: 25%;"><strong>Date:</strong> {{ date('d-m-Y', strtotime($checklist->date)) }}</td>
            <td style="width: 40%;"><strong>Duty In-Charge (7:00 AM):</strong> {{ $checklist->duty_in_charge ? $checklist->duty_in_charge->full_name : '-' }}</td>
            <td style="width: 20%;"><strong>Shift Start:</strong> {{ \Carbon\Carbon::parse($checklist->shift_start_time)->format('h:i A') }}</td>
            <td style="width: 15%;"><strong>Day:</strong> {{ $checklist->day }}</td>
        </tr>
    </table>

    {{-- Section 1 --}}
    <div class="section-title">1. SECURITY PERSONNEL & CAMPUS SAFETY SWEEP — REPORTING TIME: 7:00 AM</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">#</th>
                <th style="width: 32%;">INSPECTION ITEM / TASK</th>
                <th style="width: 38%;">VERIFICATION PARAMETERS</th>
                <th style="width: 10%;" class="text-center">LOG TIME</th>
                <th style="width: 15%;" class="text-center">STATUS / SIGN</th>
            </tr>
        </thead>
        <tbody>
            @foreach($checklist->security_sweep_items ?? [] as $item)
                <tr>
                    <td class="text-center font-bold">{{ $item['id'] ?? '-' }}</td>
                    <td>
                        <strong>{{ $item['task'] ?? '-' }}</strong>
                        @if(!empty($item['remarks']))
                            <div style="font-size: 8.5px; color: #555; margin-top: 1px;"><em>Remarks: {{ $item['remarks'] }}</em></div>
                        @endif
                    </td>
                    <td>{{ $item['parameters'] ?? '-' }}</td>
                    <td class="text-center font-bold">{{ $item['log_time'] ?? '-' }}</td>
                    <td class="text-center font-bold">{{ $item['status'] ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Section 2 --}}
    <div class="section-title">2. CARETAKER & HOUSEKEEPING OPERATIONS — REPORTING TIME: 7:00 AM</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">#</th>
                <th style="width: 32%;">INSPECTION ITEM / TASK</th>
                <th style="width: 38%;">VERIFICATION PARAMETERS</th>
                <th style="width: 10%;" class="text-center">LOG TIME</th>
                <th style="width: 15%;" class="text-center">STATUS / SIGN</th>
            </tr>
        </thead>
        <tbody>
            @foreach($checklist->housekeeping_items ?? [] as $item)
                <tr>
                    <td class="text-center font-bold">{{ $item['id'] ?? '-' }}</td>
                    <td>
                        <strong>{{ $item['task'] ?? '-' }}</strong>
                        @if(!empty($item['remarks']))
                            <div style="font-size: 8.5px; color: #555; margin-top: 1px;"><em>Remarks: {{ $item['remarks'] }}</em></div>
                        @endif
                    </td>
                    <td>{{ $item['parameters'] ?? '-' }}</td>
                    <td class="text-center font-bold">{{ $item['log_time'] ?? '-' }}</td>
                    <td class="text-center font-bold">{{ $item['status'] ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Part I Remarks --}}
    <div class="remarks-box">
        <span class="remarks-title">PART I: EARLY MORNING SECURITY & READINESS REMARKS — LOG DEFECTS OR URGENT ACTIONS</span>
        <div><strong>Hazards / Perimeter Action:</strong> {{ $checklist->hazards_perimeter_notes ?: 'Nil / None reported.' }}</div>
        <div style="margin-top: 3px;"><strong>Gate / Parking Flow Notes:</strong> {{ $checklist->gate_parking_notes ?: 'Smooth flow maintained.' }}</div>
    </div>

    {{-- Mandatory Planning --}}
    <div class="remarks-box" style="background-color: #fafafa;">
        <span class="remarks-title">MANDATORY: PREVIOUS-DAY TEACHER ABSENCE PLANNING</span>
        <div style="font-size: 9px; color: #555; margin-bottom: 2px;">
            At the end of each school day, Duty In-Charge must discuss next-day teacher absences and substitute-duty arrangements with the Principal. Record the Principal’s instructions and ensure the duty plan is lined up before the next school day.
        </div>
        <div><strong>Arrangements / Instructions:</strong> {{ $checklist->teacher_absence_planning ?: 'All duty arrangements aligned.' }}</div>
    </div>
</div>

<div class="page-break"></div>

{{-- ================= SHEET 2 ================= --}}
<div>
    <div class="header-title">{{ $checklist->school ? $checklist->school->name : 'LAURELS CLAN EDUCATIONAL GROUP' }}</div>
    <div class="sub-header">Teacher Attendance, Assembly Discipline & Verification Protocol (Part II)</div>
    <div class="sheet-badge">DAY LOG • SHEET 2</div>

    {{-- Section 3 --}}
    <div class="section-title">3. TEACHER ATTENDANCE, GATE STANDBY & HALLWAY VIGILANCE — TEACHERS: 7:10 AM; GATE DUTY: 7:15–7:35 AM</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">#</th>
                <th style="width: 32%;">INSPECTION ITEM / TASK</th>
                <th style="width: 38%;">VERIFICATION PARAMETERS</th>
                <th style="width: 10%;" class="text-center">LOG TIME</th>
                <th style="width: 15%;" class="text-center">STATUS / SIGN</th>
            </tr>
        </thead>
        <tbody>
            @foreach($checklist->teacher_attendance_items ?? [] as $item)
                <tr>
                    <td class="text-center font-bold">{{ $item['id'] ?? '-' }}</td>
                    <td>
                        <strong>{{ $item['task'] ?? '-' }}</strong>
                        @if(!empty($item['remarks']))
                            <div style="font-size: 8.5px; color: #555; margin-top: 1px;"><em>Remarks: {{ $item['remarks'] }}</em></div>
                        @endif
                    </td>
                    <td>{{ $item['parameters'] ?? '-' }}</td>
                    <td class="text-center font-bold">{{ $item['log_time'] ?? '-' }}</td>
                    <td class="text-center font-bold">{{ $item['status'] ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Section 4 --}}
    <div class="section-title">4. ASSEMBLY DISCIPLINE & STUDENT GROOMING CHECK — AS PER SECTION TIMETABLE (Jr KG–Balvatika: 8:45–9:00 AM)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">#</th>
                <th style="width: 32%;">INSPECTION ITEM / TASK</th>
                <th style="width: 38%;">VERIFICATION PARAMETERS</th>
                <th style="width: 10%;" class="text-center">LOG TIME</th>
                <th style="width: 15%;" class="text-center">STATUS / SIGN</th>
            </tr>
        </thead>
        <tbody>
            @foreach($checklist->assembly_grooming_items ?? [] as $item)
                <tr>
                    <td class="text-center font-bold">{{ $item['id'] ?? '-' }}</td>
                    <td>
                        <strong>{{ $item['task'] ?? '-' }}</strong>
                        @if(!empty($item['remarks']))
                            <div style="font-size: 8.5px; color: #555; margin-top: 1px;"><em>Remarks: {{ $item['remarks'] }}</em></div>
                        @endif
                    </td>
                    <td>{{ $item['parameters'] ?? '-' }}</td>
                    <td class="text-center font-bold">{{ $item['log_time'] ?? '-' }}</td>
                    <td class="text-center font-bold">{{ $item['status'] ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Defaulter Summary --}}
    <div class="remarks-box">
        <span class="remarks-title">DAILY INCIDENT, LATE STAFF & DEFAULTER SUMMARY — ADMIN RECORDS</span>
        <div><strong>Late Staff / Missing Punch:</strong> {{ $checklist->late_staff_missing_punch ?: 'Nil.' }}</div>
        <div style="margin-top: 3px;"><strong>Uniform / Grooming Defaulters:</strong> {{ $checklist->uniform_grooming_defaulters ?: 'Nil.' }}</div>
        <div style="margin-top: 3px;"><strong>Corrective Action / Escalation:</strong> {{ $checklist->corrective_action_notes ?: 'Nil.' }}</div>
    </div>

    {{-- Signatures --}}
    <div class="section-title">INSTITUTIONAL APPROVAL & HANDOVER SIGNATURES</div>
    <table class="signature-table">
        <tr>
            <td>
                <strong>DUTY IN-CHARGE SIGNATURE</strong><br><br>
                <strong>Name:</strong> {{ $checklist->duty_in_charge_sign ?: ($checklist->duty_in_charge ? $checklist->duty_in_charge->full_name : '________________________') }}<br>
                <strong>Emp ID:</strong> {{ $checklist->duty_in_charge_emp_id ?: '________________________' }}<br>
                <strong>Date & Time:</strong> {{ $checklist->duty_in_charge_signed_at ? \Carbon\Carbon::parse($checklist->duty_in_charge_signed_at)->format('d-m-Y h:i A') : date('d-m-Y', strtotime($checklist->date)) }}
            </td>
            <td>
                <strong>PRINCIPAL / UNIT HEAD SIGNATURE</strong><br><br>
                <strong>Reviewed By:</strong> {{ $checklist->reviewer ? $checklist->reviewer->full_name : '________________________' }}<br>
                <strong>Status / Decision:</strong> {{ strtoupper($checklist->status) }}<br>
                <strong>Remarks:</strong> {{ $checklist->principal_remarks ?: '________________________' }}<br>
                <strong>Date & Stamp:</strong> {{ $checklist->reviewed_at ? \Carbon\Carbon::parse($checklist->reviewed_at)->format('d-m-Y h:i A') : '________________________' }}
            </td>
        </tr>
    </table>

    {{-- Mandatory Operational Notes --}}
    <div style="margin-top: 8px; font-size: 9px; color: #444; border-top: 1px solid #ccc; padding-top: 4px;">
        <strong>5. MANDATORY OPERATIONAL NOTES:</strong><br>
        <strong>5.1 Assembly as per Assembly Chart:</strong> Conduct morning assembly strictly as per approved Assembly Chart (Annexure A).<br>
        <strong>5.2 Parent Conversation Protocol:</strong> Communicate with parents strictly under approved guidelines (Annexure B). Refer other matters to Principal.<br>
        <strong>5.3 Bell System Management:</strong> Responsible for operating school bell system at allotted times as per timetable.
    </div>
</div>

</body>
</html>
