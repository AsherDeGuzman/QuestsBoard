<x-guest-layout title="Create Account">
    @php
        $accountErrorFields = ['name', 'username', 'email', 'timezone', 'password'];
        $hasAccountErrors = collect($accountErrorFields)->contains(fn (string $field): bool => $errors->has($field));
        $initialStep = $hasAccountErrors ? 1 : (old('persona_type') ? 3 : 1);
    @endphp

    <div class="relative flex min-h-screen flex-col items-center justify-center px-4 py-10 sm:px-6 lg:px-8">
        <!-- Subtle ambient glow -->
        <div class="pointer-events-none fixed inset-0 overflow-hidden">
            <div class="absolute -top-32 left-1/2 h-96 w-[44rem] -translate-x-1/2 rounded-full bg-blue-600/12 blur-3xl"></div>
            <div class="absolute bottom-0 right-1/4 h-72 w-96 rounded-full bg-teal-500/10 blur-3xl"></div>
        </div>

        <!-- Brand Header -->
        <a href="{{ route('landing') }}" class="relative mb-6 flex items-center gap-3">
            <img src="{{ asset('images/questboard-logo.png') }}?v=2" alt="QuestBoard Logo"
                 class="h-11 w-11 rounded-xl object-cover ring-1 ring-amber-400/35 shadow-lg shadow-blue-500/25">
            <span class="text-xl font-bold tracking-tight text-white">QuestBoard</span>
        </a>

        <div class="relative w-full max-w-5xl"
             x-data="onboardingRegistrationWizard({
                 catalog: @js($onboardingCatalog),
                 xpMap: @js($priorityXpMap),
                 initialStep: {{ $initialStep }},
                 initialTz: @js(old('timezone', '')),
                 initialPersona: @js(old('persona_type', 'student')),
                 initialField: @js(old('persona_field', 'computer_science')),
                 initialTitle: @js(old('persona_title', '')),
                 initialStage: @js(old('persona_stage', 'junior')),
                 initialGoals: @js(old('onboarding_goals', ['exams', 'assignments'])),
                 initialPace: @js(old('onboarding_pace', 'balanced')),
             })">

            <!-- 3-Step Visual Progress Header -->
            <div class="mb-6 flex flex-wrap items-center justify-center gap-2 sm:gap-4">
                <template x-for="item in steps" :key="item.num">
                    <button type="button"
                            @click="goToStep(item.num)"
                            class="group flex items-center gap-2.5 rounded-full border px-3.5 py-1.5 text-xs font-semibold transition-all"
                            :class="step === item.num
                                ? 'border-blue-400/70 bg-blue-500/15 text-white shadow-md shadow-blue-500/15'
                                : (step > item.num
                                    ? 'border-teal-500/40 bg-teal-500/10 text-teal-200'
                                    : 'border-slate-800 bg-slate-900/70 text-slate-400 hover:border-slate-700 hover:text-slate-200')">
                        <span class="flex h-5 w-5 items-center justify-center rounded-full text-[11px] font-bold"
                              :class="step === item.num
                                  ? 'bg-blue-500 text-white'
                                  : (step > item.num ? 'bg-teal-500 text-slate-950' : 'bg-slate-800 text-slate-400')"
                              x-text="step > item.num ? '✓' : item.num"></span>
                        <span x-text="item.label"></span>
                    </button>
                </template>
            </div>

            <div class="mb-4">
                <x-flash />
            </div>

            <!-- Inline Step Validation Alert -->
            <div x-show="stepError" x-cloak
                 class="mb-4 rounded-xl border border-rose-500/40 bg-rose-500/10 px-4 py-3 text-sm text-rose-200">
                <span x-text="stepError"></span>
            </div>

            <form method="POST" action="{{ route('register') }}" x-ref="form">
                @csrf

                <!-- Hidden synced onboarding inputs -->
                <input type="hidden" name="persona_type" :value="persona">
                <input type="hidden" name="persona_field" :value="field">
                <input type="hidden" name="persona_stage" :value="stage">
                <input type="hidden" name="onboarding_pace" :value="pace">

                <!-- ==================== STEP 1: ACCOUNT CREDENTIALS ==================== -->
                <div x-show="step === 1" x-transition.opacity.duration.200ms>
                    <div class="qb-card overflow-hidden shadow-2xl shadow-black/40">
                        <div class="grid lg:grid-cols-12">
                            <!-- Left Visual Showcase Panel -->
                            <div class="relative hidden flex-col justify-between overflow-hidden border-r border-slate-800/80 bg-[#0a1020] p-8 lg:col-span-5 lg:flex">
                                <img src="{{ asset('images/onboarding/path-student.jpg') }}" alt="" aria-hidden="true"
                                     class="pointer-events-none absolute inset-0 h-full w-full object-cover opacity-30">
                                <div class="pointer-events-none absolute inset-0 bg-gradient-to-b from-[#0b1120]/70 via-[#0b1120]/80 to-[#0b1120]"></div>

                                <div class="relative">
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-teal-400/40 bg-teal-500/15 px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-teal-200">
                                        <x-icon name="sparkles" class="h-3.5 w-3.5" />
                                        Personalized Quest Setup
                                    </span>
                                    <h2 class="mt-4 text-2xl font-bold leading-tight text-white">
                                        Your board builds itself around your life.
                                    </h2>
                                    <p class="mt-2.5 text-sm leading-relaxed text-slate-300">
                                        Right after entering your account details, pick whether you're a Student, Professional, or Explorer—and we'll auto-generate a ready-to-play starter quest board tailored to your course or work.
                                    </p>
                                </div>

                                <!-- Visual Mini Path Preview Cards -->
                                <div class="relative mt-8 space-y-3">
                                    <div class="flex items-center gap-3 rounded-xl border border-slate-700/70 bg-slate-900/80 p-2.5 backdrop-blur-sm">
                                        <img src="{{ asset('images/onboarding/path-student.jpg') }}" alt="Student path preview"
                                             class="h-12 w-20 shrink-0 rounded-lg object-cover ring-1 ring-blue-400/30">
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold text-blue-200">Student Path</p>
                                            <p class="truncate text-[11px] text-slate-400">Coursework, labs, exam prep &amp; capstone</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-3 rounded-xl border border-slate-700/70 bg-slate-900/80 p-2.5 backdrop-blur-sm">
                                        <img src="{{ asset('images/onboarding/path-professional.jpg') }}" alt="Professional path preview"
                                             class="h-12 w-20 shrink-0 rounded-lg object-cover ring-1 ring-teal-400/30">
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold text-teal-200">Professional Path</p>
                                            <p class="truncate text-[11px] text-slate-400">Sprints, deliverables, clients &amp; upskilling</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-3 rounded-xl border border-slate-700/70 bg-slate-900/80 p-2.5 backdrop-blur-sm">
                                        <img src="{{ asset('images/onboarding/path-explorer.jpg') }}" alt="Explorer path preview"
                                             class="h-12 w-20 shrink-0 rounded-lg object-cover ring-1 ring-violet-400/30">
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold text-violet-200">Personal Explorer</p>
                                            <p class="truncate text-[11px] text-slate-400">Side builds, daily habits &amp; milestones</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Right Form Panel -->
                            <div class="p-6 sm:p-8 lg:col-span-7">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h1 class="text-xl font-bold text-white">Start your journey</h1>
                                        <p class="mt-1 text-sm text-slate-400">Step 1 of 3 — Create your QuestBoard account.</p>
                                    </div>
                                    <span class="rounded-lg border border-blue-500/30 bg-blue-500/10 px-2.5 py-1 text-xs font-semibold text-blue-300">Free Forever</span>
                                </div>

                                <div class="mt-6 space-y-4">
                                    <div class="grid gap-4 sm:grid-cols-2">
                                        <div>
                                            <label for="name" class="qb-label">Display Name</label>
                                            <input id="name" name="name" type="text" x-ref="name" value="{{ old('name') }}" required autofocus class="qb-input" placeholder="Alex Rivera">
                                        </div>

                                        <div>
                                            <label for="username" class="qb-label">Username</label>
                                            <input id="username" name="username" type="text" x-ref="username" value="{{ old('username') }}" required class="qb-input" placeholder="alex_rivera">
                                            <p class="mt-1 text-[11px] text-slate-500">Letters, numbers, dashes, and underscores.</p>
                                        </div>
                                    </div>

                                    <div class="grid gap-4 sm:grid-cols-2">
                                        <div>
                                            <label for="email" class="qb-label">Email Address</label>
                                            <input id="email" name="email" type="email" x-ref="email" value="{{ old('email') }}" required autocomplete="email" class="qb-input" placeholder="you@example.com">
                                        </div>

                                        <div>
                                            <label for="timezone" class="qb-label">Timezone</label>
                                            <select id="timezone" name="timezone" x-model="tz" class="qb-input">
                                                @foreach ($timezones as $timezone)
                                                    <option value="{{ $timezone }}">{{ $timezone }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <div class="grid gap-4 sm:grid-cols-2">
                                        <div>
                                            <label for="password" class="qb-label">Password</label>
                                            <div class="relative">
                                                <input id="password" name="password" x-ref="password" :type="showPw ? 'text' : 'password'" required autocomplete="new-password" class="qb-input pr-16" placeholder="At least 8 characters">
                                                <button type="button" @click="showPw = !showPw"
                                                        class="absolute inset-y-0 right-0 px-3 text-xs font-medium text-slate-400 hover:text-slate-200"
                                                        x-text="showPw ? 'Hide' : 'Show'"></button>
                                            </div>
                                        </div>

                                        <div>
                                            <label for="password_confirmation" class="qb-label">Confirm Password</label>
                                            <input id="password_confirmation" name="password_confirmation" x-ref="passwordConfirmation" :type="showPw ? 'text' : 'password'" required autocomplete="new-password" class="qb-input" placeholder="Re-enter password">
                                        </div>
                                    </div>

                                    <div class="pt-2">
                                        <button type="button" @click="nextFromAccount()" class="qb-btn-primary w-full py-2.5 text-sm">
                                            <span>Continue to Personalize Your Quests</span>
                                            <span aria-hidden="true">→</span>
                                        </button>
                                    </div>
                                </div>

                                <p class="mt-6 text-center text-sm text-slate-400">
                                    Already have an account?
                                    <a href="{{ route('login') }}" class="font-semibold text-blue-400 hover:text-blue-300">Sign in</a>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ==================== STEP 2: VISUAL PATH SELECTION ==================== -->
                <div x-show="step === 2" x-cloak x-transition.opacity.duration.200ms>
                    <div class="qb-card p-6 sm:p-8 shadow-2xl shadow-black/40">
                        <div class="text-center">
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-blue-500/40 bg-blue-500/10 px-3 py-1 text-xs font-semibold text-blue-300">
                                Step 2 of 3 · Choose Your Adventurer Path
                            </span>
                            <h2 class="mt-3 text-2xl font-bold tracking-tight text-white sm:text-3xl">
                                What best describes your day-to-day quest?
                            </h2>
                            <p class="mx-auto mt-2 max-w-2xl text-sm text-slate-400">
                                Pick a path below so we can ask the right questions about your course, work, or goals and auto-generate starter tasks tailored to you.
                            </p>
                        </div>

                        <div class="mt-7 grid gap-5 md:grid-cols-3">
                            <template x-for="card in personaList" :key="card.value">
                                <button type="button"
                                        @click="selectPersona(card.value)"
                                        class="group relative flex flex-col overflow-hidden rounded-2xl border text-left transition-all duration-200 focus:outline-none"
                                        :class="persona === card.value
                                            ? 'border-teal-400 bg-slate-900/95 ring-2 ring-teal-400/50 shadow-xl shadow-teal-500/15 -translate-y-0.5'
                                            : 'border-slate-800 bg-slate-900/60 hover:border-slate-600 hover:-translate-y-0.5'">

                                    <!-- Illustrated Artwork Header -->
                                    <div class="relative aspect-[16/10] w-full overflow-hidden bg-[#080d18]">
                                        <img :src="card.image" :alt="card.label"
                                             class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                                        <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/20 to-transparent"></div>

                                        <!-- Top Badge -->
                                        <span class="absolute top-3 left-3 rounded-full border border-white/15 bg-slate-950/75 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-200 backdrop-blur-md"
                                              x-text="card.badge"></span>

                                        <!-- Selected Check Circle -->
                                        <span class="absolute top-3 right-3 flex h-7 w-7 items-center justify-center rounded-full border transition-all"
                                              :class="persona === card.value
                                                  ? 'border-teal-300 bg-teal-400 text-slate-950 shadow-lg shadow-teal-400/40'
                                                  : 'border-white/25 bg-slate-950/60 text-transparent'">
                                            ✓
                                        </span>
                                    </div>

                                    <!-- Card Copy -->
                                    <div class="flex flex-1 flex-col justify-between p-5">
                                        <div>
                                            <h3 class="text-lg font-bold text-white" x-text="card.label"></h3>
                                            <p class="mt-1.5 text-xs leading-relaxed text-slate-400" x-text="card.tagline"></p>
                                        </div>
                                        <div class="mt-4 flex items-center justify-between border-t border-slate-800/80 pt-3 text-xs font-semibold"
                                             :class="persona === card.value ? 'text-teal-300' : 'text-blue-400 group-hover:text-blue-300'">
                                            <span x-text="persona === card.value ? 'Selected Path' : 'Choose this path'"></span>
                                            <span>→</span>
                                        </div>
                                    </div>
                                </button>
                            </template>
                        </div>

                        <div class="mt-7 flex flex-col-reverse items-center justify-between gap-3 border-t border-slate-800 pt-5 sm:flex-row">
                            <button type="button" @click="step = 1" class="qb-btn-secondary w-full sm:w-auto">
                                ← Back to Account
                            </button>
                            <button type="button" @click="step = 3" class="qb-btn-primary w-full px-6 py-2.5 sm:w-auto">
                                <span>Continue as <span x-text="currentPersona.label"></span></span>
                                <span>→</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- ==================== STEP 3: TAILOR & AUTO-GENERATE PREVIEW ==================== -->
                <div x-show="step === 3" x-cloak x-transition.opacity.duration.200ms>
                    <div class="grid gap-6 lg:grid-cols-12">
                        <!-- Left 7 cols: Visual Questions -->
                        <div class="qb-card overflow-hidden lg:col-span-7 shadow-2xl shadow-black/40">
                            <!-- Active Path Visual Banner -->
                            <div class="relative overflow-hidden border-b border-slate-800 p-5 sm:p-6">
                                <img :src="currentPersona.image" :alt="currentPersona.label"
                                     class="pointer-events-none absolute inset-0 h-full w-full object-cover opacity-35">
                                <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-[#0b1120] via-[#0b1120]/85 to-[#0b1120]/50"></div>

                                <div class="relative flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-teal-400/40 bg-teal-500/15 px-2.5 py-0.5 text-[11px] font-semibold text-teal-200">
                                            Step 3 of 3 · <span x-text="currentPersona.label"></span>
                                        </span>
                                        <h2 class="mt-2 text-xl font-bold text-white" x-text="currentPersona.title_prompt"></h2>
                                    </div>
                                    <button type="button" @click="step = 2" class="qb-btn-secondary px-3 py-1.5 text-xs">
                                        Switch Path
                                    </button>
                                </div>
                            </div>

                            <div class="space-y-6 p-5 sm:p-6">
                                <!-- Question 1: Visual Field / Track Selector -->
                                <div>
                                    <label class="qb-label text-sm font-semibold text-white">
                                        1. Pick your area or discipline
                                    </label>
                                    <div class="mt-2.5 grid grid-cols-2 gap-3 sm:grid-cols-3">
                                        <template x-for="item in currentPersona.fields" :key="item.key">
                                            <button type="button"
                                                    @click="selectField(item.key)"
                                                    class="group relative overflow-hidden rounded-xl border text-left transition-all"
                                                    :class="field === item.key
                                                        ? 'border-teal-400 bg-slate-900 ring-2 ring-teal-400/40'
                                                        : 'border-slate-800 bg-slate-950/60 hover:border-slate-600'">
                                                <div class="relative aspect-[16/9] w-full overflow-hidden bg-[#080d18]">
                                                    <img :src="item.image" :alt="item.label"
                                                         class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105">
                                                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-slate-950 via-transparent to-transparent"></div>
                                                    <span x-show="field === item.key"
                                                          class="absolute top-1.5 right-1.5 flex h-5 w-5 items-center justify-center rounded-full bg-teal-400 text-[11px] font-bold text-slate-950">✓</span>
                                                </div>
                                                <div class="p-2.5">
                                                    <p class="text-xs font-bold text-white" x-text="item.label"></p>
                                                    <p class="mt-0.5 line-clamp-2 text-[10px] leading-snug text-slate-400" x-text="item.subtitle"></p>
                                                </div>
                                            </button>
                                        </template>
                                    </div>
                                </div>

                                <!-- Question 2: Specific Course or Job Role -->
                                <div>
                                    <label for="persona_title" class="qb-label text-sm font-semibold text-white">
                                        2. <span x-text="currentPersona.title_label"></span>
                                    </label>
                                    <input id="persona_title"
                                           name="persona_title"
                                           type="text"
                                           maxlength="120"
                                           x-model="personaTitle"
                                           :placeholder="currentPersona.title_placeholder"
                                           class="qb-input">
                                    <!-- Quick-pick suggestions -->
                                    <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                        <span class="text-[11px] text-slate-500">Quick fill:</span>
                                        <template x-for="preset in quickTitleSuggestions()" :key="preset">
                                            <button type="button"
                                                    @click="personaTitle = preset"
                                                    class="rounded-full border border-slate-700/80 bg-slate-900 px-2.5 py-0.5 text-[11px] text-slate-300 transition hover:border-blue-400/60 hover:text-blue-200"
                                                    x-text="preset"></button>
                                        </template>
                                    </div>
                                </div>

                                <!-- Question 3: Stage / Work Style -->
                                <div>
                                    <label class="qb-label text-sm font-semibold text-white">
                                        3. <span x-text="currentPersona.stage_label"></span>
                                    </label>
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        <template x-for="st in currentPersona.stages" :key="st.key">
                                            <button type="button"
                                                    @click="stage = st.key"
                                                    class="rounded-xl border px-3 py-2 text-xs font-semibold transition-all"
                                                    :class="stage === st.key
                                                        ? 'border-blue-400 bg-blue-500/20 text-blue-100 shadow-sm shadow-blue-500/20'
                                                        : 'border-slate-800 bg-slate-900/70 text-slate-300 hover:border-slate-600'"
                                                    x-text="st.label"></button>
                                        </template>
                                    </div>
                                </div>

                                <!-- Question 4: Priorities / Focus Chips -->
                                <div>
                                    <div class="flex items-center justify-between">
                                        <label class="qb-label mb-0 text-sm font-semibold text-white">
                                            4. What do you want to tackle first?
                                        </label>
                                        <span class="text-[11px] text-slate-400">Pick any that fit</span>
                                    </div>
                                    <div class="mt-2.5 grid gap-2.5 sm:grid-cols-2">
                                        <template x-for="g in currentPersona.goals" :key="g.key">
                                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-3 transition-all"
                                                   :class="goals.includes(g.key)
                                                       ? 'border-teal-400/70 bg-teal-500/10'
                                                       : 'border-slate-800 bg-slate-900/60 hover:border-slate-700'">
                                                <input type="checkbox"
                                                       name="onboarding_goals[]"
                                                       :value="g.key"
                                                       :checked="goals.includes(g.key)"
                                                       @change="toggleGoal(g.key)"
                                                       class="mt-0.5 h-4 w-4 rounded border-slate-600 bg-slate-950 text-teal-500 focus:ring-teal-500">
                                                <div class="min-w-0">
                                                    <p class="text-xs font-semibold text-white" x-text="g.label"></p>
                                                    <p class="mt-0.5 text-[11px] text-slate-400" x-text="g.hint"></p>
                                                </div>
                                            </label>
                                        </template>
                                    </div>
                                </div>

                                <!-- Question 5: Starter Quest Pace -->
                                <div>
                                    <label class="qb-label text-sm font-semibold text-white">
                                        5. How many starter tasks should we generate?
                                    </label>
                                    <div class="mt-2 grid gap-2.5 sm:grid-cols-3">
                                        <template x-for="p in catalog.paces" :key="p.key">
                                            <button type="button"
                                                    @click="pace = p.key"
                                                    class="rounded-xl border p-3 text-left transition-all"
                                                    :class="pace === p.key
                                                        ? 'border-amber-400/80 bg-amber-500/10 ring-1 ring-amber-400/40'
                                                        : 'border-slate-800 bg-slate-900/60 hover:border-slate-700'">
                                                <div class="flex items-center justify-between">
                                                    <span class="text-xs font-bold text-white" x-text="p.label"></span>
                                                    <span class="rounded-md bg-slate-800 px-1.5 py-0.5 text-[10px] font-bold text-amber-300"
                                                          x-text="p.count + ' tasks'"></span>
                                                </div>
                                                <p class="mt-1 text-[11px] leading-snug text-slate-400" x-text="p.description"></p>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Right 5 cols: Live Auto-Generated Starter Quest Preview -->
                        <div class="flex flex-col gap-5 lg:col-span-5">
                            <div class="qb-card flex flex-1 flex-col justify-between p-5 sm:p-6 shadow-2xl shadow-black/40">
                                <div>
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-teal-300">
                                            <x-icon name="sparkles" class="h-4 w-4" />
                                            Live Starter Board Preview
                                        </span>
                                        <span class="rounded-full border border-amber-500/40 bg-amber-500/10 px-2.5 py-0.5 text-xs font-bold text-amber-300">
                                            +<span x-text="previewTotalXp()"></span> XP ready
                                        </span>
                                    </div>

                                    <!-- Starter Project Card -->
                                    <div class="mt-4 overflow-hidden rounded-xl border border-slate-700/80 bg-slate-950/70">
                                        <div class="relative h-24 w-full overflow-hidden">
                                            <img :src="selectedFieldObj().image" :alt="selectedFieldObj().label"
                                                 class="h-full w-full object-cover opacity-85">
                                            <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/35 to-transparent"></div>
                                            <div class="absolute bottom-2.5 left-3 right-3">
                                                <p class="text-[10px] font-semibold uppercase tracking-wider text-blue-300">Auto-Created Project</p>
                                                <p class="truncate text-sm font-bold text-white" x-text="previewProjectName()"></p>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Previewed Auto-Generated Tasks -->
                                    <div class="mt-4 space-y-2.5">
                                        <template x-for="(t, idx) in previewTasks()" :key="idx">
                                            <div class="flex items-start justify-between gap-2.5 rounded-xl border border-slate-800/90 bg-slate-900/75 p-3">
                                                <div class="min-w-0 flex-1">
                                                    <p class="text-xs font-semibold leading-snug text-slate-100" x-text="t.title"></p>
                                                    <div class="mt-1.5 flex flex-wrap items-center gap-1.5 text-[10px]">
                                                        <span class="rounded border px-1.5 py-0.5 font-semibold capitalize"
                                                              :class="priorityClass(t.priority)"
                                                              x-text="t.priority"></span>
                                                        <span class="text-slate-400" x-text="t.due"></span>
                                                    </div>
                                                </div>
                                                <span class="shrink-0 rounded-md border border-teal-500/30 bg-teal-500/10 px-2 py-0.5 text-[11px] font-bold text-teal-300">
                                                    +<span x-text="xpMap[t.priority] ?? 20"></span> XP
                                                </span>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                <!-- Launch Actions -->
                                <div class="mt-6 space-y-3 border-t border-slate-800 pt-5">
                                    <button type="submit" class="qb-btn-teal w-full py-3 text-sm font-bold shadow-lg shadow-teal-500/20">
                                        <x-icon name="sparkles" class="h-4 w-4" />
                                        <span>Create Account &amp; Generate My Tasks</span>
                                    </button>
                                    <button type="button" @click="step = 2" class="qb-btn-secondary w-full py-2 text-xs">
                                        ← Back to Choose Path
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('onboardingRegistrationWizard', (cfg) => ({
                catalog: cfg.catalog,
                xpMap: cfg.xpMap || { low: 10, medium: 20, high: 35, urgent: 50 },
                step: cfg.initialStep || 1,
                stepError: '',
                showPw: false,
                tz: cfg.initialTz || '',
                persona: cfg.initialPersona || 'student',
                field: cfg.initialField || 'computer_science',
                personaTitle: cfg.initialTitle || '',
                stage: cfg.initialStage || 'junior',
                goals: Array.isArray(cfg.initialGoals) ? [...cfg.initialGoals] : ['exams', 'assignments'],
                pace: cfg.initialPace || 'balanced',
                steps: [
                    { num: 1, label: 'Account' },
                    { num: 2, label: 'Your Path' },
                    { num: 3, label: 'Tailor Quests' },
                ],

                init() {
                    if (!this.tz) {
                        try {
                            this.tz = Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC';
                        } catch (e) {
                            this.tz = 'UTC';
                        }
                    }
                    this.ensureValidSelectionForPersona();
                },

                get personaList() {
                    return Object.values(this.catalog.personas);
                },

                get currentPersona() {
                    return this.catalog.personas[this.persona] || this.catalog.personas.student;
                },

                ensureValidSelectionForPersona() {
                    const p = this.currentPersona;
                    if (!p.fields.some((f) => f.key === this.field)) {
                        this.field = p.fields[0].key;
                    }
                    if (!p.stages.some((s) => s.key === this.stage)) {
                        this.stage = p.stages[0].key;
                    }
                    const validGoalKeys = p.goals.map((g) => g.key);
                    this.goals = this.goals.filter((g) => validGoalKeys.includes(g));
                    if (this.goals.length === 0 && p.goals.length >= 2) {
                        this.goals = [p.goals[0].key, p.goals[1].key];
                    }
                },

                selectPersona(val) {
                    this.persona = val;
                    this.personaTitle = '';
                    const p = this.currentPersona;
                    this.field = p.fields[0].key;
                    this.stage = p.stages[0].key;
                    this.goals = p.goals.slice(0, 2).map((g) => g.key);
                },

                selectField(key) {
                    this.field = key;
                },

                toggleGoal(key) {
                    if (this.goals.includes(key)) {
                        this.goals = this.goals.filter((g) => g !== key);
                    } else {
                        this.goals.push(key);
                    }
                },

                selectedFieldObj() {
                    return this.currentPersona.fields.find((f) => f.key === this.field) || this.currentPersona.fields[0];
                },

                validateAccountStep() {
                    const name = (this.$refs.name?.value || '').trim();
                    const username = (this.$refs.username?.value || '').trim();
                    const email = (this.$refs.email?.value || '').trim();
                    const pw = this.$refs.password?.value || '';
                    const pwConfirm = this.$refs.passwordConfirmation?.value || '';

                    if (name.length < 2) {
                        this.stepError = 'Please enter your display name (at least 2 characters).';
                        return false;
                    }
                    if (!/^[A-Za-z0-9_-]{3,40}$/.test(username)) {
                        this.stepError = 'Username must be 3–40 characters using letters, numbers, dashes, or underscores.';
                        return false;
                    }
                    if (!email.includes('@') || !email.includes('.')) {
                        this.stepError = 'Please enter a valid email address.';
                        return false;
                    }
                    if (pw.length < 8) {
                        this.stepError = 'Password must be at least 8 characters long.';
                        return false;
                    }
                    if (pw !== pwConfirm) {
                        this.stepError = 'Password confirmation does not match.';
                        return false;
                    }
                    this.stepError = '';
                    return true;
                },

                nextFromAccount() {
                    if (this.validateAccountStep()) {
                        this.step = 2;
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    }
                },

                goToStep(target) {
                    if (target === 1) {
                        this.stepError = '';
                        this.step = 1;
                        return;
                    }
                    if (this.step === 1 && !this.validateAccountStep()) {
                        return;
                    }
                    this.step = target;
                },

                quickTitleSuggestions() {
                    const map = {
                        computer_science: ['BS Computer Science', 'BS Information Technology', 'Software Engineering'],
                        engineering: ['BS Civil Engineering', 'BS Mechanical Engineering', 'BS Architecture'],
                        business: ['BS Accountancy', 'BS Business Admin', 'MBA Finance'],
                        healthcare: ['BS Nursing', 'BS Biology', 'Doctor of Medicine'],
                        arts_design: ['BA Multimedia Arts', 'BA Psychology', 'BA Communication'],
                        general_study: ['Senior High STEM', 'Data Science Bootcamp', 'Law School'],
                        software_tech: ['Full-Stack Developer', 'Backend Engineer', 'QA Automation Engineer'],
                        design_creative: ['Product Designer', 'UI/UX Designer', 'Brand Strategist'],
                        business_ops: ['Project Manager', 'Operations Lead', 'Product Manager'],
                        marketing_growth: ['Digital Marketer', 'Content Strategist', 'Account Executive'],
                        finance_law: ['Financial Analyst', 'CPA / Auditor', 'Legal Counsel'],
                        health_education: ['Registered Nurse', 'University Educator', 'Clinical Specialist'],
                        creative_project: ['Launch Indie Web App', 'Write a Novel', 'Build YouTube Channel'],
                        self_learning: ['Learn Japanese N4', 'Master Laravel & Vue', 'Read 24 Books'],
                        health_fitness: ['Train for a 5K', 'Daily Strength Routine', 'Clean Sleep Habit'],
                        personal_productivity: ['Organize Finances', 'Minimalist Home Reset', 'Weekly Clarity System'],
                    };
                    return map[this.field] || [];
                },

                subjectName() {
                    const trimmed = (this.personaTitle || '').trim();
                    return trimmed !== '' ? trimmed : this.selectedFieldObj().default_title;
                },

                previewProjectName() {
                    const s = this.subjectName();
                    if (this.persona === 'student') return `${s} — Study Launchpad`;
                    if (this.persona === 'professional') return `${s} — Focus Sprint`;
                    return `${s} — Quest Plan`;
                },

                paceCount() {
                    const found = this.catalog.paces.find((p) => p.key === this.pace);
                    return found ? found.count : 5;
                },

                previewTasks() {
                    const s = this.subjectName();
                    const list = [];

                    if (this.persona === 'student') {
                        list.push({ title: `Map out this week's ${s} schedule & deadlines`, priority: 'high', due: 'Due today' });
                        if (this.goals.includes('exams')) list.push({ title: `Build a timed practice quiz for ${s} exams`, priority: 'urgent', due: 'Due tomorrow' });
                        if (this.goals.includes('assignments')) list.push({ title: `Start next ${s} assignment 48h early`, priority: 'urgent', due: 'Due tomorrow' });
                        if (this.goals.includes('capstone') || ['senior', 'graduate'].includes(this.stage)) list.push({ title: `Advance ${s} capstone / thesis milestone`, priority: 'urgent', due: 'In 2 days' });
                        if (this.goals.includes('portfolio')) list.push({ title: `Add a ${s} highlight to your portfolio`, priority: 'medium', due: 'In 4 days' });
                        if (this.goals.includes('notes')) list.push({ title: `Create weekly review summary for ${s}`, priority: 'low', due: 'In 5 days' });
                        if (this.goals.includes('balance')) list.push({ title: '30-minute movement & recharge break', priority: 'low', due: 'Due today' });
                        list.push({ title: `Complete a deep study / lab session for ${s}`, priority: 'high', due: 'Due tomorrow' });
                        list.push({ title: `Summarize key ${s} lecture concepts`, priority: 'medium', due: 'In 2 days' });
                        list.push({ title: `Weekly ${s} reflection & next-week top 3`, priority: 'medium', due: 'In 6 days' });
                    } else if (this.persona === 'professional') {
                        list.push({ title: `Define top 3 weekly priorities as ${s}`, priority: 'high', due: 'Due today' });
                        if (this.goals.includes('deliverables')) list.push({ title: `90-min deep sprint on #1 ${s} deliverable`, priority: 'urgent', due: 'Due tomorrow' });
                        if (this.goals.includes('clients') || this.stage === 'freelancer') list.push({ title: 'Send proactive updates on open client threads', priority: 'high', due: 'Due tomorrow' });
                        if (this.stage === 'team_lead') list.push({ title: 'Prep 1:1 talking points & team recognition', priority: 'high', due: 'In 2 days' });
                        if (this.stage === 'founder') list.push({ title: 'Review key metrics & talk to a user', priority: 'urgent', due: 'In 2 days' });
                        if (this.goals.includes('planning')) list.push({ title: 'Reach inbox zero & triage weekly calendar', priority: 'medium', due: 'Due today' });
                        if (this.goals.includes('skills')) list.push({ title: `45-min ${s} upskilling or certification block`, priority: 'medium', due: 'In 3 days' });
                        if (this.goals.includes('docs')) list.push({ title: `Document one repeatable ${s} playbook`, priority: 'low', due: 'In 4 days' });
                        if (this.goals.includes('balance')) list.push({ title: 'Clean workday shutdown & recharge walk', priority: 'low', due: 'Due today' });
                        list.push({ title: `Ship tested milestone for ${s}`, priority: 'urgent', due: 'In 2 days' });
                        list.push({ title: `Friday retro & log key ${s} wins`, priority: 'medium', due: 'In 5 days' });
                    } else {
                        list.push({ title: `Break "${s}" into 3 bite-sized milestones`, priority: 'high', due: 'Due today' });
                        list.push({ title: `First 30-min focused session on ${s}`, priority: 'high', due: 'Due tomorrow' });
                        if (this.goals.includes('habits')) list.push({ title: 'Log anchor daily habit to start streak', priority: 'medium', due: 'Due today' });
                        if (this.goals.includes('milestone')) list.push({ title: `Ship first tangible artifact for ${s}`, priority: 'urgent', due: 'In 3 days' });
                        if (this.goals.includes('learning')) list.push({ title: `Study one focused lesson for ${s}`, priority: 'medium', due: 'In 2 days' });
                        if (this.goals.includes('wellness')) list.push({ title: '30-minute workout or outdoor walk', priority: 'low', due: 'Due tomorrow' });
                        if (this.goals.includes('life_admin')) list.push({ title: 'Clear 3 nagging personal errands', priority: 'low', due: 'In 2 days' });
                        list.push({ title: `Reflect on week 1 progress toward ${s}`, priority: 'medium', due: 'In 5 days' });
                    }

                    return list.slice(0, this.paceCount());
                },

                previewTotalXp() {
                    return this.previewTasks().reduce((acc, t) => acc + (this.xpMap[t.priority] || 20), 0);
                },

                priorityClass(priority) {
                    return {
                        low: 'bg-slate-700/70 text-slate-300 border-slate-600',
                        medium: 'bg-blue-500/15 text-blue-300 border-blue-500/40',
                        high: 'bg-amber-500/15 text-amber-300 border-amber-500/40',
                        urgent: 'bg-rose-500/15 text-rose-300 border-rose-500/40',
                    }[priority] || 'bg-blue-500/15 text-blue-300 border-blue-500/40';
                },
            }));
        });
    </script>
</x-guest-layout>
