<!-- Student Attendance Report Tab -->
<div class="container-fluid">
    {{-- 1. Month-wise Attendance & Absent Notification Summary --}}
    <div class="card mb-4 shadow-sm border-0">
        <div class="card-header bg-gradient-light d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0 text-theme font-weight-bold">
                <i class="fa fa-calendar-check-o mr-1"></i> {{ __('Month-wise Attendance & Absent Alert Summary') }}
            </h5>
            <span class="badge badge-primary px-3 py-2">
                {{ __('Session Year') }}: {{ $sessionYear->name ?? 'Current' }}
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover mb-0 text-center">
                    <thead class="thead-light">
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th class="text-left">{{ __('Month') }}</th>
                            <th>{{ __('Working Days') }}</th>
                            <th class="text-success"><i class="fa fa-check-circle mr-1"></i>{{ __('Present') }}</th>
                            <th class="text-danger"><i class="fa fa-times-circle mr-1"></i>{{ __('Absent') }}</th>
                            <th class="text-info"><i class="fa fa-coffee mr-1"></i>{{ __('Holidays') }}</th>
                            <th class="text-warning font-weight-bold"><i class="fa fa-bell mr-1"></i>{{ __('Absent Alerts Sent') }}</th>
                            <th>{{ __('Attendance %') }}</th>
                            <th style="width: 120px;">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if(isset($monthlyAttendance) && count($monthlyAttendance) > 0)
                            @foreach($monthlyAttendance as $index => $row)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td class="text-left font-weight-bold">
                                        {{ $row['month_name'] }}
                                    </td>
                                    <td>
                                        <span class="badge badge-light border">{{ $row['working_days'] }}</span>
                                    </td>
                                    <td>
                                        <span class="badge badge-success px-2 py-1">{{ $row['present'] }}</span>
                                    </td>
                                    <td>
                                        @if($row['absent'] > 0)
                                            <span class="badge badge-danger px-2 py-1">{{ $row['absent'] }}</span>
                                        @else
                                            <span class="text-muted">0</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($row['holiday'] > 0)
                                            <span class="badge badge-info px-2 py-1">{{ $row['holiday'] }}</span>
                                        @else
                                            <span class="text-muted">0</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($row['alerts_sent'] > 0)
                                            <span class="badge badge-warning text-dark font-weight-bold px-2 py-1">
                                                <i class="fa fa-bell mr-1"></i> {{ $row['alerts_sent'] }} {{ __('Sent') }}
                                            </span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @php
                                            $pctClass = $row['percentage'] >= 75 ? 'badge-success' : ($row['percentage'] >= 50 ? 'badge-warning text-dark' : 'badge-danger');
                                        @endphp
                                        <span class="badge {{ $pctClass }} px-2 py-1 font-weight-bold">
                                            {{ $row['percentage'] }}%
                                        </span>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-xs btn-outline-primary select-month-btn" data-month="{{ $row['month_number'] }}" data-year="{{ $row['year'] }}">
                                            <i class="fa fa-calendar"></i> {{ __('View Days') }}
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="9" class="text-center text-muted py-3">
                                    {{ __('No attendance records found for this academic session.') }}
                                </td>
                            </tr>
                        @endif
                    </tbody>
                    @if(isset($attendanceYearSummary))
                        <tfoot class="bg-light font-weight-bold">
                            <tr class="table-info">
                                <td colspan="2" class="text-right font-weight-bold">{{ __('Total / Academic Year Summary') }}:</td>
                                <td><span class="badge badge-dark">{{ $attendanceYearSummary['total_working_days'] }}</span></td>
                                <td><span class="badge badge-success px-2 py-1">{{ $attendanceYearSummary['total_present'] }}</span></td>
                                <td><span class="badge badge-danger px-2 py-1">{{ $attendanceYearSummary['total_absent'] }}</span></td>
                                <td><span class="badge badge-info px-2 py-1">{{ $attendanceYearSummary['total_holiday'] }}</span></td>
                                <td>
                                    @if($attendanceYearSummary['total_alerts'] > 0)
                                        <span class="badge badge-warning text-dark font-weight-bold px-2 py-1">
                                            <i class="fa fa-bell mr-1"></i> {{ $attendanceYearSummary['total_alerts'] }} {{ __('Alerts') }}
                                        </span>
                                    @else
                                        <span class="text-muted">0</span>
                                    @endif
                                </td>
                                <td>
                                    @php
                                        $totPctClass = $attendanceYearSummary['overall_percentage'] >= 75 ? 'badge-success' : ($attendanceYearSummary['overall_percentage'] >= 50 ? 'badge-warning text-dark' : 'badge-danger');
                                    @endphp
                                    <span class="badge {{ $totPctClass }} px-2 py-1 font-weight-bold">
                                        {{ $attendanceYearSummary['overall_percentage'] }}%
                                    </span>
                                </td>
                                <td></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>

    {{-- 2. Daily Attendance Inspection Section --}}
    <div id="daily-attendance-section" class="mt-4">
        <div class="row mb-3 align-items-end">
            <div class="col-md-5">
                <div class="form-group mb-0">
                    <label for="attendance_month" class="font-weight-bold">{{ __('Select Month for Daily Breakdown') }} <span class="text-danger">*</span></label>
                    {!! Form::selectMonth('month', now()->month, ['class' => 'form-control', 'id' => 'attendance_month']) !!}
                </div>
            </div>
        </div>

        <div class="attendance-summary card mb-4 shadow-sm border-0">
            <div class="card-body p-3">
                <h6 class="card-title text-muted mb-3">{{ __('Selected Month Overview') }}</h6>
                <div class="row">
                    <div class="col-md-2 col-sm-6 mb-2">
                        <div class="attendance-stat bg-primary text-white p-3 rounded">
                            <h3 id="total_days">0</h3>
                            <p class="mb-0">{{ __('Total Days') }}</p>
                        </div>
                    </div>
                    <div class="col-md-2 col-sm-6 mb-2">
                        <div class="attendance-stat bg-success text-white p-3 rounded">
                            <h3 id="present_count">0</h3>
                            <p class="mb-0">{{ __('Present Days') }}</p>
                        </div>
                    </div>
                    <div class="col-md-2 col-sm-6 mb-2">
                        <div class="attendance-stat bg-danger text-white p-3 rounded">
                            <h3 id="absent_count">0</h3>
                            <p class="mb-0">{{ __('Absent Days') }}</p>
                        </div>
                    </div>
                    <div class="col-md-2 col-sm-6 mb-2">
                        <div class="attendance-stat bg-info text-white p-3 rounded">
                            <h3 id="holiday_count">0</h3>
                            <p class="mb-0">{{ __('Holidays') }}</p>
                        </div>
                    </div>
                    <div class="col-md-2 col-sm-6 mb-2">
                        <div class="attendance-stat bg-secondary text-white p-3 rounded">
                            <h3 id="attendance_percentage">0%</h3>
                            <p class="mb-0">{{ __('Attendance %') }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-gradient-light d-flex justify-content-between align-items-center flex-wrap">
                <h5 class="card-title mb-0">{{ __('Daily Attendance Sheet (1-31)') }}</h5>
                <div class="attendance-legends mt-2 mt-sm-0">
                    <span class="legend-item mx-2"><i class="fa fa-circle text-success"></i> {{ __('Present (P)') }} </span>
                    <span class="legend-item mx-2"><i class="fa fa-circle text-danger"></i> {{ __('Absent (A)') }}</span>
                    <span class="legend-item mx-2"><i class="fa fa-circle text-info"></i> {{ __('Holiday (H)') }}</span>
                    <span class="legend-item mx-2"><i class="fa fa-circle text-secondary"></i> {{ __('Not Marked (-)') }}</span>
                </div>
            </div>
            <div class="card-body px-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover attendance-table table-sm">
                        <thead>
                            <tr>
                                <th>{{ __('Date') }} / {{ __('Month') }}</th>
                                @for($i = 1; $i <= 31; $i++)
                                    <th>{{ $i }}</th>
                                @endfor
                            </tr>
                        </thead>
                        <tbody id="attendance_data">
                            <!-- Attendance data will be loaded here -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Initial load of attendance data
        loadAttendanceData();

        // Event listeners for month change
        const monthSelect = document.getElementById('attendance_month');
        if (monthSelect) {
            monthSelect.addEventListener('change', loadAttendanceData);
        }

        // Quick month switch from summary table
        if (typeof $ !== 'undefined') {
            $(document).on('click', '.select-month-btn', function () {
                const month = $(this).data('month');
                $('#attendance_month').val(month).trigger('change');
                $('html, body').animate({
                    scrollTop: $('#daily-attendance-section').offset().top - 80
                }, 400);
            });
        }

        // Function to load attendance data based on selected month
        function loadAttendanceData() {
            const monthElement = document.getElementById('attendance_month');
            if (!monthElement) return;
            const month = monthElement.value;
            const year = new Date().getFullYear();
            const studentId = '{{ $student->user_id ?? $student->id }}';

            // Show loading state
            const tbody = document.getElementById('attendance_data');
            if (tbody) {
                tbody.innerHTML = '<tr><td colspan="32" class="text-center"><i class="fa fa-spinner fa-spin mr-1"></i> Loading...</td></tr>';
            }

            // AJAX request to get attendance data
            fetch(`{{ route('reports.student.attendance.report') }}?month=${month}&attendance_year=${year}&student_id=${studentId}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    renderAttendanceData(data, parseInt(month), parseInt(year));
                })
                .catch(error => {
                    console.error('Error fetching attendance data:', error);
                    if (tbody) {
                        tbody.innerHTML = '<tr><td colspan="32" class="text-center text-danger">Failed to load attendance data</td></tr>';
                    }
                });
        }

        // Function to render attendance data
        function renderAttendanceData(data, month, year) {
            const tbody = document.getElementById('attendance_data');
            if (!tbody) return;
            const daysInMonth = new Date(year, month, 0).getDate();

            if (data.success && data.attendance && data.attendance.length >= 0) {
                // Clear the table
                tbody.innerHTML = '';

                // Create row for month display
                const row = document.createElement('tr');

                // Add month name cell
                const monthCell = document.createElement('td');
                monthCell.className = 'font-weight-bold text-center';
                monthCell.innerText = new Date(year, month - 1, 1).toLocaleString('default', { month: 'long' }) + ' ';
                row.appendChild(monthCell);

                // Add attendance status cells
                for (let i = 1; i <= 31; i++) {
                    const cell = document.createElement('td');
                    cell.classList.add('text-center', 'p-1');
                    
                    if (i <= daysInMonth) {
                        // Format date to match API date format (YYYY-MM-DD)
                        const currentDate = `${year}-${month.toString().padStart(2, '0')}-${i.toString().padStart(2, '0')}`;

                        // Check if this day is a holiday
                        const holiday = data.holiday && data.holiday.length > 0 ?
                            data.holiday.find(h => h.date === currentDate) : null;

                        // Check if we have attendance data for this day
                        const attendance = data.attendance && data.attendance.length > 0
                            ? data.attendance.find(a => {
                                return a.get_date_original === currentDate;
                            })
                            : null;

                        if (holiday) {
                            // Holiday
                            cell.innerHTML = '<span class="badge badge-info text-white" data-toggle="tooltip" title="' +
                                (holiday.title || 'Holiday') + '">H</span>';
                            cell.classList.add('bg-info-light');
                        } else if (attendance) {
                            if (attendance.type === 1 || attendance.type === '1') {
                                // Present
                                cell.innerHTML = '<span class="badge badge-success text-white">P</span>';
                                cell.classList.add('bg-success-light');
                            } else if (attendance.type === 0 || attendance.type === '0') {
                                // Absent
                                cell.innerHTML = '<span class="badge badge-danger text-white">A</span>';
                                cell.classList.add('bg-danger-light');
                            } else if (attendance.type === 3 || attendance.type === '3') {
                                // Holiday (marked in attendance)
                                cell.innerHTML = '<span class="badge badge-info text-white">H</span>';
                                cell.classList.add('bg-info-light');
                            } else {
                                // Unknown status
                                cell.innerHTML = '<span class="text-muted">-</span>';
                            }
                        } else {
                            // No attendance data for this day
                            cell.innerHTML = '<span class="text-muted">-</span>';
                        }
                    } else {
                        // Outside the month's days
                        cell.classList.add('bg-light');
                        cell.innerHTML = '';
                    }

                    row.appendChild(cell);
                }

                tbody.appendChild(row);

                // Update summary stats from the API response
                if (data.summary) {
                    const totalDaysEl = document.getElementById('total_days');
                    const presentCountEl = document.getElementById('present_count');
                    const absentCountEl = document.getElementById('absent_count');
                    const holidayCountEl = document.getElementById('holiday_count');
                    const percentageEl = document.getElementById('attendance_percentage');

                    if (totalDaysEl) totalDaysEl.innerText = data.summary.total_days || 0;
                    if (presentCountEl) presentCountEl.innerText = data.summary.present_count || 0;
                    if (absentCountEl) absentCountEl.innerText = data.summary.absent_count || 0;
                    if (holidayCountEl) holidayCountEl.innerText = data.summary.holiday_count || 0;
                    if (percentageEl) percentageEl.innerText = `${data.summary.attendance_percentage || 0}%`;
                }

                // Initialize tooltips for holidays
                if (typeof $ !== 'undefined') {
                    $('[data-toggle="tooltip"]').tooltip();
                }
            } else {
                // No data available or error
                tbody.innerHTML = '<tr><td colspan="32" class="text-center">No attendance records found for this month</td></tr>';

                // Reset summary stats
                const totalDaysEl = document.getElementById('total_days');
                const presentCountEl = document.getElementById('present_count');
                const absentCountEl = document.getElementById('absent_count');
                const holidayCountEl = document.getElementById('holiday_count');
                const percentageEl = document.getElementById('attendance_percentage');

                if (totalDaysEl) totalDaysEl.innerText = '0';
                if (presentCountEl) presentCountEl.innerText = '0';
                if (absentCountEl) absentCountEl.innerText = '0';
                if (holidayCountEl) holidayCountEl.innerText = '0';
                if (percentageEl) percentageEl.innerText = '0%';
            }
        }
    });
</script>

<style>
    .attendance-stat {
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
    }

    .attendance-legends {
        font-size: 0.8rem;
    }

    .legend-item {
        display: inline-flex;
        align-items: center;
        margin-left: 12px;
    }

    .legend-item i {
        font-size: 10px;
        margin-right: 5px;
    }

    .attendance-table th {
        text-align: center;
        font-size: 0.85rem;
        padding: 8px 4px;
    }

    .attendance-table td {
        padding: 4px;
        vertical-align: middle;
    }

    .bg-success-light {
        background-color: rgba(40, 167, 69, 0.12);
    }

    .bg-danger-light {
        background-color: rgba(220, 53, 69, 0.12);
    }

    .bg-info-light {
        background-color: rgba(23, 162, 184, 0.12);
    }

    .badge {
        font-size: 0.75em;
        padding: 0.3em 0.5em;
    }
</style>
