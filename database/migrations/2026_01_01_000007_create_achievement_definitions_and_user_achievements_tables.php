<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('achievement_definitions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->text('description');
            $table->string('icon', 40)->default('trophy');
            $table->string('criteria_type', 40);
            $table->unsignedInteger('threshold')->default(1);
            $table->unsignedInteger('xp_bonus')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('user_achievements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('achievement_definition_id')->constrained('achievement_definitions')->cascadeOnDelete();
            $table->dateTime('unlocked_at');
            $table->timestamps();

            $table->unique(['user_id', 'achievement_definition_id'], 'uq_user_achievement');
            $table->index(['user_id', 'unlocked_at'], 'idx_user_achievements_unlocked');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_achievements');
        Schema::dropIfExists('achievement_definitions');
    }
};
