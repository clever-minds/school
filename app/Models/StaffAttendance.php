<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\DateFormatTrait;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class StaffAttendance extends Model
{
    use HasFactory, DateFormatTrait;

    protected $fillable = [
        'user_id',
        'school_id',
        'date',
        'check_in',
        'check_out',
        'check_in_location',
        'check_out_location',
        'latitude',
        'longitude',
        'check_out_latitude',
        'check_out_longitude',
        'check_in_ip',
        'check_out_ip',
        'status',
        'type',
        'scanned_by'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function scopeOwner($query)
    {
        if (Auth::user() && Auth::user()->school_id) {
            return $query->where('school_id', Auth::user()->school_id);
        }
        return $query;
    }

    /**
     * Get the active StaffTimeSlot for a given user id (memoized per-request)
     *
     * @param int|null $userId
     * @return \App\Models\StaffTimeSlot|null
     */
    public static function getUserTimeSlot($userId)
    {
        if (empty($userId)) {
            return null;
        }

        static $userSlots = [];
        if (!array_key_exists($userId, $userSlots)) {
            $staff = Staff::where('user_id', $userId)
                ->with(['staff_time_slot' => function ($q) {
                    $q->where('status', 1);
                }])
                ->first();

            $userSlots[$userId] = $staff && $staff->staff_time_slot ? $staff->staff_time_slot : null;
        }

        return $userSlots[$userId];
    }

    /**
     * Determine if a check-in is Late (2) or On-time / Present (1) based on slot grace period.
     *
     * @param string $checkInTime
     * @param \App\Models\StaffTimeSlot|null $timeSlot
     * @return int 1 (Present) or 2 (Late)
     */
    public static function calculateCheckInStatus($checkInTime, $timeSlot = null)
    {
        if (!$timeSlot || empty($timeSlot->start_time)) {
            return 1; // Default to Present
        }

        $checkIn = Carbon::parse($checkInTime);
        $slotStart = Carbon::parse($checkIn->toDateString() . ' ' . $timeSlot->start_time);
        $graceMinutes = (int)($timeSlot->grace_time_minutes ?? 10);
        $allowedCheckIn = $slotStart->copy()->addMinutes($graceMinutes);

        if ($checkIn->gt($allowedCheckIn)) {
            return 2; // Late
        }

        return 1; // Present
    }

    /**
     * Calculate attendance status based on check_in, check_out, and assigned staff time slot.
     *
     * Rules:
     * - With Slot:
     *   * Dispersal time: On Friday uses `friday_end_time` (default 13:00 / 1:00 PM), else `end_time`.
     *   * Full Day: worked minutes >= (required - 15 mins) OR punch-out >= scheduled dispersal time.
     *     - If check-in was late (after start_time + grace_time) -> 2 (Late)
     *     - Else -> 1 (Present)
     *   * Half Day: worked minutes >= round(required / 2) -> 3 (Half Day)
     *   * Less than half day -> 4 (Absent)
     * - Without Slot (Legacy Default):
     *   * >= 7 hours (>= 420 mins) -> 1 (Present)
     *   * >= 2 hours (< 420 mins) -> 3 (Half Day)
     *   * < 2 hours -> 4 (Absent)
     * - Missing punch-out -> 3 (Half Day)
     *
     * @param string|null $checkIn
     * @param string|null $checkOut
     * @param int|null $userId
     * @return int Status code (1: Present, 2: Late, 3: Half Day, 4: Absent)
     */
    public static function calculateStatusOnCheckOut($checkIn, $checkOut, $userId = null)
    {
        if (empty($checkIn) || empty($checkOut)) {
            return 3; // Missing punch-out is counted as Half Day
        }

        $start = Carbon::parse($checkIn);
        $end = Carbon::parse($checkOut);
        $minutes = $start->diffInMinutes($end);

        $slot = self::getUserTimeSlot($userId);

        if (!$slot) {
            // Default legacy rule
            if ($minutes >= 420) {
                return 1; // 7 or more hours -> Full Day (Present)
            } elseif ($minutes >= 120) {
                return 3; // 2 to less than 7 hours -> Half Day
            } else {
                return 4; // Less than 2 hours -> Absent
            }
        }

        // Slot-based rule
        $isFriday = $start->isFriday();
        $expectedEndTimeStr = ($isFriday && !empty($slot->friday_end_time))
            ? $slot->friday_end_time
            : $slot->end_time;

        $slotStartTime = Carbon::parse($start->toDateString() . ' ' . $slot->start_time);
        $slotEndTime = Carbon::parse($start->toDateString() . ' ' . $expectedEndTimeStr);

        // Required minutes between slot start and slot end
        $requiredMinutes = $slotStartTime->diffInMinutes($slotEndTime);
        if ($requiredMinutes <= 0) {
            $requiredMinutes = ($slot->total_hours ?? 7) * 60;
        }

        // Check if punch-out is at or after expected dispersal, or duration meets requirement (-15 min grace)
        $isFullDay = ($minutes >= ($requiredMinutes - 15)) || ($end->gte($slotEndTime));

        if ($isFullDay) {
            // Check if check-in was late
            $isLate = (self::calculateCheckInStatus($checkIn, $slot) === 2);
            return $isLate ? 2 : 1;
        }

        // Half Day threshold: at least 50% of required minutes or >= 120 minutes
        $halfDayMinutes = min(120, round($requiredMinutes / 2));
        if ($minutes >= $halfDayMinutes) {
            return 3; // Half Day
        }

        return 4; // Absent
    }
}
