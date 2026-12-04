<x-app-layout title="Leaderboard">
    <!-- Illustrated Standing Banner -->
    <div class="qb-card relative mb-6 overflow-hidden p-5 sm:p-6">
        <img src="{{ asset('images/banner-leaderboard.jpg') }}" alt="" aria-hidden="true"
             class="pointer-events-none absolute inset-0 h-full w-full object-cover object-right opacity-50">
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-[#0d1424] via-[#0d1424]/88 to-[#0d1424]/45"></div>

        <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="max-w-xl">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-blue-400/35 bg-blue-500/15 px-3 py-0.5 text-xs font-semibold text-blue-200">
                    <x-icon name="crown" class="h-3.5 w-3.5 text-amber-300" />
                    Hall of Vanguards
                </span>
                <h2 class="mt-2 text-xl font-bold text-white">Your Standing</h2>
                @if ($summary['opted_out'])
                    <p class="mt-1 text-sm text-amber-300">
                        You have opted out of public leaderboards. Your personal XP and progression continue privately.
                        <a href="{{ route('profile.edit') }}" class="underline hover:text-amber-200">Change privacy setting</a>
                    </p>
                @else
                    <p class="mt-1 text-sm text-slate-300">
                        Rankings use deterministic tie-breaking (XP descending, earliest qualifying award timestamp). Private emails are never displayed.
                    </p>
                @endif
            </div>

            <div class="flex shrink-0 gap-3">
                <div class="rounded-xl border border-slate-700/80 bg-[#0b1120]/85 px-4 py-2.5 text-center backdrop-blur-xs">
                    <div class="text-xs text-slate-400">Weekly Rank</div>
                    <div class="mt-0.5 text-lg font-bold text-teal-300">
                        {{ $summary['weekly_rank'] ? '#'.$summary['weekly_rank'] : '—' }}
                    </div>
                    <div class="text-[11px] text-slate-400">{{ number_format($summary['weekly_xp']) }} XP</div>
                </div>
                <div class="rounded-xl border border-slate-700/80 bg-[#0b1120]/85 px-4 py-2.5 text-center backdrop-blur-xs">
                    <div class="text-xs text-slate-400">All-Time Rank</div>
                    <div class="mt-0.5 text-lg font-bold text-amber-300">
                        {{ $summary['all_time_rank'] ? '#'.$summary['all_time_rank'] : '—' }}
                    </div>
                    <div class="text-[11px] text-slate-400">{{ number_format($summary['all_time_xp']) }} XP</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabs -->
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-lg border border-slate-800 bg-slate-900 p-1">
            <a href="{{ route('leaderboard.index', ['tab' => 'weekly']) }}"
               class="rounded-md px-4 py-1.5 text-xs font-semibold {{ $tab === 'weekly' ? 'bg-blue-600 text-white' : 'text-slate-400 hover:text-white' }}">
                Weekly XP
            </a>
            <a href="{{ route('leaderboard.index', ['tab' => 'all-time']) }}"
               class="rounded-md px-4 py-1.5 text-xs font-semibold {{ $tab === 'all-time' ? 'bg-blue-600 text-white' : 'text-slate-400 hover:text-white' }}">
                All-Time
            </a>
        </div>

        @if ($tab === 'weekly')
            <span class="text-xs text-slate-400">
                Week window (UTC): {{ $weekBounds['start']->format('M j') }} – {{ $weekBounds['end']->format('M j, Y') }}
            </span>
        @endif
    </div>

    @if ($entries->isEmpty())
        <x-empty-state icon="chart" title="No ranked adventurers for this period yet" description="Complete tasks to earn XP and appear on the leaderboard." />
    @else
        <div class="qb-card overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-800 text-left text-sm">
                <thead class="bg-slate-900/60 text-xs uppercase text-slate-400">
                    <tr>
                        <th class="px-5 py-3.5">Rank</th>
                        <th class="px-5 py-3.5">Adventurer</th>
                        <th class="px-5 py-3.5">Level</th>
                        <th class="px-5 py-3.5 text-right">{{ $tab === 'weekly' ? 'Weekly XP' : 'Total XP' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/80">
                    @foreach ($entries as $entry)
                        @php $isMe = $entry->id === auth()->id(); @endphp
                        <tr class="{{ $isMe ? 'bg-blue-600/10' : 'hover:bg-slate-800/30' }}">
                            <td class="px-5 py-3.5 font-bold">
                                @if ($entry->rank === 1)
                                    <span class="inline-flex items-center gap-1 text-amber-300">
                                        <x-icon name="crown" class="h-4 w-4" /> #1
                                    </span>
                                @elseif ($entry->rank === 2)
                                    <span class="text-slate-200">#2</span>
                                @elseif ($entry->rank === 3)
                                    <span class="text-amber-500">#3</span>
                                @else
                                    <span class="text-slate-400">#{{ $entry->rank }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-800 text-xs font-bold text-blue-300">
                                        {{ strtoupper(substr($entry->name, 0, 2)) }}
                                    </div>
                                    <div>
                                        <div class="font-semibold text-white">
                                            {{ $entry->name }}
                                            @if ($isMe)
                                                <span class="ml-1.5 rounded bg-blue-500/20 px-1.5 py-0.5 text-[10px] font-semibold text-blue-300">You</span>
                                            @endif
                                        </div>
                                        <div class="text-xs text-slate-400">{{ '@' . $entry->username }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="rounded-full border border-amber-500/30 bg-amber-500/10 px-2.5 py-0.5 text-xs font-semibold text-amber-300">
                                    LVL {{ $entry->level }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right font-bold text-teal-300">
                                {{ number_format($entry->period_xp) }} XP
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-5">{{ $entries->links() }}</div>
    @endif
</x-app-layout>
