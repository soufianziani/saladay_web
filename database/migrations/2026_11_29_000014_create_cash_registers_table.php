<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cash_registers')) {
            Schema::create('cash_registers', function (Blueprint $table) {
                $table->id();
                $table->string('name', 50)->unique();
                $table->foreignId('user_id')->nullable()->unique()->constrained('users')->restrictOnDelete();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('cash_sessions', 'cash_register_id')) {
            Schema::table('cash_sessions', function (Blueprint $table) {
                $table->foreignId('cash_register_id')->nullable()->after('user_id')->constrained('cash_registers')->nullOnDelete();
                $table->index(['cash_register_id', 'status']);
            });
        }

        if (! Schema::hasColumn('orders', 'cash_register_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->foreignId('cash_register_id')->nullable()->after('cash_session_id')->constrained('cash_registers')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('orders', 'cash_register_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropForeign(['cash_register_id']);
                $table->dropColumn('cash_register_id');
            });
        }

        if (Schema::hasColumn('cash_sessions', 'cash_register_id')) {
            Schema::table('cash_sessions', function (Blueprint $table) {
                $table->dropIndex(['cash_register_id', 'status']);
                $table->dropForeign(['cash_register_id']);
                $table->dropColumn('cash_register_id');
            });
        }

        Schema::dropIfExists('cash_registers');
    }
};
