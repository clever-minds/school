<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class StaffTimeSlotPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Creates staff time slot permissions and assigns them to School Admin on all tenant databases.
     *
     * @return void
     */
    public function run()
    {
        $permissions = [
            'staff-time-slot-list',
            'staff-time-slot-create',
            'staff-time-slot-edit',
            'staff-time-slot-delete',
        ];

        $this->command->info("🚀 Starting to sync staff time slot permissions...");

        // 1. Sync on Main Database (mysql)
        DB::setDefaultConnection('mysql');
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach ($permissions as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }
        $this->command->info("✅ Permissions created in main database.");

        $mainPermMap = DB::connection('mysql')->table('permissions')
            ->whereIn('name', $permissions)
            ->pluck('id', 'name')
            ->toArray();

        // Assign to Super Admin in main database
        $superAdminId = DB::connection('mysql')->table('roles')->where('name', 'Super Admin')->value('id');
        if ($superAdminId && !empty($mainPermMap)) {
            $rows = [];
            foreach ($mainPermMap as $permId) {
                $rows[] = ['permission_id' => $permId, 'role_id' => $superAdminId];
            }
            DB::connection('mysql')->table('role_has_permissions')->insertOrIgnore($rows);
            $this->command->info("✅ Permissions assigned to Super Admin in main DB.");
        }

        // Assign to School Admin in main database
        $mainSchoolAdminIds = DB::connection('mysql')->table('roles')->where('name', 'School Admin')->pluck('id')->toArray();
        foreach ($mainSchoolAdminIds as $adminRoleId) {
            $rows = [];
            foreach ($mainPermMap as $permId) {
                $rows[] = ['permission_id' => $permId, 'role_id' => $adminRoleId];
            }
            DB::connection('mysql')->table('role_has_permissions')->insertOrIgnore($rows);
            $this->command->info("✅ Permissions assigned to School Admin (ID: {$adminRoleId}) in main DB.");
        }

        // 2. Sync to all Tenant Databases
        $schools = DB::connection('mysql')->table('schools')->get();

        foreach ($schools as $school) {
            $schoolName = $school->name ?? "School #{$school->id}";
            $tenantDbName = $school->database_name ?? $school->database ?? $school->db_name ?? null;

            if (empty($tenantDbName)) {
                continue;
            }

            try {
                $this->command->info("\n🏫 Processing Tenant: {$schoolName} ({$tenantDbName})");

                config(['database.connections.school.database' => $tenantDbName]);
                DB::purge('school');
                DB::reconnect('school');
                DB::setDefaultConnection('school');

                app()[PermissionRegistrar::class]->forgetCachedPermissions();

                // 2a. Create permissions in tenant database
                foreach ($permissions as $name) {
                    Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
                }

                // 2b. Fetch tenant's actual permission IDs to avoid foreign key constraints
                $tenantPermMap = DB::connection('school')->table('permissions')
                    ->whereIn('name', $permissions)
                    ->pluck('id', 'name')
                    ->toArray();

                // 2c. Assign to School Admin
                $adminRoleId = DB::connection('school')->table('roles')->where('name', 'School Admin')->value('id');
                if ($adminRoleId && !empty($tenantPermMap)) {
                    $rows = [];
                    foreach ($tenantPermMap as $permId) {
                        $rows[] = ['permission_id' => $permId, 'role_id' => $adminRoleId];
                    }
                    DB::connection('school')->table('role_has_permissions')->insertOrIgnore($rows);
                    $this->command->info("   ✅ Permissions assigned to 'School Admin' in {$schoolName}");
                }

                app()[PermissionRegistrar::class]->forgetCachedPermissions();
            } catch (Throwable $e) {
                $this->command->error("   ❌ Failed for {$schoolName}: " . $e->getMessage());
            }
        }

        DB::setDefaultConnection('mysql');
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        $this->command->info("\n🎉 Staff time slot permissions synced successfully across all databases!");
    }
}
