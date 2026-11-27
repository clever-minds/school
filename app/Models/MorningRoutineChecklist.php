<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use App\Traits\DateFormatTrait;

class MorningRoutineChecklist extends Model
{
    use HasFactory, SoftDeletes, DateFormatTrait;

    protected $table = 'morning_routine_checklists';

    protected $fillable = [
        'school_id',
        'date',
        'day',
        'duty_in_charge_id',
        'shift_start_time',
        'security_sweep_items',
        'housekeeping_items',
        'hazards_perimeter_notes',
        'gate_parking_notes',
        'teacher_absence_planning',
        'teacher_attendance_items',
        'assembly_grooming_items',
        'late_staff_missing_punch',
        'uniform_grooming_defaulters',
        'corrective_action_notes',
        'duty_in_charge_sign',
        'duty_in_charge_emp_id',
        'duty_in_charge_signed_at',
        'status',
        'reviewed_by',
        'principal_remarks',
        'reviewed_at'
    ];

    protected $casts = [
        'security_sweep_items'     => 'array',
        'housekeeping_items'       => 'array',
        'teacher_attendance_items' => 'array',
        'assembly_grooming_items'  => 'array',
        'duty_in_charge_signed_at' => 'datetime',
        'reviewed_at'              => 'datetime',
    ];

    public function scopeOwner($query)
    {
        if (Auth::user() && Auth::user()->school_id) {
            return $query->where('school_id', Auth::user()->school_id);
        }
        return $query;
    }

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function duty_in_charge()
    {
        return $this->belongsTo(User::class, 'duty_in_charge_id')->withTrashed();
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by')->withTrashed();
    }

    /**
     * Standard inspection items as per Morning Routine Protocol
     */
    public static function getDefaultSecuritySweepItems(): array
    {
        return [
            [
                'id' => '1.1',
                'task' => 'Guard Reporting & Turnout (7:00 AM)',
                'parameters' => 'Check reporting time, clean uniform and log book entry.',
                'options' => ['On Time', 'Late'],
                'status' => 'On Time',
                'log_time' => '07:00',
                'remarks' => ''
            ],
            [
                'id' => '1.2',
                'task' => 'Full Campus Perimeter Sweep',
                'parameters' => 'Physical round of boundary walls, play areas and rear exits.',
                'options' => ['Clear', 'Issue Logged'],
                'status' => 'Clear',
                'log_time' => '07:05',
                'remarks' => ''
            ],
            [
                'id' => '1.3',
                'task' => 'Hazard & Electrical Inspection',
                'parameters' => 'Check loose wires, open junction boxes and water leaks.',
                'options' => ['Safe', 'Danger Found'],
                'status' => 'Safe',
                'log_time' => '07:10',
                'remarks' => ''
            ],
            [
                'id' => '1.4',
                'task' => 'Stray Animal Clearance',
                'parameters' => 'Ensure campus and playground are free of stray dogs/monkeys.',
                'options' => ['Zero Stray', 'Removed'],
                'status' => 'Zero Stray',
                'log_time' => '07:12',
                'remarks' => ''
            ],
            [
                'id' => '1.5',
                'task' => 'Outside Area & Unnoticed Vehicles',
                'parameters' => 'Inspect outside road and front boundary for unattended vehicles.',
                'options' => ['Clean', 'Vehicle Logged'],
                'status' => 'Clean',
                'log_time' => '07:15',
                'remarks' => ''
            ],
            [
                'id' => '1.6',
                'task' => 'Drop-Off & Front Gate Congestion Control',
                'parameters' => 'Receive students from parents/vans; prevent vehicle parking or front gate obstruction.',
                'options' => ['Smooth Flow', 'Blockage'],
                'status' => 'Smooth Flow',
                'log_time' => '07:20',
                'remarks' => ''
            ],
            [
                'id' => '1.7',
                'task' => 'Main Gate Standby & Vigilance',
                'parameters' => 'Ensure security guard remains alert and stationed at entry gate.',
                'options' => ['At Gate', 'Away'],
                'status' => 'At Gate',
                'log_time' => '07:25',
                'remarks' => ''
            ],
            [
                'id' => '1.8',
                'task' => 'Systematic Vehicle Parking',
                'parameters' => 'Guide arriving staff; maintain designated rows for cycles and motorcycles.',
                'options' => ['Orderly', 'Misaligned'],
                'status' => 'Orderly',
                'log_time' => '07:30',
                'remarks' => ''
            ],
        ];
    }

    public static function getDefaultHousekeepingItems(): array
    {
        return [
            [
                'id' => '2.1',
                'task' => 'Caretaker Reporting & Punch-In (7:00 AM)',
                'parameters' => 'Verify caretaker/housekeeping punch-in time in biometric/log.',
                'options' => ['On Time', 'Delayed'],
                'status' => 'On Time',
                'log_time' => '07:00',
                'remarks' => ''
            ],
            [
                'id' => '2.2',
                'task' => 'Classroom Arrangements',
                'parameters' => 'Desks/benches aligned; podium cleared; markers/dusters ready.',
                'options' => ['Ready', 'Needs Setup'],
                'status' => 'Ready',
                'log_time' => '07:15',
                'remarks' => ''
            ],
            [
                'id' => '2.3',
                'task' => 'Corridor & Veranda Sanitation',
                'parameters' => 'Floors swept, thoroughly mopped and completely dry across wings.',
                'options' => ['Clean & Dry', 'Wet-Dirty'],
                'status' => 'Clean & Dry',
                'log_time' => '07:25',
                'remarks' => ''
            ],
        ];
    }

    public static function getDefaultTeacherAttendanceItems(): array
    {
        return [
            [
                'id' => '3.1',
                'task' => 'Teacher Arrival & Biometric Attendance (7:10 AM)',
                'parameters' => 'Oversee staff punch-in before cutoff time; compile late list.',
                'options' => ['Completed', 'Defaulters'],
                'status' => 'Completed',
                'log_time' => '07:10',
                'remarks' => ''
            ],
            [
                'id' => '3.2',
                'task' => 'Staff Mobile Phone Submission',
                'parameters' => 'Ensure mobile devices are deposited in designated lockers/tray.',
                'options' => ['Deposited', 'Non-compliant'],
                'status' => 'Deposited',
                'log_time' => '07:12',
                'remarks' => ''
            ],
            [
                'id' => '3.3',
                'task' => 'Gate Standby Duty & Entry Uniform Check (7:15–7:35 AM)',
                'parameters' => 'Station rotation teachers at main gate; inspect uniform as students enter.',
                'options' => ['Stationed & Checked', 'Vacant'],
                'status' => 'Stationed & Checked',
                'log_time' => '07:15',
                'remarks' => ''
            ],
            [
                'id' => '3.4',
                'task' => 'Pre-Assembly Classroom Supervision',
                'parameters' => 'Ensure teachers are in classrooms receiving students before bell.',
                'options' => ['Active', 'Unattended'],
                'status' => 'Active',
                'log_time' => '07:35',
                'remarks' => ''
            ],
            [
                'id' => '3.5',
                'task' => 'Corridor & Veranda Monitoring',
                'parameters' => 'Floor teachers manage corridors; prevent running and noise.',
                'options' => ['Monitored', 'Disorganized'],
                'status' => 'Monitored',
                'log_time' => '07:40',
                'remarks' => ''
            ],
        ];
    }

    public static function getDefaultAssemblyGroomingItems(): array
    {
        return [
            [
                'id' => '4.1',
                'task' => 'Teacher Positioning in Assembly',
                'parameters' => 'Teachers stand with assigned class rows and maintain silence/order.',
                'options' => ['In Line', 'Defaulters'],
                'status' => 'In Line',
                'log_time' => '07:45',
                'remarks' => ''
            ],
            [
                'id' => '4.2',
                'task' => 'Post-Assembly Student Grooming Check',
                'parameters' => 'Detailed uniform, haircut, nails, tie and black shoes check (mandatory every Friday).',
                'options' => ['Checked', 'Defaulters Noted'],
                'status' => 'Checked',
                'log_time' => '08:00',
                'remarks' => ''
            ],
            [
                'id' => '4.3',
                'task' => 'Orderly Dispersal & Corridor Check',
                'parameters' => 'Verify students return to class in quiet lines; maintain staircase discipline.',
                'options' => ['Orderly', 'Congested'],
                'status' => 'Orderly',
                'log_time' => '08:15',
                'remarks' => ''
            ],
        ];
    }
}
