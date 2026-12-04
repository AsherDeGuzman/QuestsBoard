<?php

namespace App\Http\Controllers\Admin;

use App\Enums\QuestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\QuestDefinitionRequest;
use App\Models\QuestDefinition;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AdminQuestController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->query('status');

        $quests = QuestDefinition::query()
            ->with('creator')
            ->withCount([
                'userQuests',
                'userQuests as completed_count' => fn ($q) => $q->whereNotNull('completed_at'),
            ])
            ->when($status && QuestStatus::tryFrom($status), fn ($q) => $q->where('status', $status))
            ->latest('created_at')
            ->paginate(12)
            ->withQueryString();

        return view('admin.quests.index', compact('quests', 'status'));
    }

    public function create(): View
    {
        return view('admin.quests.create');
    }

    public function store(QuestDefinitionRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $quest = new QuestDefinition([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'period_type' => $data['period_type'],
            'objective_type' => $data['objective_type'],
            'target_count' => $data['target_count'],
            'xp_reward' => $data['xp_reward'],
            'starts_at' => ! empty($data['starts_at']) ? Carbon::parse($data['starts_at'])->utc() : null,
            'ends_at' => ! empty($data['ends_at']) ? Carbon::parse($data['ends_at'])->utc() : null,
            'status' => $data['status'],
        ]);
        $quest->created_by = $request->user()->id;
        $quest->save();

        $this->auditLogService->log(
            actor: $request->user(),
            action: $quest->status === QuestStatus::Active ? 'quest.published' : 'quest.created',
            subjectType: QuestDefinition::class,
            subjectId: $quest->id,
            metadata: ['title' => $quest->title, 'status' => $quest->status->value, 'xp_reward' => $quest->xp_reward],
            ipAddress: $request->ip(),
        );

        return redirect()->route('admin.quests.index')->with('status', "Challenge \"{$quest->title}\" saved.");
    }

    public function edit(QuestDefinition $quest): View
    {
        return view('admin.quests.edit', compact('quest'));
    }

    public function update(QuestDefinitionRequest $request, QuestDefinition $quest): RedirectResponse
    {
        $data = $request->validated();
        $oldStatus = $quest->status->value;

        $quest->update([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'period_type' => $data['period_type'],
            'objective_type' => $data['objective_type'],
            'target_count' => $data['target_count'],
            'xp_reward' => $data['xp_reward'],
            'starts_at' => ! empty($data['starts_at']) ? Carbon::parse($data['starts_at'])->utc() : null,
            'ends_at' => ! empty($data['ends_at']) ? Carbon::parse($data['ends_at'])->utc() : null,
            'status' => $data['status'],
        ]);

        $action = ($oldStatus !== QuestStatus::Active->value && $quest->status === QuestStatus::Active)
            ? 'quest.published'
            : 'quest.updated';

        $this->auditLogService->log(
            actor: $request->user(),
            action: $action,
            subjectType: QuestDefinition::class,
            subjectId: $quest->id,
            metadata: ['title' => $quest->title, 'old_status' => $oldStatus, 'new_status' => $quest->status->value],
            ipAddress: $request->ip(),
        );

        return redirect()->route('admin.quests.index')->with('status', "Challenge \"{$quest->title}\" updated.");
    }

    public function publish(Request $request, QuestDefinition $quest): RedirectResponse
    {
        $quest->status = QuestStatus::Active;
        if (! $quest->starts_at) {
            $quest->starts_at = now()->utc();
        }
        $quest->save();

        $this->auditLogService->log(
            actor: $request->user(),
            action: 'quest.published',
            subjectType: QuestDefinition::class,
            subjectId: $quest->id,
            metadata: ['title' => $quest->title],
            ipAddress: $request->ip(),
        );

        return back()->with('status', "Challenge \"{$quest->title}\" is now live!");
    }

    public function expire(Request $request, QuestDefinition $quest): RedirectResponse
    {
        $quest->status = QuestStatus::Expired;
        $quest->ends_at = now()->utc();
        $quest->save();

        $this->auditLogService->log(
            actor: $request->user(),
            action: 'quest.expired',
            subjectType: QuestDefinition::class,
            subjectId: $quest->id,
            metadata: ['title' => $quest->title],
            ipAddress: $request->ip(),
        );

        return back()->with('status', "Challenge \"{$quest->title}\" marked as expired and retained for reporting.");
    }

    public function destroy(Request $request, QuestDefinition $quest): RedirectResponse
    {
        if ($quest->userQuests()->exists()) {
            $quest->status = QuestStatus::Archived;
            $quest->save();

            $this->auditLogService->log(
                actor: $request->user(),
                action: 'quest.archived',
                subjectType: QuestDefinition::class,
                subjectId: $quest->id,
                metadata: ['title' => $quest->title, 'reason' => 'Has user progress history'],
                ipAddress: $request->ip(),
            );

            return redirect()->route('admin.quests.index')
                ->with('status', "Challenge \"{$quest->title}\" archived instead of deleted to preserve historical user progress.");
        }

        $title = $quest->title;
        $id = $quest->id;
        $quest->delete();

        $this->auditLogService->log(
            actor: $request->user(),
            action: 'quest.deleted',
            subjectType: QuestDefinition::class,
            subjectId: $id,
            metadata: ['title' => $title],
            ipAddress: $request->ip(),
        );

        return redirect()->route('admin.quests.index')->with('status', "Draft challenge \"{$title}\" deleted.");
    }
}
