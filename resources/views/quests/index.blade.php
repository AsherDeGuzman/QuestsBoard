<x-app-layout title="Quests & Challenges">
    @php $tz = auth()->user()->timezone ?: 'UTC'; @endphp

    <!-- Illustrated Quests Banner -->
    <div class="qb-card relative mb-6 overflow-hidden p-5 sm:p-6">
        <img src="{{ asset('images/banner-quests.jpg') }}" alt="" aria-hidden="true"
             class="pointer-events-none absolute inset-0 h-full w-full object-cover object-right opacity-50">
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-[#0d1424] via-[#0d1424]/88 to-transparent"></div>

        <div class="relative max-w-2xl">
            <span class="inline-flex items-center gap-1.5 rounded-full border border-teal-400/35 bg-teal-500/15 px-3 py-0.5 text-xs font-semibold text-teal-200">
                <x-icon name="flag" class="h-3.5 w-3.5" />
                Daily &amp; Weekly Challenges
            </span>
            <h2 class="mt-2.5 text-xl font-bold text-white">Active Quest Board</h2>
            <p class="mt-1 text-sm text-slate-300">
                Quest periods follow your configured timezone (<strong class="text-white">{{ $tz }}</strong>). Progress and bonus XP rewards are calculated strictly server-side upon genuine task completion.
            </p>
        </div>
    </div>

    <!-- Active In-Progress Quests -->
    <section class="mb-8">
        <h2 class="mb-3 text-sm font-semibold uppercase tracking-wider text-slate-300">Active Challenges</h2>
        @if ($inProgressQuests->isEmpty() && $completedCurrentQuests->isEmpty())
            <x-empty-state icon="flag" title="No active quests right now" description="Administrators publish daily and weekly challenges here." />
        @else
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($inProgressQuests->concat($completedCurrentQuests) as $uq)
                    @php
                        $def = $uq->questDefinition;
                        $done = $uq->isCompleted();
                    @endphp
                    <div class="qb-card p-5 {{ $done ? 'border-teal-500/35 bg-teal-500/5' : '' }}">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded bg-blue-500/15 px-2 py-0.5 text-[11px] font-semibold uppercase text-blue-300">
                                        {{ $def->period_type->label() }}
                                    </span>
                                    @if ($done)
                                        <span class="rounded bg-teal-500/20 px-2 py-0.5 text-[11px] font-semibold text-teal-300">
                                            Reward Claimed ✓
                                        </span>
                                    @else
                                        <span class="rounded bg-slate-800 px-2 py-0.5 text-[11px] text-slate-300">In Progress</span>
                                    @endif
                                </div>
                                <h3 class="mt-2 text-base font-bold text-white">{{ $def->title }}</h3>
                                <p class="mt-1 text-sm text-slate-400">{{ $def->description ?: $def->objective_type->label() }}</p>
                            </div>
                            <span class="shrink-0 rounded-lg border border-amber-500/35 bg-amber-500/10 px-2.5 py-1 text-xs font-bold text-amber-300">
                                +{{ $def->xp_reward }} XP
                            </span>
                        </div>

                        <div class="mt-4">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-slate-300">{{ $uq->progress }} / {{ $def->target_count }} ({{ $def->objective_type->label() }})</span>
                                <span class="font-semibold {{ $done ? 'text-teal-300' : 'text-blue-300' }}">{{ $uq->progressPercent() }}%</span>
                            </div>
                            <div class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-slate-800">
                                <div class="h-full rounded-full {{ $done ? 'bg-teal-400' : 'bg-gradient-to-r from-blue-500 to-teal-400' }}"
                                     style="width: {{ $uq->progressPercent() }}%"></div>
                            </div>
                            <p class="mt-2 text-[11px] text-slate-500">
                                Cycle window: {{ $uq->period_start->copy()->setTimezone($tz)->format('M j, g:i A') }}
                                – {{ $uq->period_end->copy()->setTimezone($tz)->format('M j, g:i A') }}
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <!-- Completed History -->
    <section class="mb-8">
        <h2 class="mb-3 text-sm font-semibold uppercase tracking-wider text-slate-300">Your Completed Quest History</h2>
        @if ($completedHistory->isEmpty())
            <p class="qb-card p-5 text-sm text-slate-400">You have not completed any quests yet. Complete tasks matching active quest objectives to earn bonus XP.</p>
        @else
            <div class="qb-card overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-800 text-left text-sm">
                    <thead class="bg-slate-900/60 text-xs uppercase text-slate-400">
                        <tr>
                            <th class="px-4 py-3">Quest</th>
                            <th class="px-4 py-3">Period</th>
                            <th class="px-4 py-3">Reward</th>
                            <th class="px-4 py-3">Completed</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @foreach ($completedHistory as $entry)
                            <tr>
                                <td class="px-4 py-3 font-medium text-white">{{ $entry->questDefinition?->title ?? 'Archived Quest' }}</td>
                                <td class="px-4 py-3 text-slate-400">{{ $entry->questDefinition?->period_type->label() ?? '—' }}</td>
                                <td class="px-4 py-3 font-semibold text-teal-300">+{{ $entry->questDefinition?->xp_reward ?? 0 }} XP</td>
                                <td class="px-4 py-3 text-slate-400">{{ $entry->completed_at?->copy()->setTimezone($tz)->format('M j, Y g:i A') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $completedHistory->links() }}</div>
        @endif
    </section>

    <!-- Expired Challenges -->
    @if ($expiredQuests->isNotEmpty())
        <section>
            <h2 class="mb-3 text-sm font-semibold uppercase tracking-wider text-slate-300">Expired Challenges</h2>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($expiredQuests as $eq)
                    <div class="qb-card p-4 opacity-75">
                        <div class="flex items-center justify-between gap-2">
                            <span class="rounded border border-amber-500/30 bg-amber-500/10 px-2 py-0.5 text-[10px] font-semibold uppercase text-amber-300">Expired</span>
                            <span class="text-xs font-semibold text-slate-400">+{{ $eq->xp_reward }} XP</span>
                        </div>
                        <h3 class="mt-2 text-sm font-semibold text-slate-200">{{ $eq->title }}</h3>
                        <p class="mt-1 text-xs text-slate-400">{{ $eq->description }}</p>
                        @if ($eq->ends_at)
                            <p class="mt-2 text-[11px] text-slate-500">Ended {{ $eq->ends_at->copy()->setTimezone($tz)->format('M j, Y') }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</x-app-layout>
