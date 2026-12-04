<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->unique()->after('name');
            $table->string('role', 20)->default('user')->index()->after('password');
            $table->string('timezone', 64)->default('UTC')->after('role');
            $table->string('avatar_path')->nullable()->after('timezone');
            $table->boolean('is_active')->default(true)->index()->after('avatar_path');
            $table->boolean('leaderboard_opt_out')->default(false)->index()->after('is_active');
            $table->unsignedBigInteger('total_xp')->default(0)->index()->after('leaderboard_opt_out');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'username',
                'role',
                'timezone',
                'avatar_path',
                'is_active',
                'leaderboard_opt_out',
                'total_xp',
            ]);
        });
    }
};
