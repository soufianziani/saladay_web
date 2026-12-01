<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personal_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('client_request_id', 64)->nullable()->unique();
            $table->string('customer_name', 150);
            $table->date('invoice_date');
            $table->string('invoice_time', 8)->default('12:00');
            $table->decimal('total', 10, 2);
            $table->unsignedInteger('print_count')->default(0);
            $table->timestamp('last_printed_at')->nullable();
            $table->timestamps();

            $table->index('invoice_date');
        });

        Schema::create('personal_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personal_invoice_id')->constrained('personal_invoices')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('product_name', 180);
            $table->decimal('unit_price', 10, 2);
            $table->unsignedInteger('quantity');
            $table->decimal('line_total', 10, 2);
            $table->boolean('is_manual')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_invoice_items');
        Schema::dropIfExists('personal_invoices');
    }
};
