<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('complimentary_meals', function (Blueprint $table) {
            if (! Schema::hasColumn('complimentary_meals', 'shift_key')) {
                $table->string('shift_key', 64)->nullable()->after('cash_session_id');
            }
            if (! Schema::hasColumn('complimentary_meals', 'sequence_number')) {
                $table->unsignedInteger('sequence_number')->nullable()->after('shift_key');
            }
            if (! Schema::hasColumn('complimentary_meals', 'ticket_number')) {
                $table->string('ticket_number', 24)->nullable()->after('sequence_number');
            }

            $table->unique(['shift_key', 'meal_type', 'sequence_number'], 'cm_shift_type_seq_unique');
            $table->index('ticket_number');
        });
    }

    public function down(): void
    {
        Schema::table('complimentary_meals', function (Blueprint $table) {
            $table->dropUnique('cm_shift_type_seq_unique');
            $table->dropIndex(['ticket_number']);
            $table->dropColumn(['shift_key', 'sequence_number', 'ticket_number']);
        });
    }
};
