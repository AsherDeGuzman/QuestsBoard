<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quest_definitions', function (Blueprint $table) {
            $table->id();
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->string('period_type', 20)->default('daily');
            $table->string('objective_type', 40)->default('complete_tasks');
            $table->unsignedInteger('target_count')->default(1);
            $table->unsignedInteger('xp_reward')->default(50);
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->string('status', 20)->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'period_type'], 'idx_quests_status_period');
            $table->index(['starts_at', 'ends_at'], 'idx_quests_schedule');
        });

        Schema::create('user_quests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('quest_definition_id')->constrained('quest_definitions')->cascadeOnDelete();
            $table->dateTime('period_start');
            $table->dateTime('period_end');
            $table->unsignedInteger('progress')->default(0);
            $table->dateTime('completed_at')->nullable();
            $table->dateTime('reward_claimed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'quest_definition_id', 'period_start'], 'uq_user_quest_period');
            $table->index(['user_id', 'period_end'], 'idx_user_quests_user_end');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_quests');
        Schema::dropIfExists('quest_definitions');
    }
};
