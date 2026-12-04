<x-app-layout title="Profile & Settings">
    @php $tz = $user->timezone ?: 'UTC'; @endphp

    <div class="grid gap-6 lg:grid-cols-12">
        <!-- Left: Account & Security Forms -->
        <div class="space-y-6 lg:col-span-7">
            <div class="qb-card p-6">
                <h2 class="text-base font-bold text-white">Profile Information</h2>
                <p class="mt-1 text-xs text-slate-400">Account created {{ $user->created_at->copy()->setTimezone($tz)->format('F j, Y') }} · Role: {{ $user->role->label() }}</p>

                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                    @csrf
                    @method('PATCH')

                    <div class="flex items-center gap-4">
                        @if ($user->avatarUrl())
                            <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" class="h-14 w-14 rounded-full object-cover ring-2 ring-slate-700">
                        @else
                            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-blue-600/25 text-lg font-bold text-blue-200 ring-2 ring-blue-500/30">
                                {{ $user->initials() }}
                            </div>
                        @endif
                        <div class="flex-1">
                            <label for="avatar" class="qb-label">Avatar (JPG, PNG, WebP · max 2MB)</label>
                            <input id="avatar" name="avatar" type="file" accept="image/png,image/jpeg,image/webp" class="block w-full text-xs text-slate-400 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-800 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-slate-200 hover:file:bg-slate-700">
                            @if ($user->avatar_path)
                                <label class="mt-2 inline-flex items-center gap-1.5 text-xs text-rose-300">
                                    <input type="checkbox" name="remove_avatar" value="1" class="rounded border-slate-700 bg-slate-900">
                                    <span>Remove current avatar</span>
                                </label>
                            @endif
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="name" class="qb-label">Display Name</label>
                            <input id="name" name="name" type="text" required value="{{ old('name', $user->name) }}" class="qb-input">
                        </div>
                        <div>
                            <label for="username" class="qb-label">Username</label>
                            <input id="username" name="username" type="text" required value="{{ old('username', $user->username) }}" class="qb-input">
                        </div>
                    </div>

                    <div>
                        <label for="email" class="qb-label">Email Address</label>
                        <input id="email" name="email" type="email" required value="{{ old('email', $user->email) }}" class="qb-input">
                    </div>

                    <div>
                        <label for="timezone" class="qb-label">Timezone</label>
                        <select id="timezone" name="timezone" class="qb-input">
                            @foreach ($timezones as $timezone)
                                <option value="{{ $timezone }}" @selected(old('timezone', $user->timezone) === $timezone)>{{ $timezone }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-slate-500">Streaks and daily/weekly quest boundaries follow this timezone.</p>
                    </div>

                    <label class="flex items-start gap-2.5 rounded-xl border border-slate-800 bg-slate-900/60 p-3.5 text-sm">
                        <input type="checkbox" name="leaderboard_opt_out" value="1" @checked(old('leaderboard_opt_out', $user->leaderboard_opt_out)) class="mt-0.5 h-4 w-4 rounded border-slate-700 bg-slate-900 text-blue-600">
                        <div>
                            <span class="font-medium text-slate-200">Opt out of public leaderboards</span>
                            <p class="text-xs text-slate-400">Hide your profile from weekly and all-time rankings while keeping all private progression.</p>
                        </div>
                    </label>

                    <div class="flex justify-end">
                        <button type="submit" class="qb-btn-primary">Save Profile</button>
                    </div>
                </form>
            </div>

            <!-- Password Security -->
            <div class="qb-card p-6">
                <h2 class="text-base font-bold text-white">Password &amp; Security</h2>
                <p class="mt-1 text-xs text-slate-400">Use a strong password of at least 8 characters.</p>

                <form method="POST" action="{{ route('profile.password') }}" class="mt-5 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="current_password" class="qb-label">Current Password</label>
                        <input id="current_password" name="current_password" type="password" required class="qb-input">
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="password" class="qb-label">New Password</label>
                            <input id="password" name="password" type="password" required class="qb-input">
                        </div>
                        <div>
                            <label for="password_confirmation" class="qb-label">Confirm New Password</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" required class="qb-input">
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="qb-btn-secondary">Update Password</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Right: Adventurer Path, Progression Summary & XP Ledger -->
        <div class="space-y-6 lg:col-span-5">
            <div class="qb-card overflow-hidden">
                <div class="relative h-28 w-full overflow-hidden bg-[#080d18]">
                    <img src="{{ asset($user->persona_type?->imagePath() ?? 'images/onboarding/path-student.jpg') }}"
                         alt="{{ $user->persona_type?->label() ?? 'Personalize your path' }}"
                         class="h-full w-full object-cover opacity-70">
                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#111827] via-[#111827]/45 to-transparent"></div>
                    <div class="absolute bottom-3 left-5 right-5 flex items-center justify-between gap-2">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-wider text-teal-300">Adventurer Path</p>
                            <h2 class="text-base font-bold text-white">
                                {{ $user->personaSummary() ?? 'Not personalized yet' }}
                            </h2>
                        </div>
                    </div>
                </div>
                <div class="p-5 pt-3">
                    <p class="text-xs leading-relaxed text-slate-400">
                        @if ($user->persona_type)
                            Your starter quests are tailored for the <span class="font-semibold text-slate-200">{{ $user->persona_type->label() }}</span> path. Switched courses, roles, or goals? Re-run the visual quest generator anytime.
                        @else
                            Tell QuestBoard whether you're a student, professional, or explorer to auto-generate a personalized starter project and tasks.
                        @endif
                    </p>
                    <a href="{{ route('onboarding.show') }}" class="qb-btn-secondary mt-3.5 w-full py-2 text-xs">
                        <x-icon name="sparkles" class="h-3.5 w-3.5 text-teal-300" />
                        <span>{{ $user->persona_type ? 'Update Path & Generate New Quests' : 'Start Visual Quest Setup' }}</span>
                    </a>
                </div>
            </div>

            <div class="qb-card p-6">
                <h2 class="text-base font-bold text-white">Progression Overview</h2>
                <div class="mt-4 grid grid-cols-2 gap-3">
                    <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-3.5">
                        <div class="text-xs text-slate-400">Current Level</div>
                        <div class="mt-1 text-2xl font-bold text-amber-300">LVL {{ $levelProgress['level'] }}</div>
                    </div>
                    <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-3.5">
                        <div class="text-xs text-slate-400">Total XP</div>
                        <div class="mt-1 text-2xl font-bold text-teal-300">{{ number_format($levelProgress['total_xp']) }}</div>
                    </div>
                    <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-3.5">
                        <div class="text-xs text-slate-400">Active Streak</div>
                        <div class="mt-1 text-2xl font-bold text-white">{{ $streak['current_streak'] }}d</div>
                    </div>
                    <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-3.5">
                        <div class="text-xs text-slate-400">Longest Streak</div>
                        <div class="mt-1 text-2xl font-bold text-blue-300">{{ $streak['longest_streak'] }}d</div>
                    </div>
                </div>
            </div>

            <div id="xp-ledger" class="qb-card p-6">
                <h2 class="text-base font-bold text-white">XP Ledger History</h2>
                <p class="mt-1 text-xs text-slate-400">Every award or adjustment is permanently recorded.</p>

                @if ($xpHistory->isEmpty())
                    <p class="mt-4 text-sm text-slate-400">No XP transactions yet.</p>
                @else
                    <ul class="mt-4 divide-y divide-slate-800/80 text-sm">
                        @foreach ($xpHistory as $tx)
                            <li class="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                <div class="min-w-0">
                                    <p class="text-slate-200">{{ $tx->reason }}</p>
                                    <p class="text-xs text-slate-500">
                                        {{ ucfirst(str_replace('_', ' ', $tx->source_type)) }}
                                        · {{ $tx->created_at->copy()->setTimezone($tz)->format('M j, Y g:i A') }}
                                    </p>
                                </div>
                                <span class="shrink-0 font-bold {{ $tx->amount >= 0 ? 'text-teal-300' : 'text-rose-300' }}">
                                    {{ $tx->amount >= 0 ? '+' : '' }}{{ $tx->amount }} XP
                                </span>
                            </li>
                        @endforeach
                    </ul>
                    <div class="mt-4">{{ $xpHistory->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
