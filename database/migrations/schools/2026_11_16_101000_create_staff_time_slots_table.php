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

        if (!$schema->hasTable('staff_time_slots')) {
            $schema->create('staff_time_slots', static function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->time('start_time');
                $table->time('end_time');
                $table->integer('grace_time_minutes')->default(10);
                $table->double('total_hours', 4, 2)->default(7.00);
                $table->time('friday_end_time')->default('13:00:00');
                $table->tinyInteger('status')->default(1)->comment('1: Active, 0: Inactive');
                $table->foreignId('school_id')->constrained('schools')->onDelete('cascade');
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if ($schema->hasTable('staffs') && !$schema->hasColumn('staffs', 'staff_time_slot_id')) {
            $schema->table('staffs', static function (Blueprint $table) {
                $table->foreignId('staff_time_slot_id')
                    ->nullable()
                    ->after('salary')
                    ->references('id')
                    ->on('staff_time_slots')
                    ->onDelete('set null');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $schema = Schema::connection($this->getConnection());

        if ($schema->hasTable('staffs') && $schema->hasColumn('staffs', 'staff_time_slot_id')) {
            $schema->table('staffs', static function (Blueprint $table) {
                $table->dropForeign(['staff_time_slot_id']);
                $table->dropColumn('staff_time_slot_id');
            });
        }

        $schema->dropIfExists('staff_time_slots');
    }
};
