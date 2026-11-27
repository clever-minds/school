<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class DutyInchargeRoleSeeder extends Seeder
{
    /**
     * Morning Routine Checklist permissions that Duty Incharge needs.
     */
    private array $permissions = [
        'morning-routine-checklist-list',
        'morning-routine-checklist-create',
        'morning-routine-checklist-edit',
        'morning-routine-checklist-delete',
    ];

    /**
     * Run the database seeds.
     * Creates "Duty Incharge" role with morning-routine-checklist permissions
     * in EVERY tenant (school) database, and seeds one user per school.
     */
    public function run(): void
    {
        $this->command->info('');
        $this->command->info('╔══════════════════════════════════════════════════════╗');
        $this->command->info('║   Duty Incharge Role & User Seeder (Multi-Tenant)   ║');
        $this->command->info('╚══════════════════════════════════════════════════════╝');
        $this->command->info('');

        // ─────────────────────────────────────────────────────────────
        // STEP 1 : Main database (mysql) – role + permissions
        // ─────────────────────────────────────────────────────────────
        DB::setDefaultConnection('mysql');
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $this->command->info('📦 [Main DB] Creating permissions & role...');

        foreach ($this->permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $mainRole = Role::firstOrCreate(['name' => 'Duty Incharge', 'guard_name' => 'web']);

        $mainPermIds = DB::connection('mysql')
            ->table('permissions')
            ->whereIn('name', $this->permissions)
            ->pluck('id', 'name')
            ->toArray();

        $rows = [];
        foreach ($mainPermIds as $permId) {
            $rows[] = ['permission_id' => $permId, 'role_id' => $mainRole->id];
        }
        if (!empty($rows)) {
            DB::connection('mysql')->table('role_has_permissions')->insertOrIgnore($rows);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        $this->command->info("✅ [Main DB] 'Duty Incharge' role created & permissions assigned.");

        // ─────────────────────────────────────────────────────────────
        // STEP 2 : Loop through every tenant school
        // ─────────────────────────────────────────────────────────────
        $schools = DB::connection('mysql')->table('schools')->get();

        if ($schools->isEmpty()) {
            $this->command->warn('⚠️  No schools found in main database. Skipping tenant seeding.');
            return;
        }

        // Fixed email for the Duty Incharge user across all tenants
        $dutyEmail = 'duty.incharge@lcis.in';

        foreach ($schools as $school) {
            $schoolName = $school->name ?? "School #{$school->id}";
            $tenantDb   = $school->database_name ?? $school->database ?? $school->db_name ?? null;

            if (empty($tenantDb)) {
                $this->command->warn("⚠️  Skipping {$schoolName}: no database_name found.");
                continue;
            }

            $this->command->info('');
            $this->command->info("🏫 Processing: {$schoolName} [{$tenantDb}]");

            try {
                // Check if the tenant database actually exists in MySQL
                $dbExists = DB::connection('mysql')
                    ->select("SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?", [$tenantDb]);

                if (empty($dbExists)) {
                    $this->command->warn("   ⚠️  Database '{$tenantDb}' does not exist. Skipping.");
                    continue;
                }

                // Switch to tenant DB
                config(['database.connections.school.database' => $tenantDb]);
                DB::purge('school');
                DB::reconnect('school');
                DB::setDefaultConnection('school');
                app()[PermissionRegistrar::class]->forgetCachedPermissions();

                // 2a. Create permissions in tenant DB
                foreach ($this->permissions as $perm) {
                    Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
                }

                // 2b. Create / get "Duty Incharge" role in tenant DB
                $role = Role::firstOrCreate(['name' => 'Duty Incharge', 'guard_name' => 'web']);

                // 2c. Fetch real tenant permission IDs (avoid FK mismatches)
                $tenantPermIds = DB::connection('school')
                    ->table('permissions')
                    ->whereIn('name', $this->permissions)
                    ->pluck('id', 'name')
                    ->toArray();

                $rows = [];
                foreach ($tenantPermIds as $permId) {
                    $rows[] = ['permission_id' => $permId, 'role_id' => $role->id];
                }
                if (!empty($rows)) {
                    DB::connection('school')->table('role_has_permissions')->insertOrIgnore($rows);
                }

                app()[PermissionRegistrar::class]->forgetCachedPermissions();
                $this->command->info("   ✅ 'Duty Incharge' role ready with " . count($tenantPermIds) . " permissions.");

                // 2d. Get the correct school_id from the tenant's OWN schools table
                //     (tenant DB foreign key references its own schools table, not main DB)
                $tenantSchoolId = DB::connection('school')->table('schools')->value('id');

                if (!$tenantSchoolId) {
                    $this->command->warn("   ⚠️  Could not find school record in tenant DB. Skipping user creation.");
                    continue;
                }

                // 2e. Create Duty Incharge user (idempotent — single email across all tenants)
                $existingUser = User::where('email', $dutyEmail)->first();

                if ($existingUser) {
                    $this->command->info("   ℹ️  User already exists: {$dutyEmail}");
                    if (!$existingUser->hasRole('Duty Incharge')) {
                        $existingUser->assignRole($role);
                        $this->command->info("      ↳ Role assigned.");
                    }
                } else {
                    $user = User::create([
                        'first_name'        => 'Duty',
                        'last_name'         => 'Incharge',
                        'email'             => $dutyEmail,
                        'password'          => Hash::make('duty@123'),
                        'mobile'            => '9000000000',
                        'gender'            => 'male',
                        'current_address'   => 'School Campus',
                        'permanent_address' => 'School Campus',
                        'school_id'         => $tenantSchoolId,
                        'status'            => 1,
                    ]);

                    app()[PermissionRegistrar::class]->forgetCachedPermissions();
                    $user->assignRole($role);

                    $this->command->info("   ✅ User created:");
                    $this->command->line("      📧 Email    : {$dutyEmail}");
                    $this->command->line("      🔑 Password : duty@123");
                    $this->command->line("      👤 Role     : Duty Incharge");
                    $this->command->line("      🏫 School ID: {$tenantSchoolId}");
                }

                app()[PermissionRegistrar::class]->forgetCachedPermissions();

            } catch (Throwable $e) {
                $this->command->error("   ❌ Failed for {$schoolName}: " . $e->getMessage());
            }
        }

        // Reset to main DB
        DB::setDefaultConnection('mysql');
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $this->command->info('');
        $this->command->info('╔══════════════════════════════════════════════════════╗');
        $this->command->info('║          🎉 Seeding completed successfully!          ║');
        $this->command->info('╚══════════════════════════════════════════════════════╝');
        $this->command->info('');
        $this->command->info('Permissions assigned to Duty Incharge:');
        foreach ($this->permissions as $p) {
            $this->command->line("  • {$p}");
        }
        $this->command->info('');
        $this->command->warn('⚠️  Note: "morning-routine-checklist-review" is NOT given to Duty Incharge');
        $this->command->warn('   (review is for Principal/School Admin only)');
        $this->command->info('');
    }
}
