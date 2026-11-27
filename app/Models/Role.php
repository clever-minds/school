<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role as BaseRole;
use App\Traits\LogsActivity;

class Role extends BaseRole {
    use HasFactory,LogsActivity;

    protected static function booted() {
        static::addGlobalScope('school', static function (Builder $builder) {
            if (Auth::check()) {
                if (empty(Auth::user()->school_id) || Auth::user()->hasRole('Super Admin')) {
                    // Super Admin - all roles dikhao, koi filter nahi
                } else {
                    // School Admin / staff - sirf apne school ki roles
                    $builder->where('school_id', Auth::user()->school_id);
                }
            }
        });
    }

    public function session_years_trackings()
    {
        return $this->hasMany(SessionYearsTracking::class, 'modal_id', 'id')->where('modal_type', 'App\Models\Role');
    }
}
