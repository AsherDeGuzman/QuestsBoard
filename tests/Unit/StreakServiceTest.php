<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\StreakService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class StreakServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_streak_handles_same_day_consecutive_days_and_missed_days(): void
    {
        $user = User::factory()->create(['timezone' => 'UTC']);
        $service = app(StreakService::class);

        // Day 1 morning
        $s1 = $service->recordQualifyingActivity($user, Carbon::parse('2026-05-01 09:00:00', 'UTC'));
        $this->assertSame(1, $s1->current_streak);
        $this->assertSame(1, $s1->longest_streak);

        // Day 1 evening (same local date -> must NOT double-count)
        $s1Again = $service->recordQualifyingActivity($user, Carbon::parse('2026-05-01 22:00:00', 'UTC'));
        $this->assertSame(1, $s1Again->current_streak);
        $this->assertSame(1, $s1Again->longest_streak);

        // Day 2 consecutive
        $s2 = $service->recordQualifyingActivity($user, Carbon::parse('2026-05-02 10:00:00', 'UTC'));
        $this->assertSame(2, $s2->current_streak);
        $this->assertSame(2, $s2->longest_streak);

        // Day 3 consecutive
        $s3 = $service->recordQualifyingActivity($user, Carbon::parse('2026-05-03 10:00:00', 'UTC'));
        $this->assertSame(3, $s3->current_streak);
        $this->assertSame(3, $s3->longest_streak);

        // Skip Day 4 -> active streak summary on Day 5 before activity should be 0 while retaining longest = 3
        $summaryAfterMiss = $service->summaryForUser($user->fresh('streak'), Carbon::parse('2026-05-05 08:00:00', 'UTC'));
        $this->assertSame(0, $summaryAfterMiss['current_streak']);
        $this->assertSame(3, $summaryAfterMiss['longest_streak']);

        // Activity on Day 5 resets current_streak to 1 and keeps longest_streak at 3
        $s5 = $service->recordQualifyingActivity($user, Carbon::parse('2026-05-05 14:00:00', 'UTC'));
        $this->assertSame(1, $s5->current_streak);
        $this->assertSame(3, $s5->longest_streak);
    }

    public function test_streak_respects_user_timezone_boundaries(): void
    {
        // Asia/Tokyo is UTC+9:
        // 2026-05-01 14:30 UTC = 2026-05-01 23:30 JST (May 1 local)
        // 2026-05-01 15:30 UTC = 2026-05-02 00:30 JST (May 2 local - next day!)
        $user = User::factory()->create(['timezone' => 'Asia/Tokyo']);
        $service = app(StreakService::class);

        $first = $service->recordQualifyingActivity($user, Carbon::parse('2026-05-01 14:30:00', 'UTC'));
        $this->assertSame('2026-05-01', $first->last_activity_date->toDateString());
        $this->assertSame(1, $first->current_streak);

        $second = $service->recordQualifyingActivity($user, Carbon::parse('2026-05-01 15:30:00', 'UTC'));
        $this->assertSame('2026-05-02', $second->last_activity_date->toDateString());
        $this->assertSame(2, $second->current_streak);
        $this->assertSame(2, $second->longest_streak);
    }
}
