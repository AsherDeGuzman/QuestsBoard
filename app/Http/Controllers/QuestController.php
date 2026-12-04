<?php

namespace App\Http\Controllers;

use App\Enums\QuestStatus;
use App\Models\QuestDefinition;
use App\Models\UserQuest;
use App\Services\QuestProgressService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QuestController extends Controller
{
    public function __construct(
        private readonly QuestProgressService $questProgressService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $activeQuests = $this->questProgressService->syncActiveQuestsForUser($user);

        $inProgressQuests = $activeQuests->filter(fn (UserQuest $uq) => ! $uq->isCompleted())->values();
        $completedCurrentQuests = $activeQuests->filter(fn (UserQuest $uq) => $uq->isCompleted())->values();

        $completedHistory = UserQuest::query()
            ->where('user_id', $user->id)
            ->whereNotNull('completed_at')
            ->with('questDefinition')
            ->latest('completed_at')
            ->paginate(10);

        $expiredQuests = QuestDefinition::query()
            ->where(function ($q) {
                $q->where('status', QuestStatus::Expired->value)
                    ->orWhere(function ($q2) {
                        $q2->where('status', QuestStatus::Active->value)
                            ->whereNotNull('ends_at')
                            ->where('ends_at', '<', now()->utc());
                    });
            })
            ->latest('ends_at')
            ->limit(10)
            ->get();

        return view('quests.index', compact(
            'inProgressQuests',
            'completedCurrentQuests',
            'completedHistory',
            'expiredQuests',
        ));
    }
}
