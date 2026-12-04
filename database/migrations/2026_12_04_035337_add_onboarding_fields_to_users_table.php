<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('persona_type', 32)->nullable()->index()->after('timezone');
            $table->string('persona_field', 60)->nullable()->after('persona_type');
            $table->string('persona_title', 120)->nullable()->after('persona_field');
            $table->string('persona_stage', 60)->nullable()->after('persona_title');
            $table->json('onboarding_goals')->nullable()->after('persona_stage');
            $table->string('onboarding_pace', 20)->nullable()->after('onboarding_goals');
            $table->timestamp('onboarding_completed_at')->nullable()->after('onboarding_pace');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'persona_type',
                'persona_field',
                'persona_title',
                'persona_stage',
                'onboarding_goals',
                'onboarding_pace',
                'onboarding_completed_at',
            ]);
        });
    }
};
