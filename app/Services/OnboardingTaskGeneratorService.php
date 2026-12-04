<?php

namespace App\Services;

use App\Enums\PersonaType;
use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Category;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OnboardingTaskGeneratorService
{
    public function __construct(
        private readonly PlatformSettingService $settingService,
        private readonly StreakService $streakService,
    ) {}

    /**
     * Authoritative onboarding catalog used by registration, onboarding views, validation, and task generation.
     *
     * @return array<string, mixed>
     */
    public function catalog(): array
    {
        return [
            'personas' => [
                PersonaType::Student->value => [
                    'value' => PersonaType::Student->value,
                    'label' => PersonaType::Student->label(),
                    'tagline' => PersonaType::Student->tagline(),
                    'image' => asset(PersonaType::Student->imagePath()),
                    'badge' => 'Academic Track',
                    'accent' => 'blue',
                    'title_label' => 'Course / Major / Program',
                    'title_prompt' => PersonaType::Student->titlePrompt(),
                    'title_placeholder' => PersonaType::Student->titlePlaceholder(),
                    'stage_label' => 'Academic Stage',
                    'fields' => [
                        [
                            'key' => 'computer_science',
                            'label' => 'CS & IT',
                            'subtitle' => 'Coding labs, algorithms, software projects',
                            'image' => asset('images/onboarding/track-tech.svg'),
                            'default_title' => 'Computer Science',
                            'category_name' => 'Engineering & Code',
                        ],
                        [
                            'key' => 'engineering',
                            'label' => 'Engineering & Arch',
                            'subtitle' => 'Problem sets, CAD/designs, lab reports',
                            'image' => asset('images/onboarding/track-engineering.svg'),
                            'default_title' => 'Engineering',
                            'category_name' => 'Academic & Study',
                        ],
                        [
                            'key' => 'business',
                            'label' => 'Business & Finance',
                            'subtitle' => 'Case studies, presentations, analytics',
                            'image' => asset('images/onboarding/track-business.svg'),
                            'default_title' => 'Business Administration',
                            'category_name' => 'Academic & Study',
                        ],
                        [
                            'key' => 'healthcare',
                            'label' => 'Medicine & Sciences',
                            'subtitle' => 'Clinical prep, flashcards, research labs',
                            'image' => asset('images/onboarding/track-science.svg'),
                            'default_title' => 'Health & Sciences',
                            'category_name' => 'Academic & Study',
                        ],
                        [
                            'key' => 'arts_design',
                            'label' => 'Arts & Humanities',
                            'subtitle' => 'Essays, critiques, studio portfolios',
                            'image' => asset('images/onboarding/track-creative.svg'),
                            'default_title' => 'Arts & Design',
                            'category_name' => 'Academic & Study',
                        ],
                        [
                            'key' => 'general_study',
                            'label' => 'Other Course',
                            'subtitle' => 'Custom major, high school, or self-study',
                            'image' => asset('images/onboarding/track-general.svg'),
                            'default_title' => 'Coursework',
                            'category_name' => 'Academic & Study',
                        ],
                    ],
                    'stages' => [
                        ['key' => 'freshman', 'label' => 'Year 1 / Foundation'],
                        ['key' => 'sophomore', 'label' => 'Year 2 / Core'],
                        ['key' => 'junior', 'label' => 'Year 3 / Specialization'],
                        ['key' => 'senior', 'label' => 'Senior / Capstone'],
                        ['key' => 'graduate', 'label' => 'Graduate / Research'],
                    ],
                    'goals' => [
                        ['key' => 'exams', 'label' => 'Ace Upcoming Exams', 'hint' => 'Review sessions & practice tests'],
                        ['key' => 'assignments', 'label' => 'Stay Ahead of Deadlines', 'hint' => 'Labs, essays & problem sets'],
                        ['key' => 'capstone', 'label' => 'Thesis / Capstone Project', 'hint' => 'Milestones & advisor check-ins'],
                        ['key' => 'notes', 'label' => 'Better Study Habits', 'hint' => 'Summaries & spaced repetition'],
                        ['key' => 'portfolio', 'label' => 'Internships & Portfolio', 'hint' => 'Resume, GitHub & showcase'],
                        ['key' => 'balance', 'label' => 'Health & Energy Balance', 'hint' => 'Sleep, movement & breaks'],
                    ],
                ],
                PersonaType::Professional->value => [
                    'value' => PersonaType::Professional->value,
                    'label' => PersonaType::Professional->label(),
                    'tagline' => PersonaType::Professional->tagline(),
                    'image' => asset(PersonaType::Professional->imagePath()),
                    'badge' => 'Career Track',
                    'accent' => 'teal',
                    'title_label' => 'Job Role / What Work You Do',
                    'title_prompt' => PersonaType::Professional->titlePrompt(),
                    'title_placeholder' => PersonaType::Professional->titlePlaceholder(),
                    'stage_label' => 'Work Style',
                    'fields' => [
                        [
                            'key' => 'software_tech',
                            'label' => 'Software & Tech',
                            'subtitle' => 'Engineering sprints, code reviews, shipping',
                            'image' => asset('images/onboarding/track-tech.svg'),
                            'default_title' => 'Software Engineering',
                            'category_name' => 'Engineering & Code',
                        ],
                        [
                            'key' => 'design_creative',
                            'label' => 'Design & Creative',
                            'subtitle' => 'UX flows, brand assets, design reviews',
                            'image' => asset('images/onboarding/track-creative.svg'),
                            'default_title' => 'Product Design',
                            'category_name' => 'Work & Career',
                        ],
                        [
                            'key' => 'business_ops',
                            'label' => 'Operations & PM',
                            'subtitle' => 'Roadmaps, standups, cross-team delivery',
                            'image' => asset('images/onboarding/track-business.svg'),
                            'default_title' => 'Project Management',
                            'category_name' => 'Work & Career',
                        ],
                        [
                            'key' => 'marketing_growth',
                            'label' => 'Marketing & Sales',
                            'subtitle' => 'Campaigns, outreach, pipeline metrics',
                            'image' => asset('images/onboarding/track-general.svg'),
                            'default_title' => 'Marketing & Growth',
                            'category_name' => 'Work & Career',
                        ],
                        [
                            'key' => 'finance_law',
                            'label' => 'Finance & Advisory',
                            'subtitle' => 'Audits, filings, client deliverables',
                            'image' => asset('images/onboarding/track-engineering.svg'),
                            'default_title' => 'Finance & Consulting',
                            'category_name' => 'Work & Career',
                        ],
                        [
                            'key' => 'health_education',
                            'label' => 'Health, Edu & Other',
                            'subtitle' => 'Patient care, teaching, specialized work',
                            'image' => asset('images/onboarding/track-science.svg'),
                            'default_title' => 'Professional Practice',
                            'category_name' => 'Work & Career',
                        ],
                    ],
                    'stages' => [
                        ['key' => 'individual_contributor', 'label' => 'Deep Focus / Specialist'],
                        ['key' => 'team_lead', 'label' => 'Team Lead / Manager'],
                        ['key' => 'freelancer', 'label' => 'Freelance / Client Work'],
                        ['key' => 'founder', 'label' => 'Founder / Multi-Hat'],
                    ],
                    'goals' => [
                        ['key' => 'deliverables', 'label' => 'Ship Key Deliverables', 'hint' => 'High-impact sprint milestones'],
                        ['key' => 'clients', 'label' => 'Stakeholders & Follow-ups', 'hint' => 'Updates, meetings & replies'],
                        ['key' => 'planning', 'label' => 'Weekly Planning & Inbox', 'hint' => 'Clear backlog & priorities'],
                        ['key' => 'skills', 'label' => 'Upskilling & Certifications', 'hint' => 'Career growth blocks'],
                        ['key' => 'docs', 'label' => 'Docs & Process Cleanup', 'hint' => 'Playbooks & templates'],
                        ['key' => 'balance', 'label' => 'Sustainable Work Rhythm', 'hint' => 'Shutdown routine & wellness'],
                    ],
                ],
                PersonaType::Explorer->value => [
                    'value' => PersonaType::Explorer->value,
                    'label' => PersonaType::Explorer->label(),
                    'tagline' => PersonaType::Explorer->tagline(),
                    'image' => asset(PersonaType::Explorer->imagePath()),
                    'badge' => 'Independent Track',
                    'accent' => 'violet',
                    'title_label' => 'Primary Goal or Personal Project',
                    'title_prompt' => PersonaType::Explorer->titlePrompt(),
                    'title_placeholder' => PersonaType::Explorer->titlePlaceholder(),
                    'stage_label' => 'Preferred Rhythm',
                    'fields' => [
                        [
                            'key' => 'creative_project',
                            'label' => 'Creative & Side Build',
                            'subtitle' => 'Apps, writing, art, music, or content',
                            'image' => asset('images/onboarding/track-creative.svg'),
                            'default_title' => 'Creative Side Project',
                            'category_name' => 'Personal & Errands',
                        ],
                        [
                            'key' => 'self_learning',
                            'label' => 'Self-Learning',
                            'subtitle' => 'Languages, coding, books, new skills',
                            'image' => asset('images/onboarding/track-tech.svg'),
                            'default_title' => 'Self-Learning Journey',
                            'category_name' => 'Academic & Study',
                        ],
                        [
                            'key' => 'health_fitness',
                            'label' => 'Health & Habits',
                            'subtitle' => 'Training, nutrition, mindfulness streaks',
                            'image' => asset('images/onboarding/track-science.svg'),
                            'default_title' => 'Health & Daily Habits',
                            'category_name' => 'Health & Habits',
                        ],
                        [
                            'key' => 'personal_productivity',
                            'label' => 'Life Organization',
                            'subtitle' => 'Finances, home resets, weekly clarity',
                            'image' => asset('images/onboarding/track-general.svg'),
                            'default_title' => 'Personal Momentum',
                            'category_name' => 'Personal & Errands',
                        ],
                    ],
                    'stages' => [
                        ['key' => 'steady_daily', 'label' => 'Steady Daily Habits'],
                        ['key' => 'morning_builder', 'label' => 'Morning Deep Work'],
                        ['key' => 'evening_creator', 'label' => 'Evening Sessions'],
                        ['key' => 'weekend_sprinter', 'label' => 'Weekend Sprints'],
                    ],
                    'goals' => [
                        ['key' => 'habits', 'label' => 'Build Daily Consistency', 'hint' => 'Keep streaks alive'],
                        ['key' => 'milestone', 'label' => 'Finish a Personal Milestone', 'hint' => 'Break big goals into steps'],
                        ['key' => 'learning', 'label' => 'Learn Something New', 'hint' => 'Practice & reading blocks'],
                        ['key' => 'wellness', 'label' => 'Fitness & Recharge', 'hint' => 'Workouts & healthy routines'],
                        ['key' => 'life_admin', 'label' => 'Clear Life Admin', 'hint' => 'Errands, budget & workspace'],
                    ],
                ],
            ],
            'paces' => [
                [
                    'key' => 'light',
                    'label' => 'Light Start',
                    'count' => 3,
                    'description' => '3 focused starter tasks to warm up your streak',
                ],
                [
                    'key' => 'balanced',
                    'label' => 'Balanced',
                    'count' => 5,
                    'description' => '5 tailored quests across priorities and goals',
                ],
                [
                    'key' => 'ambitious',
                    'label' => 'Ambitious',
                    'count' => 7,
                    'description' => '7 structured tasks for a full weekly launchpad',
                ],
            ],
        ];
    }

    /**
     * All valid field keys across personas for validation.
     *
     * @return list<string>
     */
    public function allowedFieldKeys(): array
    {
        $keys = [];
        foreach ($this->catalog()['personas'] as $persona) {
            foreach ($persona['fields'] as $field) {
                $keys[] = $field['key'];
            }
        }

        return array_values(array_unique($keys));
    }

    /**
     * All valid stage keys across personas for validation.
     *
     * @return list<string>
     */
    public function allowedStageKeys(): array
    {
        $keys = [];
        foreach ($this->catalog()['personas'] as $persona) {
            foreach ($persona['stages'] as $stage) {
                $keys[] = $stage['key'];
            }
        }

        return array_values(array_unique($keys));
    }

    /**
     * All valid goal keys across personas for validation.
     *
     * @return list<string>
     */
    public function allowedGoalKeys(): array
    {
        $keys = [];
        foreach ($this->catalog()['personas'] as $persona) {
            foreach ($persona['goals'] as $goal) {
                $keys[] = $goal['key'];
            }
        }

        return array_values(array_unique($keys));
    }

    /**
     * Allowed pace keys.
     *
     * @return list<string>
     */
    public function allowedPaceKeys(): array
    {
        return array_column($this->catalog()['paces'], 'key');
    }

    /**
     * Generate a personalized starter project, matched category, and tailored tasks for a user.
     *
     * @return array{project: Project, tasks: list<Task>, total_potential_xp: int}
     */
    public function generateForUser(User $user): array
    {
        $persona = $user->persona_type ?? PersonaType::Explorer;
        $field = $user->persona_field ?: $this->defaultFieldForPersona($persona);
        $title = trim((string) ($user->persona_title ?? ''));
        $stage = $user->persona_stage;
        $goals = is_array($user->onboarding_goals) ? $user->onboarding_goals : [];
        $pace = $user->onboarding_pace ?: 'balanced';

        $subject = $title !== '' ? $title : $this->defaultSubjectFor($persona, $field);
        $taskCount = $this->taskCountForPace($pace);
        $blueprints = $this->buildTaskBlueprints($persona, $field, $subject, $stage, $goals, $taskCount);

        $tz = $this->streakService->safeTimezone($user->timezone);
        $nowLocal = now()->setTimezone($tz);

        return DB::transaction(function () use ($user, $persona, $field, $subject, $blueprints, $nowLocal): array {
            $categoriesByName = Category::query()
                ->visibleTo($user)
                ->get()
                ->keyBy('name');

            $personalCategory = $this->ensurePersonaCategory($user, $persona, $field, $subject, $categoriesByName);

            $projectName = $this->starterProjectName($persona, $subject);
            $project = new Project([
                'name' => Str::limit($projectName, 120, ''),
                'description' => $this->starterProjectDescription($persona, $subject),
                'status' => ProjectStatus::Active,
                'starts_at' => $nowLocal->toDateString(),
                'ends_at' => $nowLocal->copy()->addDays(14)->toDateString(),
            ]);
            $project->user_id = $user->id;
            $project->save();

            $createdTasks = [];
            $totalPotentialXp = 0;

            foreach ($blueprints as $index => $spec) {
                $priority = $spec['priority'];
                $xpReward = $this->settingService->taskXpForPriority($priority);
                $category = $categoriesByName->get($spec['category']) ?? $personalCategory;

                $dueLocal = $nowLocal->copy()
                    ->addDays($spec['due_in_days'])
                    ->setTime($spec['due_hour'] ?? 18, 0);

                if ($spec['due_in_days'] === 0 && $dueLocal->lessThanOrEqualTo($nowLocal)) {
                    $dueLocal = $nowLocal->copy()->addHours(4);
                }

                $task = new Task([
                    'title' => Str::limit($spec['title'], 180, ''),
                    'description' => $spec['description'],
                    'category_id' => $category?->id,
                    'project_id' => ($spec['attach_project'] ?? true) ? $project->id : null,
                    'priority' => $priority,
                    'status' => $index === 0 ? TaskStatus::InProgress : TaskStatus::Pending,
                    'due_at' => $dueLocal->copy()->utc(),
                    'estimated_minutes' => $spec['estimated_minutes'],
                ]);
                $task->user_id = $user->id;
                $task->xp_reward = null;
                $task->save();

                $createdTasks[] = $task;
                $totalPotentialXp += $xpReward;
            }

            return [
                'project' => $project,
                'tasks' => $createdTasks,
                'total_potential_xp' => $totalPotentialXp,
            ];
        });
    }

    /**
     * Build ordered, deduplicated starter task blueprints tailored to the user's onboarding answers.
     *
     * @param  list<string>  $goals
     * @return list<array{
     *     title: string,
     *     description: string,
     *     priority: TaskPriority,
     *     category: string,
     *     due_in_days: int,
     *     due_hour?: int,
     *     estimated_minutes: int,
     *     attach_project?: bool
     * }>
     */
    public function buildTaskBlueprints(
        PersonaType $persona,
        string $field,
        string $subject,
        ?string $stage,
        array $goals,
        int $limit,
    ): array {
        $pool = match ($persona) {
            PersonaType::Student => $this->studentBlueprints($field, $subject, $stage, $goals),
            PersonaType::Professional => $this->professionalBlueprints($field, $subject, $stage, $goals),
            PersonaType::Explorer => $this->explorerBlueprints($field, $subject, $stage, $goals),
        };

        $selected = [];
        $seenTitles = [];

        foreach ($pool as $item) {
            $normalized = mb_strtolower($item['title']);
            if (isset($seenTitles[$normalized])) {
                continue;
            }
            $seenTitles[$normalized] = true;
            $selected[] = $item;

            if (count($selected) >= $limit) {
                break;
            }
        }

        return $selected;
    }

    /**
     * @param  list<string>  $goals
     * @return list<array<string, mixed>>
     */
    private function studentBlueprints(string $field, string $subject, ?string $stage, array $goals): array
    {
        $fieldTasks = match ($field) {
            'computer_science' => [
                [
                    'title' => "Set up {$subject} weekly coding & lab schedule",
                    'description' => "Map out your upcoming {$subject} lectures, coding labs, and assignment submission windows so nothing slips through.",
                    'priority' => TaskPriority::High,
                    'category' => 'Engineering & Code',
                    'due_in_days' => 0,
                    'estimated_minutes' => 30,
                ],
                [
                    'title' => "Complete one {$subject} hands-on coding exercise or lab",
                    'description' => "Push clean, tested code for your current {$subject} module and commit progress to your repository.",
                    'priority' => TaskPriority::High,
                    'category' => 'Engineering & Code',
                    'due_in_days' => 1,
                    'estimated_minutes' => 60,
                ],
                [
                    'title' => "Summarize key {$subject} concepts & algorithms into quick notes",
                    'description' => "Distill this week's lectures into concise flashcards or cheat-sheets you can review before quizzes.",
                    'priority' => TaskPriority::Medium,
                    'category' => 'Academic & Study',
                    'due_in_days' => 2,
                    'estimated_minutes' => 40,
                ],
            ],
            'engineering' => [
                [
                    'title' => "Organize {$subject} syllabus, lab deadlines & problem sets",
                    'description' => "Log every upcoming {$subject} lab report, calculation sheet, and quiz date into your weekly plan.",
                    'priority' => TaskPriority::High,
                    'category' => 'Academic & Study',
                    'due_in_days' => 0,
                    'estimated_minutes' => 30,
                ],
                [
                    'title' => "Solve practice problem set for {$subject}",
                    'description' => 'Work through core derivations and verify units, diagrams, and edge cases step by step.',
                    'priority' => TaskPriority::High,
                    'category' => 'Academic & Study',
                    'due_in_days' => 1,
                    'estimated_minutes' => 60,
                ],
                [
                    'title' => "Prepare {$subject} lab notebook & blueprint checklist",
                    'description' => 'Review apparatus, equations, and safety or design requirements ahead of your next lab session.',
                    'priority' => TaskPriority::Medium,
                    'category' => 'Academic & Study',
                    'due_in_days' => 2,
                    'estimated_minutes' => 45,
                ],
            ],
            'business' => [
                [
                    'title' => "Map out {$subject} case studies, readings & presentation dates",
                    'description' => "Outline this week's {$subject} deliverables and prioritize high-weight graded milestones.",
                    'priority' => TaskPriority::High,
                    'category' => 'Academic & Study',
                    'due_in_days' => 0,
                    'estimated_minutes' => 25,
                ],
                [
                    'title' => "Analyze current {$subject} case study & key financial takeaways",
                    'description' => 'Draft bullet points covering the core problem, quantitative evidence, and strategic recommendation.',
                    'priority' => TaskPriority::High,
                    'category' => 'Academic & Study',
                    'due_in_days' => 1,
                    'estimated_minutes' => 50,
                ],
                [
                    'title' => "Polish {$subject} slide outline or discussion talking points",
                    'description' => 'Turn your reading notes into crisp arguments ready for class participation or group review.',
                    'priority' => TaskPriority::Medium,
                    'category' => 'Work & Career',
                    'due_in_days' => 3,
                    'estimated_minutes' => 35,
                ],
            ],
            'healthcare' => [
                [
                    'title' => "Organize {$subject} lecture topics & clinical/lab checklist",
                    'description' => "Break your current {$subject} unit into manageable daily review blocks so memorization stays steady.",
                    'priority' => TaskPriority::High,
                    'category' => 'Academic & Study',
                    'due_in_days' => 0,
                    'estimated_minutes' => 30,
                ],
                [
                    'title' => "Complete a 30-minute active-recall flashcard deck for {$subject}",
                    'description' => 'Drill high-yield terminology, pathways, or clinical protocols using spaced repetition.',
                    'priority' => TaskPriority::High,
                    'category' => 'Academic & Study',
                    'due_in_days' => 1,
                    'estimated_minutes' => 30,
                ],
                [
                    'title' => "Review {$subject} lab procedures & case scenarios",
                    'description' => 'Walk through key diagnostic or experimental steps and flag any concepts to clarify with instructors.',
                    'priority' => TaskPriority::Medium,
                    'category' => 'Academic & Study',
                    'due_in_days' => 2,
                    'estimated_minutes' => 45,
                ],
            ],
            'arts_design' => [
                [
                    'title' => "Plan {$subject} studio milestones, essays & critique dates",
                    'description' => 'Capture upcoming studio check-ins, drafts, and readings in one clear timeline.',
                    'priority' => TaskPriority::High,
                    'category' => 'Academic & Study',
                    'due_in_days' => 0,
                    'estimated_minutes' => 25,
                ],
                [
                    'title' => "Create moodboard, outline, or first draft for {$subject}",
                    'description' => 'Ship an early rough version so you have plenty of time for iteration and feedback.',
                    'priority' => TaskPriority::High,
                    'category' => 'Academic & Study',
                    'due_in_days' => 1,
                    'estimated_minutes' => 55,
                ],
                [
                    'title' => "Curate references & annotated reading notes for {$subject}",
                    'description' => 'Collect visual inspiration, citations, and key thesis ideas in one organized folder.',
                    'priority' => TaskPriority::Medium,
                    'category' => 'Academic & Study',
                    'due_in_days' => 3,
                    'estimated_minutes' => 40,
                ],
            ],
            default => [
                [
                    'title' => "Map out this week's {$subject} deadlines & study blocks",
                    'description' => "List every upcoming assignment, quiz, and reading for {$subject} so your week starts with clarity.",
                    'priority' => TaskPriority::High,
                    'category' => 'Academic & Study',
                    'due_in_days' => 0,
                    'estimated_minutes' => 25,
                ],
                [
                    'title' => "Complete a 45-minute deep study session for {$subject}",
                    'description' => 'Silence notifications, focus on your toughest topic, and finish with a 5-bullet summary.',
                    'priority' => TaskPriority::High,
                    'category' => 'Academic & Study',
                    'due_in_days' => 1,
                    'estimated_minutes' => 45,
                ],
                [
                    'title' => "Organize {$subject} lecture notes & open questions",
                    'description' => 'Clean up notes from recent classes and highlight concepts to review or ask about.',
                    'priority' => TaskPriority::Medium,
                    'category' => 'Academic & Study',
                    'due_in_days' => 2,
                    'estimated_minutes' => 30,
                ],
            ],
        };

        $goalTasks = [];

        if (in_array('exams', $goals, true)) {
            $goalTasks[] = [
                'title' => "Build a timed practice quiz for upcoming {$subject} exams",
                'description' => "Test yourself without notes on the highest-weight {$subject} topics and log weak spots to revisit.",
                'priority' => TaskPriority::Urgent,
                'category' => 'Academic & Study',
                'due_in_days' => 1,
                'estimated_minutes' => 45,
            ];
        }

        if (in_array('assignments', $goals, true)) {
            $goalTasks[] = [
                'title' => "Tackle your next {$subject} assignment 48 hours before due date",
                'description' => 'Break the rubric into small checkpoints and finish at least the first major milestone early.',
                'priority' => TaskPriority::Urgent,
                'category' => 'Academic & Study',
                'due_in_days' => 1,
                'estimated_minutes' => 50,
            ];
        }

        if (in_array('capstone', $goals, true) || in_array($stage, ['senior', 'graduate'], true)) {
            $goalTasks[] = [
                'title' => "Advance {$subject} capstone / thesis milestone & advisor update",
                'description' => 'Draft your next section, prototype, or literature update and list 2 questions for your advisor.',
                'priority' => TaskPriority::Urgent,
                'category' => $field === 'computer_science' ? 'Engineering & Code' : 'Academic & Study',
                'due_in_days' => 2,
                'estimated_minutes' => 60,
            ];
        }

        if (in_array('portfolio', $goals, true)) {
            $goalTasks[] = [
                'title' => "Add a recent {$subject} project highlight to your resume or portfolio",
                'description' => 'Document one tangible outcome, tool, or skill from your coursework to strengthen internship applications.',
                'priority' => TaskPriority::Medium,
                'category' => 'Work & Career',
                'due_in_days' => 4,
                'estimated_minutes' => 35,
            ];
        }

        if (in_array('notes', $goals, true)) {
            $goalTasks[] = [
                'title' => "Create a reusable weekly review template for {$subject}",
                'description' => 'Set up a 20-minute Sunday review checklist to consolidate lecture takeaways and plan the next week.',
                'priority' => TaskPriority::Low,
                'category' => 'Academic & Study',
                'due_in_days' => 5,
                'estimated_minutes' => 20,
            ];
        }

        if (in_array('balance', $goals, true)) {
            $goalTasks[] = [
                'title' => 'Take a 30-minute movement & recharge break away from screens',
                'description' => 'Protect your energy and memory retention with a walk, workout, or full screen-free reset.',
                'priority' => TaskPriority::Low,
                'category' => 'Health & Habits',
                'due_in_days' => 0,
                'estimated_minutes' => 30,
                'attach_project' => false,
            ];
        }

        $fallbackTasks = [
            [
                'title' => "Review instructor feedback & rubric criteria for {$subject}",
                'description' => 'Spot easy point gains from past feedback so your next submission levels up immediately.',
                'priority' => TaskPriority::Medium,
                'category' => 'Academic & Study',
                'due_in_days' => 3,
                'estimated_minutes' => 25,
            ],
            [
                'title' => 'Run a 15-minute desk & digital folder reset',
                'description' => "Sort downloads, rename {$subject} files cleanly, and prep your study space for distraction-free focus.",
                'priority' => TaskPriority::Low,
                'category' => 'Personal & Errands',
                'due_in_days' => 4,
                'estimated_minutes' => 15,
                'attach_project' => false,
            ],
            [
                'title' => "Complete your end-of-week {$subject} reflection & next-week top 3",
                'description' => 'Celebrate completed wins, carry over unfinished work, and pick your top 3 priorities for next week.',
                'priority' => TaskPriority::Medium,
                'category' => 'Academic & Study',
                'due_in_days' => 6,
                'estimated_minutes' => 20,
            ],
        ];

        return array_merge([$fieldTasks[0]], $goalTasks, array_slice($fieldTasks, 1), $fallbackTasks);
    }

    /**
     * @param  list<string>  $goals
     * @return list<array<string, mixed>>
     */
    private function professionalBlueprints(string $field, string $subject, ?string $stage, array $goals): array
    {
        $fieldTasks = match ($field) {
            'software_tech' => [
                [
                    'title' => "Define top 3 engineering outcomes as {$subject} this week",
                    'description' => 'Lock in your highest-leverage feature, bug fix, or architectural milestone before diving into Slack or email.',
                    'priority' => TaskPriority::High,
                    'category' => 'Engineering & Code',
                    'due_in_days' => 0,
                    'estimated_minutes' => 25,
                ],
                [
                    'title' => 'Clear pending pull requests & unblock teammates',
                    'description' => 'Review open PRs with constructive, actionable comments so team velocity stays smooth.',
                    'priority' => TaskPriority::High,
                    'category' => 'Engineering & Code',
                    'due_in_days' => 1,
                    'estimated_minutes' => 40,
                ],
                [
                    'title' => "Ship a tested increment for your current {$subject} sprint",
                    'description' => 'Finish implementation, add regression tests, and update the ticket status cleanly.',
                    'priority' => TaskPriority::Urgent,
                    'category' => 'Engineering & Code',
                    'due_in_days' => 2,
                    'estimated_minutes' => 90,
                ],
            ],
            'design_creative' => [
                [
                    'title' => "Prioritize this week's key creative deliverables as {$subject}",
                    'description' => 'Align on active briefs, review dates, and design constraints before opening design tools.',
                    'priority' => TaskPriority::High,
                    'category' => 'Work & Career',
                    'due_in_days' => 0,
                    'estimated_minutes' => 25,
                ],
                [
                    'title' => 'Prepare interactive draft or concept deck for critique',
                    'description' => 'Package your latest explorations with clear rationale so stakeholders give sharp feedback.',
                    'priority' => TaskPriority::Urgent,
                    'category' => 'Work & Career',
                    'due_in_days' => 1,
                    'estimated_minutes' => 60,
                ],
                [
                    'title' => 'Tidy shared component library & handoff specs',
                    'description' => 'Verify spacing, states, and assets so collaborators can execute without guesswork.',
                    'priority' => TaskPriority::Medium,
                    'category' => 'Work & Career',
                    'due_in_days' => 3,
                    'estimated_minutes' => 45,
                ],
            ],
            'business_ops' => [
                [
                    'title' => "Audit weekly roadmap & blockers as {$subject}",
                    'description' => 'Identify the top 3 deliverables that move KPIs forward and clear dependencies early.',
                    'priority' => TaskPriority::High,
                    'category' => 'Work & Career',
                    'due_in_days' => 0,
                    'estimated_minutes' => 30,
                ],
                [
                    'title' => 'Send crisp mid-week status update to stakeholders',
                    'description' => 'Share progress, risks, and clear next-step owners in a concise scannable memo.',
                    'priority' => TaskPriority::High,
                    'category' => 'Work & Career',
                    'due_in_days' => 2,
                    'estimated_minutes' => 25,
                ],
                [
                    'title' => 'Streamline one recurring operational bottleneck',
                    'description' => 'Automate or template a repetitive workflow to reclaim focus hours every week.',
                    'priority' => TaskPriority::Medium,
                    'category' => 'Work & Career',
                    'due_in_days' => 4,
                    'estimated_minutes' => 45,
                ],
            ],
            'marketing_growth' => [
                [
                    'title' => "Review active campaigns & weekly targets as {$subject}",
                    'description' => 'Check conversion metrics, launch timelines, and content deadlines for the week.',
                    'priority' => TaskPriority::High,
                    'category' => 'Work & Career',
                    'due_in_days' => 0,
                    'estimated_minutes' => 30,
                ],
                [
                    'title' => 'Draft & schedule high-impact campaign copy or outreach batch',
                    'description' => 'Ship one measurable growth experiment or customer touchpoint before mid-week.',
                    'priority' => TaskPriority::Urgent,
                    'category' => 'Work & Career',
                    'due_in_days' => 1,
                    'estimated_minutes' => 50,
                ],
                [
                    'title' => 'Analyze channel performance & log top 3 insights',
                    'description' => 'Capture what resonated, pause underperforming efforts, and feed learnings into next sprint.',
                    'priority' => TaskPriority::Medium,
                    'category' => 'Work & Career',
                    'due_in_days' => 4,
                    'estimated_minutes' => 40,
                ],
            ],
            'finance_law' => [
                [
                    'title' => "Prioritize compliance, filings & client deadlines as {$subject}",
                    'description' => 'Review upcoming regulatory or reporting dates and block uninterrupted review windows.',
                    'priority' => TaskPriority::High,
                    'category' => 'Work & Career',
                    'due_in_days' => 0,
                    'estimated_minutes' => 30,
                ],
                [
                    'title' => 'Complete quality review on your top priority client deliverable',
                    'description' => 'Cross-check numbers, clauses, and supporting documentation before sign-off.',
                    'priority' => TaskPriority::Urgent,
                    'category' => 'Work & Career',
                    'due_in_days' => 1,
                    'estimated_minutes' => 60,
                ],
                [
                    'title' => 'Reconcile tracking sheets & archive closed case notes',
                    'description' => 'Keep audit trails spotless and summarize next actions for active accounts.',
                    'priority' => TaskPriority::Medium,
                    'category' => 'Work & Career',
                    'due_in_days' => 3,
                    'estimated_minutes' => 40,
                ],
            ],
            default => [
                [
                    'title' => "Plan your top 3 professional priorities as {$subject}",
                    'description' => 'Block focused time for your highest-value work before reactive requests fill your calendar.',
                    'priority' => TaskPriority::High,
                    'category' => 'Work & Career',
                    'due_in_days' => 0,
                    'estimated_minutes' => 25,
                ],
                [
                    'title' => "Complete a 60-minute deep-work block on your main {$subject} task",
                    'description' => 'Turn off alerts and push your most important deliverable across the finish line.',
                    'priority' => TaskPriority::Urgent,
                    'category' => 'Work & Career',
                    'due_in_days' => 1,
                    'estimated_minutes' => 60,
                ],
                [
                    'title' => "Follow up on key notes, schedules & coordination for {$subject}",
                    'description' => 'Close open loops with colleagues, clients, or students so nothing lingers.',
                    'priority' => TaskPriority::Medium,
                    'category' => 'Work & Career',
                    'due_in_days' => 2,
                    'estimated_minutes' => 30,
                ],
            ],
        };

        $goalTasks = [];

        if (in_array('deliverables', $goals, true)) {
            $goalTasks[] = [
                'title' => "Complete a 90-minute deep-focus sprint on your #1 {$subject} deliverable",
                'description' => 'Protect an uninterrupted calendar block to drive real progress on your flagship milestone.',
                'priority' => TaskPriority::Urgent,
                'category' => $field === 'software_tech' ? 'Engineering & Code' : 'Work & Career',
                'due_in_days' => 1,
                'estimated_minutes' => 90,
            ];
        }

        if (in_array('clients', $goals, true) || $stage === 'freelancer') {
            $goalTasks[] = [
                'title' => 'Send proactive status updates & follow up on open client threads',
                'description' => 'Confirm expectations, share progress snapshots, and review upcoming invoices or proposals.',
                'priority' => TaskPriority::High,
                'category' => 'Work & Career',
                'due_in_days' => 1,
                'estimated_minutes' => 30,
            ];
        }

        if ($stage === 'team_lead') {
            $goalTasks[] = [
                'title' => 'Prep 1:1 talking points & recognize a teammate win',
                'description' => 'Check in on team blockers, growth goals, and workload balance ahead of your next sync.',
                'priority' => TaskPriority::High,
                'category' => 'Work & Career',
                'due_in_days' => 2,
                'estimated_minutes' => 30,
            ];
        } elseif ($stage === 'founder') {
            $goalTasks[] = [
                'title' => 'Review runway metrics & speak with one customer or user',
                'description' => 'Stay grounded in real user feedback while keeping weekly strategic priorities sharp.',
                'priority' => TaskPriority::Urgent,
                'category' => 'Work & Career',
                'due_in_days' => 2,
                'estimated_minutes' => 45,
            ];
        }

        if (in_array('planning', $goals, true)) {
            $goalTasks[] = [
                'title' => 'Reach inbox zero & triage calendar for the next 5 days',
                'description' => 'Archive resolved threads, decline low-value meetings, and protect maker blocks.',
                'priority' => TaskPriority::Medium,
                'category' => 'Work & Career',
                'due_in_days' => 0,
                'estimated_minutes' => 25,
            ];
        }

        if (in_array('skills', $goals, true)) {
            $goalTasks[] = [
                'title' => "Dedicate 45 minutes to {$subject} upskilling or certification prep",
                'description' => 'Read an industry deep-dive, complete a course module, or practice a new skill that compounds your career.',
                'priority' => TaskPriority::Medium,
                'category' => 'Academic & Study',
                'due_in_days' => 3,
                'estimated_minutes' => 45,
            ];
        }

        if (in_array('docs', $goals, true)) {
            $goalTasks[] = [
                'title' => "Document one repeatable {$subject} playbook or SOP",
                'description' => 'Capture tribal knowledge into a clean reference doc so future tasks take half the time.',
                'priority' => TaskPriority::Low,
                'category' => 'Work & Career',
                'due_in_days' => 4,
                'estimated_minutes' => 35,
            ];
        }

        if (in_array('balance', $goals, true)) {
            $goalTasks[] = [
                'title' => 'Execute a clean workday shutdown & 30-minute recharge walk',
                'description' => 'Write tomorrow’s first task, close work tabs on time, and step away to reset.',
                'priority' => TaskPriority::Low,
                'category' => 'Health & Habits',
                'due_in_days' => 0,
                'estimated_minutes' => 30,
                'attach_project' => false,
            ];
        }

        $fallbackTasks = [
            [
                'title' => "Run Friday retrospective & log key {$subject} wins",
                'description' => 'Record shipped impact (great for performance reviews!) and set your top 3 priorities for Monday.',
                'priority' => TaskPriority::Medium,
                'category' => 'Work & Career',
                'due_in_days' => 5,
                'estimated_minutes' => 20,
            ],
            [
                'title' => 'Declutter workspace & review recurring tasks',
                'description' => 'Tidy notes, close stale browser tabs, and drop tasks that no longer matter.',
                'priority' => TaskPriority::Low,
                'category' => 'Personal & Errands',
                'due_in_days' => 6,
                'estimated_minutes' => 20,
                'attach_project' => false,
            ],
        ];

        return array_merge([$fieldTasks[0]], $goalTasks, array_slice($fieldTasks, 1), $fallbackTasks);
    }

    /**
     * @param  list<string>  $goals
     * @return list<array<string, mixed>>
     */
    private function explorerBlueprints(string $field, string $subject, ?string $stage, array $goals): array
    {
        $core = [
            [
                'title' => "Break \"{$subject}\" into 3 bite-sized milestones",
                'description' => "Define what a great first win looks like for {$subject} over the next two weeks.",
                'priority' => TaskPriority::High,
                'category' => $this->defaultCategoryNameFor($field),
                'due_in_days' => 0,
                'estimated_minutes' => 20,
            ],
            [
                'title' => "Complete your first 30-minute focused session on {$subject}",
                'description' => 'Start small and build momentum—completing this first session immediately builds your streak.',
                'priority' => TaskPriority::High,
                'category' => $this->defaultCategoryNameFor($field),
                'due_in_days' => 1,
                'estimated_minutes' => 30,
            ],
        ];

        $goalTasks = [];

        if (in_array('habits', $goals, true)) {
            $goalTasks[] = [
                'title' => 'Log your anchor daily habit to start a 3-day streak',
                'description' => 'Pick one repeatable 15-minute habit you can win every single day.',
                'priority' => TaskPriority::Medium,
                'category' => 'Health & Habits',
                'due_in_days' => 0,
                'estimated_minutes' => 15,
            ];
        }

        if (in_array('milestone', $goals, true)) {
            $goalTasks[] = [
                'title' => "Ship the first tangible artifact for {$subject}",
                'description' => 'Produce a concrete draft, prototype, or checkpoint you can see and celebrate.',
                'priority' => TaskPriority::Urgent,
                'category' => $this->defaultCategoryNameFor($field),
                'due_in_days' => 3,
                'estimated_minutes' => 60,
            ];
        }

        if (in_array('learning', $goals, true)) {
            $goalTasks[] = [
                'title' => "Study one focused lesson or chapter related to {$subject}",
                'description' => 'Write down 3 practical takeaways you can apply right away.',
                'priority' => TaskPriority::Medium,
                'category' => 'Academic & Study',
                'due_in_days' => 2,
                'estimated_minutes' => 35,
            ];
        }

        if (in_array('wellness', $goals, true)) {
            $goalTasks[] = [
                'title' => 'Complete a 30-minute workout, stretch, or outdoor walk',
                'description' => 'Boost mood and focus while earning XP for taking care of your body.',
                'priority' => TaskPriority::Low,
                'category' => 'Health & Habits',
                'due_in_days' => 1,
                'estimated_minutes' => 30,
                'attach_project' => false,
            ];
        }

        if (in_array('life_admin', $goals, true)) {
            $goalTasks[] = [
                'title' => 'Clear 3 nagging personal errands or home resets',
                'description' => 'Batch quick bills, messages, or tidy-ups to free up mental space.',
                'priority' => TaskPriority::Low,
                'category' => 'Personal & Errands',
                'due_in_days' => 2,
                'estimated_minutes' => 25,
                'attach_project' => false,
            ];
        }

        $fallback = [
            [
                'title' => "Reflect on week 1 progress toward {$subject}",
                'description' => 'Note what felt energizing, remove friction, and queue next week’s quests.',
                'priority' => TaskPriority::Medium,
                'category' => 'Personal & Errands',
                'due_in_days' => 5,
                'estimated_minutes' => 20,
            ],
            [
                'title' => 'Refresh your environment & prep tools for tomorrow',
                'description' => 'Make the next action effortless so starting takes under 2 minutes.',
                'priority' => TaskPriority::Low,
                'category' => 'Personal & Errands',
                'due_in_days' => 4,
                'estimated_minutes' => 15,
                'attach_project' => false,
            ],
            [
                'title' => "Celebrate a milestone & pick your next {$subject} stretch quest",
                'description' => 'Level up your momentum by choosing one exciting challenge for the following week.',
                'priority' => TaskPriority::Medium,
                'category' => $this->defaultCategoryNameFor($field),
                'due_in_days' => 6,
                'estimated_minutes' => 25,
            ],
        ];

        return array_merge($core, $goalTasks, $fallback);
    }

    private function defaultFieldForPersona(PersonaType $persona): string
    {
        return match ($persona) {
            PersonaType::Student => 'general_study',
            PersonaType::Professional => 'business_ops',
            PersonaType::Explorer => 'personal_productivity',
        };
    }

    private function defaultSubjectFor(PersonaType $persona, string $field): string
    {
        $fields = $this->catalog()['personas'][$persona->value]['fields'] ?? [];
        foreach ($fields as $item) {
            if ($item['key'] === $field) {
                return $item['default_title'];
            }
        }

        return match ($persona) {
            PersonaType::Student => 'Coursework',
            PersonaType::Professional => 'Weekly Work',
            PersonaType::Explorer => 'Personal Goals',
        };
    }

    private function defaultCategoryNameFor(string $field): string
    {
        return match ($field) {
            'self_learning' => 'Academic & Study',
            'health_fitness' => 'Health & Habits',
            default => 'Personal & Errands',
        };
    }

    private function taskCountForPace(string $pace): int
    {
        return match ($pace) {
            'light' => 3,
            'ambitious' => 7,
            default => 5,
        };
    }

    private function starterProjectName(PersonaType $persona, string $subject): string
    {
        return match ($persona) {
            PersonaType::Student => "{$subject} — Study Launchpad",
            PersonaType::Professional => "{$subject} — Focus Sprint",
            PersonaType::Explorer => "{$subject} — Quest Plan",
        };
    }

    private function starterProjectDescription(PersonaType $persona, string $subject): string
    {
        return match ($persona) {
            PersonaType::Student => "Auto-generated starter quest plan tailored for your {$subject} studies. Customize, complete, or expand anytime.",
            PersonaType::Professional => "Auto-generated starter sprint tailored for your work as {$subject}. Track deliverables and build daily momentum.",
            PersonaType::Explorer => "Auto-generated starter plan for {$subject}. Complete tasks to earn XP, build streaks, and unlock achievements.",
        };
    }

    /**
     * Ensure the user has a relevant category even if global categories were not seeded (e.g. fresh installs or tests).
     *
     * @param  Collection<string, Category>  $categoriesByName
     */
    private function ensurePersonaCategory(
        User $user,
        PersonaType $persona,
        string $field,
        string $subject,
        Collection $categoriesByName,
    ): Category {
        $preferredName = match ($persona) {
            PersonaType::Student => $field === 'computer_science' ? 'Engineering & Code' : 'Academic & Study',
            PersonaType::Professional => $field === 'software_tech' ? 'Engineering & Code' : 'Work & Career',
            PersonaType::Explorer => $this->defaultCategoryNameFor($field),
        };

        if ($categoriesByName->has($preferredName)) {
            return $categoriesByName->get($preferredName);
        }

        $customName = Str::limit($subject, 45, '');
        $existingCustom = $user->categories()->where('name', $customName)->first();
        if ($existingCustom) {
            return $existingCustom;
        }

        $category = new Category([
            'name' => $customName !== '' ? $customName : $preferredName,
            'color' => match ($persona) {
                PersonaType::Student => 'blue',
                PersonaType::Professional => 'teal',
                PersonaType::Explorer => 'violet',
            },
            'icon' => match ($persona) {
                PersonaType::Student => $field === 'computer_science' ? 'code' : 'book',
                PersonaType::Professional => $field === 'software_tech' ? 'code' : 'briefcase',
                PersonaType::Explorer => 'sparkles',
            },
        ]);
        $category->user_id = $user->id;
        $category->save();

        return $category;
    }
}
