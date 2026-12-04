<div class="space-y-5">
    <div>
        <label for="title" class="qb-label">Challenge Title <span class="text-rose-400">*</span></label>
        <input id="title" name="title" type="text" required maxlength="160" value="{{ old('title', $quest->title ?? '') }}" class="qb-input" placeholder="e.g., Daily Focus: Complete 3 Tasks">
    </div>

    <div>
        <label for="description" class="qb-label">Description</label>
        <textarea id="description" name="description" rows="3" class="qb-input">{{ old('description', $quest->description ?? '') }}</textarea>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="period_type" class="qb-label">Period Type</label>
            <select id="period_type" name="period_type" class="qb-input">
                @foreach (\App\Enums\QuestPeriodType::cases() as $pt)
                    <option value="{{ $pt->value }}" @selected(old('period_type', isset($quest) ? $quest->period_type->value : 'daily') === $pt->value)>{{ $pt->label() }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="objective_type" class="qb-label">Objective Rule</label>
            <select id="objective_type" name="objective_type" class="qb-input">
                @foreach (\App\Enums\QuestObjectiveType::cases() as $ot)
                    <option value="{{ $ot->value }}" @selected(old('objective_type', isset($quest) ? $quest->objective_type->value : 'complete_tasks') === $ot->value)>{{ $ot->label() }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div>
            <label for="target_count" class="qb-label">Target Count</label>
            <input id="target_count" name="target_count" type="number" min="1" max="100" required value="{{ old('target_count', $quest->target_count ?? 3) }}" class="qb-input">
        </div>
        <div>
            <label for="xp_reward" class="qb-label">XP Reward</label>
            <input id="xp_reward" name="xp_reward" type="number" min="5" max="2000" required value="{{ old('xp_reward', $quest->xp_reward ?? 60) }}" class="qb-input">
        </div>
        <div>
            <label for="status" class="qb-label">Status</label>
            <select id="status" name="status" class="qb-input">
                @foreach (\App\Enums\QuestStatus::cases() as $qs)
                    <option value="{{ $qs->value }}" @selected(old('status', isset($quest) ? $quest->status->value : 'draft') === $qs->value)>{{ $qs->label() }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="starts_at" class="qb-label">Starts At (UTC)</label>
            <input id="starts_at" name="starts_at" type="datetime-local" value="{{ old('starts_at', isset($quest) && $quest->starts_at ? $quest->starts_at->utc()->format('Y-m-d\TH:i') : '') }}" class="qb-input">
        </div>
        <div>
            <label for="ends_at" class="qb-label">Ends At (UTC)</label>
            <input id="ends_at" name="ends_at" type="datetime-local" value="{{ old('ends_at', isset($quest) && $quest->ends_at ? $quest->ends_at->utc()->format('Y-m-d\TH:i') : '') }}" class="qb-input">
        </div>
    </div>
</div>
