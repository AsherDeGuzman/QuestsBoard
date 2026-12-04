<x-app-layout title="Admin · Achievements">
    <div class="mb-6 flex items-center justify-between gap-3">
        <p class="text-sm text-slate-400">Define milestone badges and optional one-time XP bonuses.</p>
        <a href="{{ route('admin.achievements.create') }}" class="qb-btn-primary">
            <x-icon name="plus" class="h-4 w-4" />
            <span>New Achievement</span>
        </a>
    </div>

    <div class="qb-card overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-800 text-left text-sm">
            <thead class="bg-slate-900/60 text-xs uppercase text-slate-400">
                <tr>
                    <th class="px-5 py-3.5">Achievement</th>
                    <th class="px-5 py-3.5">Criteria</th>
                    <th class="px-5 py-3.5">Bonus XP</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5">Unlocked By</th>
                    <th class="px-5 py-3.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/80">
                @forelse ($achievements as $ach)
                    <tr class="hover:bg-slate-800/30">
                        <td class="px-5 py-3.5">
                            <div class="flex items-center gap-3">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-amber-500/30 bg-amber-500/10 text-amber-300">
                                    <x-icon :name="$ach->icon" class="h-4 w-4" />
                                </div>
                                <div>
                                    <div class="font-semibold text-white">{{ $ach->name }}</div>
                                    <div class="text-xs text-slate-400">{{ $ach->description }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-3.5 text-xs text-slate-300">
                            {{ $ach->criteria_type->label() }} ≥ <strong>{{ $ach->threshold }}</strong>
                        </td>
                        <td class="px-5 py-3.5 font-semibold text-teal-300">+{{ $ach->xp_bonus }} XP</td>
                        <td class="px-5 py-3.5">
                            <span class="rounded border px-2 py-0.5 text-xs font-semibold {{ $ach->is_active ? 'border-teal-500/40 bg-teal-500/15 text-teal-300' : 'border-slate-700 bg-slate-800 text-slate-400' }}">
                                {{ $ach->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-xs text-slate-300">{{ $ach->user_achievements_count }} users</td>
                        <td class="px-5 py-3.5 text-right">
                            <div class="inline-flex gap-2">
                                <a href="{{ route('admin.achievements.edit', $ach) }}" class="qb-btn-secondary px-2.5 py-1 text-xs">Edit</a>
                                <form method="POST" action="{{ route('admin.achievements.destroy', $ach) }}"
                                      onsubmit="return confirm('Remove achievement &quot;{{ addslashes($ach->name) }}&quot;? Already-earned badges will be deactivated instead of deleted.');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="qb-btn-danger px-2.5 py-1 text-xs">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-8 text-center text-slate-400">No achievements configured.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-5">{{ $achievements->links() }}</div>
</x-app-layout>
