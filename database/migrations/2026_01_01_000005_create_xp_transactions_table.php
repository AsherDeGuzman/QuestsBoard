<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('xp_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('source_type', 50);
            $table->unsignedBigInteger('source_id')->nullable();
            $table->integer('amount');
            $table->string('reason', 255);
            $table->string('idempotency_key', 191)->unique();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at'], 'idx_xp_user_created');
            $table->index(['source_type', 'source_id'], 'idx_xp_source');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('xp_transactions');
    }
};
