<?php

namespace App\Http\Controllers\Auth;

use App\Enums\PersonaType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Services\OnboardingTaskGeneratorService;
use App\Services\PlatformSettingService;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function __construct(
        private readonly OnboardingTaskGeneratorService $onboardingGenerator,
        private readonly PlatformSettingService $settingService,
    ) {}

    public function create(): View
    {
        $timezones = DateTimeZone::listIdentifiers();
        $onboardingCatalog = $this->onboardingGenerator->catalog();
        $priorityXpMap = $this->settingService->priorityXpMap();

        return view('auth.register', compact('timezones', 'onboardingCatalog', 'priorityXpMap'));
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $personaType = ! empty($data['persona_type'])
            ? PersonaType::from($data['persona_type'])
            : null;

        $user = new User([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => strtolower($data['email']),
            'password' => $data['password'],
            'timezone' => $data['timezone'] ?: 'UTC',
            'persona_type' => $personaType,
            'persona_field' => $data['persona_field'] ?? null,
            'persona_title' => isset($data['persona_title']) ? trim($data['persona_title']) ?: null : null,
            'persona_stage' => $data['persona_stage'] ?? null,
            'onboarding_goals' => array_values($data['onboarding_goals'] ?? []),
            'onboarding_pace' => $data['onboarding_pace'] ?? ($personaType ? 'balanced' : null),
            'onboarding_completed_at' => $personaType ? now() : null,
            'leaderboard_opt_out' => false,
        ]);

        // Public registration ALWAYS enforces normal user role & clean starting balance.
        $user->role = UserRole::User;
        $user->is_active = true;
        $user->total_xp = 0;
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        if ($personaType !== null) {
            $generated = $this->onboardingGenerator->generateForUser($user);
            $taskCount = count($generated['tasks']);

            return redirect()->route('dashboard')
                ->with('status', "Welcome to QuestBoard! We auto-generated {$taskCount} tailored starter tasks in \"{$generated['project']->name}\". Submit proof when finished for admin review & XP.");
        }

        return redirect()->route('dashboard')
            ->with('status', 'Welcome to QuestBoard! Create your first task to start earning XP.');
    }
}
