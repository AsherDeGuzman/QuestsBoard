@php
    $tz = auth()->user()->timezone ?: 'UTC';
    $defaultPriority = old('priority', isset($task) ? $task->priority->value : 'medium');
    $defaultDue = old('due_at', isset($task) && $task->due_at ? $task->due_at->copy()->setTimezone($tz)->format('Y-m-d\TH:i') : '');
@endphp

<div class="space-y-5" x-data="{ priority: '{{ $defaultPriority }}', xpMap: @js($priorityXpMap) }">
    <div>
        <label for="title" class="qb-label">Task Title <span class="text-rose-400">*</span></label>
        <input id="title" name="title" type="text" required maxlength="180" value="{{ old('title', $task->title ?? '') }}" class="qb-input" placeholder="e.g., Complete database normalization lab">
    </div>

    <div>
        <label for="description" class="qb-label">Description</label>
        <textarea id="description" name="description" rows="4" class="qb-input" placeholder="Optional details, acceptance criteria, or subtasks...">{{ old('description', $task->description ?? '') }}</textarea>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <div class="flex items-center justify-between">
                <label for="priority" class="qb-label">Priority <span class="text-rose-400">*</span></label>
                <span class="mb-1.5 rounded bg-teal-500/15 px-2 py-0.5 text-xs font-semibold text-teal-300">
                    Server XP: +<span x-text="xpMap[priority] ?? 20"></span> XP
                </span>
            </div>
            <select id="priority" name="priority" x-model="priority" class="qb-input">
                @foreach (\App\Enums\TaskPriority::cases() as $p)
                    <option value="{{ $p->value }}">{{ $p->label() }} (+{{ $priorityXpMap[$p->value] ?? $p->defaultXp() }} XP)</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-slate-500">XP reward is calculated server-side from priority settings.</p>
        </div>

        <div>
            <label for="status" class="qb-label">Status</label>
            <select id="status" name="status" class="qb-input" @disabled(isset($task) && $task->isCompleted())>
                @php
                    $statuses = isset($task)
                        ? [\App\Enums\TaskStatus::Pending, \App\Enums\TaskStatus::InProgress, \App\Enums\TaskStatus::Archived]
                        : [\App\Enums\TaskStatus::Pending, \App\Enums\TaskStatus::InProgress];
                @endphp
                @foreach ($statuses as $s)
                    <option value="{{ $s->value }}" @selected(old('status', isset($task) ? $task->status->value : 'pending') === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </select>
            @if (isset($task) && $task->isCompleted())
                <p class="mt-1 text-xs text-teal-400">Completed tasks use the dedicated Reopen action.</p>
            @endif
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="category_id" class="qb-label">Category</label>
            <select id="category_id" name="category_id" class="qb-input">
                <option value="">Uncategorized</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" @selected((string) old('category_id', $task->category_id ?? '') === (string) $cat->id)>
                        {{ $cat->name }}{{ $cat->isGlobal() ? ' (Global)' : '' }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="project_id" class="qb-label">Project</label>
            <select id="project_id" name="project_id" class="qb-input">
                <option value="">No project</option>
                @foreach ($projects as $proj)
                    <option value="{{ $proj->id }}" @selected((string) old('project_id', $task->project_id ?? request('project_id', '')) === (string) $proj->id)>
                        {{ $proj->name }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="due_at" class="qb-label">Due Date &amp; Time ({{ $tz }})</label>
            <input id="due_at" name="due_at" type="datetime-local" value="{{ $defaultDue }}" class="qb-input">
        </div>

        <div>
            <label for="estimated_minutes" class="qb-label">Estimated Minutes</label>
            <input id="estimated_minutes" name="estimated_minutes" type="number" min="1" max="1440" value="{{ old('estimated_minutes', $task->estimated_minutes ?? '') }}" class="qb-input" placeholder="e.g., 45">
        </div>
    </div>
</div>
