<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_method', 8)->default('cash');
            $table->unsignedInteger('offered_fries_quantity')->default(0);
        });

        Schema::table('cash_sessions', function (Blueprint $table) {
            $table->decimal('closing_card_total', 10, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cash_sessions', function (Blueprint $table) {
            $table->dropColumn('closing_card_total');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['payment_method', 'offered_fries_quantity']);
        });
    }
};
