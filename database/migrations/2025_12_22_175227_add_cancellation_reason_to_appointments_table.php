<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            // Add cancellation reason field
            $table->text('cancellation_reason')->nullable()->after('notes');
            // Add cancelled_by field to track who cancelled
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->onDelete('set null')->after('cancellation_reason');
            // Add cancelled_at timestamp
            $table->timestamp('cancelled_at')->nullable()->after('cancelled_by');
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->enum('status', [
                'scheduled', 'confirmed', 'in_progress', 'completed', 'no_show', 'cancelled', 'failed'
            ])->default('scheduled')->change();
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->enum('payment_method', [
                'cash', 'gcash', 'bank_transfer', 'online', 'unpaid', 'refunded', 'failed'
            ])->default('unpaid')->change();
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn(['cancellation_reason', 'cancelled_by', 'cancelled_at']);
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->enum('status', [
                'scheduled', 'confirmed', 'in_progress', 'completed', 'no_show', 'cancelled'
            ])->default('scheduled')->change();
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->enum('payment_method', [
                'cash', 'gcash', 'bank_transfer', 'online', 'unpaid'
            ])->default('unpaid')->change();
        });
    }
};