<?php

namespace App\Services;

use App\Enums\TaskPriority;
use App\Models\PlatformSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class PlatformSettingService
{
    private const CACHE_KEY = 'questboard.platform_settings';

    /**
     * @return array<string, array{default: string, description: string}>
     */
    public function definitions(): array
    {
        return [
            'xp_reward_low' => ['default' => '10', 'description' => 'Suggested admin XP reference for Low priority tasks'],
            'xp_reward_medium' => ['default' => '20', 'description' => 'Suggested admin XP reference for Medium priority tasks'],
            'xp_reward_high' => ['default' => '35', 'description' => 'Suggested admin XP reference for High priority tasks'],
            'xp_reward_urgent' => ['default' => '50', 'description' => 'Suggested admin XP reference for Urgent priority tasks'],
            'max_task_xp' => ['default' => '200', 'description' => 'Maximum XP an admin can award for any single task review'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function allValues(): array
    {
        $defaults = array_map(fn (array $item) => $item['default'], $this->definitions());

        try {
            if (! Schema::hasTable('platform_settings')) {
                return $defaults;
            }
        } catch (\Throwable) {
            return $defaults;
        }

        $stored = Cache::remember(self::CACHE_KEY, now()->addMinutes(10), function () {
            return PlatformSetting::query()->pluck('value', 'key')->all();
        });

        return array_merge($defaults, $stored);
    }

    public function getInt(string $key, int $default): int
    {
        $values = $this->allValues();

        return isset($values[$key]) ? (int) $values[$key] : $default;
    }

    public function taskXpForPriority(TaskPriority $priority): int
    {
        $base = $this->getInt($priority->settingKey(), $priority->defaultXp());
        $max = max(1, $this->getInt('max_task_xp', 200));

        return max(1, min($base, $max));
    }

    /**
     * @return array<string, int>
     */
    public function priorityXpMap(): array
    {
        $map = [];
        foreach (TaskPriority::cases() as $priority) {
            $map[$priority->value] = $this->taskXpForPriority($priority);
        }

        return $map;
    }

    /**
     * @param  array<string, int|string>  $values
     */
    public function updateMany(array $values): void
    {
        $definitions = $this->definitions();

        foreach ($values as $key => $value) {
            if (! array_key_exists($key, $definitions)) {
                continue;
            }

            PlatformSetting::query()->updateOrCreate(
                ['key' => $key],
                [
                    'value' => (string) $value,
                    'description' => $definitions[$key]['description'],
                ],
            );
        }

        Cache::forget(self::CACHE_KEY);
    }
}
