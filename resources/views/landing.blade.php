<x-guest-layout title="Turn Productivity into Progression">
    <div class="relative overflow-hidden">
        <!-- Subtle Radial Glow -->
        <div class="pointer-events-none absolute -top-40 left-1/2 h-[480px] w-[820px] -translate-x-1/2 rounded-full bg-gradient-to-r from-blue-600/20 via-teal-500/15 to-amber-500/10 blur-3xl"></div>

        <!-- Header -->
        <header class="relative mx-auto flex max-w-7xl items-center justify-between px-4 py-5 sm:px-6 lg:px-8">
            <a href="{{ route('landing') }}" class="flex items-center gap-3">
                <img src="{{ asset('images/questboard-logo.png') }}?v=2" alt="QuestBoard Logo"
                     class="h-10 w-10 rounded-xl object-cover ring-1 ring-amber-400/35 shadow-lg shadow-blue-500/25">
                <span class="text-xl font-bold tracking-tight text-white">QuestBoard</span>
            </a>

            <nav class="flex items-center gap-3">
                @auth
                    <a href="{{ route('dashboard') }}" class="qb-btn-primary">Open Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="qb-btn-secondary">Log in</a>
                    <a href="{{ route('register') }}" class="qb-btn-primary">Start Free</a>
                @endauth
            </nav>
        </header>

        <!-- Hero -->
        <section class="relative mx-auto max-w-7xl px-4 pt-10 pb-18 sm:px-6 lg:px-8 lg:pt-16">
            <div class="grid items-center gap-10 lg:grid-cols-12">
                <div class="lg:col-span-6">
                    <div class="inline-flex items-center gap-2 rounded-full border border-blue-500/30 bg-blue-500/10 px-3.5 py-1 text-xs font-semibold text-blue-300">
                        <x-icon name="sparkles" class="h-3.5 w-3.5 text-amber-400" />
                        <span>Gamified Productivity &amp; Task Progression</span>
                    </div>

                    <h1 class="mt-5 text-4xl font-extrabold tracking-tight text-white sm:text-5xl lg:text-6xl">
                        Ship real work. <span class="bg-gradient-to-r from-blue-400 via-teal-300 to-amber-300 bg-clip-text text-transparent">Level up</span> every day.
                    </h1>

                    <p class="mt-5 max-w-xl text-base leading-relaxed text-slate-300 sm:text-lg">
                        QuestBoard combines dependable task and project management with an audited XP ledger, deterministic leveling, timezone-aware streaks, daily and weekly quests, achievements, and fair leaderboards.
                    </p>

                    <div class="mt-8 flex flex-wrap items-center gap-3.5">
                        @auth
                            <a href="{{ route('dashboard') }}" class="qb-btn-primary px-6 py-3 text-base">Continue Your Quest</a>
                        @else
                            <a href="{{ route('register') }}" class="qb-btn-primary px-6 py-3 text-base">Create Free Account</a>
                            <a href="{{ route('login') }}" class="qb-btn-secondary px-6 py-3 text-base">Sign In</a>
                        @endauth
                    </div>

                    <!-- Live Platform Stats -->
                    <div class="mt-10 grid grid-cols-2 gap-4 border-t border-slate-800/90 pt-8 sm:grid-cols-4">
                        <div>
                            <div class="text-2xl font-bold text-white">{{ number_format($stats['adventurers']) }}</div>
                            <div class="text-xs text-slate-400">Active Adventurers</div>
                        </div>
                        <div>
                            <div class="text-2xl font-bold text-teal-300">{{ number_format($stats['tasks_completed']) }}</div>
                            <div class="text-xs text-slate-400">Tasks Conquered</div>
                        </div>
                        <div>
                            <div class="text-2xl font-bold text-blue-300">{{ number_format($stats['active_quests']) }}</div>
                            <div class="text-xs text-slate-400">Live Quests</div>
                        </div>
                        <div>
                            <div class="text-2xl font-bold text-amber-300">{{ number_format($stats['achievements']) }}</div>
                            <div class="text-xs text-slate-400">Achievements</div>
                        </div>
                    </div>
                </div>

                <!-- Right Illustrated Preview Showcase -->
                <div class="lg:col-span-6">
                    <div class="qb-card relative overflow-hidden shadow-2xl shadow-blue-950/60">
                        <div class="relative aspect-[16/10] w-full overflow-hidden">
                            <img src="{{ asset('images/hero-banner.jpg') }}"
                                 alt="QuestBoard gamified productivity command desk"
                                 class="h-full w-full object-cover">
                            <div class="absolute inset-0 bg-gradient-to-t from-[#111827] via-[#111827]/35 to-transparent"></div>

                            <!-- Floating HUD Strip on Illustration -->
                            <div class="absolute top-4 right-4 left-4 flex flex-wrap items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-400/40 bg-[#0b1120]/80 px-3 py-1 text-xs font-bold text-amber-300 backdrop-blur-md">
                                    <x-icon name="crown" class="h-3.5 w-3.5" />
                                    Level 4 Vanguard
                                </span>
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-teal-400/40 bg-[#0b1120]/80 px-3 py-1 text-xs font-semibold text-teal-300 backdrop-blur-md">
                                    <x-icon name="flame" class="h-3.5 w-3.5 text-amber-400" />
                                    7-Day Streak
                                </span>
                            </div>
                        </div>

                        <div class="p-5">
                            <div class="flex justify-between text-xs text-slate-300">
                                <span>XP Progress to Level 5</span>
                                <span class="font-semibold text-teal-300">1,140 / 1,600 XP</span>
                            </div>
                            <div class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-slate-800">
                                <div class="h-full w-[71%] rounded-full bg-gradient-to-r from-blue-500 via-teal-400 to-amber-300"></div>
                            </div>

                            <div class="mt-4 grid gap-2.5 sm:grid-cols-2">
                                <div class="flex items-center justify-between rounded-lg border border-slate-800 bg-slate-900/75 px-3 py-2">
                                    <span class="truncate text-xs text-slate-200">Capstone deliverable</span>
                                    <span class="shrink-0 rounded bg-blue-500/15 px-1.5 py-0.5 text-[11px] font-semibold text-blue-300">+50 XP</span>
                                </div>
                                <div class="flex items-center justify-between rounded-lg border border-amber-500/25 bg-amber-500/5 px-3 py-2">
                                    <span class="truncate text-xs text-amber-100">Project Finisher</span>
                                    <span class="shrink-0 text-[11px] font-semibold text-amber-300">+100 XP</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Illustrated Feature Showcase -->
        <section class="mx-auto max-w-7xl border-t border-slate-800/80 px-4 py-16 sm:px-6 lg:px-8">
            <div class="mb-10 max-w-2xl">
                <h2 class="text-2xl font-bold tracking-tight text-white sm:text-3xl">Designed for genuine momentum</h2>
                <p class="mt-2 text-sm text-slate-400">Every workflow combines clean task organization with visual, server-verified progression.</p>
            </div>

            <div class="grid gap-6 md:grid-cols-3">
                <div class="qb-card group overflow-hidden">
                    <div class="relative aspect-[16/9] overflow-hidden border-b border-slate-800">
                        <img src="{{ asset('images/banner-tasks.jpg') }}" alt="Tasks & Focus Board"
                             class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105">
                        <div class="absolute inset-0 bg-gradient-to-t from-[#111827] via-transparent to-transparent"></div>
                    </div>
                    <div class="p-5">
                        <h3 class="text-base font-bold text-white">Task &amp; Project Campaigns</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-slate-400">
                            Organize work with personal &amp; global categories, Kanban board and list views, due dates, and server-calculated priority XP.
                        </p>
                    </div>
                </div>

                <div class="qb-card group overflow-hidden">
                    <div class="relative aspect-[16/9] overflow-hidden border-b border-slate-800">
                        <img src="{{ asset('images/banner-quests.jpg') }}" alt="Daily & Weekly Quests"
                             class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105">
                        <div class="absolute inset-0 bg-gradient-to-t from-[#111827] via-transparent to-transparent"></div>
                    </div>
                    <div class="p-5">
                        <h3 class="text-base font-bold text-white">Daily &amp; Weekly Quests</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-slate-400">
                            Build consistent habits with timezone-aware streaks, audited one-time XP rewards, and rotating platform challenges.
                        </p>
                    </div>
                </div>

                <div class="qb-card group overflow-hidden">
                    <div class="relative aspect-[16/9] overflow-hidden border-b border-slate-800">
                        <img src="{{ asset('images/banner-achievements.jpg') }}" alt="Achievements & Leaderboards"
                             class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105">
                        <div class="absolute inset-0 bg-gradient-to-t from-[#111827] via-transparent to-transparent"></div>
                    </div>
                    <div class="p-5">
                        <h3 class="text-base font-bold text-white">Achievements &amp; Leaderboards</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-slate-400">
                            Unlock milestone trophies automatically and compete on fair weekly or all-time rankings with full privacy opt-out control.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Meet Pip Companion Callout -->
            <div class="qb-card mt-8 flex flex-col items-center gap-5 bg-gradient-to-r from-[#0f172a] via-[#111c33] to-[#0f172a] p-6 sm:flex-row">
                <img src="{{ asset('images/companion-pip.png') }}" alt="Pip the QuestBoard companion"
                     class="h-24 w-24 shrink-0 object-contain drop-shadow-[0_10px_18px_rgba(20,184,166,0.35)]">
                <div class="text-center sm:text-left">
                    <span class="rounded-full border border-teal-500/30 bg-teal-500/10 px-2.5 py-0.5 text-[11px] font-semibold text-teal-300">Meet Pip</span>
                    <h3 class="mt-1.5 text-lg font-bold text-white">Your interactive lantern companion</h3>
                    <p class="mt-1 text-sm text-slate-300">
                        Drag Pip anywhere on your screen! Pip tracks your live streak and open tasks, cheers with 60 FPS sparkles whenever you finish a quest, and gives one-click shortcuts from any page.
                    </p>
                </div>
            </div>
        </section>

        <footer class="border-t border-slate-800/80 py-8 text-center text-xs text-slate-500">
            QuestBoard — Gamified Productivity Platform built with Laravel, Blade, Tailwind CSS &amp; Alpine.js
        </footer>
    </div>
</x-guest-layout>
