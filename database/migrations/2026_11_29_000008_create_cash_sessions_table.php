<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 20)->default('open'); // open | closed
            $table->decimal('opening_float', 10, 2)->default(1000.00);
            $table->decimal('closing_cash_counted', 10, 2)->nullable();
            $table->decimal('closing_cash_expected', 10, 2)->nullable();
            $table->decimal('closing_variance', 10, 2)->nullable();
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'cash_session_id')) {
                $table->foreignId('cash_session_id')->nullable()->after('user_id')->constrained('cash_sessions')->nullOnDelete();
            }
            if (! Schema::hasColumn('orders', 'prep_status')) {
                $table->string('prep_status', 24)->default('pending_prep')->after('status');
            }
            if (! Schema::hasColumn('orders', 'customer_print_status')) {
                $table->string('customer_print_status', 24)->default('pending')->after('prep_status');
            }
            if (! Schema::hasColumn('orders', 'kitchen_print_status')) {
                $table->string('kitchen_print_status', 24)->default('pending')->after('customer_print_status');
            }
            if (! Schema::hasColumn('orders', 'customer_print_count')) {
                $table->unsignedInteger('customer_print_count')->default(0)->after('kitchen_print_status');
            }
            if (! Schema::hasColumn('orders', 'kitchen_print_count')) {
                $table->unsignedInteger('kitchen_print_count')->default(0)->after('customer_print_count');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'cash_session_id')) {
                $table->dropConstrainedForeignId('cash_session_id');
            }
            $cols = array_filter([
                'prep_status',
                'customer_print_status',
                'kitchen_print_status',
                'customer_print_count',
                'kitchen_print_count',
            ], fn ($c) => Schema::hasColumn('orders', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
        Schema::dropIfExists('cash_sessions');
    }
};
