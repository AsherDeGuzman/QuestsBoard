<?php

namespace App\Services;

class LevelService
{
    /**
     * Deterministic level formula: XP required to reach level L = 100 * (L - 1)^2.
     * Level 1: 0 XP, Level 2: 100 XP, Level 3: 400 XP, Level 4: 900 XP.
     */
    public function xpRequiredForLevel(int $level): int
    {
        if ($level <= 1) {
            return 0;
        }

        $n = $level - 1;

        return 100 * $n * $n;
    }

    public function levelForXp(int $totalXp): int
    {
        if ($totalXp <= 0) {
            return 1;
        }

        $level = (int) floor(sqrt($totalXp / 100)) + 1;

        while ($this->xpRequiredForLevel($level + 1) <= $totalXp) {
            $level++;
        }

        while ($level > 1 && $this->xpRequiredForLevel($level) > $totalXp) {
            $level--;
        }

        return $level;
    }

    /**
     * @return array{
     *     level: int,
     *     total_xp: int,
     *     current_level_xp: int,
     *     next_level_xp: int,
     *     xp_into_level: int,
     *     xp_needed_for_next: int,
     *     xp_remaining: int,
     *     progress_percent: int
     * }
     */
    public function progressForXp(int $totalXp): array
    {
        $safeXp = max(0, $totalXp);
        $level = $this->levelForXp($safeXp);
        $currentLevelXp = $this->xpRequiredForLevel($level);
        $nextLevelXp = $this->xpRequiredForLevel($level + 1);
        $xpIntoLevel = $safeXp - $currentLevelXp;
        $xpNeededForNext = max(1, $nextLevelXp - $currentLevelXp);
        $xpRemaining = max(0, $nextLevelXp - $safeXp);
        $progressPercent = (int) min(100, floor(($xpIntoLevel / $xpNeededForNext) * 100));

        return [
            'level' => $level,
            'total_xp' => $safeXp,
            'current_level_xp' => $currentLevelXp,
            'next_level_xp' => $nextLevelXp,
            'xp_into_level' => $xpIntoLevel,
            'xp_needed_for_next' => $xpNeededForNext,
            'xp_remaining' => $xpRemaining,
            'progress_percent' => $progressPercent,
        ];
    }
}
