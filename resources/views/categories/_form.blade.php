<div class="space-y-5">
    <div>
        <label for="name" class="qb-label">Category Name <span class="text-rose-400">*</span></label>
        <input id="name" name="name" type="text" required maxlength="80" value="{{ old('name', $category->name ?? '') }}" class="qb-input" placeholder="e.g., Research, Side Quests">
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="color" class="qb-label">Color Theme</label>
            <select id="color" name="color" class="qb-input">
                @foreach (\App\Models\Category::ALLOWED_COLORS as $key => $meta)
                    <option value="{{ $key }}" @selected(old('color', $category->color ?? 'blue') === $key)>{{ $meta['label'] }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="icon" class="qb-label">Icon</label>
            <select id="icon" name="icon" class="qb-input">
                @foreach (\App\Models\Category::ALLOWED_ICONS as $key => $label)
                    <option value="{{ $key }}" @selected(old('icon', $category->icon ?? 'folder') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>
