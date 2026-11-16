<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'staff-time-slot-list',
            'staff-time-slot-create',
            'staff-time-slot-edit',
            'staff-time-slot-delete',
        ];

        foreach ($permissions as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        // Assign to Super Admin
        $superAdmin = Role::where('name', 'Super Admin')->first();
        if ($superAdmin) {
            $superAdmin->givePermissionTo($permissions);
        }

        // Assign to all School Admins in main DB
        $schoolAdmins = Role::withoutGlobalScope('school')->where('name', 'School Admin')->get();
        foreach ($schoolAdmins as $adminRole) {
            $adminRole->givePermissionTo($permissions);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'staff-time-slot-list',
            'staff-time-slot-create',
            'staff-time-slot-edit',
            'staff-time-slot-delete',
        ];

        $superAdmin = Role::where('name', 'Super Admin')->first();
        if ($superAdmin) {
            $superAdmin->revokePermissionTo($permissions);
        }

        $schoolAdmins = Role::withoutGlobalScope('school')->where('name', 'School Admin')->get();
        foreach ($schoolAdmins as $adminRole) {
            $adminRole->revokePermissionTo($permissions);
        }

        Permission::whereIn('name', $permissions)->delete();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
