<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        // Allow re-booking a slot after cancellation/no-show/failed; overlap is enforced inside DB::transaction
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropUnique(['staff_id', 'start_datetime']);
        });

        // Align payments CHECK constraints with controllers/models ('online' method, 'cancelled' status)
        Schema::table('payments', function (Blueprint $table) {
            $table->enum('method', ['cash', 'gcash', 'bank_transfer', 'online'])->change();
            $table->enum('status', ['pending', 'paid', 'failed', 'refunded', 'cancelled'])->default('pending')->change();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens');

        Schema::table('appointments', function (Blueprint $table) {
            $table->unique(['staff_id', 'start_datetime']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->enum('method', ['cash', 'gcash', 'bank_transfer'])->change();
            $table->enum('status', ['pending', 'paid', 'failed', 'refunded'])->default('pending')->change();
        });
    }
};
