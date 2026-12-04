<x-app-layout title="Admin · Platform Settings">
    <div class="mx-auto max-w-2xl">
        <div class="qb-card p-6">
            <h2 class="text-lg font-bold text-white">Admin Task XP Guidelines &amp; Cap</h2>
            <p class="mt-1 text-sm text-slate-400">
                Configure suggested XP reference presets per priority and the maximum XP cap admins can award when reviewing submitted task proof. Changes are logged in the audit trail.
            </p>

            <form method="POST" action="{{ route('admin.settings.update') }}" class="mt-6 space-y-4">
                @csrf
                @method('PUT')

                @foreach ($definitions as $key => $meta)
                    <div>
                        <label for="{{ $key }}" class="qb-label">{{ ucwords(str_replace('_', ' ', $key)) }}</label>
                        <input id="{{ $key }}" name="{{ $key }}" type="number" min="1" max="1000" required
                               value="{{ old($key, $values[$key] ?? $meta['default']) }}" class="qb-input">
                        <p class="mt-1 text-xs text-slate-500">{{ $meta['description'] }}</p>
                    </div>
                @endforeach

                <div class="flex justify-end border-t border-slate-800 pt-5">
                    <button type="submit" class="qb-btn-primary">Save Settings</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
