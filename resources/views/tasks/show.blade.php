<x-app-layout :title="$task->title">
    @php $tz = auth()->user()->timezone ?: 'UTC'; @endphp

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('tasks.index') }}" class="text-sm font-medium text-slate-400 hover:text-white">← Back to Tasks</a>

        <div class="flex flex-wrap items-center gap-2">
            @if ($task->status === \App\Enums\TaskStatus::Pending)
                <form method="POST" action="{{ route('tasks.start', $task) }}">
                    @csrf @method('PATCH')
                    <button type="submit" class="qb-btn-secondary">Start Working</button>
                </form>
            @endif

            @if (! $task->isCompleted() && ! $task->isArchived())
                <form method="POST" action="{{ route('tasks.complete', $task) }}">
                    @csrf @method('PATCH')
                    <button type="submit" class="qb-btn-teal">
                        <x-icon name="check" class="h-4 w-4" />
                        <span>Mark Completed (+{{ $task->xp_reward }} XP)</span>
                    </button>
                </form>
            @else
                <form method="POST" action="{{ route('tasks.reopen', $task) }}">
                    @csrf @method('PATCH')
                    <button type="submit" class="qb-btn-secondary">Reopen Task</button>
                </form>
            @endif

            @if (! $task->isArchived())
                <form method="POST" action="{{ route('tasks.archive', $task) }}">
                    @csrf @method('PATCH')
                    <button type="submit" class="qb-btn-secondary">Archive</button>
                </form>
            @endif

            <a href="{{ route('tasks.edit', $task) }}" class="qb-btn-primary">Edit</a>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-12">
        <div class="space-y-6 lg:col-span-8">
            <div class="qb-card p-6">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="inline-flex rounded border px-2.5 py-0.5 text-xs font-semibold {{ $task->status->badgeClasses() }}">
                        {{ $task->status->label() }}
                    </span>
                    <span class="inline-flex rounded border px-2.5 py-0.5 text-xs font-semibold {{ $task->priority->badgeClasses() }}">
                        {{ $task->priority->label() }} Priority
                    </span>
                    <span class="inline-flex rounded border border-teal-500/40 bg-teal-500/15 px-2.5 py-0.5 text-xs font-semibold text-teal-300">
                        +{{ $task->xp_reward }} XP Reward
                    </span>
                </div>

                <h2 class="mt-4 text-2xl font-bold text-white">{{ $task->title }}</h2>

                <div class="mt-4 whitespace-pre-line text-sm leading-relaxed text-slate-300">
                    {{ $task->description ?: 'No description provided for this task.' }}
                </div>
            </div>

            <!-- Progression Feedback Card -->
            <div class="qb-card p-6">
                <h3 class="text-sm font-semibold uppercase tracking-wider text-slate-300">XP &amp; Progression Audit</h3>
                @if ($xpEntry)
                    <div class="mt-3 flex items-center justify-between rounded-xl border border-teal-500/30 bg-teal-500/10 p-4">
                        <div>
                            <p class="text-sm font-semibold text-teal-200">XP Reward Recorded in Ledger</p>
                            <p class="mt-0.5 text-xs text-teal-300/80">
                                Awarded on {{ $xpEntry->created_at->copy()->setTimezone($tz)->format('M j, Y g:i A') }}
                                · Key: <code class="text-teal-200">{{ $xpEntry->idempotency_key }}</code>
                            </p>
                        </div>
                        <span class="text-lg font-bold text-teal-300">+{{ $xpEntry->amount }} XP</span>
                    </div>
                    <p class="mt-2.5 text-xs text-slate-400">
                        Idempotency rule: if this task is reopened and completed again, no duplicate XP will be awarded.
                    </p>
                @else
                    <p class="mt-2 text-sm text-slate-400">
                        Completing this task for the first time will atomically award <strong class="text-teal-300">+{{ $task->xp_reward }} XP</strong>, update your daily streak, advance eligible quests, and check achievements.
                    </p>
                @endif
            </div>
        </div>

        <div class="space-y-6 lg:col-span-4">
            <div class="qb-card p-5">
                <h3 class="text-sm font-semibold uppercase tracking-wider text-slate-300">Task Details</h3>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-400">Category</dt>
                        <dd class="font-medium text-slate-200">{{ $task->category?->name ?? 'Uncategorized' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-400">Project</dt>
                        <dd class="font-medium text-slate-200">
                            @if ($task->project)
                                <a href="{{ route('projects.show', $task->project) }}" class="text-blue-400 hover:underline">{{ $task->project->name }}</a>
                            @else
                                None
                            @endif
                        </dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-400">Due Date</dt>
                        <dd class="font-medium {{ $task->isOverdue() ? 'text-rose-300' : 'text-slate-200' }}">
                            {{ $task->due_at ? $task->due_at->copy()->setTimezone($tz)->format('M j, Y g:i A') : 'No due date' }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-400">Estimated Effort</dt>
                        <dd class="font-medium text-slate-200">{{ $task->estimated_minutes ? $task->estimated_minutes.' min' : 'Not set' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-400">Completed At</dt>
                        <dd class="font-medium text-slate-200">
                            {{ $task->completed_at ? $task->completed_at->copy()->setTimezone($tz)->format('M j, Y g:i A') : '—' }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-400">Created</dt>
                        <dd class="text-slate-300">{{ $task->created_at->copy()->setTimezone($tz)->format('M j, Y') }}</dd>
                    </div>
                </dl>
            </div>

            <div class="qb-card border-rose-500/20 p-5">
                <h3 class="text-sm font-semibold text-rose-300">Danger Zone</h3>
                <p class="mt-1 text-xs text-slate-400">Deleting a task removes it from your board, while preserving any previously earned XP ledger entries.</p>
                <form method="POST" action="{{ route('tasks.destroy', $task) }}" class="mt-4"
                      onsubmit="return confirm('Delete this task permanently? Historical XP entries will be preserved.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="qb-btn-danger w-full text-xs">Delete Task</button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
