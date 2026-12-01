<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            $table->string('client_request_id', 64)->nullable()->unique()->after('status');
            $table->timestamp('cancelled_at')->nullable()->after('updated_at');
            $table->foreignId('cancelled_by_user_id')->nullable()->after('cancelled_at')->constrained('users')->nullOnDelete();
            $table->string('cancellation_reason', 255)->nullable()->after('cancelled_by_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['cancelled_by_user_id']);
            $table->dropUnique(['client_request_id']);
            $table->dropColumn([
                'user_id',
                'client_request_id',
                'cancelled_at',
                'cancelled_by_user_id',
                'cancellation_reason',
            ]);
        });
    }
};
