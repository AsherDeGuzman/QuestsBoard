@php
    $pipUser = auth()->user();
    $flashStatus = session('status');
    $celebrateMessage = null;

    if ($flashStatus && preg_match('/XP|Level Up|Quest completed|Achievement unlocked|created|published/i', $flashStatus)) {
        $celebrateMessage = \Illuminate\Support\Str::limit($flashStatus, 110);
    }

    if ($pipUser) {
        $pipLevel = app(\App\Services\LevelService::class)->progressForXp((int) $pipUser->total_xp);
        $pipStreak = app(\App\Services\StreakService::class)->summaryForUser($pipUser);
        $openTasksCount = \App\Models\Task::query()
            ->where('user_id', $pipUser->id)
            ->whereIn('status', [\App\Enums\TaskStatus::Pending->value, \App\Enums\TaskStatus::InProgress->value])
            ->count();
        $overdueTasksCount = \App\Models\Task::query()
            ->where('user_id', $pipUser->id)
            ->whereIn('status', [\App\Enums\TaskStatus::Pending->value, \App\Enums\TaskStatus::InProgress->value])
            ->whereNotNull('due_at')
            ->where('due_at', '<', now()->utc())
            ->count();

        if ($overdueTasksCount > 0) {
            $primaryMessage = "Heads up, {$pipUser->name}! You have {$overdueTasksCount} overdue task" . ($overdueTasksCount === 1 ? '' : 's') . ". Knock one out to gain XP and protect your momentum!";
        } elseif ($pipStreak['at_risk']) {
            $primaryMessage = "Your {$pipStreak['current_streak']}-day streak needs 1 completed task today before midnight ({$pipUser->timezone})!";
        } elseif ($openTasksCount > 0) {
            $primaryMessage = "You're Level {$pipLevel['level']} with {$pipLevel['xp_remaining']} XP to Level " . ($pipLevel['level'] + 1) . ". Ready to conquer one of your {$openTasksCount} open tasks?";
        } else {
            $primaryMessage = "All clear! Create a new task or check today's Quests to earn bonus XP toward Level " . ($pipLevel['level'] + 1) . ".";
        }

        $pipTips = [
            $primaryMessage,
            'Drag me anywhere on screen! Double-click me anytime for a celebratory sparkle boost.',
            'High and Urgent tasks award more XP—and advance High-Priority weekly quests faster!',
            'Try Board View on the Tasks page to visually track Pending, In Progress, and Completed quests.',
            'Every XP reward is recorded once in your immutable ledger—even if you reopen a task later.',
            'You can adjust your timezone or leaderboard privacy anytime in Profile & Settings.',
        ];

        $pipConfig = [
            'celebrateMessage' => $celebrateMessage,
            'initialToast' => "Hi {$pipUser->name}! I'm Pip—drag me anywhere or click me for quick help ✨",
            'tips' => $pipTips,
        ];
    } else {
        $primaryMessage = "Hi! I'm Pip, your QuestBoard lantern buddy. Create an account to turn daily tasks into XP, streaks, quests, and achievements!";
        $pipConfig = [
            'celebrateMessage' => $celebrateMessage,
            'initialToast' => "Hi! I'm Pip ✨ Drag me anywhere or click for a quick tour!",
            'tips' => [
                $primaryMessage,
                'Drag me anywhere across the screen—I run at a silky-smooth 60 FPS with spring physics!',
                'QuestBoard uses a deterministic level curve: Level 2 at 100 XP, Level 3 at 400 XP, Level 4 at 900 XP.',
                'Sign in with a demo account or register your own to start leveling up today!',
            ],
        ];
    }
@endphp

<div id="qb-companion-root"
     data-config='@json($pipConfig)'
     class="pointer-events-none fixed inset-0 z-50 select-none"
     aria-live="polite">

    <!-- Floating Draggable Pip Actor -->
    <div data-pip-actor
         class="pointer-events-auto fixed top-0 left-0 h-24 w-24 cursor-grab touch-none"
         style="will-change: transform;"
         role="button"
         tabindex="0"
         aria-label="Pip companion helper — drag to move or click for help"
         title="Drag Pip anywhere · Click for help · Double-click to cheer!">

        <!-- Floating Quick Speech Toast -->
        <div data-pip-toast
             class="pointer-events-none absolute -top-14 left-1/2 w-56 -translate-x-1/2 translate-y-1 rounded-xl border border-teal-400/40 bg-[#0d1526]/95 px-3 py-2 text-center text-[11px] font-medium leading-snug text-teal-100 opacity-0 shadow-xl shadow-slate-950/70 backdrop-blur-md transition-all duration-200">
            <span data-pip-toast-text></span>
        </div>

        <!-- 60 FPS Sparkle Particle Canvas -->
        <canvas data-pip-canvas
                class="pointer-events-none absolute top-1/2 left-1/2 h-[180px] w-[180px] -translate-x-1/2 -translate-y-1/2"></canvas>

        <!-- Glowing Teal-Gold Aura -->
        <div data-pip-aura
             class="pointer-events-none absolute inset-2 rounded-full bg-radial from-teal-400/35 via-blue-500/20 to-transparent blur-md"></div>

        <!-- Animated Sprite Container -->
        <div data-pip-sprite-wrap class="relative h-full w-full" style="will-change: transform;">
            <img data-pip-idle
                 src="{{ asset('images/companion-pip.png') }}"
                 alt="Pip the QuestBoard companion"
                 draggable="false"
                 class="pointer-events-none absolute inset-0 h-full w-full object-contain drop-shadow-[0_10px_14px_rgba(2,6,23,0.75)] transition-all duration-150">
            <img data-pip-cheer
                 src="{{ asset('images/companion-pip-cheer.png') }}"
                 alt="Pip celebrating"
                 draggable="false"
                 class="pointer-events-none absolute inset-0 h-full w-full scale-90 object-contain opacity-0 drop-shadow-[0_10px_18px_rgba(20,184,166,0.55)] transition-all duration-150">
        </div>

        <!-- Subtle Status Pill -->
        <span class="pointer-events-none absolute -bottom-1 left-1/2 -translate-x-1/2 rounded-full border border-teal-400/40 bg-[#0b1120]/90 px-2 py-0.5 text-[10px] font-bold tracking-wide text-teal-300 shadow">
            Pip
        </span>
    </div>

    <!-- Interactive Helper Popover -->
    <div data-pip-popover
         class="pointer-events-auto fixed top-0 left-0 hidden w-[296px] origin-bottom-right scale-95 rounded-2xl border border-slate-700/80 bg-[#0f172a]/95 p-4 text-left opacity-0 shadow-2xl shadow-black/70 backdrop-blur-xl transition-all duration-150">
        <div class="flex items-center justify-between gap-2 border-b border-slate-800 pb-2.5">
            <div class="flex items-center gap-2">
                <img src="{{ asset('images/companion-pip.png') }}" alt="Pip" class="h-7 w-7 rounded-full bg-slate-800/80 object-contain p-0.5 ring-1 ring-teal-400/40">
                <div>
                    <div class="text-xs font-bold text-white">Pip · Quest Companion</div>
                    <div class="text-[10px] text-teal-300">Always here to help · Drag me anywhere</div>
                </div>
            </div>
            <button type="button" data-pip-close class="rounded-lg p-1 text-slate-400 hover:bg-slate-800 hover:text-white" aria-label="Close helper">
                <x-icon name="x" class="h-4 w-4" />
            </button>
        </div>

        <p data-pip-speech class="mt-3 rounded-xl border border-slate-800 bg-slate-900/80 p-3 text-xs leading-relaxed text-slate-200">
            {{ $primaryMessage }}
        </p>

        @if ($pipUser)
            <div class="mt-3 grid grid-cols-3 gap-1.5 text-center">
                <div class="rounded-lg border border-slate-800 bg-slate-900/70 px-2 py-1.5">
                    <div class="text-[10px] text-slate-400">Level</div>
                    <div class="text-xs font-bold text-amber-300">{{ $pipLevel['level'] }}</div>
                </div>
                <div class="rounded-lg border border-slate-800 bg-slate-900/70 px-2 py-1.5">
                    <div class="text-[10px] text-slate-400">Streak</div>
                    <div class="text-xs font-bold text-teal-300">{{ $pipStreak['current_streak'] }}d</div>
                </div>
                <div class="rounded-lg border border-slate-800 bg-slate-900/70 px-2 py-1.5">
                    <div class="text-[10px] text-slate-400">Open</div>
                    <div class="text-xs font-bold text-blue-300">{{ $openTasksCount }}</div>
                </div>
            </div>

            <div class="mt-3 grid grid-cols-2 gap-1.5 text-xs">
                <a href="{{ route('tasks.create') }}" class="qb-btn-primary py-1.5 text-xs">+ New Task</a>
                <a href="{{ route('quests.index') }}" class="qb-btn-secondary py-1.5 text-xs">Active Quests</a>
                <a href="{{ route('tasks.index', ['view' => 'board']) }}" class="qb-btn-secondary py-1.5 text-xs">Task Board</a>
                @if ($pipUser->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="qb-btn-secondary py-1.5 text-xs text-amber-300">Admin Console</a>
                @else
                    <a href="{{ route('achievements.index') }}" class="qb-btn-secondary py-1.5 text-xs">Achievements</a>
                @endif
            </div>
        @else
            <div class="mt-3 grid grid-cols-2 gap-2">
                <a href="{{ route('register') }}" class="qb-btn-primary py-1.5 text-xs">Create Account</a>
                <a href="{{ route('login') }}" class="qb-btn-secondary py-1.5 text-xs">Sign In</a>
            </div>
        @endif

        <div class="mt-3 flex items-center justify-between gap-1 border-t border-slate-800 pt-2.5 text-[11px]">
            <div class="flex items-center gap-1.5">
                <button type="button" data-pip-next-tip class="rounded-md bg-slate-800 px-2 py-1 font-medium text-slate-200 hover:bg-slate-700">Next Tip</button>
                <button type="button" data-pip-cheer-btn class="rounded-md bg-teal-500/15 px-2 py-1 font-medium text-teal-300 hover:bg-teal-500/25">Cheer ✨</button>
            </div>
            <div class="flex items-center gap-1">
                <button type="button" data-pip-reset class="rounded-md px-1.5 py-1 text-slate-400 hover:bg-slate-800 hover:text-white" title="Reset position">Reset</button>
                <button type="button" data-pip-minimize-btn class="rounded-md px-1.5 py-1 text-slate-400 hover:bg-slate-800 hover:text-white" title="Hide to corner">Hide</button>
            </div>
        </div>
    </div>

    <!-- Minimized Summon Pill -->
    <button type="button"
            data-pip-minimized
            class="pointer-events-auto fixed right-4 bottom-4 hidden items-center gap-2 rounded-full border border-teal-400/40 bg-[#0d1526]/95 py-1.5 pr-3.5 pl-1.5 text-xs font-semibold text-teal-200 shadow-lg shadow-black/50 backdrop-blur-md hover:border-teal-300 hover:text-white"
            aria-label="Summon Pip companion">
        <img src="{{ asset('images/companion-pip.png') }}" alt="Pip" class="h-7 w-7 rounded-full object-contain">
        <span>Summon Pip</span>
    </button>
</div>
