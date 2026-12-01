<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('complimentary_meals', function (Blueprint $table) {
            if (! Schema::hasColumn('complimentary_meals', 'kitchen_print_status')) {
                $table->string('kitchen_print_status', 24)->default('pending')->after('kitchen_print_count');
            }
        });
    }

    public function down(): void
    {
        Schema::table('complimentary_meals', function (Blueprint $table) {
            if (Schema::hasColumn('complimentary_meals', 'kitchen_print_status')) {
                $table->dropColumn('kitchen_print_status');
            }
        });
    }
};
