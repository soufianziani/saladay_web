<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('orders', 'local_display_time')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('local_display_time', 19)->nullable();
            });
        }
        if (! Schema::hasColumn('orders', 'daily_number')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->unsignedInteger('daily_number')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'daily_number')) {
                $table->dropColumn('daily_number');
            }
            if (Schema::hasColumn('orders', 'local_display_time')) {
                $table->dropColumn('local_display_time');
            }
        });
    }
};
