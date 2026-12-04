<x-app-layout :title="$project->name">
    @php
        $pct = $project->progressPercentage();
        $tz = auth()->user()->timezone ?: 'UTC';
    @endphp

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('projects.index') }}" class="text-sm text-slate-400 hover:text-white">← Back to Projects</a>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('tasks.create', ['project_id' => $project->id]) }}" class="qb-btn-primary">
                <x-icon name="plus" class="h-4 w-4" />
                <span>Add Task to Project</span>
            </a>
            <a href="{{ route('projects.edit', $project) }}" class="qb-btn-secondary">Edit Project</a>
            <form method="POST" action="{{ route('projects.destroy', $project) }}"
                  onsubmit="return confirm('Delete project &quot;{{ addslashes($project->name) }}&quot;? Linked tasks will NOT be deleted—they will simply become unassigned.');">
                @csrf @method('DELETE')
                <button type="submit" class="qb-btn-danger">Delete</button>
            </form>
        </div>
    </div>

    <div class="qb-card mb-6 p-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <div class="flex items-center gap-2.5">
                    <h2 class="text-2xl font-bold text-white">{{ $project->name }}</h2>
                    <span class="rounded border px-2.5 py-0.5 text-xs font-semibold {{ $project->status->badgeClasses() }}">
                        {{ $project->status->label() }}
                    </span>
                </div>
                <p class="mt-2 max-w-3xl text-sm text-slate-300">{{ $project->description ?: 'No project description.' }}</p>
                <div class="mt-3 flex flex-wrap gap-4 text-xs text-slate-400">
                    @if ($project->starts_at)
                        <span>Start: {{ $project->starts_at->format('M j, Y') }}</span>
                    @endif
                    @if ($project->ends_at)
                        <span>Target End: {{ $project->ends_at->format('M j, Y') }}</span>
                    @endif
                </div>
            </div>

            <div class="w-full sm:w-64">
                <div class="flex justify-between text-xs">
                    <span class="text-slate-400">{{ $project->completed_tasks_count }} / {{ $project->tasks_count }} Completed</span>
                    <span class="font-bold text-teal-300">{{ $pct }}%</span>
                </div>
                <div class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-slate-800">
                    <div class="h-full rounded-full bg-gradient-to-r from-blue-500 to-teal-400" style="width: {{ $pct }}%"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="qb-card overflow-hidden">
        <div class="border-b border-slate-800 px-5 py-3.5">
            <h3 class="text-sm font-semibold text-white">Project Tasks</h3>
        </div>
        @if ($tasks->isEmpty())
            <div class="p-6">
                <x-empty-state icon="tasks" title="No tasks in this project yet" description="Add your first task to start tracking progress." :actionUrl="route('tasks.create', ['project_id' => $project->id])" actionLabel="Add Task" />
            </div>
        @else
            <div class="divide-y divide-slate-800/80">
                @foreach ($tasks as $task)
                    <div class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('tasks.show', $task) }}" class="text-sm font-semibold {{ $task->isCompleted() ? 'text-slate-400 line-through' : 'text-white hover:text-blue-300' }}">
                                    {{ $task->title }}
                                </a>
                                <span class="rounded border px-1.5 py-0.5 text-[11px] {{ $task->status->badgeClasses() }}">{{ $task->status->label() }}</span>
                                <span class="rounded border px-1.5 py-0.5 text-[11px] {{ $task->priority->badgeClasses() }}">{{ $task->priority->label() }}</span>
                                @if ($task->xp_reward !== null)
                                    <span class="text-xs font-semibold text-teal-300">+{{ $task->xp_reward }} XP</span>
                                @else
                                    <span class="text-xs font-semibold text-amber-300">XP on Review</span>
                                @endif
                            </div>
                            @if ($task->due_at)
                                <p class="mt-1 text-xs text-slate-400">Due {{ $task->due_at->copy()->setTimezone($tz)->format('M j, Y g:i A') }}</p>
                            @endif
                        </div>
                        <div class="flex items-center gap-2">
                            @if ($task->canSubmitForReview())
                                <a href="{{ route('tasks.show', $task) }}#submit-proof" class="qb-btn-teal px-3 py-1.5 text-xs">
                                    {{ $task->isRejected() ? 'Resubmit Proof' : 'Submit Proof' }}
                                </a>
                            @endif
                            <a href="{{ route('tasks.show', $task) }}" class="qb-btn-secondary px-2.5 py-1.5 text-xs">View</a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="mt-5">{{ $tasks->links() }}</div>
</x-app-layout>
