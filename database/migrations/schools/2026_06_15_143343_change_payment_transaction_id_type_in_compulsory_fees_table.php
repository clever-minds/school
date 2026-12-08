<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $connection = Schema::getConnection();
        $foreignKeys = $connection->select(
            "SELECT CONSTRAINT_NAME
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = ?
               AND TABLE_NAME = 'compulsory_fees'
               AND COLUMN_NAME = 'payment_transaction_id'
               AND REFERENCED_TABLE_NAME IS NOT NULL",
            [$connection->getDatabaseName()]
        );

        if (!empty($foreignKeys)) {
            Schema::table('compulsory_fees', function (Blueprint $table) use ($foreignKeys) {
                foreach ($foreignKeys as $foreignKey) {
                    $table->dropForeign($foreignKey->CONSTRAINT_NAME);
                }
            });
        }

        Schema::table('compulsory_fees', function (Blueprint $table) {
            $table->string('payment_transaction_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('compulsory_fees', function (Blueprint $table) {
            $table->unsignedBigInteger('payment_transaction_id')->nullable()->change();
        });
    }
};
