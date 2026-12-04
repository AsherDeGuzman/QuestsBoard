<div class="space-y-5">
    <div>
        <label for="name" class="qb-label">Project Name <span class="text-rose-400">*</span></label>
        <input id="name" name="name" type="text" required maxlength="120" value="{{ old('name', $project->name ?? '') }}" class="qb-input" placeholder="e.g., Final Semester Capstone">
    </div>

    <div>
        <label for="description" class="qb-label">Description</label>
        <textarea id="description" name="description" rows="4" class="qb-input" placeholder="Outline the scope and milestones for this project...">{{ old('description', $project->description ?? '') }}</textarea>
    </div>

    <div>
        <label for="status" class="qb-label">Status</label>
        <select id="status" name="status" class="qb-input">
            @foreach (\App\Enums\ProjectStatus::cases() as $ps)
                <option value="{{ $ps->value }}" @selected(old('status', isset($project) ? $project->status->value : 'active') === $ps->value)>{{ $ps->label() }}</option>
            @endforeach
        </select>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="starts_at" class="qb-label">Start Date</label>
            <input id="starts_at" name="starts_at" type="date" value="{{ old('starts_at', isset($project) && $project->starts_at ? $project->starts_at->format('Y-m-d') : '') }}" class="qb-input">
        </div>
        <div>
            <label for="ends_at" class="qb-label">Target End Date</label>
            <input id="ends_at" name="ends_at" type="date" value="{{ old('ends_at', isset($project) && $project->ends_at ? $project->ends_at->format('Y-m-d') : '') }}" class="qb-input">
        </div>
    </div>
</div>
