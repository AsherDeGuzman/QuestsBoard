<x-app-layout title="Achievements">
    @php $tz = auth()->user()->timezone ?: 'UTC'; @endphp

    @php $unlockPct = $totalCount > 0 ? (int) round(($unlockedCount / $totalCount) * 100) : 0; @endphp
    <div class="qb-card relative mb-6 overflow-hidden p-5 sm:p-6">
        <img src="{{ asset('images/banner-achievements.jpg') }}" alt="" aria-hidden="true"
             class="pointer-events-none absolute inset-0 h-full w-full object-cover object-right opacity-50">
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-[#0d1424] via-[#0d1424]/88 to-[#0d1424]/40"></div>

        <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-400/35 bg-amber-500/15 px-3 py-0.5 text-xs font-semibold text-amber-200">
                    <x-icon name="trophy" class="h-3.5 w-3.5" />
                    Hall of Milestones
                </span>
                <h2 class="mt-2 text-xl font-bold text-white">Milestone Trophy Case</h2>
                <p class="mt-1 text-sm text-slate-300">Each achievement is evaluated automatically and unlocked once per account.</p>
            </div>
            <div class="w-full sm:w-56">
                <div class="flex items-baseline justify-between">
                    <span class="text-xs font-medium text-slate-300">Collection Progress</span>
                    <span class="text-xl font-bold text-amber-300">{{ $unlockedCount }} / {{ $totalCount }}</span>
                </div>
                <div class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-slate-800/90">
                    <div class="h-full rounded-full bg-gradient-to-r from-amber-400 to-teal-400" style="width: {{ $unlockPct }}%"></div>
                </div>
            </div>
        </div>
    </div>

    @if ($items->isEmpty())
        <x-empty-state icon="trophy" title="No achievements configured yet" description="Platform achievements will appear here once defined by an administrator." />
    @else
        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($items as $item)
                @php
                    /** @var \App\Models\AchievementDefinition $def */
                    $def = $item['definition'];
                    $unlocked = $item['unlocked'];
                @endphp
                <div class="qb-card flex flex-col justify-between p-5 {{ $unlocked ? 'border-amber-500/40 bg-gradient-to-b from-amber-500/10 to-transparent' : 'opacity-85' }}">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border {{ $unlocked ? 'border-amber-400/40 bg-amber-500/20 text-amber-300' : 'border-slate-700 bg-slate-800/80 text-slate-500' }}">
                                <x-icon :name="$def->icon" class="h-6 w-6" />
                            </div>
                            <div class="flex flex-col items-end gap-1">
                                <span class="rounded px-2 py-0.5 text-[11px] font-semibold {{ $unlocked ? 'bg-amber-500/20 text-amber-300' : 'bg-slate-800 text-slate-400' }}">
                                    {{ $unlocked ? 'Unlocked' : 'Locked' }}
                                </span>
                                @if ($def->xp_bonus > 0)
                                    <span class="text-xs font-semibold text-teal-300">+{{ $def->xp_bonus }} XP</span>
                                @endif
                            </div>
                        </div>

                        <h3 class="mt-3 text-base font-bold {{ $unlocked ? 'text-amber-100' : 'text-slate-200' }}">{{ $def->name }}</h3>
                        <p class="mt-1 text-sm text-slate-400">{{ $def->description }}</p>
                    </div>

                    <div class="mt-4 border-t border-slate-800/80 pt-3">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-slate-400">{{ $def->criteria_type->label() }}</span>
                            <span class="font-semibold {{ $unlocked ? 'text-amber-300' : 'text-slate-300' }}">
                                {{ $item['current_value'] }} / {{ $def->threshold }}
                            </span>
                        </div>
                        <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-slate-800">
                            <div class="h-full rounded-full {{ $unlocked ? 'bg-amber-400' : 'bg-blue-500/70' }}"
                                 style="width: {{ $item['percent'] }}%"></div>
                        </div>
                        @if ($unlocked && $item['unlocked_at'])
                            <p class="mt-2 text-[11px] text-amber-300/80">
                                Unlocked {{ $item['unlocked_at']->copy()->setTimezone($tz)->format('M j, Y') }}
                            </p>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-app-layout>
