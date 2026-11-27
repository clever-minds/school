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
        $conn = $this->getConnection() ?: config('database.default');
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'morning-routine-checklist-list',
            'morning-routine-checklist-create',
            'morning-routine-checklist-edit',
            'morning-routine-checklist-delete',
            'morning-routine-checklist-review',
        ];

        foreach ($permissions as $name) {
            DB::connection($conn)->table('permissions')->insertOrIgnore([
                'name' => $name,
                'guard_name' => 'web',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $tenantPermMap = DB::connection($conn)->table('permissions')
            ->whereIn('name', $permissions)
            ->pluck('id')
            ->toArray();

        $adminRoleId = DB::connection($conn)->table('roles')->where('name', 'School Admin')->value('id');
        if ($adminRoleId && !empty($tenantPermMap)) {
            $rows = [];
            foreach ($tenantPermMap as $permId) {
                $rows[] = ['permission_id' => $permId, 'role_id' => $adminRoleId];
            }
            DB::connection($conn)->table('role_has_permissions')->insertOrIgnore($rows);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $conn = $this->getConnection() ?: config('database.default');
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'morning-routine-checklist-list',
            'morning-routine-checklist-create',
            'morning-routine-checklist-edit',
            'morning-routine-checklist-delete',
            'morning-routine-checklist-review',
        ];

        $tenantPermMap = DB::connection($conn)->table('permissions')
            ->whereIn('name', $permissions)
            ->pluck('id')
            ->toArray();

        $adminRoleId = DB::connection($conn)->table('roles')->where('name', 'School Admin')->value('id');
        if ($adminRoleId && !empty($tenantPermMap)) {
            DB::connection($conn)->table('role_has_permissions')
                ->where('role_id', $adminRoleId)
                ->whereIn('permission_id', $tenantPermMap)
                ->delete();
        }

        DB::connection($conn)->table('permissions')->whereIn('name', $permissions)->delete();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
