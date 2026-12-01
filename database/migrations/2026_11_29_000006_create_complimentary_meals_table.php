<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complimentary_meals', function (Blueprint $table) {
            $table->id();
            $table->string('meal_type', 20); // personnel | family
            $table->string('beneficiary_name', 150);
            $table->date('meal_date');
            $table->string('meal_time', 8);
            $table->string('notes', 500)->nullable();
            $table->decimal('indicative_total', 10, 2);
            $table->decimal('collected_amount', 10, 2)->default(0);
            $table->foreignId('approved_by_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('approved_at');
            $table->foreignId('cashier_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('cash_session_id')->nullable()->index();
            $table->string('client_request_id', 64)->nullable()->unique();
            $table->string('status', 20)->default('approved'); // approved | cancelled
            $table->foreignId('cancelled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason', 255)->nullable();
            $table->unsignedInteger('receipt_print_count')->default(0);
            $table->timestamp('last_receipt_printed_at')->nullable();
            $table->unsignedInteger('kitchen_print_count')->default(0);
            $table->timestamp('last_kitchen_printed_at')->nullable();
            $table->timestamps();

            $table->index(['meal_date', 'meal_type']);
            $table->index('status');
        });

        Schema::create('complimentary_meal_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complimentary_meal_id')->constrained('complimentary_meals')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->string('product_name', 180);
            $table->string('variant_notes', 255)->nullable();
            $table->decimal('unit_price_snapshot', 10, 2);
            $table->unsignedInteger('quantity');
            $table->decimal('indicative_line_total', 10, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complimentary_meal_items');
        Schema::dropIfExists('complimentary_meals');
    }
};
