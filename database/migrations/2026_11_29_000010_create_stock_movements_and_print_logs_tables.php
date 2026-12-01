<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ingredient_id')->constrained('ingredients')->cascadeOnDelete();
            $table->string('reference_type', 40); // Order | ComplimentaryMeal | ManualInit | ManualAdjust
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('movement_type', 24); // initial | deduction | reversal | adjustment
            $table->decimal('quantity_delta', 12, 3);
            $table->decimal('balance_after', 12, 3);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('idempotency_key', 120)->nullable()->unique();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index(['reference_type', 'reference_id']);
            $table->index(['ingredient_id', 'created_at']);
        });

        Schema::create('print_logs', function (Blueprint $table) {
            $table->id();
            $table->string('printable_type', 40); // Order | ComplimentaryMeal
            $table->unsignedBigInteger('printable_id');
            $table->string('ticket_type', 20); // customer | kitchen
            $table->boolean('is_duplicate')->default(false);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('cash_session_id')->nullable()->index();
            $table->string('status', 24); // dispatched | failed | mock
            $table->string('error_message', 255)->nullable();
            $table->timestamp('printed_at');
            $table->timestamps();

            $table->index(['printable_type', 'printable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('print_logs');
        Schema::dropIfExists('stock_movements');
    }
};
