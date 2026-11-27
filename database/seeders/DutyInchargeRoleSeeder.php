<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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

    private string $roleName  = 'Duty Incharge';
    private string $dutyEmail = 'duty.incharge@lcis.in';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('');
        $this->command->info('╔══════════════════════════════════════════════════════╗');
        $this->command->info('║   Duty Incharge Role & User Seeder (Multi-Tenant)   ║');
        $this->command->info('╚══════════════════════════════════════════════════════╝');
        $this->command->info('');

        // ─────────────────────────────────────────────────────────────
        // STEP 1 : Main database (mysql)
        // ─────────────────────────────────────────────────────────────
        DB::setDefaultConnection('mysql');
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $this->command->info('📦 [Main DB] Creating permissions & role...');
        $this->seedOnConnection('mysql');
        $this->command->info("✅ [Main DB] Done.");

        // ─────────────────────────────────────────────────────────────
        // STEP 2 : All tenant databases
        // ─────────────────────────────────────────────────────────────
        $schools = DB::connection('mysql')->table('schools')->get();

        if ($schools->isEmpty()) {
            $this->command->warn('⚠️  No schools found. Skipping tenant seeding.');
            return;
        }

        foreach ($schools as $school) {
            $schoolName = $school->name ?? "School #{$school->id}";
            $tenantDb   = $school->database_name ?? $school->database ?? $school->db_name ?? null;

            if (empty($tenantDb)) {
                $this->command->warn("⚠️  Skipping {$schoolName}: no database_name.");
                continue;
            }

            $this->command->info('');
            $this->command->info("🏫 Processing: {$schoolName} [{$tenantDb}]");

            try {
                // Check DB exists
                $exists = DB::connection('mysql')
                    ->select("SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?", [$tenantDb]);

                if (empty($exists)) {
                    $this->command->warn("   ⚠️  DB '{$tenantDb}' does not exist. Skipping.");
                    continue;
                }

                // Switch to tenant
                config(['database.connections.school.database' => $tenantDb]);
                DB::purge('school');
                DB::reconnect('school');
                DB::setDefaultConnection('school');
                app()[PermissionRegistrar::class]->forgetCachedPermissions();

                $this->seedOnConnection('school');

            } catch (Throwable $e) {
                $this->command->error("   ❌ Failed for {$schoolName}: " . $e->getMessage());
            }
        }

        // Reset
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
        $this->command->warn('⚠️  "morning-routine-checklist-review" is NOT given (Principal/Admin only)');
        $this->command->info('');
    }

    /**
     * Seed role, permissions, user and role-assignment on a given DB connection.
     */
    private function seedOnConnection(string $conn): void
    {
        // ── 1. Permissions ───────────────────────────────────────────
        foreach ($this->permissions as $perm) {
            $exists = DB::connection($conn)->table('permissions')
                ->where('name', $perm)->where('guard_name', 'web')->exists();
            if (!$exists) {
                DB::connection($conn)->table('permissions')->insert([
                    'name'       => $perm,
                    'guard_name' => 'web',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // ── 2. Role ──────────────────────────────────────────────────
        // Note: school_id is added AFTER user section where tenantSchoolId is fetched.
        // For main DB (mysql), school_id stays NULL (super-admin context).
        $roleExists = DB::connection($conn)->table('roles')
            ->where('name', $this->roleName)->where('guard_name', 'web')->exists();

        if (!$roleExists) {
            // school_id will be updated below after tenantSchoolId is fetched
            DB::connection($conn)->table('roles')->insert([
                'name'       => $this->roleName,
                'guard_name' => 'web',
                'school_id'  => null, // will be updated in step 4b for tenant DBs
                'custom_role'=> 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->command->info("   ✅ Role '{$this->roleName}' created.");
        } else {
            $this->command->info("   ℹ️  Role '{$this->roleName}' already exists.");
        }

        $roleId = DB::connection($conn)->table('roles')
            ->where('name', $this->roleName)->where('guard_name', 'web')->value('id');

        // ── 3. Assign permissions to role ────────────────────────────
        $permIds = DB::connection($conn)->table('permissions')
            ->whereIn('name', $this->permissions)
            ->where('guard_name', 'web')
            ->pluck('id');

        foreach ($permIds as $permId) {
            DB::connection($conn)->table('role_has_permissions')->insertOrIgnore([
                'permission_id' => $permId,
                'role_id'       => $roleId,
            ]);
        }
        $this->command->info("   ✅ " . $permIds->count() . " permissions assigned to role.");

        // ── 4. User (skip on main DB — no school context) ────────────
        if ($conn === 'mysql') {
            return;
        }

        // Get school_id from tenant's own schools table
        $tenantSchoolId = DB::connection($conn)->table('schools')->value('id');

        if (!$tenantSchoolId) {
            $this->command->warn("   ⚠️  No school record in tenant DB. Skipping user creation.");
            return;
        }

        // ── 4b. Ensure role has school_id set (fix older records) ────
        DB::connection($conn)->table('roles')
            ->where('name', $this->roleName)
            ->where('guard_name', 'web')
            ->whereNull('school_id')
            ->update(['school_id' => $tenantSchoolId]);
        $this->command->info("   ✅ school_id set on role.");

        // ── 4a. Cleanup old demo users (duty.incharge@school*.demo) ──
        $oldUsers = DB::connection($conn)->table('users')
            ->where('email', 'LIKE', 'duty.incharge@school%.demo')
            ->get(['id', 'email']);

        foreach ($oldUsers as $oldUser) {
            // Remove role assignments first
            DB::connection($conn)->table('model_has_roles')
                ->where('model_type', 'App\\Models\\User')
                ->where('model_id', $oldUser->id)
                ->delete();
            // Delete user
            DB::connection($conn)->table('users')->where('id', $oldUser->id)->delete();
            $this->command->line("   🗑️  Removed old demo user: {$oldUser->email}");
        }

        // Check if user already exists
        $userId = DB::connection($conn)->table('users')
            ->where('email', $this->dutyEmail)->value('id');

        if (!$userId) {
            $userId = DB::connection($conn)->table('users')->insertGetId([
                'first_name'          => 'Duty',
                'last_name'           => 'Incharge',
                'email'               => $this->dutyEmail,
                'password'            => Hash::make('duty@123'),
                'mobile'              => '9000000000',
                'gender'              => 'male',
                'current_address'     => 'School Campus',
                'permanent_address'   => 'School Campus',
                'school_id'           => $tenantSchoolId,
                'status'              => 1,
                'two_factor_enabled'  => 0,  // 2FA disabled - direct login
                'created_at'          => now(),
                'updated_at'          => now(),
            ]);

            $this->command->info("   ✅ User created:");
            $this->command->line("      📧 Email    : {$this->dutyEmail}");
            $this->command->line("      🔑 Password : duty@123");
            $this->command->line("      🏫 School ID: {$tenantSchoolId}");
        } else {
            $this->command->info("   ℹ️  User '{$this->dutyEmail}' already exists (ID: {$userId}).");

            // ── Fix: disable 2FA for existing user so login works directly
            DB::connection($conn)->table('users')
                ->where('id', $userId)
                ->update([
                    'two_factor_enabled'    => 0,
                    'two_factor_secret'     => null,
                    'two_factor_expires_at' => null,
                    'updated_at'            => now(),
                ]);
            $this->command->line("      ✅ 2FA disabled for existing user.");
        }

        // ── 5. Assign role to user (model_has_roles) ─────────────────
        $alreadyAssigned = DB::connection($conn)->table('model_has_roles')
            ->where('role_id', $roleId)
            ->where('model_id', $userId)
            ->where('model_type', 'App\\Models\\User')
            ->exists();

        if (!$alreadyAssigned) {
            DB::connection($conn)->table('model_has_roles')->insert([
                'role_id'    => $roleId,
                'model_type' => 'App\\Models\\User',
                'model_id'   => $userId,
            ]);
            $this->command->info("   ✅ Role '{$this->roleName}' assigned to user.");
        } else {
            $this->command->info("   ℹ️  Role already assigned to user.");
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
