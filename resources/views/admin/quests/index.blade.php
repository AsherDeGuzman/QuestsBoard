<x-app-layout title="Admin · Quests & Challenges">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.quests.index') }}"
               class="rounded-lg border px-3 py-1.5 text-xs font-medium {{ ! $status ? 'border-blue-500/50 bg-blue-500/15 text-blue-300' : 'border-slate-800 bg-slate-900 text-slate-400 hover:text-white' }}">
                All
            </a>
            @foreach (\App\Enums\QuestStatus::cases() as $qs)
                <a href="{{ route('admin.quests.index', ['status' => $qs->value]) }}"
                   class="rounded-lg border px-3 py-1.5 text-xs font-medium {{ $status === $qs->value ? 'border-blue-500/50 bg-blue-500/15 text-blue-300' : 'border-slate-800 bg-slate-900 text-slate-400 hover:text-white' }}">
                    {{ $qs->label() }}
                </a>
            @endforeach
        </div>

        <a href="{{ route('admin.quests.create') }}" class="qb-btn-primary">
            <x-icon name="plus" class="h-4 w-4" />
            <span>Create Challenge</span>
        </a>
    </div>

    <div class="qb-card overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-800 text-left text-sm">
            <thead class="bg-slate-900/60 text-xs uppercase text-slate-400">
                <tr>
                    <th class="px-5 py-3.5">Challenge</th>
                    <th class="px-5 py-3.5">Objective</th>
                    <th class="px-5 py-3.5">Reward</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5">Completions</th>
                    <th class="px-5 py-3.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/80">
                @forelse ($quests as $q)
                    <tr class="hover:bg-slate-800/30">
                        <td class="px-5 py-3.5">
                            <div class="font-semibold text-white">{{ $q->title }}</div>
                            <div class="text-xs text-slate-400">
                                {{ $q->period_type->label() }}
                                @if ($q->ends_at)
                                    · Ends {{ $q->ends_at->format('M j, Y') }}
                                @endif
                            </div>
                        </td>
                        <td class="px-5 py-3.5 text-xs text-slate-300">
                            {{ $q->target_count }}× {{ $q->objective_type->label() }}
                        </td>
                        <td class="px-5 py-3.5 font-semibold text-amber-300">+{{ $q->xp_reward }} XP</td>
                        <td class="px-5 py-3.5">
                            <span class="rounded border px-2 py-0.5 text-xs font-semibold {{ $q->status->badgeClasses() }}">
                                {{ $q->status->label() }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-xs text-slate-300">
                            {{ $q->completed_count }} / {{ $q->user_quests_count }}
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <div class="inline-flex flex-wrap justify-end gap-1.5">
                                @if ($q->status === \App\Enums\QuestStatus::Draft)
                                    <form method="POST" action="{{ route('admin.quests.publish', $q) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="qb-btn-teal px-2.5 py-1 text-xs">Publish</button>
                                    </form>
                                @elseif ($q->status === \App\Enums\QuestStatus::Active)
                                    <form method="POST" action="{{ route('admin.quests.expire', $q) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="qb-btn-secondary px-2.5 py-1 text-xs">Expire</button>
                                    </form>
                                @endif
                                <a href="{{ route('admin.quests.edit', $q) }}" class="qb-btn-secondary px-2.5 py-1 text-xs">Edit</a>
                                <form method="POST" action="{{ route('admin.quests.destroy', $q) }}"
                                      onsubmit="return confirm('Remove challenge &quot;{{ addslashes($q->title) }}&quot;? Challenges with user history will be archived instead of deleted.');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="qb-btn-danger px-2.5 py-1 text-xs">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-8 text-center text-slate-400">No challenges found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-5">{{ $quests->links() }}</div>
</x-app-layout>
