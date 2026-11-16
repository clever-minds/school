<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use App\Traits\DateFormatTrait;
use App\Traits\LogsActivity;

class StaffTimeSlot extends Model
{
    use HasFactory, SoftDeletes, DateFormatTrait, LogsActivity;

    protected $table = 'staff_time_slots';

    protected $fillable = [
        'name',
        'start_time',
        'end_time',
        'grace_time_minutes',
        'total_hours',
        'friday_end_time',
        'status',
        'school_id'
    ];

    public function scopeOwner($query)
    {
        if (Auth::user() && Auth::user()->school_id) {
            return $query->where('school_id', Auth::user()->school_id);
        }
        return $query;
    }

    public function staffs()
    {
        return $this->hasMany(Staff::class, 'staff_time_slot_id');
    }
}
