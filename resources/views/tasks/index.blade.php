<x-app-layout title="Tasks">
    @php $tz = auth()->user()->timezone ?: 'UTC'; @endphp

    <!-- Illustrated Tasks Header Banner -->
    <div class="qb-card relative mb-5 overflow-hidden p-5 sm:p-6">
        <img src="{{ asset('images/banner-tasks.jpg') }}" alt="" aria-hidden="true"
             class="pointer-events-none absolute inset-0 h-full w-full object-cover object-right opacity-45">
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-[#0d1424] via-[#0d1424]/85 to-transparent"></div>

        <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold tracking-tight text-white">Task &amp; Focus Board</h2>
                <p class="mt-1 text-sm text-slate-300">Work on tasks, upload proof of completion, and submit them for administrator verification &amp; XP awards.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="inline-flex rounded-lg border border-slate-700/80 bg-[#0b1120]/85 p-1 backdrop-blur-xs">
                    <a href="{{ route('tasks.index', array_merge(request()->query(), ['view' => 'list'])) }}"
                       class="rounded-md px-3 py-1.5 text-xs font-semibold {{ $viewMode === 'list' ? 'bg-blue-600 text-white' : 'text-slate-300 hover:text-white' }}">
                        List View
                    </a>
                    <a href="{{ route('tasks.index', array_merge(request()->query(), ['view' => 'board'])) }}"
                       class="rounded-md px-3 py-1.5 text-xs font-semibold {{ $viewMode === 'board' ? 'bg-blue-600 text-white' : 'text-slate-300 hover:text-white' }}">
                        Board View
                    </a>
                </div>

                <a href="{{ route('tasks.create') }}" class="qb-btn-primary">
                    <x-icon name="plus" class="h-4 w-4" />
                    <span>Create Task</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <form method="GET" action="{{ route('tasks.index') }}" class="qb-card mb-6 p-4">
        <input type="hidden" name="view" value="{{ $viewMode }}">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search title or notes..." class="qb-input text-xs lg:col-span-2">

            <select name="status" class="qb-input text-xs">
                <option value="">Active statuses</option>
                @foreach (\App\Enums\TaskStatus::cases() as $s)
                    <option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </select>

            <select name="priority" class="qb-input text-xs">
                <option value="">All priorities</option>
                @foreach (\App\Enums\TaskPriority::cases() as $p)
                    <option value="{{ $p->value }}" @selected(request('priority') === $p->value)>{{ $p->label() }}</option>
                @endforeach
            </select>

            <select name="category_id" class="qb-input text-xs">
                <option value="">All categories</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" @selected((string) request('category_id') === (string) $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>

            <select name="project_id" class="qb-input text-xs">
                <option value="">All projects</option>
                @foreach ($projects as $proj)
                    <option value="{{ $proj->id }}" @selected((string) request('project_id') === (string) $proj->id)>{{ $proj->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="text-slate-400">Due:</span>
                @foreach (['' => 'Any', 'overdue' => 'Overdue', 'today' => 'Today', 'week' => 'Next 7 days'] as $val => $label)
                    <a href="{{ route('tasks.index', array_merge(request()->except('page'), ['due' => $val ?: null])) }}"
                       class="rounded-md border px-2.5 py-1 {{ request('due', '') === $val ? 'border-blue-500/50 bg-blue-500/15 text-blue-300' : 'border-slate-800 bg-slate-900 text-slate-400 hover:text-white' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('tasks.index', ['view' => $viewMode]) }}" class="qb-btn-secondary py-1.5 text-xs">Reset</a>
                <button type="submit" class="qb-btn-primary py-1.5 text-xs">Apply Filters</button>
            </div>
        </div>
    </form>

    @if ($viewMode === 'board')
        <!-- Kanban Board View -->
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach (\App\Enums\TaskStatus::cases() as $colStatus)
                @php $colTasks = $boardColumns[$colStatus->value] ?? collect(); @endphp
                <div class="qb-card flex flex-col p-4">
                    <div class="mb-3 flex items-center justify-between">
                        <span class="inline-flex items-center rounded border px-2 py-0.5 text-xs font-semibold {{ $colStatus->badgeClasses() }}">
                            {{ $colStatus->label() }}
                        </span>
                        <span class="text-xs font-medium text-slate-400">{{ $colTasks->count() }}</span>
                    </div>

                    <div class="space-y-3">
                        @forelse ($colTasks as $task)
                            <div class="rounded-xl border border-slate-800 bg-slate-900/80 p-3.5">
                                <a href="{{ route('tasks.show', $task) }}" class="block text-sm font-semibold text-white hover:text-blue-300">
                                    {{ $task->title }}
                                </a>
                                <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                    <span class="rounded border px-1.5 py-0.5 text-[10px] font-semibold {{ $task->priority->badgeClasses() }}">
                                        {{ $task->priority->label() }}
                                    </span>
                                    @if ($task->xp_reward !== null)
                                        <span class="rounded bg-teal-500/15 px-1.5 py-0.5 text-[10px] font-semibold text-teal-300">
                                            +{{ $task->xp_reward }} XP
                                        </span>
                                    @else
                                        <span class="rounded bg-amber-500/10 px-1.5 py-0.5 text-[10px] font-semibold text-amber-300">
                                            XP on Review
                                        </span>
                                    @endif
                                    @if ($task->proofs_count > 0)
                                        <span class="rounded bg-slate-800 px-1.5 py-0.5 text-[10px] text-slate-300">
                                            {{ $task->proofs_count }} {{ \Illuminate\Support\Str::plural('proof', $task->proofs_count) }}
                                        </span>
                                    @endif
                                </div>
                                @if ($task->due_at)
                                    <p class="mt-2 text-[11px] {{ $task->isOverdue() ? 'font-semibold text-rose-300' : 'text-slate-400' }}">
                                        Due {{ $task->due_at->copy()->setTimezone($tz)->format('M j, g:i A') }}
                                    </p>
                                @endif
                                <div class="mt-3 flex flex-wrap gap-1.5 border-t border-slate-800 pt-2.5">
                                    @if (in_array($task->status, [\App\Enums\TaskStatus::Pending, \App\Enums\TaskStatus::Rejected], true))
                                        <form method="POST" action="{{ route('tasks.start', $task) }}">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="rounded bg-slate-800 px-2 py-1 text-[11px] text-sky-300 hover:bg-slate-700">Start</button>
                                        </form>
                                    @endif
                                    @if ($task->canSubmitForReview())
                                        <a href="{{ route('tasks.show', $task) }}#submit-proof" class="rounded bg-teal-600/80 px-2 py-1 text-[11px] font-semibold text-white hover:bg-teal-500">
                                            {{ $task->isRejected() ? 'Resubmit Proof' : 'Submit Proof' }}
                                        </a>
                                    @elseif ($task->isPendingReview())
                                        <a href="{{ route('tasks.show', $task) }}" class="rounded bg-amber-500/20 px-2 py-1 text-[11px] font-semibold text-amber-300 hover:bg-amber-500/30">
                                            View Submission
                                        </a>
                                    @elseif ($task->isArchived())
                                        <form method="POST" action="{{ route('tasks.reopen', $task) }}">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="rounded bg-slate-800 px-2 py-1 text-[11px] text-slate-300 hover:bg-slate-700">Reopen</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="py-6 text-center text-xs text-slate-500">No tasks</p>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <!-- List View -->
        @if ($tasks->isEmpty())
            <x-empty-state icon="tasks" title="No matching tasks" description="Create a new task or adjust your filters to see your quests." :actionUrl="route('tasks.create')" actionLabel="Create Task" />
        @else
            <div class="qb-card overflow-hidden">
                <div class="divide-y divide-slate-800/80">
                    @foreach ($tasks as $task)
                        <div class="flex flex-col gap-3 p-4 transition-colors hover:bg-slate-800/30 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('tasks.show', $task) }}"
                                       class="text-sm font-semibold {{ $task->isCompleted() ? 'text-slate-400 line-through' : 'text-white hover:text-blue-300' }}">
                                        {{ $task->title }}
                                    </a>
                                    <span class="inline-flex rounded border px-1.5 py-0.5 text-[11px] font-medium {{ $task->status->badgeClasses() }}">
                                        {{ $task->status->label() }}
                                    </span>
                                    <span class="inline-flex rounded border px-1.5 py-0.5 text-[11px] font-medium {{ $task->priority->badgeClasses() }}">
                                        {{ $task->priority->label() }}
                                    </span>
                                    @if ($task->xp_reward !== null)
                                        <span class="rounded bg-teal-500/10 px-1.5 py-0.5 text-[11px] font-semibold text-teal-300">
                                            +{{ $task->xp_reward }} XP
                                        </span>
                                    @else
                                        <span class="rounded bg-amber-500/10 px-1.5 py-0.5 text-[11px] font-semibold text-amber-300">
                                            XP on Review
                                        </span>
                                    @endif
                                    @if ($task->proofs_count > 0)
                                        <span class="rounded bg-slate-800 px-1.5 py-0.5 text-[11px] text-slate-300">
                                            {{ $task->proofs_count }} {{ \Illuminate\Support\Str::plural('proof', $task->proofs_count) }}
                                        </span>
                                    @endif
                                </div>

                                <div class="mt-1.5 flex flex-wrap items-center gap-3 text-xs text-slate-400">
                                    @if ($task->category)
                                        @php $cStyle = $task->category->colorStyle(); @endphp
                                        <span class="inline-flex items-center gap-1 {{ $cStyle['text'] }}">
                                            <span class="h-1.5 w-1.5 rounded-full {{ $cStyle['dot'] }}"></span>
                                            {{ $task->category->name }}
                                        </span>
                                    @endif
                                    @if ($task->project)
                                        <a href="{{ route('projects.show', $task->project) }}" class="text-blue-300 hover:underline">
                                            {{ $task->project->name }}
                                        </a>
                                    @endif
                                    @if ($task->estimated_minutes)
                                        <span>~{{ $task->estimated_minutes }} min</span>
                                    @endif
                                    @if ($task->due_at)
                                        <span class="{{ $task->isOverdue() ? 'font-semibold text-rose-300' : '' }}">
                                            Due {{ $task->due_at->copy()->setTimezone($tz)->format('M j, Y g:i A') }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex shrink-0 flex-wrap items-center gap-2">
                                @if (in_array($task->status, [\App\Enums\TaskStatus::Pending, \App\Enums\TaskStatus::Rejected], true))
                                    <form method="POST" action="{{ route('tasks.start', $task) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="qb-btn-secondary px-2.5 py-1.5 text-xs">Start</button>
                                    </form>
                                @endif

                                @if ($task->canSubmitForReview())
                                    <a href="{{ route('tasks.show', $task) }}#submit-proof" class="qb-btn-teal px-3 py-1.5 text-xs">
                                        <x-icon name="check" class="h-3.5 w-3.5" />
                                        <span>{{ $task->isRejected() ? 'Resubmit Proof' : 'Submit Proof' }}</span>
                                    </a>
                                @elseif ($task->isPendingReview())
                                    <a href="{{ route('tasks.show', $task) }}" class="qb-btn-secondary px-2.5 py-1.5 text-xs text-amber-300">
                                        Awaiting Review
                                    </a>
                                @elseif ($task->isArchived())
                                    <form method="POST" action="{{ route('tasks.reopen', $task) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="qb-btn-secondary px-2.5 py-1.5 text-xs">Reopen</button>
                                    </form>
                                @endif

                                @if (! $task->isCompleted())
                                    <a href="{{ route('tasks.edit', $task) }}" class="qb-btn-secondary px-2.5 py-1.5 text-xs">Edit</a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-5">
                {{ $tasks->links() }}
            </div>
        @endif
    @endif
</x-app-layout>
