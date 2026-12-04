<?php

namespace App\Http\Controllers;

use App\Enums\QuestStatus;
use App\Enums\TaskStatus;
use App\Models\AchievementDefinition;
use App\Models\QuestDefinition;
use App\Models\Task;
use App\Models\User;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function __invoke(): View
    {
        try {
            $stats = [
                'adventurers' => User::query()->where('is_active', true)->count(),
                'tasks_completed' => Task::query()->where('status', TaskStatus::Completed->value)->count(),
                'active_quests' => QuestDefinition::query()->where('status', QuestStatus::Active->value)->count(),
                'achievements' => AchievementDefinition::query()->where('is_active', true)->count(),
            ];
        } catch (\Throwable) {
            $stats = [
                'adventurers' => 0,
                'tasks_completed' => 0,
                'active_quests' => 0,
                'achievements' => 0,
            ];
        }

        return view('landing', compact('stats'));
    }
}
