<x-app-layout title="Admin · Task Reviews">
    @php $tz = auth()->user()->timezone ?: 'UTC'; @endphp

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-xl font-bold text-white">Task Proof &amp; XP Review Queue</h2>
            <p class="mt-1 text-sm text-slate-400">
                Inspect user-submitted completion proof (images and files), decide whether each task is completed, and assign the exact XP earned.
            </p>
        </div>

        <div class="inline-flex flex-wrap gap-1.5 rounded-xl border border-slate-800 bg-slate-900/80 p-1 text-xs font-semibold">
            @php
                $tabs = [
                    'pending_review' => ['label' => 'Pending Review', 'count' => $counts['pending_review'], 'active' => 'bg-amber-500/20 text-amber-200 ring-1 ring-amber-500/40'],
                    'completed' => ['label' => 'Approved', 'count' => $counts['completed'], 'active' => 'bg-teal-500/20 text-teal-200 ring-1 ring-teal-500/40'],
                    'rejected' => ['label' => 'Needs Revision', 'count' => $counts['rejected'], 'active' => 'bg-rose-500/20 text-rose-200 ring-1 ring-rose-500/40'],
                    'all' => ['label' => 'All Reviewed', 'count' => $counts['pending_review'] + $counts['completed'] + $counts['rejected'], 'active' => 'bg-blue-600 text-white'],
                ];
            @endphp
            @foreach ($tabs as $key => $tab)
                <a href="{{ route('admin.task-reviews.index', array_merge(request()->except('page'), ['status' => $key])) }}"
                   class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 transition-colors {{ $statusFilter === $key ? $tab['active'] : 'text-slate-400 hover:text-white' }}">
                    <span>{{ $tab['label'] }}</span>
                    <span class="rounded-full bg-slate-950/60 px-1.5 py-0.5 text-[10px]">{{ $tab['count'] }}</span>
                </a>
            @endforeach
        </div>
    </div>

    <!-- Search & Priority Filter -->
    <form method="GET" action="{{ route('admin.task-reviews.index') }}" class="qb-card mb-6 p-4">
        <input type="hidden" name="status" value="{{ $statusFilter }}">
        <div class="grid gap-3 sm:grid-cols-3">
            <input type="text"
                   name="q"
                   value="{{ request('q') }}"
                   placeholder="Search task title, description, or user..."
                   class="qb-input text-xs sm:col-span-2">
            <div class="flex gap-2">
                <select name="priority" class="qb-input flex-1 text-xs">
                    <option value="">All priorities</option>
                    @foreach (\App\Enums\TaskPriority::cases() as $p)
                        <option value="{{ $p->value }}" @selected(request('priority') === $p->value)>{{ $p->label() }}</option>
                    @endforeach
                </select>
                <button type="submit" class="qb-btn-primary px-3 py-1.5 text-xs">Filter</button>
                @if (request()->filled('q') || request()->filled('priority'))
                    <a href="{{ route('admin.task-reviews.index', ['status' => $statusFilter]) }}" class="qb-btn-secondary px-3 py-1.5 text-xs">Reset</a>
                @endif
            </div>
        </div>
    </form>

    @if ($tasks->isEmpty())
        <x-empty-state icon="clipboard"
                       title="No tasks in this review queue"
                       description="{{ $statusFilter === 'pending_review' ? 'All submitted tasks have been reviewed! Check back when users submit new completion proof.' : 'No tasks match your current filters.' }}" />
    @else
        <div class="qb-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-800 text-left text-sm">
                    <thead class="bg-slate-900/70 text-xs uppercase text-slate-400">
                        <tr>
                            <th class="px-5 py-3.5">Task &amp; Submitter</th>
                            <th class="px-5 py-3.5">Priority &amp; Status</th>
                            <th class="px-5 py-3.5">Proof</th>
                            <th class="px-5 py-3.5">Submitted</th>
                            <th class="px-5 py-3.5">XP Awarded</th>
                            <th class="px-5 py-3.5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @foreach ($tasks as $task)
                            <tr class="hover:bg-slate-800/30">
                                <td class="px-5 py-4">
                                    <a href="{{ route('admin.task-reviews.show', $task) }}" class="font-semibold text-white hover:text-blue-300">
                                        {{ $task->title }}
                                    </a>
                                    <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-slate-400">
                                        <span class="font-medium text-slate-300">{{ $task->user->name }}</span>
                                        <span>{{ '@'.$task->user->username }}</span>
                                        @if ($task->category)
                                            <span>· {{ $task->category->name }}</span>
                                        @endif
                                    </div>
                                    @if ($task->submission_note)
                                        <p class="mt-1 text-xs text-slate-500">
                                            “{{ \Illuminate\Support\Str::limit($task->submission_note, 90) }}”
                                        </p>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="inline-flex rounded border px-2 py-0.5 text-[11px] font-semibold {{ $task->status->badgeClasses() }}">
                                            {{ $task->status->label() }}
                                        </span>
                                        <span class="inline-flex rounded border px-2 py-0.5 text-[11px] font-semibold {{ $task->priority->badgeClasses() }}">
                                            {{ $task->priority->label() }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-xs text-slate-300">
                                    <span class="inline-flex items-center gap-1 rounded-md border border-slate-700 bg-slate-900 px-2 py-1 font-medium">
                                        <x-icon name="clipboard" class="h-3.5 w-3.5 text-blue-400" />
                                        {{ $task->proofs_count }} {{ \Illuminate\Support\Str::plural('file', $task->proofs_count) }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-xs text-slate-400">
                                    {{ $task->submitted_at ? $task->submitted_at->copy()->setTimezone($tz)->diffForHumans() : '—' }}
                                </td>
                                <td class="px-5 py-4 text-sm font-semibold">
                                    @if ($task->xp_reward !== null)
                                        <span class="text-teal-300">+{{ $task->xp_reward }} XP</span>
                                    @else
                                        <span class="text-xs font-medium text-amber-300">Awaiting decision</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <a href="{{ route('admin.task-reviews.show', $task) }}"
                                       class="{{ $task->isPendingReview() ? 'qb-btn-primary' : 'qb-btn-secondary' }} px-3 py-1.5 text-xs">
                                        {{ $task->isPendingReview() ? 'Review & Decide' : 'Inspect' }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-5">
            {{ $tasks->links() }}
        </div>
    @endif
</x-app-layout>
