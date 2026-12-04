<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        $name = fake()->name();
        $baseUsername = Str::slug($name, '_');

        return [
            'name' => $name,
            'username' => Str::limit($baseUsername, 30, '').'_'.fake()->unique()->numberBetween(100, 99999),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::User,
            'timezone' => 'UTC',
            'avatar_path' => null,
            'is_active' => true,
            'leaderboard_opt_out' => false,
            'total_xp' => 0,
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Admin,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => [
            'is_active' => false,
        ]);
    }

    public function optedOut(): static
    {
        return $this->state(fn () => [
            'leaderboard_opt_out' => true,
        ]);
    }
}
