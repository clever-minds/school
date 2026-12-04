<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class MorningRoutineChecklistPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [
            'morning-routine-checklist-list',
            'morning-routine-checklist-create',
            'morning-routine-checklist-edit',
            'morning-routine-checklist-delete',
            'morning-routine-checklist-review',
        ];

        $this->command->info("🚀 Starting to sync morning routine checklist permissions...");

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

        // Assign to Super Admin, School Admin, and Principal in main database
        $this->assignPermissionsToRoles('mysql', $mainPermMap, ['Super Admin', 'School Admin', 'Principal']);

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

                // 2c. Ensure Principal role exists in tenant DB if missing
                $tenantSchoolId = DB::connection('school')->table('schools')->value('id') ?? $school->id;
                $principalExists = DB::connection('school')->table('roles')
                    ->where('name', 'Principal')
                    ->where('guard_name', 'web')
                    ->exists();
                if (!$principalExists) {
                    DB::connection('school')->table('roles')->insert([
                        'name'        => 'Principal',
                        'guard_name'  => 'web',
                        'school_id'   => $tenantSchoolId,
                        'custom_role' => 1,
                        'editable'    => 1,
                        'created_at'  => now(),
                        'updated_at'  => now(),
                    ]);
                    $this->command->info("   ✅ 'Principal' role created in {$schoolName}");
                }

                // 2d. Assign all CRUD + review permissions to School Admin & Principal
                $this->assignPermissionsToRoles('school', $tenantPermMap, ['School Admin', 'Principal'], $schoolName);

                app()[PermissionRegistrar::class]->forgetCachedPermissions();
            } catch (Throwable $e) {
                $this->command->error("   ❌ Failed for {$schoolName}: " . $e->getMessage());
            }
        }

        DB::setDefaultConnection('mysql');
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        $this->command->info("\n🎉 Morning routine checklist permissions synced successfully across all databases!");
    }

    /**
     * Assign the given permission IDs to all matching roles on the specified connection.
     */
    private function assignPermissionsToRoles(string $connection, array $permMap, array $roleNames, ?string $label = null): void
    {
        if (empty($permMap)) {
            return;
        }

        $roles = DB::connection($connection)->table('roles')
            ->whereIn('name', $roleNames)
            ->where('guard_name', 'web')
            ->get(['id', 'name']);

        foreach ($roles as $role) {
            $existingPermIds = DB::connection($connection)->table('role_has_permissions')
                ->where('role_id', $role->id)
                ->whereIn('permission_id', array_values($permMap))
                ->pluck('permission_id')
                ->toArray();

            $missingPermIds = array_diff(array_values($permMap), $existingPermIds);
            $context = $label ? " in {$label}" : " in main DB";

            if (empty($missingPermIds)) {
                $this->command->info("   ℹ️  '{$role->name}' (ID: {$role->id}) already has all permissions{$context} — skipped.");
                continue;
            }

            $rows = [];
            foreach ($missingPermIds as $permId) {
                $rows[] = ['permission_id' => $permId, 'role_id' => $role->id];
            }
            DB::connection($connection)->table('role_has_permissions')->insertOrIgnore($rows);
            $this->command->info("   ✅ Added " . count($missingPermIds) . " missing permission(s) to '{$role->name}' (ID: {$role->id}){$context}");
        }
    }
}
