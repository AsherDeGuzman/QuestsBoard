<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\LeaderboardService;
use App\Services\XpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LeaderboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_leaderboard_excludes_opted_out_users_and_calculates_period_specific_weekly_xp(): void
    {
        $xpService = app(XpService::class);
        $leaderboard = app(LeaderboardService::class);

        $now = Carbon::parse('2026-05-06 12:00:00', 'UTC'); // Wednesday

        $alice = User::factory()->create(['name' => 'Alice Visible', 'email' => 'alice-secret@example.com', 'leaderboard_opt_out' => false]);
        $bob = User::factory()->create(['name' => 'Bob Historic', 'email' => 'bob-secret@example.com', 'leaderboard_opt_out' => false]);
        $hidden = User::factory()->optedOut()->create(['name' => 'Hidden Hero', 'email' => 'hidden@example.com']);

        // Alice earned 120 XP THIS week
        $xpService->award($alice, 120, 'task', 1, 'This week task', 'lb_alice_1', $now->copy()->subHours(2));

        // Bob earned 500 XP LAST month, and only 40 XP this week
        $xpService->award($bob, 500, 'task', 2, 'Old month task', 'lb_bob_old', $now->copy()->subDays(25));
        $xpService->award($bob, 40, 'task', 3, 'This week task', 'lb_bob_week', $now->copy()->subHour());

        // Hidden Hero earned 1000 XP this week, but opted out
        $xpService->award($hidden, 1000, 'task', 4, 'Private grind', 'lb_hidden_1', $now->copy()->subMinutes(30));

        $weekly = $leaderboard->weekly(15, $now);
        $weeklyIds = $weekly->pluck('id')->all();

        // Weekly must rank Alice (#1 with 120) above Bob (#2 with 40), and exclude Hidden Hero
        $this->assertSame([$alice->id, $bob->id], $weeklyIds);
        $this->assertSame(120, $weekly->first()->period_xp);
        $this->assertSame(40, $weekly->last()->period_xp);

        // All-time ranks Bob (#1 with 540) above Alice (#2 with 120), still excluding Hidden Hero
        $allTime = $leaderboard->allTime(15);
        $this->assertSame([$bob->id, $alice->id], $allTime->pluck('id')->all());

        // Rendered leaderboard page must never expose emails or opted-out user names
        $response = $this->actingAs($alice)->get(route('leaderboard.index', ['tab' => 'weekly']));
        $response->assertOk();
        $response->assertSee('Alice Visible');
        $response->assertDontSee('Hidden Hero');
        $response->assertDontSee('alice-secret@example.com');
        $response->assertDontSee('bob-secret@example.com');
    }

    public function test_leaderboard_uses_deterministic_tie_breaking_by_earliest_award(): void
    {
        $xpService = app(XpService::class);
        $leaderboard = app(LeaderboardService::class);
        $now = Carbon::parse('2026-05-06 15:00:00', 'UTC');

        $laterUser = User::factory()->create(['name' => 'Later Achiever']);
        $earlierUser = User::factory()->create(['name' => 'Earlier Achiever']);

        $xpService->award($laterUser, 100, 'task', 10, 'Task', 'tie_later', $now->copy()->subHour());
        $xpService->award($earlierUser, 100, 'task', 11, 'Task', 'tie_earlier', $now->copy()->subHours(3));

        $weekly = $leaderboard->weekly(15, $now);
        $this->assertSame([$earlierUser->id, $laterUser->id], $weekly->pluck('id')->all());
    }
}
