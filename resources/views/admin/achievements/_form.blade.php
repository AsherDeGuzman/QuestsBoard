<div class="space-y-5">
    <div>
        <label for="name" class="qb-label">Achievement Name <span class="text-rose-400">*</span></label>
        <input id="name" name="name" type="text" required maxlength="120" value="{{ old('name', $achievement->name ?? '') }}" class="qb-input" placeholder="e.g., Century Club">
    </div>

    <div>
        <label for="description" class="qb-label">Description <span class="text-rose-400">*</span></label>
        <textarea id="description" name="description" rows="3" required class="qb-input">{{ old('description', $achievement->description ?? '') }}</textarea>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="criteria_type" class="qb-label">Criteria Type</label>
            <select id="criteria_type" name="criteria_type" class="qb-input">
                @foreach (\App\Enums\AchievementCriteriaType::cases() as $ct)
                    <option value="{{ $ct->value }}" @selected(old('criteria_type', isset($achievement) ? $achievement->criteria_type->value : 'tasks_completed') === $ct->value)>{{ $ct->label() }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="icon" class="qb-label">Icon</label>
            <select id="icon" name="icon" class="qb-input">
                @foreach (\App\Models\AchievementDefinition::ALLOWED_ICONS as $key => $label)
                    <option value="{{ $key }}" @selected(old('icon', $achievement->icon ?? 'trophy') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="threshold" class="qb-label">Threshold</label>
            <input id="threshold" name="threshold" type="number" min="1" max="1000000" required value="{{ old('threshold', $achievement->threshold ?? 1) }}" class="qb-input">
        </div>
        <div>
            <label for="xp_bonus" class="qb-label">Bonus XP (optional)</label>
            <input id="xp_bonus" name="xp_bonus" type="number" min="0" max="5000" required value="{{ old('xp_bonus', $achievement->xp_bonus ?? 50) }}" class="qb-input">
        </div>
    </div>

    <label class="flex items-center gap-2 text-sm text-slate-300">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $achievement->is_active ?? true)) class="h-4 w-4 rounded border-slate-700 bg-slate-900 text-blue-600">
        <span>Active (evaluated automatically for users)</span>
    </label>
</div>
