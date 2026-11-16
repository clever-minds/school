<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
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
            DB::table('permissions')->insertOrIgnore([
                'name' => $name,
                'guard_name' => 'web',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $tenantPermMap = DB::table('permissions')
            ->whereIn('name', $permissions)
            ->pluck('id')
            ->toArray();

        $adminRoleId = DB::table('roles')->where('name', 'School Admin')->value('id');
        if ($adminRoleId && !empty($tenantPermMap)) {
            $rows = [];
            foreach ($tenantPermMap as $permId) {
                $rows[] = ['permission_id' => $permId, 'role_id' => $adminRoleId];
            }
            DB::table('role_has_permissions')->insertOrIgnore($rows);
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

        $tenantPermMap = DB::table('permissions')
            ->whereIn('name', $permissions)
            ->pluck('id')
            ->toArray();

        $adminRoleId = DB::table('roles')->where('name', 'School Admin')->value('id');
        if ($adminRoleId && !empty($tenantPermMap)) {
            DB::table('role_has_permissions')
                ->where('role_id', $adminRoleId)
                ->whereIn('permission_id', $tenantPermMap)
                ->delete();
        }

        DB::table('permissions')->whereIn('name', $permissions)->delete();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
