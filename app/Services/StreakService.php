<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserStreak;
use DateTimeZone;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class StreakService
{
    public function safeTimezone(?string $timezone): string
    {
        if ($timezone && in_array($timezone, DateTimeZone::listIdentifiers(), true)) {
            return $timezone;
        }

        return 'UTC';
    }

    public function recordQualifyingActivity(User $user, ?Carbon $completedAt = null): UserStreak
    {
        $tz = $this->safeTimezone($user->timezone);
        $localDate = ($completedAt ?? now())->copy()->setTimezone($tz)->startOfDay();
        $localDateString = $localDate->toDateString();

        return DB::transaction(function () use ($user, $localDate, $localDateString): UserStreak {
            $streak = UserStreak::query()->where('user_id', $user->id)->lockForUpdate()->first();

            if (! $streak) {
                $streak = UserStreak::query()->create([
                    'user_id' => $user->id,
                    'current_streak' => 1,
                    'longest_streak' => 1,
                    'last_activity_date' => $localDateString,
                ]);

                return $streak;
            }

            if ($streak->last_activity_date === null) {
                $streak->current_streak = 1;
                $streak->longest_streak = max(1, (int) $streak->longest_streak);
                $streak->last_activity_date = $localDateString;
                $streak->save();

                return $streak;
            }

            $lastDate = Carbon::parse($streak->last_activity_date->toDateString(), 'UTC')->startOfDay();
            $currentDate = Carbon::parse($localDateString, 'UTC')->startOfDay();
            $daysDiff = (int) $lastDate->diffInDays($currentDate, false);

            if ($daysDiff <= 0) {
                // Same local calendar date (or earlier backdated event): never double-count.
                return $streak;
            }

            if ($daysDiff === 1) {
                $streak->current_streak = (int) $streak->current_streak + 1;
            } else {
                // Missed at least one full local calendar day: reset active streak, keep longest.
                $streak->current_streak = 1;
            }

            $streak->longest_streak = max((int) $streak->longest_streak, (int) $streak->current_streak);
            $streak->last_activity_date = $localDateString;
            $streak->save();

            return $streak;
        });
    }

    /**
     * Compute the effective live streak in the user's local timezone without mutating history.
     *
     * @return array{current_streak: int, longest_streak: int, last_activity_date: ?string, completed_today: bool, at_risk: bool}
     */
    public function summaryForUser(User $user, ?Carbon $now = null): array
    {
        $tz = $this->safeTimezone($user->timezone);
        $todayString = ($now ?? now())->copy()->setTimezone($tz)->toDateString();
        $today = Carbon::parse($todayString, 'UTC')->startOfDay();

        $streak = $user->relationLoaded('streak') ? $user->streak : $user->streak()->first();

        if (! $streak || $streak->last_activity_date === null) {
            return [
                'current_streak' => 0,
                'longest_streak' => (int) ($streak->longest_streak ?? 0),
                'last_activity_date' => null,
                'completed_today' => false,
                'at_risk' => false,
            ];
        }

        $lastDateString = $streak->last_activity_date->toDateString();
        $lastDate = Carbon::parse($lastDateString, 'UTC')->startOfDay();
        $daysSince = (int) $lastDate->diffInDays($today, false);

        $activeStreak = $daysSince <= 1 ? (int) $streak->current_streak : 0;

        return [
            'current_streak' => $activeStreak,
            'longest_streak' => (int) $streak->longest_streak,
            'last_activity_date' => $lastDateString,
            'completed_today' => $daysSince === 0,
            'at_risk' => $daysSince === 1 && $activeStreak > 0,
        ];
    }
}
