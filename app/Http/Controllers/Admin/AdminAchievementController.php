<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AchievementDefinitionRequest;
use App\Models\AchievementDefinition;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminAchievementController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(): View
    {
        $achievements = AchievementDefinition::query()
            ->withCount('userAchievements')
            ->orderBy('criteria_type')
            ->orderBy('threshold')
            ->paginate(15);

        return view('admin.achievements.index', compact('achievements'));
    }

    public function create(): View
    {
        return view('admin.achievements.create');
    }

    public function store(AchievementDefinitionRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        $achievement = AchievementDefinition::query()->create($data);

        $this->auditLogService->log(
            actor: $request->user(),
            action: 'achievement.created',
            subjectType: AchievementDefinition::class,
            subjectId: $achievement->id,
            metadata: ['name' => $achievement->name, 'threshold' => $achievement->threshold, 'xp_bonus' => $achievement->xp_bonus],
            ipAddress: $request->ip(),
        );

        return redirect()->route('admin.achievements.index')->with('status', "Achievement \"{$achievement->name}\" created.");
    }

    public function edit(AchievementDefinition $achievement): View
    {
        return view('admin.achievements.edit', compact('achievement'));
    }

    public function update(AchievementDefinitionRequest $request, AchievementDefinition $achievement): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', false);

        $achievement->update($data);

        $this->auditLogService->log(
            actor: $request->user(),
            action: 'achievement.updated',
            subjectType: AchievementDefinition::class,
            subjectId: $achievement->id,
            metadata: ['name' => $achievement->name, 'is_active' => $achievement->is_active],
            ipAddress: $request->ip(),
        );

        return redirect()->route('admin.achievements.index')->with('status', "Achievement \"{$achievement->name}\" updated.");
    }

    public function destroy(Request $request, AchievementDefinition $achievement): RedirectResponse
    {
        if ($achievement->userAchievements()->exists()) {
            $achievement->is_active = false;
            $achievement->save();

            $this->auditLogService->log(
                actor: $request->user(),
                action: 'achievement.deactivated',
                subjectType: AchievementDefinition::class,
                subjectId: $achievement->id,
                metadata: ['name' => $achievement->name, 'reason' => 'Already unlocked by users'],
                ipAddress: $request->ip(),
            );

            return redirect()->route('admin.achievements.index')
                ->with('status', "Achievement \"{$achievement->name}\" deactivated instead of deleted to preserve earned user badges.");
        }

        $name = $achievement->name;
        $id = $achievement->id;
        $achievement->delete();

        $this->auditLogService->log(
            actor: $request->user(),
            action: 'achievement.deleted',
            subjectType: AchievementDefinition::class,
            subjectId: $id,
            metadata: ['name' => $name],
            ipAddress: $request->ip(),
        );

        return redirect()->route('admin.achievements.index')->with('status', "Achievement \"{$name}\" deleted.");
    }
}
