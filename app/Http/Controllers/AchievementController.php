<?php

namespace App\Http\Controllers;

use App\Models\AchievementDefinition;
use App\Models\UserAchievement;
use App\Services\AchievementService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AchievementController extends Controller
{
    public function __construct(
        private readonly AchievementService $achievementService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $unlockedMap = UserAchievement::query()
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('achievement_definition_id');

        $definitions = AchievementDefinition::query()
            ->active()
            ->orderBy('criteria_type')
            ->orderBy('threshold')
            ->get();

        $metrics = $this->achievementService->computeMetrics($user);

        $items = $definitions->map(function (AchievementDefinition $definition) use ($unlockedMap, $metrics) {
            $userAchievement = $unlockedMap->get($definition->id);
            $current = $metrics[$definition->criteria_type->value] ?? 0;
            $percent = (int) min(100, round(($current / max(1, $definition->threshold)) * 100));

            return [
                'definition' => $definition,
                'unlocked' => $userAchievement !== null,
                'unlocked_at' => $userAchievement?->unlocked_at,
                'current_value' => min($current, $definition->threshold),
                'percent' => $userAchievement ? 100 : $percent,
            ];
        });

        $unlockedCount = $items->where('unlocked', true)->count();
        $totalCount = $items->count();

        return view('achievements.index', compact('items', 'unlockedCount', 'totalCount'));
    }
}
