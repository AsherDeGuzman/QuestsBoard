<?php

namespace App\Http\Controllers;

use App\Enums\PersonaType;
use App\Http\Requests\OnboardingRequest;
use App\Services\OnboardingTaskGeneratorService;
use App\Services\PlatformSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    public function __construct(
        private readonly OnboardingTaskGeneratorService $onboardingGenerator,
        private readonly PlatformSettingService $settingService,
    ) {}

    public function show(Request $request): View
    {
        $user = $request->user();
        $onboardingCatalog = $this->onboardingGenerator->catalog();
        $priorityXpMap = $this->settingService->priorityXpMap();

        return view('onboarding.show', compact('user', 'onboardingCatalog', 'priorityXpMap'));
    }

    public function store(OnboardingRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $user->fill([
            'persona_type' => PersonaType::from($data['persona_type']),
            'persona_field' => $data['persona_field'],
            'persona_title' => isset($data['persona_title']) ? trim($data['persona_title']) ?: null : null,
            'persona_stage' => $data['persona_stage'] ?? null,
            'onboarding_goals' => array_values($data['onboarding_goals'] ?? []),
            'onboarding_pace' => $data['onboarding_pace'],
            'onboarding_completed_at' => now(),
        ]);
        $user->save();

        $generated = $this->onboardingGenerator->generateForUser($user);
        $taskCount = count($generated['tasks']);

        return redirect()->route('dashboard')
            ->with('status', "Quest pack created! Auto-generated {$taskCount} tailored tasks in \"{$generated['project']->name}\". Submit proof when finished for admin review & XP.");
    }
}
