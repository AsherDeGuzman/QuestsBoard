<x-app-layout title="Dashboard">
    @php
        $tz = $user->timezone ?: 'UTC';
    @endphp

    <!-- Hero Progression Banner -->
    <div class="qb-card relative overflow-hidden p-6">
        <img src="{{ asset('images/hero-banner.jpg') }}" alt="" aria-hidden="true"
             class="pointer-events-none absolute inset-0 h-full w-full object-cover object-right opacity-35">
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-[#0d1424] via-[#0d1424]/88 to-[#0d1424]/45"></div>

        <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-500/40 bg-amber-500/10 px-3 py-1 text-xs font-bold text-amber-300">
                        <x-icon name="crown" class="h-3.5 w-3.5" />
                        Level {{ $levelProgress['level'] }}
                    </span>
                    @if ($user->personaSummary())
                        <a href="{{ route('onboarding.show') }}"
                           title="Update your path or generate more starter quests"
                           class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold transition hover:brightness-110 {{ $user->persona_type->badgeClasses() }}">
                            <x-icon name="sparkles" class="h-3 w-3" />
                            <span>{{ $user->personaSummary() }}</span>
                        </a>
                    @else
                        <a href="{{ route('onboarding.show') }}"
                           class="inline-flex items-center gap-1.5 rounded-full border border-teal-500/40 bg-teal-500/10 px-3 py-1 text-xs font-semibold text-teal-200 transition hover:bg-teal-500/20">
                            <x-icon name="sparkles" class="h-3 w-3" />
                            <span>Personalize &amp; Generate Starter Quests →</span>
                        </a>
                    @endif
                    <span class="text-xs text-slate-400">Timezone: {{ $tz }}</span>
                </div>
                <h2 class="text-2xl font-bold tracking-tight text-white">Welcome back, {{ $user->name }}</h2>
                <p class="text-sm text-slate-400">
                    You have <span class="font-semibold text-slate-200">{{ $taskStats['pending'] + $taskStats['in_progress'] }}</span> open tasks
                    @if ($taskStats['overdue'] > 0)
                        (<span class="font-semibold text-rose-300">{{ $taskStats['overdue'] }} overdue</span>)
                    @endif
                    and <span class="font-semibold text-teal-300">{{ $levelProgress['xp_remaining'] }} XP</span> remaining to reach Level {{ $levelProgress['level'] + 1 }}.
                </p>
            </div>

            <!-- XP Progress Box -->
            <div class="w-full lg:w-96">
                <div class="flex items-end justify-between text-xs">
                    <span class="font-semibold text-slate-200">{{ number_format($levelProgress['total_xp']) }} Total XP</span>
                    <span class="text-teal-300">{{ $levelProgress['progress_percent'] }}% to Level {{ $levelProgress['level'] + 1 }}</span>
                </div>
                <div class="mt-2 h-3 w-full overflow-hidden rounded-full bg-slate-800/90 ring-1 ring-inset ring-slate-700/70">
                    <div class="h-full rounded-full bg-gradient-to-r from-blue-500 via-teal-400 to-amber-300 transition-all duration-300"
                         style="width: {{ $levelProgress['progress_percent'] }}%"></div>
                </div>
                <div class="mt-1.5 flex justify-between text-[11px] text-slate-400">
                    <span>Level {{ $levelProgress['level'] }} ({{ number_format($levelProgress['current_level_xp']) }} XP)</span>
                    <span>Level {{ $levelProgress['level'] + 1 }} ({{ number_format($levelProgress['next_level_xp']) }} XP)</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Top Stat Cards -->
    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="qb-card p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium uppercase tracking-wider text-slate-400">Active Streak</span>
                <x-icon name="flame" class="h-5 w-5 text-amber-400" />
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-3xl font-bold text-white">{{ $streak['current_streak'] }}</span>
                <span class="text-sm text-slate-400">day{{ $streak['current_streak'] === 1 ? '' : 's' }}</span>
            </div>
            <p class="mt-1.5 text-xs text-slate-400">
                Best: <span class="font-semibold text-amber-300">{{ $streak['longest_streak'] }}d</span>
                ·
                @if ($streak['completed_today'])
                    <span class="text-teal-300">Logged today</span>
                @elseif ($streak['at_risk'])
                    <span class="text-amber-300">Complete 1 task today!</span>
                @else
                    <span>Miss a local day to reset</span>
                @endif
            </p>
        </div>

        <div class="qb-card p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium uppercase tracking-wider text-slate-400">Tasks Completed</span>
                <x-icon name="check" class="h-5 w-5 text-teal-400" />
            </div>
            <div class="mt-2 text-3xl font-bold text-white">{{ number_format($taskStats['completed']) }}</div>
            <p class="mt-1.5 text-xs text-slate-400">
                {{ $taskStats['pending_review'] }} awaiting review · {{ $taskStats['in_progress'] + $taskStats['pending'] }} open
            </p>
        </div>

        <div class="qb-card p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium uppercase tracking-wider text-slate-400">Active Quests</span>
                <x-icon name="flag" class="h-5 w-5 text-blue-400" />
            </div>
            @php $completedActiveQ = $activeQuests->filter(fn ($q) => $q->isCompleted())->count(); @endphp
            <div class="mt-2 text-3xl font-bold text-white">{{ $activeQuests->count() }}</div>
            <p class="mt-1.5 text-xs text-slate-400">
                <span class="text-teal-300">{{ $completedActiveQ }} completed</span> in current cycle
            </p>
        </div>

        <div class="qb-card p-5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium uppercase tracking-wider text-slate-400">Achievements</span>
                <x-icon name="trophy" class="h-5 w-5 text-amber-400" />
            </div>
            <div class="mt-2 text-3xl font-bold text-white">{{ $user->userAchievements()->count() }}</div>
            <p class="mt-1.5 text-xs text-slate-400">
                <a href="{{ route('achievements.index') }}" class="text-blue-400 hover:text-blue-300">View all milestones →</a>
            </p>
        </div>
    </div>

    <!-- Main Two-Column Grid -->
    <div class="mt-6 grid gap-6 lg:grid-cols-12">
        <!-- Left 7 cols: Quick Add + Focus Tasks + 7-Day XP Chart -->
        <div class="min-w-0 space-y-6 lg:col-span-7">
            <!-- Quick Add Task -->
            <div class="qb-card p-5">
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-slate-300">Quick-Add Task</h3>
                    <span class="rounded-md border border-amber-500/30 bg-amber-500/10 px-2 py-0.5 text-xs font-semibold text-amber-300">
                        XP Decided on Admin Review
                    </span>
                </div>

                <form method="POST" action="{{ route('tasks.store') }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="from_dashboard" value="1">
                    <div class="flex flex-col gap-2.5 sm:flex-row">
                        <input type="text" name="title" required maxlength="180" placeholder="What needs to be accomplished?" class="qb-input flex-1">
                        <button type="submit" class="qb-btn-primary shrink-0">
                            <x-icon name="plus" class="h-4 w-4" />
                            <span>Add Task</span>
                        </button>
                    </div>
                    <div class="grid gap-2.5 sm:grid-cols-4">
                        <select name="priority" class="qb-input py-1.5 text-xs">
                            @foreach (\App\Enums\TaskPriority::cases() as $p)
                                <option value="{{ $p->value }}" @selected($p === \App\Enums\TaskPriority::Medium)>{{ $p->label() }} Priority</option>
                            @endforeach
                        </select>
                        <select name="category_id" class="qb-input py-1.5 text-xs">
                            <option value="">No category</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                        <select name="project_id" class="qb-input py-1.5 text-xs">
                            <option value="">No project</option>
                            @foreach ($projects as $proj)
                                <option value="{{ $proj->id }}">{{ $proj->name }}</option>
                            @endforeach
                        </select>
                        <input type="datetime-local" name="due_at" class="qb-input py-1.5 text-xs" title="Optional due date">
                    </div>
                </form>
            </div>

            <!-- Focus / Today's Tasks -->
            <div class="qb-card p-5">
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-semibold text-white">Focus Tasks</h3>
                        <p class="text-xs text-slate-400">Submit proof of completion for administrator verification &amp; XP</p>
                    </div>
                    <a href="{{ route('tasks.index') }}" class="text-xs font-medium text-blue-400 hover:text-blue-300">All tasks →</a>
                </div>

                @if ($focusTasks->isEmpty())
                    <x-empty-state icon="tasks" title="All caught up!" description="You have no pending tasks right now. Add a new task above to keep your streak alive." />
                @else
                    <div class="divide-y divide-slate-800/80">
                        @foreach ($focusTasks as $task)
                            <div class="flex flex-col gap-3 py-3.5 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('tasks.show', $task) }}" class="truncate text-sm font-medium text-white hover:text-blue-300">
                                            {{ $task->title }}
                                        </a>
                                        <span class="inline-flex items-center rounded border px-1.5 py-0.5 text-[11px] font-medium {{ $task->priority->badgeClasses() }}">
                                            {{ $task->priority->label() }}
                                        </span>
                                        <span class="inline-flex items-center rounded border px-1.5 py-0.5 text-[11px] font-medium {{ $task->status->badgeClasses() }}">
                                            {{ $task->status->label() }}
                                        </span>
                                    </div>
                                    <div class="mt-1 flex flex-wrap items-center gap-3 text-xs text-slate-400">
                                        <span class="font-medium text-amber-300">XP on Admin Review</span>
                                        @if ($task->category)
                                            <span>{{ $task->category->name }}</span>
                                        @endif
                                        @if ($task->project)
                                            <span class="text-blue-300/90">{{ $task->project->name }}</span>
                                        @endif
                                        @if ($task->due_at)
                                            <span class="{{ $task->isOverdue() ? 'font-semibold text-rose-300' : '' }}">
                                                Due {{ $task->due_at->copy()->setTimezone($tz)->format('M j, g:i A') }}
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex shrink-0 items-center gap-2">
                                    <a href="{{ route('tasks.show', $task) }}#submit-proof" class="qb-btn-teal px-3 py-1.5 text-xs">
                                        <x-icon name="check" class="h-3.5 w-3.5" />
                                        <span>{{ $task->isRejected() ? 'Resubmit Proof' : 'Submit Proof' }}</span>
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- 7-Day XP Analytics Chart -->
            <div class="qb-card p-5">
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-semibold text-white">7-Day XP Velocity</h3>
                        <p class="text-xs text-slate-400">XP recorded in your ledger ({{ $tz }})</p>
                    </div>
                    <a href="{{ route('profile.edit') }}#xp-ledger" class="text-xs font-medium text-blue-400 hover:text-blue-300">Full XP ledger →</a>
                </div>
                <div class="h-52">
                    <canvas id="userXpChart" aria-label="7-day XP chart"></canvas>
                </div>
            </div>
        </div>

        <!-- Right 5 cols: Active Quests + Recent Achievements + Recent XP Ledger -->
        <div class="min-w-0 space-y-6 lg:col-span-5">
            <!-- Active Quests -->
            <div class="qb-card p-5">
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-semibold text-white">Active Quests</h3>
                        <p class="text-xs text-slate-400">Server-tracked daily &amp; weekly challenges</p>
                    </div>
                    <a href="{{ route('quests.index') }}" class="text-xs font-medium text-blue-400 hover:text-blue-300">All quests →</a>
                </div>

                @if ($activeQuests->isEmpty())
                    <x-empty-state icon="flag" title="No active quests" description="Check back soon for new daily and weekly challenges." />
                @else
                    <div class="space-y-3.5">
                        @foreach ($activeQuests as $uq)
                            @php $def = $uq->questDefinition; @endphp
                            <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-3.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <span class="inline-block rounded bg-blue-500/15 px-1.5 py-0.5 text-[10px] font-semibold uppercase text-blue-300">
                                            {{ $def->period_type->label() }}
                                        </span>
                                        <h4 class="mt-1 text-sm font-semibold text-white">{{ $def->title }}</h4>
                                    </div>
                                    <span class="shrink-0 rounded-md border border-amber-500/30 bg-amber-500/10 px-2 py-0.5 text-xs font-semibold text-amber-300">
                                        +{{ $def->xp_reward }} XP
                                    </span>
                                </div>

                                <div class="mt-3">
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="text-slate-400">{{ $uq->progress }} / {{ $def->target_count }}</span>
                                        @if ($uq->isCompleted())
                                            <span class="font-semibold text-teal-300">Completed ✓</span>
                                        @else
                                            <span class="text-slate-400">{{ $uq->progressPercent() }}%</span>
                                        @endif
                                    </div>
                                    <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-slate-800">
                                        <div class="h-full rounded-full {{ $uq->isCompleted() ? 'bg-teal-400' : 'bg-blue-500' }}"
                                             style="width: {{ $uq->progressPercent() }}%"></div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Recent Achievements -->
            <div class="qb-card p-5">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-base font-semibold text-white">Recent Achievements</h3>
                    <a href="{{ route('achievements.index') }}" class="text-xs font-medium text-blue-400 hover:text-blue-300">View all →</a>
                </div>

                @if ($recentAchievements->isEmpty())
                    <p class="text-sm text-slate-400">Complete tasks and keep your streak going to unlock achievements.</p>
                @else
                    <div class="space-y-3">
                        @foreach ($recentAchievements as $ua)
                            <div class="flex items-center gap-3 rounded-xl border border-amber-500/20 bg-amber-500/5 p-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-amber-500/15 text-amber-300">
                                    <x-icon :name="$ua->achievementDefinition->icon" class="h-5 w-5" />
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-amber-100">{{ $ua->achievementDefinition->name }}</p>
                                    <p class="truncate text-xs text-slate-400">Unlocked {{ $ua->unlocked_at->copy()->setTimezone($tz)->format('M j, Y') }}</p>
                                </div>
                                @if ($ua->achievementDefinition->xp_bonus > 0)
                                    <span class="text-xs font-semibold text-amber-300">+{{ $ua->achievementDefinition->xp_bonus }} XP</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Recent XP Ledger -->
            <div class="qb-card p-5">
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="text-base font-semibold text-white">Recent XP Activity</h3>
                    <span class="text-xs text-slate-500">Immutable ledger</span>
                </div>
                @if ($recentXp->isEmpty())
                    <p class="text-sm text-slate-400">No XP entries recorded yet.</p>
                @else
                    <ul class="divide-y divide-slate-800/80 text-sm">
                        @foreach ($recentXp as $tx)
                            <li class="flex items-center justify-between gap-2 py-2.5 first:pt-0 last:pb-0">
                                <div class="min-w-0">
                                    <p class="truncate text-slate-200">{{ $tx->reason }}</p>
                                    <p class="text-xs text-slate-500">{{ $tx->created_at->copy()->setTimezone($tz)->diffForHumans() }}</p>
                                </div>
                                <span class="shrink-0 font-semibold {{ $tx->amount >= 0 ? 'text-teal-300' : 'text-rose-300' }}">
                                    {{ $tx->amount >= 0 ? '+' : '' }}{{ $tx->amount }} XP
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const canvas = document.getElementById('userXpChart');
            if (!canvas || !window.Chart) return;
            const data = @js($xpChart);
            new window.Chart(canvas, {
                type: 'bar',
                data: {
                    labels: data.labels,
                    datasets: [{
                        label: 'XP Earned',
                        data: data.values,
                        backgroundColor: 'rgba(20, 184, 166, 0.55)',
                        borderColor: '#14b8a6',
                        borderWidth: 1,
                        borderRadius: 6,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { color: '#94a3b8', precision: 0 },
                            grid: { color: 'rgba(148, 163, 184, 0.1)' }
                        },
                        x: {
                            ticks: { color: '#94a3b8' },
                            grid: { display: false }
                        }
                    }
                }
            });
        });
    </script>
</x-app-layout>
