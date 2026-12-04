<x-app-layout title="Personalize Your Quests">
    <div x-data="onboardingQuestGenerator({
             catalog: @js($onboardingCatalog),
             xpMap: @js($priorityXpMap),
             initialPersona: @js(old('persona_type', $user->persona_type?->value ?? 'student')),
             initialField: @js(old('persona_field', $user->persona_field ?? 'computer_science')),
             initialTitle: @js(old('persona_title', $user->persona_title ?? '')),
             initialStage: @js(old('persona_stage', $user->persona_stage ?? 'junior')),
             initialGoals: @js(old('onboarding_goals', $user->onboarding_goals ?? ['exams', 'assignments'])),
             initialPace: @js(old('onboarding_pace', $user->onboarding_pace ?? 'balanced')),
         })"
         class="space-y-6">

        <!-- Hero Header -->
        <div class="qb-card relative overflow-hidden p-6 sm:p-8">
            <img :src="currentPersona.image" :alt="currentPersona.label"
                 class="pointer-events-none absolute inset-0 h-full w-full object-cover opacity-30 transition-all duration-300">
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-[#0b1120] via-[#0b1120]/90 to-[#0b1120]/50"></div>

            <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-teal-400/40 bg-teal-500/15 px-3 py-1 text-xs font-semibold text-teal-200">
                        <x-icon name="sparkles" class="h-3.5 w-3.5" />
                        Smart Starter Quest Generator
                    </span>
                    <h1 class="mt-2.5 text-2xl font-bold tracking-tight text-white">
                        Tailor QuestBoard to your course, career, or goals
                    </h1>
                    <p class="mt-1 max-w-2xl text-sm text-slate-300">
                        Tell us what you're studying or working on and we'll save your adventurer profile and auto-generate a personalized starter project and task list.
                    </p>
                </div>
                <a href="{{ route('dashboard') }}" class="qb-btn-secondary shrink-0">← Back to Dashboard</a>
            </div>
        </div>

        <form method="POST" action="{{ route('onboarding.store') }}" class="space-y-6">
            @csrf
            <input type="hidden" name="persona_type" :value="persona">
            <input type="hidden" name="persona_field" :value="field">
            <input type="hidden" name="persona_stage" :value="stage">
            <input type="hidden" name="onboarding_pace" :value="pace">

            <!-- Step 1: Illustrated Path Cards -->
            <div class="qb-card p-6">
                <h2 class="text-base font-bold text-white">1. Choose your path</h2>
                <p class="mt-1 text-xs text-slate-400">Are you currently a student, working professional, or pursuing personal goals?</p>

                <div class="mt-4 grid gap-4 md:grid-cols-3">
                    <template x-for="card in personaList" :key="card.value">
                        <button type="button"
                                @click="selectPersona(card.value)"
                                class="group relative flex flex-col overflow-hidden rounded-2xl border text-left transition-all"
                                :class="persona === card.value
                                    ? 'border-teal-400 bg-slate-900 ring-2 ring-teal-400/40 shadow-lg shadow-teal-500/10'
                                    : 'border-slate-800 bg-slate-900/60 hover:border-slate-600'">
                            <div class="relative aspect-[16/9] w-full overflow-hidden bg-[#080d18]">
                                <img :src="card.image" :alt="card.label" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105">
                                <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-slate-950 via-transparent to-transparent"></div>
                                <span class="absolute top-2.5 left-2.5 rounded-full border border-white/15 bg-slate-950/75 px-2.5 py-0.5 text-[10px] font-bold uppercase text-slate-200 backdrop-blur-sm" x-text="card.badge"></span>
                                <span x-show="persona === card.value"
                                      class="absolute top-2.5 right-2.5 flex h-6 w-6 items-center justify-center rounded-full bg-teal-400 text-xs font-bold text-slate-950">✓</span>
                            </div>
                            <div class="p-4">
                                <h3 class="text-base font-bold text-white" x-text="card.label"></h3>
                                <p class="mt-1 text-xs text-slate-400" x-text="card.tagline"></p>
                            </div>
                        </button>
                    </template>
                </div>
            </div>

            <!-- Step 2: Details & Live Preview -->
            <div class="grid gap-6 lg:grid-cols-12">
                <div class="qb-card space-y-6 p-6 lg:col-span-7">
                    <div>
                        <label class="qb-label text-sm font-semibold text-white">2. Select your field or track</label>
                        <div class="mt-2.5 grid grid-cols-2 gap-3 sm:grid-cols-3">
                            <template x-for="item in currentPersona.fields" :key="item.key">
                                <button type="button"
                                        @click="field = item.key"
                                        class="group relative overflow-hidden rounded-xl border text-left transition-all"
                                        :class="field === item.key
                                            ? 'border-teal-400 bg-slate-900 ring-2 ring-teal-400/40'
                                            : 'border-slate-800 bg-slate-950/60 hover:border-slate-600'">
                                    <div class="relative aspect-[16/9] w-full overflow-hidden bg-[#080d18]">
                                        <img :src="item.image" :alt="item.label" class="h-full w-full object-cover">
                                        <span x-show="field === item.key"
                                              class="absolute top-1.5 right-1.5 flex h-5 w-5 items-center justify-center rounded-full bg-teal-400 text-[11px] font-bold text-slate-950">✓</span>
                                    </div>
                                    <div class="p-2.5">
                                        <p class="text-xs font-bold text-white" x-text="item.label"></p>
                                        <p class="mt-0.5 line-clamp-2 text-[10px] text-slate-400" x-text="item.subtitle"></p>
                                    </div>
                                </button>
                            </template>
                        </div>
                    </div>

                    <div>
                        <label for="persona_title" class="qb-label text-sm font-semibold text-white">
                            3. <span x-text="currentPersona.title_label"></span>
                        </label>
                        <input id="persona_title" name="persona_title" type="text" maxlength="120"
                               x-model="personaTitle"
                               :placeholder="currentPersona.title_placeholder"
                               class="qb-input">
                    </div>

                    <div>
                        <label class="qb-label text-sm font-semibold text-white">
                            4. <span x-text="currentPersona.stage_label"></span>
                        </label>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <template x-for="st in currentPersona.stages" :key="st.key">
                                <button type="button"
                                        @click="stage = st.key"
                                        class="rounded-xl border px-3 py-2 text-xs font-semibold transition-all"
                                        :class="stage === st.key
                                            ? 'border-blue-400 bg-blue-500/20 text-blue-100'
                                            : 'border-slate-800 bg-slate-900/70 text-slate-300 hover:border-slate-600'"
                                        x-text="st.label"></button>
                            </template>
                        </div>
                    </div>

                    <div>
                        <label class="qb-label text-sm font-semibold text-white">5. Focus priorities</label>
                        <div class="mt-2 grid gap-2.5 sm:grid-cols-2">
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
                                           class="mt-0.5 h-4 w-4 rounded border-slate-600 bg-slate-950 text-teal-500">
                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold text-white" x-text="g.label"></p>
                                        <p class="mt-0.5 text-[11px] text-slate-400" x-text="g.hint"></p>
                                    </div>
                                </label>
                            </template>
                        </div>
                    </div>

                    <div>
                        <label class="qb-label text-sm font-semibold text-white">6. Starter pack size</label>
                        <div class="mt-2 grid gap-2.5 sm:grid-cols-3">
                            <template x-for="p in catalog.paces" :key="p.key">
                                <button type="button"
                                        @click="pace = p.key"
                                        class="rounded-xl border p-3 text-left transition-all"
                                        :class="pace === p.key
                                            ? 'border-amber-400/80 bg-amber-500/10'
                                            : 'border-slate-800 bg-slate-900/60 hover:border-slate-700'">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-bold text-white" x-text="p.label"></span>
                                        <span class="rounded bg-slate-800 px-1.5 py-0.5 text-[10px] font-bold text-amber-300" x-text="p.count + ' tasks'"></span>
                                    </div>
                                    <p class="mt-1 text-[11px] text-slate-400" x-text="p.description"></p>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- Right Live Summary & Generate CTA -->
                <div class="qb-card flex flex-col justify-between p-6 lg:col-span-5">
                    <div>
                        <h3 class="text-sm font-bold uppercase tracking-wider text-teal-300">Ready to Generate</h3>
                        <div class="mt-4 overflow-hidden rounded-xl border border-slate-700/80 bg-slate-950/70">
                            <div class="relative h-28 w-full overflow-hidden">
                                <img :src="selectedFieldObj().image" :alt="selectedFieldObj().label" class="h-full w-full object-cover opacity-85">
                                <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/35 to-transparent"></div>
                                <div class="absolute bottom-3 left-3 right-3">
                                    <p class="text-[10px] font-semibold uppercase tracking-wider text-blue-300">New Project</p>
                                    <p class="truncate text-sm font-bold text-white" x-text="previewProjectName()"></p>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 rounded-xl border border-slate-800 bg-slate-900/70 p-4 text-xs text-slate-300 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-slate-400">Path</span>
                                <span class="font-semibold text-white" x-text="currentPersona.label"></span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-400">Discipline</span>
                                <span class="font-semibold text-white" x-text="selectedFieldObj().label"></span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-400">Course / Role</span>
                                <span class="font-semibold text-teal-300" x-text="subjectName()"></span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-400">Tasks to generate</span>
                                <span class="font-semibold text-amber-300" x-text="paceCount() + ' personalized quests'"></span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 space-y-2.5 border-t border-slate-800 pt-5">
                        <button type="submit" class="qb-btn-teal w-full py-3 text-sm font-bold">
                            <x-icon name="sparkles" class="h-4 w-4" />
                            <span>Save Profile &amp; Generate Tasks</span>
                        </button>
                        <p class="text-center text-[11px] text-slate-500">
                            Existing tasks are never deleted—new quests are added right into your board.
                        </p>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('onboardingQuestGenerator', (cfg) => ({
                catalog: cfg.catalog,
                xpMap: cfg.xpMap || {},
                persona: cfg.initialPersona || 'student',
                field: cfg.initialField || 'computer_science',
                personaTitle: cfg.initialTitle || '',
                stage: cfg.initialStage || 'junior',
                goals: Array.isArray(cfg.initialGoals) ? [...cfg.initialGoals] : [],
                pace: cfg.initialPace || 'balanced',

                init() {
                    const p = this.currentPersona;
                    if (!p.fields.some((f) => f.key === this.field)) this.field = p.fields[0].key;
                    if (!p.stages.some((s) => s.key === this.stage)) this.stage = p.stages[0].key;
                    const validGoals = p.goals.map((g) => g.key);
                    this.goals = this.goals.filter((g) => validGoals.includes(g));
                    if (this.goals.length === 0) this.goals = p.goals.slice(0, 2).map((g) => g.key);
                },

                get personaList() {
                    return Object.values(this.catalog.personas);
                },

                get currentPersona() {
                    return this.catalog.personas[this.persona] || this.catalog.personas.student;
                },

                selectPersona(val) {
                    this.persona = val;
                    const p = this.currentPersona;
                    this.field = p.fields[0].key;
                    this.stage = p.stages[0].key;
                    this.goals = p.goals.slice(0, 2).map((g) => g.key);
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
            }));
        });
    </script>
</x-app-layout>
