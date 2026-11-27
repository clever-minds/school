<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $schema = Schema::connection($this->getConnection());

        if (!$schema->hasTable('morning_routine_checklists')) {
            $schema->create('morning_routine_checklists', static function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
                $table->date('date');
                $table->string('day')->nullable();
                $table->foreignId('duty_in_charge_id')->constrained('users')->onDelete('cascade');
                $table->time('shift_start_time')->default('07:00:00');
                
                // Sheet 1: Security & Housekeeping checklist items (stored as structured JSON)
                $table->json('security_sweep_items')->nullable();
                $table->json('housekeeping_items')->nullable();
                $table->text('hazards_perimeter_notes')->nullable();
                $table->text('gate_parking_notes')->nullable();
                $table->text('teacher_absence_planning')->nullable();

                // Sheet 2: Teacher Attendance & Assembly Discipline items
                $table->json('teacher_attendance_items')->nullable();
                $table->json('assembly_grooming_items')->nullable();
                $table->text('late_staff_missing_punch')->nullable();
                $table->text('uniform_grooming_defaulters')->nullable();
                $table->text('corrective_action_notes')->nullable();

                // Signatures & Review Workflow
                $table->string('duty_in_charge_sign')->nullable();
                $table->string('duty_in_charge_emp_id')->nullable();
                $table->timestamp('duty_in_charge_signed_at')->nullable();
                
                $table->string('status')->default('submitted')->comment('submitted, approved, rejected');
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->onDelete('set null');
                $table->text('principal_remarks')->nullable();
                $table->timestamp('reviewed_at')->nullable();

                $table->timestamps();
                $table->softDeletes();

                $table->index(['school_id', 'date']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $schema = Schema::connection($this->getConnection());
        $schema->dropIfExists('morning_routine_checklists');
    }
};
