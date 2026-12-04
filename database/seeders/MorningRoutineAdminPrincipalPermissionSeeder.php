<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class MorningRoutineAdminPrincipalPermissionSeeder extends Seeder
{
    /**
     * Assign all Morning Routine Checklist CRUD & review permissions
     * to School Admin and Principal across main and all tenant databases.
     */
    public function run(): void
    {
        $this->call(MorningRoutineChecklistPermissionSeeder::class);
    }
}
