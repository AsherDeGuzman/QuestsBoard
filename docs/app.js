/**
 * QuestBoard — Interactive Client-Side Demo Engine v2 (GitHub Pages Edition)
 * Mirrors the full Laravel 13 application in localStorage:
 *  - OnboardingTaskGeneratorService: Student / Professional / Explorer visual questionnaire + auto-generated tasks
 *  - TaskProof & AdminTaskReview: users upload proof (image/file/note) -> Pending Review -> Admin decides XP & approves/rejects
 *  - LevelService: XP(L) = 100 * (L - 1)^2
 *  - XpService: immutable, idempotency-keyed XP ledger
 *  - StreakService, QuestProgressService, AchievementService, LeaderboardService
 */
(function () {
    const STORAGE_KEY = 'questboard.pages.demo.v2';
    const ASSET_BASE = window.QB_ASSET_BASE || './';
    function resolveAsset(p) { if (!p || p.startsWith('data:') || p.startsWith('http') || p.startsWith(ASSET_BASE)) return p; return ASSET_BASE + p.replace(/^\.\//, ''); }

    const SUGGESTED_PRIORITY_XP = {
        low: 10,
        medium: 20,
        high: 35,
        urgent: 50,
    };

    const PRIORITY_META = {
        low: { label: 'Low', suggestedXp: 10, badge: 'border-slate-600/60 bg-slate-800/80 text-slate-300' },
        medium: { label: 'Medium', suggestedXp: 20, badge: 'border-blue-500/40 bg-blue-500/15 text-blue-300' },
        high: { label: 'High', suggestedXp: 35, badge: 'border-amber-500/40 bg-amber-500/15 text-amber-300' },
        urgent: { label: 'Urgent', suggestedXp: 50, badge: 'border-rose-500/40 bg-rose-500/15 text-rose-300' },
    };

    const STATUS_META = {
        pending: { label: 'Pending', badge: 'border-slate-600/60 bg-slate-800/80 text-slate-300' },
        in_progress: { label: 'In Progress', badge: 'border-sky-500/40 bg-sky-500/15 text-sky-300' },
        pending_review: { label: 'Pending Review', badge: 'border-amber-500/40 bg-amber-500/15 text-amber-300' },
        rejected: { label: 'Needs Revision', badge: 'border-rose-500/40 bg-rose-500/15 text-rose-300' },
        completed: { label: 'Completed', badge: 'border-teal-500/40 bg-teal-500/15 text-teal-300' },
    };

    const CAT_COLORS = {
        blue: 'border-blue-500/40 bg-blue-500/15 text-blue-300',
        teal: 'border-teal-500/40 bg-teal-500/15 text-teal-300',
        indigo: 'border-indigo-500/40 bg-indigo-500/15 text-indigo-300',
        emerald: 'border-emerald-500/40 bg-emerald-500/15 text-emerald-300',
        amber: 'border-amber-500/40 bg-amber-500/15 text-amber-300',
        violet: 'border-violet-500/40 bg-violet-500/15 text-violet-300',
    };

    const ONBOARDING_CATALOG = {
        student: {
            value: 'student',
            label: 'Student',
            badge: 'Academic Track',
            tagline: 'Courses, exams, labs, and capstone milestones',
            image: resolveAsset('./assets/images/onboarding/path-student.jpg'),
            titleLabel: 'What course or program are you taking?',
            titlePlaceholder: 'e.g., BS Computer Science, BS Nursing, BA Design',
            stageLabel: 'Academic Stage',
            stages: ['Year 1 / Foundation', 'Year 2 / Core', 'Year 3 / Specialization', 'Senior / Capstone', 'Graduate / Research'],
            fields: [
                { key: 'computer_science', label: 'CS & IT', subtitle: 'Coding labs, algorithms, software projects', image: resolveAsset('./assets/images/onboarding/track-tech.svg'), catId: 'cat_code', defaultTitle: 'BS Computer Science' },
                { key: 'engineering', label: 'Engineering & Arch', subtitle: 'Problem sets, CAD/designs, lab reports', image: resolveAsset('./assets/images/onboarding/track-engineering.svg'), catId: 'cat_study', defaultTitle: 'BS Civil Engineering' },
                { key: 'business', label: 'Business & Finance', subtitle: 'Case studies, presentations, analytics', image: resolveAsset('./assets/images/onboarding/track-business.svg'), catId: 'cat_study', defaultTitle: 'BS Business Administration' },
                { key: 'healthcare', label: 'Medicine & Sciences', subtitle: 'Clinical prep, flashcards, research labs', image: resolveAsset('./assets/images/onboarding/track-science.svg'), catId: 'cat_study', defaultTitle: 'BS Nursing & Sciences' },
                { key: 'arts_design', label: 'Arts & Humanities', subtitle: 'Essays, critiques, studio portfolios', image: resolveAsset('./assets/images/onboarding/track-creative.svg'), catId: 'cat_study', defaultTitle: 'BA Multimedia Arts' },
                { key: 'general_study', label: 'Other Course', subtitle: 'Custom major, high school, or self-study', image: resolveAsset('./assets/images/onboarding/track-general.svg'), catId: 'cat_study', defaultTitle: 'General Studies' },
            ],
            goals: [
                { key: 'exams', label: 'Ace Upcoming Exams', task: (t) => `Create condensed review sheet & practice quiz for ${t}` },
                { key: 'assignments', label: 'Stay Ahead of Deadlines', task: (t) => `Break down upcoming ${t} lab/assignment deliverables` },
                { key: 'capstone', label: 'Thesis / Capstone Project', task: (t) => `Draft next capstone milestone & advisor check-in for ${t}` },
                { key: 'portfolio', label: 'Internships & Portfolio', task: (t) => `Document top ${t} project with screenshots for portfolio` },
            ],
        },
        professional: {
            value: 'professional',
            label: 'Professional',
            badge: 'Career Track',
            tagline: 'Sprints, deliverables, client work, and career growth',
            image: resolveAsset('./assets/images/onboarding/path-professional.jpg'),
            titleLabel: 'What role or work do you do?',
            titlePlaceholder: 'e.g., Full-Stack Developer, Product Designer, Project Manager',
            stageLabel: 'Work Style',
            stages: ['Individual Contributor', 'Team Lead / Senior', 'Freelance / Consultant', 'Founder / Manager'],
            fields: [
                { key: 'software_tech', label: 'Software & Tech', subtitle: 'Engineering sprints, code reviews, shipping', image: resolveAsset('./assets/images/onboarding/track-tech.svg'), catId: 'cat_code', defaultTitle: 'Full-Stack Developer' },
                { key: 'design_creative', label: 'Design & Creative', subtitle: 'UX flows, brand assets, design reviews', image: resolveAsset('./assets/images/onboarding/track-creative.svg'), catId: 'cat_work', defaultTitle: 'Product Designer' },
                { key: 'business_ops', label: 'Operations & PM', subtitle: 'Roadmaps, standups, cross-team delivery', image: resolveAsset('./assets/images/onboarding/track-business.svg'), catId: 'cat_work', defaultTitle: 'Project Manager' },
                { key: 'finance_law', label: 'Finance & Advisory', subtitle: 'Audits, filings, client deliverables', image: resolveAsset('./assets/images/onboarding/track-engineering.svg'), catId: 'cat_work', defaultTitle: 'Financial Analyst' },
                { key: 'science_health', label: 'Healthcare & R&D', subtitle: 'Protocols, reports, compliance', image: resolveAsset('./assets/images/onboarding/track-science.svg'), catId: 'cat_work', defaultTitle: 'Clinical Researcher' },
                { key: 'marketing_growth', label: 'Marketing & Sales', subtitle: 'Campaigns, outreach, pipeline metrics', image: resolveAsset('./assets/images/onboarding/track-general.svg'), catId: 'cat_work', defaultTitle: 'Growth Marketer' },
            ],
            goals: [
                { key: 'sprint', label: 'Ship Core Sprint Work', task: (t) => `Complete top priority weekly deliverable as ${t}` },
                { key: 'review', label: 'Stakeholder & Peer Reviews', task: (t) => `Prepare status summary & review deck for ${t} team` },
                { key: 'upskill', label: 'Skill & Certification Growth', task: (t) => `Complete 45-minute deep-dive study session for ${t}` },
                { key: 'deepwork', label: 'Protect Deep Work Blocks', task: (t) => `Audit calendar and clear inbox zero for ${t} focus sprint` },
            ],
        },
        explorer: {
            value: 'explorer',
            label: 'Personal Explorer',
            badge: 'Lifestyle Track',
            tagline: 'Side projects, daily habits, and personal goals',
            image: resolveAsset('./assets/images/onboarding/path-explorer.jpg'),
            titleLabel: 'What is your main personal goal or focus?',
            titlePlaceholder: 'e.g., Launch an indie app, Learn Japanese, Fitness & Reading',
            stageLabel: 'Pace',
            stages: ['Just Getting Started', 'Building Consistency', 'Leveling Up Daily'],
            fields: [
                { key: 'indie_maker', label: 'Side Projects', subtitle: 'Build apps, tools, or creative ventures', image: resolveAsset('./assets/images/onboarding/track-tech.svg'), catId: 'cat_code', defaultTitle: 'Indie Side Project' },
                { key: 'creative_hobby', label: 'Creative & Writing', subtitle: 'Art, music, journaling, content', image: resolveAsset('./assets/images/onboarding/track-creative.svg'), catId: 'cat_personal', defaultTitle: 'Creative Practice' },
                { key: 'wellness', label: 'Health & Habits', subtitle: 'Workouts, nutrition, reading, mindfulness', image: resolveAsset('./assets/images/onboarding/track-science.svg'), catId: 'cat_health', defaultTitle: 'Daily Wellness' },
                { key: 'life_admin', label: 'Life & Organization', subtitle: 'Budgeting, errands, personal routines', image: resolveAsset('./assets/images/onboarding/track-general.svg'), catId: 'cat_personal', defaultTitle: 'Personal Organization' },
            ],
            goals: [
                { key: 'habit', label: 'Daily Consistency Streak', task: (t) => `Complete today's 30-minute focus session on ${t}` },
                { key: 'milestone', label: 'Ship a Weekly Milestone', task: (t) => `Define and finish first concrete milestone for ${t}` },
                { key: 'journal', label: 'Weekly Reflection', task: (t) => `Log weekly progress review and next steps for ${t}` },
            ],
        },
    };

    const SCREENSHOTS = [
        { file: resolveAsset('./screenshots/01_landing.png'), title: '01 · Landing Page', caption: 'Public showcase with live platform statistics and hero preview.' },
        { file: resolveAsset('./screenshots/02_register.png'), title: '02 · Registration & Onboarding', caption: 'Account creation with standard user role enforcement and persona onboarding.' },
        { file: resolveAsset('./screenshots/03_login.png'), title: '03 · Login & Rate Limiting', caption: 'Rate-limited authentication screen with demo account support.' },
        { file: resolveAsset('./screenshots/04_dashboard.png'), title: '04 · User Dashboard', caption: 'XP progress bar, streak tracker, quick-add task widget, and 7-day XP chart.' },
        { file: resolveAsset('./screenshots/05_tasks_list.png'), title: '05 · Task Management', caption: 'Searchable, multi-filter task list with List and Kanban Board views.' },
        { file: resolveAsset('./screenshots/06_task_detail.png'), title: '06 · Task Detail & Proof Upload', caption: 'Task metadata, proof submission (images/files), and review status tracking.' },
        { file: resolveAsset('./screenshots/07_task_validation_errors.png'), title: '07 · Form Request Validation', caption: 'Dedicated Laravel Form Request validation feedback on invalid input.' },
        { file: resolveAsset('./screenshots/08_project_detail.png'), title: '08 · Project Workspace', caption: 'Project completion percentage bar and linked tasks with safe deletion.' },
        { file: resolveAsset('./screenshots/09_quests.png'), title: '09 · Daily & Weekly Quests', caption: 'Timezone-normalized quest cycles with automatic progress & one-time rewards.' },
        { file: resolveAsset('./screenshots/10_admin_dashboard.png'), title: '10 · Admin Console & Review Queue', caption: 'Protected admin analytics, task proof review & XP approval, and immutable audit trail.' },
    ];

    // ---------- Helpers ----------
    function esc(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function localDateKey(date = new Date()) {
        const y = date.getFullYear();
        const m = String(date.getMonth() + 1).padStart(2, '0');
        const d = String(date.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function daysAgoIso(daysAgo, hour = 14) {
        const d = new Date();
        d.setDate(d.getDate() - daysAgo);
        d.setHours(hour, 0, 0, 0);
        return d.toISOString();
    }

    function daysFromNowDate(days) {
        const d = new Date();
        d.setDate(d.getDate() + days);
        return localDateKey(d);
    }

    function formatShortDate(isoOrDate) {
        if (!isoOrDate) return 'No due date';
        const d = new Date(isoOrDate.length === 10 ? isoOrDate + 'T18:00:00' : isoOrDate);
        if (Number.isNaN(d.getTime())) return String(isoOrDate);
        return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
    }

    function formatDateTime(iso) {
        if (!iso) return '';
        const d = new Date(iso);
        if (Number.isNaN(d.getTime())) return String(iso);
        return d.toLocaleString(undefined, { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });
    }

    // ---------- LevelService: XP(L) = 100 * (L - 1)^2 ----------
    function xpThresholdForLevel(level) {
        const l = Math.max(1, level);
        return 100 * (l - 1) * (l - 1);
    }

    function levelTitle(level) {
        if (level >= 6) return 'Grandmaster';
        if (level === 5) return 'Legend';
        if (level === 4) return 'Vanguard';
        if (level === 3) return 'Pathfinder';
        if (level === 2) return 'Apprentice';
        return 'Novice';
    }

    function levelProgress(totalXp) {
        const xp = Math.max(0, Number(totalXp) || 0);
        const level = Math.floor(Math.sqrt(xp / 100)) + 1;
        const currentFloor = xpThresholdForLevel(level);
        const nextFloor = xpThresholdForLevel(level + 1);
        const span = Math.max(1, nextFloor - currentFloor);
        const inLevel = xp - currentFloor;
        const pct = Math.min(100, Math.max(0, Math.round((inLevel / span) * 100)));
        return {
            level,
            title: levelTitle(level),
            totalXp: xp,
            currentFloor,
            nextFloor,
            inLevel,
            span,
            xpRemaining: Math.max(0, nextFloor - xp),
            pct,
        };
    }

    // ---------- Initial Seed ----------
    function createInitialState() {
        const categories = [
            { id: 'cat_study', name: 'Academic & Study', color: 'blue', global: true },
            { id: 'cat_code', name: 'Engineering & Code', color: 'teal', global: true },
            { id: 'cat_work', name: 'Work & Career', color: 'indigo', global: true },
            { id: 'cat_health', name: 'Health & Habits', color: 'emerald', global: true },
            { id: 'cat_personal', name: 'Personal & Errands', color: 'amber', global: true },
            { id: 'cat_capstone', name: 'Capstone Thesis', color: 'violet', global: false },
        ];

        const projects = [
            {
                id: 'proj_capstone',
                name: 'CS401 Laravel Capstone',
                description: 'Design, implement, and test the QuestBoard gamified productivity application.',
                status: 'active',
                startsAt: daysFromNowDate(-10),
                endsAt: daysFromNowDate(18),
            },
            {
                id: 'proj_exam',
                name: 'Exam Prep Sprint',
                description: 'Completed study sprint for database systems midterm.',
                status: 'completed',
                startsAt: daysFromNowDate(-20),
                endsAt: daysFromNowDate(-4),
            },
        ];

        const tasks = [
            {
                id: 1,
                title: 'Draft ER diagram and normalized schema',
                description: 'Normalized 3NF schema with idempotent XP ledger and composite indexes.',
                priority: 'high',
                status: 'completed',
                categoryId: 'cat_study',
                projectId: 'proj_exam',
                dueDate: daysFromNowDate(-3),
                estimatedMinutes: 45,
                xpReward: 35,
                completedAt: daysAgoIso(3, 14),
                completedBeforeDue: true,
                proofs: [{ name: 'erd_schema_v1.png', type: 'image/png', dataUrl: resolveAsset('./erd.png'), note: 'Normalized 12-table ERD exported from schema review.' }],
                reviewNote: 'Clean 3NF normalization and composite indexes. Approved!',
                reviewedBy: 'Elena Vance (Admin)',
            },
            {
                id: 2,
                title: 'Review indexing & query optimization notes',
                description: 'Analyze EXPLAIN plans for leaderboard and dashboard queries.',
                priority: 'medium',
                status: 'completed',
                categoryId: 'cat_study',
                projectId: 'proj_exam',
                dueDate: daysFromNowDate(-2),
                estimatedMinutes: 40,
                xpReward: 20,
                completedAt: daysAgoIso(2, 15),
                completedBeforeDue: true,
                proofs: [{ name: 'explain_plans.pdf', type: 'application/pdf', dataUrl: null, note: 'Attached EXPLAIN query plan summary.' }],
                reviewNote: 'Verified index usage. Approved for 20 XP.',
                reviewedBy: 'Elena Vance (Admin)',
            },
            {
                id: 3,
                title: 'Implement authentication and role middleware',
                description: 'Protect admin routes with EnsureUserIsAdmin and EnsureUserIsActive.',
                priority: 'urgent',
                status: 'completed',
                categoryId: 'cat_code',
                projectId: 'proj_capstone',
                dueDate: daysFromNowDate(-1),
                estimatedMinutes: 60,
                xpReward: 50,
                completedAt: daysAgoIso(1, 13),
                completedBeforeDue: true,
                proofs: [{ name: 'auth_tests_passing.png', type: 'image/png', dataUrl: resolveAsset('./screenshots/03_login.png'), note: 'All role middleware tests passing.' }],
                reviewNote: 'Solid security boundaries. Awarded 50 XP.',
                reviewedBy: 'Elena Vance (Admin)',
            },
            {
                id: 4,
                title: 'Write XP ledger transaction unit tests',
                description: 'Verify deterministic level boundaries and reopen idempotency.',
                priority: 'high',
                status: 'completed',
                categoryId: 'cat_code',
                projectId: 'proj_capstone',
                dueDate: daysFromNowDate(-1),
                estimatedMinutes: 45,
                xpReward: 35,
                completedAt: daysAgoIso(1, 16),
                completedBeforeDue: true,
                proofs: [{ name: 'phpunit_report.txt', type: 'text/plain', dataUrl: null, note: '30 tests, 310 assertions green.' }],
                reviewNote: 'Thorough test coverage. Approved!',
                reviewedBy: 'Elena Vance (Admin)',
            },
            {
                id: 5,
                title: 'Set up daily workout routine',
                description: '30-minute mobility and cardio routine to maintain focus.',
                priority: 'low',
                status: 'completed',
                categoryId: 'cat_health',
                projectId: null,
                dueDate: daysFromNowDate(0),
                estimatedMinutes: 30,
                xpReward: 10,
                completedAt: daysAgoIso(0, 9),
                completedBeforeDue: true,
                proofs: [{ name: 'workout_log.txt', type: 'text/plain', dataUrl: null, note: '30 min completed.' }],
                reviewNote: 'Great habit consistency!',
                reviewedBy: 'Elena Vance (Admin)',
            },
            {
                id: 6,
                title: 'Polish dashboard responsive layout',
                description: 'Ensure mobile sidebar drawer and XP chart scale smoothly.',
                priority: 'high',
                status: 'completed',
                categoryId: 'cat_capstone',
                projectId: 'proj_capstone',
                dueDate: daysFromNowDate(0),
                estimatedMinutes: 45,
                xpReward: 35,
                completedAt: daysAgoIso(0, 11),
                completedBeforeDue: true,
                proofs: [{ name: 'dashboard_preview.png', type: 'image/png', dataUrl: resolveAsset('./screenshots/04_dashboard.png'), note: 'Responsive dashboard verified.' }],
                reviewNote: 'Looks super crisp! Awarded 35 XP.',
                reviewedBy: 'Elena Vance (Admin)',
            },
            // Pre-seeded Pending Review task so Admin Review Queue is immediately interactive!
            {
                id: 7,
                title: 'Finalize slide deck for project defense',
                description: 'Highlight architecture, admin XP approval workflow, onboarding generator, and PHPUnit suite.',
                priority: 'urgent',
                status: 'pending_review',
                categoryId: 'cat_capstone',
                projectId: 'proj_capstone',
                dueDate: daysFromNowDate(1),
                estimatedMinutes: 50,
                xpReward: null, // Admin decides XP!
                completedAt: null,
                submittedAt: daysAgoIso(0, 11),
                completedBeforeDue: false,
                proofs: [
                    {
                        name: 'questboard_dashboard_screenshot.png',
                        type: 'image/png',
                        dataUrl: resolveAsset('./screenshots/10_admin_dashboard.png'),
                        note: 'Attached slide visuals and admin analytics screenshot ready for instructor/admin approval.',
                    },
                ],
                reviewNote: '',
                reviewedBy: null,
            },
            {
                id: 8,
                title: 'Record 3-minute walkthrough demo video',
                description: 'Show onboarding task generation, proof upload, admin XP approval, and Pip companion.',
                priority: 'high',
                status: 'in_progress',
                categoryId: 'cat_code',
                projectId: 'proj_capstone',
                dueDate: daysFromNowDate(2),
                estimatedMinutes: 35,
                xpReward: null,
                completedAt: null,
                submittedAt: null,
                completedBeforeDue: false,
                proofs: [],
                reviewNote: '',
                reviewedBy: null,
            },
            {
                id: 9,
                title: 'Read Chapter 9: Distributed Transactions',
                description: 'Take notes on two-phase commit and idempotency keys.',
                priority: 'medium',
                status: 'pending',
                categoryId: 'cat_study',
                projectId: null,
                dueDate: daysFromNowDate(3),
                estimatedMinutes: 45,
                xpReward: null,
                completedAt: null,
                submittedAt: null,
                completedBeforeDue: false,
                proofs: [],
                reviewNote: '',
                reviewedBy: null,
            },
            {
                id: 10,
                title: 'Run security & N+1 audit checklist',
                description: 'Verify Model::preventLazyLoading() and authorization policies.',
                priority: 'high',
                status: 'pending',
                categoryId: 'cat_code',
                projectId: 'proj_capstone',
                dueDate: daysFromNowDate(0),
                estimatedMinutes: 40,
                xpReward: null,
                completedAt: null,
                submittedAt: null,
                completedBeforeDue: false,
                proofs: [],
                reviewNote: '',
                reviewedBy: null,
            },
        ];

        const quests = [
            { id: 'quest_daily_3', title: 'Daily Momentum: Clear 3 Tasks', description: 'Have 3 tasks approved by an admin today to earn a daily XP boost.', periodType: 'daily', objectiveType: 'complete_tasks', targetCount: 3, xpReward: 60, status: 'active', completed: false, completedAt: null },
            { id: 'quest_daily_due', title: 'Beat the Clock', description: 'Complete 2 tasks on or before their due date today.', periodType: 'daily', objectiveType: 'complete_before_due', targetCount: 2, xpReward: 50, status: 'active', completed: true, completedAt: daysAgoIso(0, 11) },
            { id: 'quest_weekly_high', title: 'Weekly Vanguard: 5 High-Priority Tasks', description: 'Get 5 High or Urgent priority tasks approved this week.', periodType: 'weekly', objectiveType: 'complete_high_priority', targetCount: 5, xpReward: 150, status: 'active', completed: false, completedAt: null },
            { id: 'quest_draft', title: 'Weekend Sprint Preview', description: 'Draft challenge prepared by admin for next sprint cycle.', periodType: 'weekly', objectiveType: 'complete_urgent', targetCount: 3, xpReward: 120, status: 'draft', completed: false, completedAt: null },
            { id: 'quest_expired', title: 'Midterm Launch Challenge', description: 'Past seasonal challenge retained for historical analytics.', periodType: 'weekly', objectiveType: 'complete_tasks', targetCount: 8, xpReward: 200, status: 'expired', completed: false, completedAt: null },
        ];

        const achievements = [
            { id: 'ach_first', name: 'First Step', description: 'Get your very first task approved on QuestBoard.', icon: '⭐', criteriaType: 'tasks_completed', threshold: 1, xpBonus: 25, unlockedAt: daysAgoIso(3, 14) },
            { id: 'ach_momentum', name: 'Momentum Builder', description: 'Complete 5 admin-approved tasks.', icon: '⚡', criteriaType: 'tasks_completed', threshold: 5, xpBonus: 50, unlockedAt: daysAgoIso(0, 9) },
            { id: 'ach_serious', name: 'Getting Serious', description: 'Complete 25 tasks across your board.', icon: '🛡️', criteriaType: 'tasks_completed', threshold: 25, xpBonus: 150, unlockedAt: null },
            { id: 'ach_priority', name: 'Priority Crusher', description: 'Complete 5 high or urgent priority tasks.', icon: '🚩', criteriaType: 'high_priority_completed', threshold: 5, xpBonus: 75, unlockedAt: null },
            { id: 'ach_streak3', name: 'Three-Day Spark', description: 'Maintain a 3-day consecutive completion streak.', icon: '🔥', criteriaType: 'streak_days', threshold: 3, xpBonus: 50, unlockedAt: daysAgoIso(1, 13) },
            { id: 'ach_streak7', name: 'Consistency', description: 'Maintain a 7-day consecutive completion streak.', icon: '🔥', criteriaType: 'streak_days', threshold: 7, xpBonus: 120, unlockedAt: null },
            { id: 'ach_project', name: 'Project Finisher', description: 'Bring a project all the way to Completed status.', icon: '🏆', criteriaType: 'projects_completed', threshold: 1, xpBonus: 100, unlockedAt: daysAgoIso(4, 15) },
            { id: 'ach_quests', name: 'Quest Seeker', description: 'Complete 2 daily or weekly platform quests.', icon: '✨', criteriaType: 'quests_completed', threshold: 2, xpBonus: 80, unlockedAt: null },
            { id: 'ach_vanguard', name: 'Rising Vanguard', description: 'Accumulate 400 total XP and reach Level 3.', icon: '👑', criteriaType: 'total_xp', threshold: 400, xpBonus: 60, unlockedAt: daysAgoIso(0, 11) },
        ];

        const xpLedger = [
            { id: 'tx_1', idempotencyKey: 'task_complete:1', source: 'task_approval', description: 'Admin approved: Draft ER diagram and normalized schema', amount: 35, createdAt: daysAgoIso(3, 14) },
            { id: 'tx_2', idempotencyKey: 'achievement_unlock:ach_first', source: 'achievement', description: 'Unlocked achievement: First Step', amount: 25, createdAt: daysAgoIso(3, 14) },
            { id: 'tx_3', idempotencyKey: 'achievement_unlock:ach_project', source: 'achievement', description: 'Unlocked achievement: Project Finisher', amount: 100, createdAt: daysAgoIso(4, 15) },
            { id: 'tx_4', idempotencyKey: 'task_complete:2', source: 'task_approval', description: 'Admin approved: Review indexing & query optimization notes', amount: 20, createdAt: daysAgoIso(2, 15) },
            { id: 'tx_5', idempotencyKey: 'task_complete:3', source: 'task_approval', description: 'Admin approved: Implement authentication and role middleware', amount: 50, createdAt: daysAgoIso(1, 13) },
            { id: 'tx_6', idempotencyKey: 'achievement_unlock:ach_streak3', source: 'achievement', description: 'Unlocked achievement: Three-Day Spark', amount: 50, createdAt: daysAgoIso(1, 13) },
            { id: 'tx_7', idempotencyKey: 'task_complete:4', source: 'task_approval', description: 'Admin approved: Write XP ledger transaction unit tests', amount: 35, createdAt: daysAgoIso(1, 16) },
            { id: 'tx_8', idempotencyKey: 'task_complete:5', source: 'task_approval', description: 'Admin approved: Set up daily workout routine', amount: 10, createdAt: daysAgoIso(0, 9) },
            { id: 'tx_9', idempotencyKey: 'achievement_unlock:ach_momentum', source: 'achievement', description: 'Unlocked achievement: Momentum Builder', amount: 50, createdAt: daysAgoIso(0, 9) },
            { id: 'tx_10', idempotencyKey: 'task_complete:6', source: 'task_approval', description: 'Admin approved: Polish dashboard responsive layout', amount: 35, createdAt: daysAgoIso(0, 11) },
            { id: 'tx_11', idempotencyKey: 'quest_reward:quest_daily_due:' + localDateKey(), source: 'quest', description: 'Completed quest: Beat the Clock', amount: 50, createdAt: daysAgoIso(0, 11) },
            { id: 'tx_12', idempotencyKey: 'achievement_unlock:ach_vanguard', source: 'achievement', description: 'Unlocked achievement: Rising Vanguard', amount: 60, createdAt: daysAgoIso(0, 11) },
        ];

        const totalXp = xpLedger.reduce((sum, tx) => sum + tx.amount, 0);

        return {
            activeRole: 'user', // 'user' | 'admin'
            user: {
                name: 'Alex Rivera',
                username: 'alex_rivera',
                persona: 'student',
                personaTitle: 'BS Computer Science',
                personaStage: 'Senior / Capstone',
                timezone: Intl.DateTimeFormat().resolvedOptions().timeZone || 'Asia/Manila',
                leaderboardOptOut: false,
                totalXp,
                currentStreak: 4,
                longestStreak: 4,
                lastActivityDate: localDateKey(),
            },
            peers: [
                { name: 'Maya Lin', username: 'maya_lin', timezone: 'America/New_York', weeklyXp: 465, allTimeXp: 685, streak: 5, optOut: false },
                { name: 'Daniel Okafor', username: 'dan_okafor', timezone: 'Europe/London', weeklyXp: 190, allTimeXp: 280, streak: 2, optOut: false },
                { name: 'Sofia Patel', username: 'sofia_patel', timezone: 'UTC', weeklyXp: 310, allTimeXp: 440, streak: 3, optOut: true },
            ],
            nextTaskId: 11,
            nextProjectId: 3,
            categories,
            projects,
            tasks,
            quests,
            achievements,
            xpLedger,
        };
    }

    function loadState() {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            if (raw) {
                const parsed = JSON.parse(raw);
                if (parsed && parsed.user && Array.isArray(parsed.tasks) && Array.isArray(parsed.xpLedger)) {
                    return parsed;
                }
            }
        } catch {
            // fallback
        }
        const initial = createInitialState();
        saveState(initial);
        return initial;
    }

    function saveState(s) {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(s));
        } catch {
            // ignore quota
        }
    }

    // ---------- App Runtime State ----------
    let state = loadState();
    let currentRoute = 'landing';
    let taskViewMode = 'list';
    let taskFilters = { search: '', status: 'all', priority: 'all', categoryId: 'all', projectId: 'all' };
    let reviewFilter = 'pending_review';
    let leaderboardPeriod = 'weekly';
    let editingTaskId = null;
    let xpChartInstance = null;

    // Onboarding wizard form state
    let obDraft = {
        persona: 'student',
        fieldKey: 'computer_science',
        customTitle: 'BS Computer Science',
        stage: 'Senior / Capstone',
        goals: ['exams', 'capstone'],
    };

    // ---------- Toast Notification ----------
    function showToast(title, body = '', variant = 'info') {
        const host = document.getElementById('qb-toast-host');
        if (!host) return;
        const styles = {
            success: 'border-teal-400/50 bg-[#0d1f26]/95 text-teal-100',
            level: 'border-amber-400/60 bg-[#1f190d]/95 text-amber-100',
            info: 'border-blue-400/40 bg-[#0f172a]/95 text-slate-100',
            warn: 'border-amber-500/40 bg-[#1e1b12]/95 text-amber-200',
            danger: 'border-rose-500/50 bg-[#260d14]/95 text-rose-100',
        };
        const el = document.createElement('div');
        el.className = `pointer-events-auto rounded-xl border px-4 py-3 shadow-2xl shadow-black/60 backdrop-blur-md transition-all duration-200 animate-fade-in ${styles[variant] || styles.info}`;
        el.innerHTML = `
            <div class="flex items-start justify-between gap-3">
                <div>
                    <div class="text-xs font-bold tracking-wide">${esc(title)}</div>
                    ${body ? `<div class="mt-0.5 text-xs opacity-85">${esc(body)}</div>` : ''}
                </div>
                <button type="button" class="text-xs opacity-60 hover:opacity-100" aria-label="Dismiss">✕</button>
            </div>
        `;
        el.querySelector('button').addEventListener('click', () => el.remove());
        host.appendChild(el);
        setTimeout(() => {
            el.style.opacity = '0';
            setTimeout(() => el.remove(), 220);
        }, 5000);
    }

    // ---------- Domain Services ----------
    function awardXp(amount, source, description, idempotencyKey) {
        if (state.xpLedger.some((tx) => tx.idempotencyKey === idempotencyKey)) {
            return { awarded: false, leveledUp: false, newLevel: levelProgress(state.user.totalXp).level };
        }
        const xpVal = Math.max(0, Math.min(200, Math.round(Number(amount) || 0)));
        const beforeLevel = levelProgress(state.user.totalXp).level;
        state.xpLedger.push({
            id: 'tx_' + Date.now() + '_' + Math.floor(Math.random() * 10000),
            idempotencyKey,
            source,
            description,
            amount: xpVal,
            createdAt: new Date().toISOString(),
        });
        state.user.totalXp += xpVal;
        const afterLevel = levelProgress(state.user.totalXp).level;
        return {
            awarded: true,
            leveledUp: afterLevel > beforeLevel,
            newLevel: afterLevel,
        };
    }

    function updateStreakForToday() {
        const today = localDateKey();
        if (state.user.lastActivityDate === today) return;
        const yesterday = new Date();
        yesterday.setDate(yesterday.getDate() - 1);
        if (state.user.lastActivityDate === localDateKey(yesterday)) {
            state.user.currentStreak += 1;
        } else {
            state.user.currentStreak = 1;
        }
        state.user.longestStreak = Math.max(state.user.longestStreak, state.user.currentStreak);
        state.user.lastActivityDate = today;
    }

    function questProgressCount(quest) {
        const today = localDateKey();
        const weekAgo = new Date();
        weekAgo.setDate(weekAgo.getDate() - 6);
        weekAgo.setHours(0, 0, 0, 0);

        const qualifying = state.tasks.filter((t) => {
            if (t.status !== 'completed' || !t.completedAt) return false;
            const cDate = new Date(t.completedAt);
            const inPeriod = quest.periodType === 'daily' ? localDateKey(cDate) === today : cDate >= weekAgo;
            if (!inPeriod) return false;
            if (quest.objectiveType === 'complete_tasks') return true;
            if (quest.objectiveType === 'complete_before_due') return Boolean(t.completedBeforeDue);
            if (quest.objectiveType === 'complete_high_priority') return t.priority === 'high' || t.priority === 'urgent';
            if (quest.objectiveType === 'complete_urgent') return t.priority === 'urgent';
            return false;
        });
        return Math.min(quest.targetCount, qualifying.length);
    }

    function evaluateQuests() {
        const completedNow = [];
        const today = localDateKey();
        for (const q of state.quests) {
            if (q.status !== 'active' || q.completed) continue;
            if (questProgressCount(q) >= q.targetCount) {
                q.completed = true;
                q.completedAt = new Date().toISOString();
                const key = `quest_reward:${q.id}:${q.periodType === 'daily' ? today : 'week'}`;
                const res = awardXp(q.xpReward, 'quest', `Completed quest: ${q.title}`, key);
                if (res.awarded) completedNow.push({ quest: q, leveledUp: res.leveledUp, newLevel: res.newLevel });
            }
        }
        return completedNow;
    }

    function achievementMetric(criteriaType) {
        const completedTasks = state.tasks.filter((t) => t.status === 'completed');
        switch (criteriaType) {
            case 'tasks_completed': return completedTasks.length;
            case 'high_priority_completed': return completedTasks.filter((t) => t.priority === 'high' || t.priority === 'urgent').length;
            case 'streak_days': return state.user.longestStreak;
            case 'projects_completed': return state.projects.filter((p) => p.status === 'completed').length;
            case 'quests_completed': return state.quests.filter((q) => q.completed).length;
            case 'total_xp': return state.user.totalXp;
            default: return 0;
        }
    }

    function evaluateAchievements() {
        const unlockedNow = [];
        let keepChecking = true;
        while (keepChecking) {
            keepChecking = false;
            for (const ach of state.achievements) {
                if (ach.unlockedAt) continue;
                if (achievementMetric(ach.criteriaType) >= ach.threshold) {
                    ach.unlockedAt = new Date().toISOString();
                    const res = awardXp(ach.xpBonus, 'achievement', `Unlocked achievement: ${ach.name}`, `achievement_unlock:${ach.id}`);
                    unlockedNow.push({ achievement: ach, leveledUp: res.leveledUp, newLevel: res.newLevel });
                    keepChecking = true;
                }
            }
        }
        return unlockedNow;
    }

    // ---------- Task Proof Submission & Admin XP Review ----------
    function submitTaskForReview(taskId, proofItem) {
        const task = state.tasks.find((t) => t.id === taskId);
        if (!task) return;
        task.proofs = task.proofs || [];
        task.proofs.push(proofItem);
        task.status = 'pending_review';
        task.submittedAt = new Date().toISOString();
        task.reviewNote = '';
        saveState(state);
        renderAll();
        showToast(
            'Proof Submitted for Admin Review',
            `"${task.title}" is now Pending Review. Switch to Admin Review to inspect proof and decide XP!`,
            'info'
        );
        if (window.pipCelebrate) {
            window.pipCelebrate(`Proof uploaded for "${task.title}"! Now an Admin can review & assign XP ✨`);
        }
    }

    function approveTaskReview(taskId, awardedXp, reviewNote) {
        const task = state.tasks.find((t) => t.id === taskId);
        if (!task) return;
        const xpVal = Math.max(0, Math.min(200, Math.round(Number(awardedXp) || 0)));
        const today = localDateKey();
        task.status = 'completed';
        task.xpReward = xpVal;
        task.completedAt = new Date().toISOString();
        task.completedBeforeDue = !task.dueDate || today <= task.dueDate;
        task.reviewNote = reviewNote || `Approved by Elena Vance (Admin) for +${xpVal} XP.`;
        task.reviewedBy = 'Elena Vance (Admin)';

        updateStreakForToday();

        const txRes = awardXp(
            xpVal,
            'task_approval',
            `Admin approved: ${task.title}`,
            `task_complete:${task.id}`
        );

        const questHits = evaluateQuests();
        const achHits = evaluateAchievements();

        saveState(state);
        renderAll();

        if (!txRes.awarded) {
            showToast(
                'Approved (Idempotent Ledger Guard)',
                `Task marked Completed — no duplicate XP awarded because "task_complete:${task.id}" is already in the ledger.`,
                'warn'
            );
            return;
        }

        const cheers = [`Admin awarded +${xpVal} XP for "${task.title}"!`];
        showToast(`Approved · +${xpVal} XP Awarded`, task.title, 'success');

        if (txRes.leveledUp) {
            cheers.push(`Level Up! Level ${txRes.newLevel} (${levelTitle(txRes.newLevel)})!`);
            showToast(`Level Up! Level ${txRes.newLevel}`, `You reached ${levelTitle(txRes.newLevel)}!`, 'level');
        }
        questHits.forEach(({ quest }) => {
            cheers.push(`Quest Complete: ${quest.title} (+${quest.xpReward} XP)`);
            showToast(`Quest Completed! +${quest.xpReward} XP`, quest.title, 'level');
        });
        achHits.forEach(({ achievement }) => {
            cheers.push(`Achievement Unlocked: ${achievement.name} (+${achievement.xpBonus} XP)`);
            showToast(`Achievement Unlocked: ${achievement.name}`, `+${achievement.xpBonus} bonus XP`, 'level');
        });

        if (window.pipCelebrate) {
            window.pipCelebrate(cheers.join(' · '));
        }
    }

    function rejectTaskReview(taskId, reason) {
        const task = state.tasks.find((t) => t.id === taskId);
        if (!task) return;
        task.status = 'rejected';
        task.reviewNote = reason || 'Please attach clearer completion proof and resubmit.';
        task.reviewedBy = 'Elena Vance (Admin)';
        saveState(state);
        renderAll();
        showToast('Task Returned for Revision', `"${task.title}" marked Needs Revision. No XP awarded.`, 'danger');
    }

    function setTaskStatus(taskId, status) {
        const task = state.tasks.find((t) => t.id === taskId);
        if (!task) return;
        task.status = status;
        if (status !== 'completed') task.completedAt = null;
        saveState(state);
        renderAll();
        showToast('Task Updated', `"${task.title}" moved to ${STATUS_META[status].label}.`, 'info');
    }

    function deleteTask(taskId) {
        const task = state.tasks.find((t) => t.id === taskId);
        if (!task) return;
        state.tasks = state.tasks.filter((t) => t.id !== taskId);
        saveState(state);
        renderAll();
        showToast('Task Deleted', `"${task.title}" removed. Historical XP ledger remains immutable.`, 'info');
    }

    function createOrUpdateTask(data, existingId = null) {
        if (existingId) {
            const task = state.tasks.find((t) => t.id === existingId);
            if (task) {
                task.title = data.title;
                task.description = data.description;
                task.priority = data.priority;
                task.categoryId = data.categoryId || null;
                task.projectId = data.projectId || null;
                task.dueDate = data.dueDate || null;
                task.estimatedMinutes = Number(data.estimatedMinutes) || 30;
            }
            saveState(state);
            renderAll();
            showToast('Task Updated', `"${data.title}" saved.`, 'success');
            return;
        }

        const newTask = {
            id: state.nextTaskId++,
            title: data.title,
            description: data.description || '',
            priority: data.priority || 'medium',
            status: 'pending',
            categoryId: data.categoryId || null,
            projectId: data.projectId || null,
            dueDate: data.dueDate || null,
            estimatedMinutes: Number(data.estimatedMinutes) || 30,
            xpReward: null, // Admin assigns XP on approval!
            completedAt: null,
            submittedAt: null,
            completedBeforeDue: false,
            proofs: [],
            reviewNote: '',
            reviewedBy: null,
        };
        state.tasks.unshift(newTask);
        saveState(state);
        renderAll();
        showToast('Task Created', `"${newTask.title}" added — submit proof when done for Admin XP approval.`, 'success');
    }

    // ---------- Onboarding Auto-Generator ----------
    function runOnboardingGenerator() {
        const pConfig = ONBOARDING_CATALOG[obDraft.persona] || ONBOARDING_CATALOG.student;
        const field = pConfig.fields.find((f) => f.key === obDraft.fieldKey) || pConfig.fields[0];
        const focusTitle = (obDraft.customTitle || '').trim() || field.defaultTitle;

        state.user.persona = pConfig.value;
        state.user.personaTitle = focusTitle;
        state.user.personaStage = obDraft.stage || pConfig.stages[0];

        // Create a tailored starter project
        const projId = 'proj_ob_' + state.nextProjectId++;
        state.projects.unshift({
            id: projId,
            name: `${focusTitle} — Starter Plan`,
            description: `Auto-generated ${pConfig.label} workspace (${field.label} · ${state.user.personaStage}).`,
            status: 'active',
            startsAt: localDateKey(),
            endsAt: daysFromNowDate(21),
        });

        const selectedGoals = obDraft.goals.length > 0
            ? pConfig.goals.filter((g) => obDraft.goals.includes(g.key))
            : pConfig.goals.slice(0, 2);

        const generatedTasks = [
            {
                title: `Set up weekly ${focusTitle} roadmap & milestones`,
                description: `Auto-generated for ${pConfig.label} (${field.label} · ${state.user.personaStage}). Attach a screenshot or plan file when submitting proof.`,
                priority: 'high',
                dueDays: 1,
            },
            ...selectedGoals.map((g, idx) => ({
                title: g.task(focusTitle),
                description: `Goal focus: ${g.label}. Upload proof (image or document) so an admin can verify completion and award XP.`,
                priority: idx === 0 ? 'urgent' : 'medium',
                dueDays: idx + 2,
            })),
        ];

        generatedTasks.reverse().forEach((gt) => {
            state.tasks.unshift({
                id: state.nextTaskId++,
                title: gt.title,
                description: gt.description,
                priority: gt.priority,
                status: 'pending',
                categoryId: field.catId,
                projectId: projId,
                dueDate: daysFromNowDate(gt.dueDays),
                estimatedMinutes: 40,
                xpReward: null,
                completedAt: null,
                submittedAt: null,
                completedBeforeDue: false,
                proofs: [],
                reviewNote: '',
                reviewedBy: null,
            });
        });

        saveState(state);
        window.location.hash = '#dashboard';
        renderAll();
        showToast(
            `Generated ${generatedTasks.length} Tailored Tasks!`,
            `Created "${focusTitle} — Starter Plan" for your ${pConfig.label} track.`,
            'level'
        );
        if (window.pipCelebrate) {
            window.pipCelebrate(`Welcome, ${focusTitle} ${pConfig.label}! I generated ${generatedTasks.length} tailored starter tasks for you ✨`);
        }
    }

    function createProject(data) {
        const proj = {
            id: 'proj_' + state.nextProjectId++,
            name: data.name,
            description: data.description || '',
            status: 'active',
            startsAt: data.startsAt || localDateKey(),
            endsAt: data.endsAt || daysFromNowDate(14),
        };
        state.projects.unshift(proj);
        saveState(state);
        renderAll();
        showToast('Project Created', `"${proj.name}" is now active.`, 'success');
    }

    function toggleProjectStatus(projectId) {
        const proj = state.projects.find((p) => p.id === projectId);
        if (!proj) return;
        proj.status = proj.status === 'completed' ? 'active' : 'completed';
        const achHits = proj.status === 'completed' ? evaluateAchievements() : [];
        saveState(state);
        renderAll();
        showToast(proj.status === 'completed' ? 'Project Completed!' : 'Project Reopened', proj.name, proj.status === 'completed' ? 'success' : 'info');
        achHits.forEach(({ achievement }) => {
            showToast(`Achievement Unlocked: ${achievement.name}`, `+${achievement.xpBonus} bonus XP`, 'level');
            if (window.pipCelebrate) window.pipCelebrate(`Achievement unlocked: ${achievement.name} (+${achievement.xpBonus} XP)!`);
        });
    }

    function deleteProject(projectId) {
        const proj = state.projects.find((p) => p.id === projectId);
        if (!proj) return;
        let unlinked = 0;
        state.tasks.forEach((t) => {
            if (t.projectId === projectId) {
                t.projectId = null;
                unlinked++;
            }
        });
        state.projects = state.projects.filter((p) => p.id !== projectId);
        saveState(state);
        renderAll();
        showToast('Project Deleted', `"${proj.name}" removed. ${unlinked} linked task(s) preserved with null project_id.`, 'info');
    }

    function resetDemoData() {
        state = createInitialState();
        saveState(state);
        renderAll();
        showToast('Demo Reset', 'Restored seeded workspace, Pending Review proof item, quests, achievements, and XP ledger.', 'info');
        if (window.pipCelebrate) window.pipCelebrate('Fresh board ready! Try Onboarding or Admin Review ✨');
    }

    function compute7DayXpSeries() {
        const labels = [];
        const totals = [];
        for (let i = 6; i >= 0; i--) {
            const d = new Date();
            d.setDate(d.getDate() - i);
            const key = localDateKey(d);
            labels.push(d.toLocaleDateString(undefined, { weekday: 'short', day: 'numeric' }));
            totals.push(
                state.xpLedger
                    .filter((tx) => localDateKey(new Date(tx.createdAt)) === key)
                    .reduce((acc, tx) => acc + tx.amount, 0)
            );
        }
        return { labels, totals };
    }

    function computeWeeklyXpForUser() {
        const weekAgo = new Date();
        weekAgo.setDate(weekAgo.getDate() - 6);
        weekAgo.setHours(0, 0, 0, 0);
        return state.xpLedger.filter((tx) => new Date(tx.createdAt) >= weekAgo).reduce((sum, tx) => sum + tx.amount, 0);
    }

    function getCategory(id) { return state.categories.find((c) => c.id === id) || null; }
    function getProject(id) { return state.projects.find((p) => p.id === id) || null; }

    // ---------- Views ----------
    function renderLanding() {
        const lp = levelProgress(state.user.totalXp);
        const completedCount = state.tasks.filter((t) => t.status === 'completed').length;
        const pendingReviewCount = state.tasks.filter((t) => t.status === 'pending_review').length;
        const unlockedCount = state.achievements.filter((a) => a.unlockedAt).length;

        return `
        <div class="relative overflow-hidden animate-fade-in">
            <div class="pointer-events-none absolute -top-40 left-1/2 h-[480px] w-[820px] -translate-x-1/2 rounded-full bg-gradient-to-r from-blue-600/20 via-teal-500/15 to-amber-500/10 blur-3xl"></div>

            <section class="relative mx-auto max-w-7xl px-4 pt-6 pb-14 sm:px-6 lg:px-8 lg:pt-10">
                <div class="grid items-center gap-10 lg:grid-cols-12">
                    <div class="lg:col-span-6">
                        <div class="inline-flex items-center gap-2 rounded-full border border-teal-500/35 bg-teal-500/10 px-3.5 py-1 text-xs font-semibold text-teal-300">
                            <span>✨ Interactive GitHub Pages Demo · Admin-Verified XP + AI Onboarding</span>
                        </div>

                        <h1 class="mt-5 text-4xl font-extrabold tracking-tight text-white sm:text-5xl lg:text-6xl">
                            Prove real work. <span class="bg-gradient-to-r from-blue-400 via-teal-300 to-amber-300 bg-clip-text text-transparent">Level up</span> fairly.
                        </h1>

                        <p class="mt-5 max-w-xl text-base leading-relaxed text-slate-300 sm:text-lg">
                            QuestBoard pairs personalized Student &amp; Professional task generation with proof-backed admin XP approval, an immutable XP ledger, deterministic leveling, streaks, quests, achievements, and fair leaderboards.
                        </p>

                        <div class="mt-7 flex flex-wrap items-center gap-3">
                            <a href="#onboarding" class="qb-btn-primary px-5 py-3 text-sm shadow-lg shadow-blue-600/25">
                                ✨ Try Onboarding Wizard
                            </a>
                            <a href="#dashboard" class="qb-btn-teal px-5 py-3 text-sm">
                                Open Dashboard →
                            </a>
                            <a href="#admin-reviews" class="qb-btn-secondary px-4 py-3 text-sm text-amber-200 border-amber-500/35">
                                🛡️ Admin XP Review (${pendingReviewCount})
                            </a>
                        </div>

                        <div class="mt-6 rounded-xl border border-slate-800/90 bg-slate-900/60 px-4 py-3 text-xs text-slate-400">
                            <strong class="text-slate-200">Evaluator Tip:</strong> Try the full loop right here — upload image/file proof on any task, then open <a href="#admin-reviews" class="text-amber-300 underline">Admin Review</a> to inspect the proof, set the XP reward, and approve! For the full <strong class="text-slate-200">Laravel 13 + MySQL</strong> backend &amp; 30 PHPUnit tests, check <a href="#showcase" class="text-blue-400 underline">Docs &amp; ERD</a>.
                        </div>

                        <div class="mt-8 grid grid-cols-2 gap-4 border-t border-slate-800/90 pt-6 sm:grid-cols-4">
                            <div>
                                <div class="text-2xl font-bold text-white">Lv. ${lp.level}</div>
                                <div class="text-xs text-slate-400">${esc(lp.title)} (${lp.totalXp} XP)</div>
                            </div>
                            <div>
                                <div class="text-2xl font-bold text-teal-300">${completedCount}</div>
                                <div class="text-xs text-slate-400">Approved Tasks</div>
                            </div>
                            <div>
                                <div class="text-2xl font-bold text-amber-300">${pendingReviewCount}</div>
                                <div class="text-xs text-slate-400">Awaiting Admin</div>
                            </div>
                            <div>
                                <div class="text-2xl font-bold text-blue-300">${unlockedCount} / ${state.achievements.length}</div>
                                <div class="text-xs text-slate-400">Achievements</div>
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-6">
                        <div class="qb-card relative overflow-hidden shadow-2xl shadow-blue-950/60">
                            <div class="relative aspect-[16/10] w-full overflow-hidden">
                                <img src="${resolveAsset('./assets/images/hero-banner.jpg')}" alt="QuestBoard command desk" class="h-full w-full object-cover">
                                <div class="absolute inset-0 bg-gradient-to-t from-[#111827] via-[#111827]/35 to-transparent"></div>
                                <div class="absolute top-4 right-4 left-4 flex flex-wrap items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-400/40 bg-[#0b1120]/85 px-3 py-1 text-xs font-bold text-amber-300 backdrop-blur-md">
                                        👑 Level ${lp.level} ${esc(lp.title)}
                                    </span>
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-teal-400/40 bg-[#0b1120]/85 px-3 py-1 text-xs font-semibold text-teal-300 backdrop-blur-md">
                                        🔥 ${state.user.currentStreak}-Day Streak
                                    </span>
                                </div>
                            </div>
                            <div class="p-5">
                                <div class="flex justify-between text-xs text-slate-300">
                                    <span>XP Progress to Level ${lp.level + 1}</span>
                                    <span class="font-semibold text-teal-300">${lp.totalXp.toLocaleString()} / ${lp.nextFloor.toLocaleString()} XP</span>
                                </div>
                                <div class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-slate-800">
                                    <div class="h-full rounded-full bg-gradient-to-r from-blue-500 via-teal-400 to-amber-300 transition-all duration-500" style="width: ${lp.pct}%"></div>
                                </div>
                                <div class="mt-4 grid gap-2.5 sm:grid-cols-2">
                                    <div class="flex items-center justify-between rounded-lg border border-amber-500/30 bg-amber-500/10 px-3 py-2">
                                        <span class="truncate text-xs text-amber-100">Proof Uploaded · Pending Review</span>
                                        <span class="shrink-0 text-[11px] font-semibold text-amber-300">Admin XP</span>
                                    </div>
                                    <div class="flex items-center justify-between rounded-lg border border-teal-500/25 bg-teal-500/10 px-3 py-2">
                                        <span class="truncate text-xs text-teal-100">30 PHPUnit Tests</span>
                                        <span class="shrink-0 text-[11px] font-semibold text-teal-300">310 Passed</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Feature Showcase Cards -->
            <section class="mx-auto max-w-7xl border-t border-slate-800/80 px-4 py-12 sm:px-6 lg:px-8">
                <h2 class="text-2xl font-bold text-white">Explore Every Module Live</h2>
                <p class="mt-1.5 text-sm text-slate-400">Click any card to test the interactive workflow directly in your browser.</p>

                <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    ${[
                        { href: '#onboarding', img: resolveAsset('./assets/images/onboarding/path-student.jpg'), tag: 'New · Visual Wizard', title: 'Persona Onboarding & Task Generator', desc: 'Choose Student, Professional, or Personal Explorer with course/role questions to auto-generate tailored starter tasks.' },
                        { href: '#admin-reviews', img: resolveAsset('./assets/images/banner-admin.jpg'), tag: 'New · Anti-Abuse XP', title: 'Proof Upload & Admin XP Review', desc: 'Users upload image/file proofs for review; admins verify completion, decide the exact XP awarded, or request revisions.' },
                        { href: '#tasks', img: resolveAsset('./assets/images/banner-tasks.jpg'), tag: 'List & Kanban', title: 'Task Management Board', desc: 'Manage Pending, In Progress, Pending Review, Needs Revision, and Completed tasks with search and multi-filters.' },
                        { href: '#quests', img: resolveAsset('./assets/images/banner-quests.jpg'), tag: 'Daily & Weekly', title: 'Quests & Achievements', desc: 'Approved tasks automatically progress daily/weekly quests and unlock 9 achievement milestones with one-time bonus XP.' },
                        { href: '#leaderboard', img: resolveAsset('./assets/images/banner-leaderboard.jpg'), tag: 'Privacy Opt-Out', title: 'Fair Leaderboards & Ledger', desc: 'Weekly & All-Time rankings with opt-out privacy, plus full inspection of every idempotency_key in the XP ledger.' },
                        { href: '#showcase', img: resolveAsset('./assets/images/banner-projects.jpg'), tag: 'Instructor Guide', title: 'Screenshots, ERD & Setup', desc: 'Admin credentials, evaluator walkthrough checklist, 10 Laravel screenshots, and normalized ER diagram.' },
                    ].map((card) => `
                        <a href="${card.href}" class="qb-card qb-card-hover group overflow-hidden block">
                            <div class="relative h-36 overflow-hidden">
                                <img src="${card.img}" alt="${esc(card.title)}" class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                                <div class="absolute inset-0 bg-gradient-to-t from-[#111827] via-[#111827]/45 to-transparent"></div>
                                <span class="absolute top-3 left-3 rounded-full border border-slate-700/80 bg-[#0b1120]/85 px-2.5 py-0.5 text-[11px] font-semibold text-teal-300 backdrop-blur">${esc(card.tag)}</span>
                            </div>
                            <div class="p-4">
                                <h3 class="text-base font-bold text-white group-hover:text-blue-300">${esc(card.title)}</h3>
                                <p class="mt-1.5 text-xs leading-relaxed text-slate-400">${esc(card.desc)}</p>
                            </div>
                        </a>
                    `).join('')}
                </div>
            </section>
        </div>`;
    }

    function renderOnboarding() {
        const persona = ONBOARDING_CATALOG[obDraft.persona] || ONBOARDING_CATALOG.student;
        return `
        <div class="space-y-6 animate-fade-in">
            <div class="qb-card p-6">
                <div class="inline-flex items-center gap-2 rounded-full border border-blue-500/35 bg-blue-500/10 px-3 py-0.5 text-xs font-semibold text-blue-300">
                    ✨ Personalized Onboarding · Auto-Generate Tailored Tasks
                </div>
                <h1 class="mt-2 text-2xl font-extrabold text-white sm:text-3xl">Tell QuestBoard About Your Journey</h1>
                <p class="mt-1 text-sm text-slate-400">Select whether you are a Student, Professional, or Personal Explorer — QuestBoard will generate a custom project and starter tasks tailored to your course, role, and goals.</p>
            </div>

            <!-- Step 1: Visual Persona Cards -->
            <div>
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-400">1. Choose Your Path</h2>
                <div class="mt-3 grid gap-4 md:grid-cols-3">
                    ${Object.values(ONBOARDING_CATALOG).map((p) => {
                        const selected = obDraft.persona === p.value;
                        return `
                        <button type="button" data-ob-persona="${p.value}" class="qb-card overflow-hidden text-left transition ${selected ? 'ring-2 ring-teal-400 border-teal-400/60 shadow-lg shadow-teal-950/50' : 'hover:border-slate-600'}">
                            <div class="relative h-36 overflow-hidden">
                                <img src="${p.image}" alt="${esc(p.label)}" class="h-full w-full object-cover">
                                <div class="absolute inset-0 bg-gradient-to-t from-[#111827] via-[#111827]/40 to-transparent"></div>
                                <span class="absolute top-3 left-3 rounded-full border border-slate-700 bg-[#0b1120]/85 px-2.5 py-0.5 text-[10px] font-bold text-teal-300">${esc(p.badge)}</span>
                                ${selected ? '<span class="absolute top-3 right-3 rounded-full bg-teal-500 px-2 py-0.5 text-[10px] font-bold text-slate-950">✓ Selected</span>' : ''}
                            </div>
                            <div class="p-4">
                                <div class="text-base font-bold text-white">${esc(p.label)}</div>
                                <div class="mt-1 text-xs text-slate-400">${esc(p.tagline)}</div>
                            </div>
                        </button>`;
                    }).join('')}
                </div>
            </div>

            <!-- Step 2: Illustrated Track Cards -->
            <div class="qb-card p-6 space-y-5">
                <div>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-400">2. Select Your Field / Track</h2>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        ${persona.fields.map((f) => {
                            const active = obDraft.fieldKey === f.key;
                            return `
                            <button type="button" data-ob-field="${f.key}" class="flex items-center gap-3 rounded-xl border p-3 text-left transition ${active ? 'border-blue-400 bg-blue-500/15 ring-1 ring-blue-400/50' : 'border-slate-800 bg-slate-900/60 hover:border-slate-700'}">
                                <img src="${f.image}" alt="${esc(f.label)}" class="h-12 w-12 shrink-0 rounded-lg bg-slate-950/80 p-1.5 border border-slate-800">
                                <div class="min-w-0">
                                    <div class="text-sm font-bold text-white">${esc(f.label)}</div>
                                    <div class="text-[11px] text-slate-400">${esc(f.subtitle)}</div>
                                </div>
                            </button>`;
                        }).join('')}
                    </div>
                </div>

                <!-- Step 3: Course / Work Details & Stage -->
                <div class="grid gap-4 border-t border-slate-800 pt-5 sm:grid-cols-2">
                    <div>
                        <label class="qb-label">${esc(persona.titleLabel)}</label>
                        <input type="text" id="ob-custom-title" value="${esc(obDraft.customTitle)}" placeholder="${esc(persona.titlePlaceholder)}" class="qb-input">
                    </div>
                    <div>
                        <label class="qb-label">${esc(persona.stageLabel)}</label>
                        <select id="ob-stage" class="qb-input">
                            ${persona.stages.map((s) => `<option value="${esc(s)}" ${obDraft.stage === s ? 'selected' : ''}>${esc(s)}</option>`).join('')}
                        </select>
                    </div>
                </div>

                <!-- Step 4: Goals -->
                <div class="border-t border-slate-800 pt-5">
                    <label class="qb-label">3. Choose Focus Goals (Auto-generates tailored tasks)</label>
                    <div class="mt-2 grid gap-2.5 sm:grid-cols-2">
                        ${persona.goals.map((g) => {
                            const checked = obDraft.goals.includes(g.key);
                            return `
                            <button type="button" data-ob-goal="${g.key}" class="flex items-center justify-between rounded-xl border px-3.5 py-2.5 text-left text-xs transition ${checked ? 'border-teal-400/60 bg-teal-500/15 text-white' : 'border-slate-800 bg-slate-900/60 text-slate-300 hover:border-slate-700'}">
                                <span class="font-semibold">${esc(g.label)}</span>
                                <span class="text-xs font-bold ${checked ? 'text-teal-300' : 'text-slate-600'}">${checked ? '✓ Included' : '+ Add'}</span>
                            </button>`;
                        }).join('')}
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-800 pt-5">
                    <div class="text-xs text-slate-400">
                        Generates a personalized starter project + ${Math.max(1, obDraft.goals.length) + 1} tasks ready for proof upload &amp; admin XP review.
                    </div>
                    <button type="button" data-action="generate-onboarding" class="qb-btn-teal px-6 py-2.5 text-sm shadow-lg shadow-teal-900/40">
                        ✨ Generate My Personalized Tasks →
                    </button>
                </div>
            </div>
        </div>`;
    }

    function renderDashboard() {
        const lp = levelProgress(state.user.totalXp);
        const openTasks = state.tasks.filter((t) => t.status === 'pending' || t.status === 'in_progress' || t.status === 'rejected');
        const pendingReviews = state.tasks.filter((t) => t.status === 'pending_review');
        const completedTasks = state.tasks.filter((t) => t.status === 'completed');
        const activeQuests = state.quests.filter((q) => q.status === 'active');
        const recentTx = [...state.xpLedger].sort((a, b) => new Date(b.createdAt) - new Date(a.createdAt)).slice(0, 6);
        const recentAch = state.achievements.filter((a) => a.unlockedAt).sort((a, b) => new Date(b.unlockedAt) - new Date(a.unlockedAt)).slice(0, 4);

        return `
        <div class="space-y-6 animate-fade-in">
            <!-- Header Banner -->
            <div class="qb-card relative overflow-hidden p-6">
                <div class="pointer-events-none absolute -top-24 right-0 h-56 w-72 rounded-full bg-gradient-to-br from-blue-500/20 via-teal-400/15 to-amber-400/10 blur-3xl"></div>
                <div class="relative flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-400/35 bg-amber-500/10 px-3 py-0.5 text-xs font-semibold text-amber-300">
                                👑 Level ${lp.level} · ${esc(lp.title)}
                            </span>
                            <span class="inline-flex items-center gap-1 rounded-full border border-blue-500/35 bg-blue-500/10 px-2.5 py-0.5 text-[11px] font-medium text-blue-300">
                                🎓 ${esc(state.user.personaTitle)} (${esc(state.user.personaStage)})
                            </span>
                        </div>
                        <h1 class="mt-2 text-2xl font-extrabold text-white sm:text-3xl">Welcome back, ${esc(state.user.name)}</h1>
                        <p class="mt-1 text-sm text-slate-400">
                            ${lp.xpRemaining} XP until <strong class="text-teal-300">Level ${lp.level + 1}</strong> · Upload proof on any task so an Admin can verify completion &amp; decide XP.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <div class="rounded-xl border border-teal-500/30 bg-teal-500/10 px-4 py-2.5 text-center">
                            <div class="text-[11px] font-medium text-teal-300">Active Streak</div>
                            <div class="text-xl font-extrabold text-white">🔥 ${state.user.currentStreak}d</div>
                        </div>
                        <div class="rounded-xl border border-blue-500/30 bg-blue-500/10 px-4 py-2.5 text-center">
                            <div class="text-[11px] font-medium text-blue-300">Total XP</div>
                            <div class="text-xl font-extrabold text-white">${lp.totalXp.toLocaleString()}</div>
                        </div>
                        <a href="#admin-reviews" class="rounded-xl border border-amber-500/35 bg-amber-500/10 px-4 py-2.5 text-center hover:bg-amber-500/20">
                            <div class="text-[11px] font-medium text-amber-300">Pending Review</div>
                            <div class="text-xl font-extrabold text-white">${pendingReviews.length}</div>
                        </a>
                    </div>
                </div>

                <div class="relative mt-5">
                    <div class="flex justify-between text-xs text-slate-300">
                        <span>Level ${lp.level} (${lp.currentFloor} XP)</span>
                        <span class="font-semibold text-teal-300">${lp.inLevel} / ${lp.span} XP (${lp.pct}%)</span>
                        <span>Level ${lp.level + 1} (${lp.nextFloor} XP)</span>
                    </div>
                    <div class="mt-2 h-3 w-full overflow-hidden rounded-full bg-slate-800/90">
                        <div class="h-full rounded-full bg-gradient-to-r from-blue-500 via-teal-400 to-amber-300 transition-all duration-500" style="width: ${lp.pct}%"></div>
                    </div>
                </div>
            </div>

            ${pendingReviews.length > 0 ? `
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-500/35 bg-amber-500/10 px-4 py-3 text-xs text-amber-100">
                <div>
                    <strong class="text-amber-300">🛡️ ${pendingReviews.length} task${pendingReviews.length === 1 ? '' : 's'} awaiting Admin XP approval:</strong>
                    ${esc(pendingReviews.map((t) => t.title).join(', '))}
                </div>
                <a href="#admin-reviews" class="qb-btn-primary py-1.5 px-3 text-xs">Open Admin Review Queue →</a>
            </div>` : ''}

            <div class="grid gap-6 lg:grid-cols-12">
                <div class="space-y-6 lg:col-span-7">
                    <!-- Quick Add Task -->
                    <div class="qb-card p-5">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-sm font-bold text-white">⚡ Quick-Add Task</h2>
                            <span class="rounded-full border border-amber-500/35 bg-amber-500/10 px-2.5 py-0.5 text-[11px] font-semibold text-amber-300">XP decided by Admin upon proof approval</span>
                        </div>
                        <form id="quick-add-form" class="mt-3 grid gap-3 sm:grid-cols-12">
                            <div class="sm:col-span-6">
                                <input type="text" name="title" required placeholder="What will you prove &amp; conquer next?" class="qb-input">
                            </div>
                            <div class="sm:col-span-3">
                                <select name="priority" class="qb-input">
                                    <option value="low">Low Priority</option>
                                    <option value="medium" selected>Medium Priority</option>
                                    <option value="high">High Priority</option>
                                    <option value="urgent">Urgent Priority</option>
                                </select>
                            </div>
                            <div class="sm:col-span-3">
                                <button type="submit" class="qb-btn-primary w-full">+ Add Task</button>
                            </div>
                        </form>
                    </div>

                    <!-- Focus Tasks -->
                    <div class="qb-card p-5">
                        <div class="flex items-center justify-between">
                            <div>
                                <h2 class="text-base font-bold text-white">Focus Tasks</h2>
                                <p class="text-xs text-slate-400">Upload proof (image/file/note) to send a task to Admin Review for XP approval.</p>
                            </div>
                            <a href="#tasks" class="text-xs font-semibold text-blue-400 hover:text-blue-300">All Tasks →</a>
                        </div>

                        <div class="mt-4 space-y-2.5">
                            ${openTasks.length === 0 ? `
                                <div class="rounded-xl border border-dashed border-slate-700 p-6 text-center text-sm text-slate-400">
                                    No open tasks! Add one above or run the <a href="#onboarding" class="text-teal-300 underline">Onboarding Generator</a>.
                                </div>
                            ` : openTasks.slice(0, 5).map((task) => {
                                const pMeta = PRIORITY_META[task.priority] || PRIORITY_META.medium;
                                const sMeta = STATUS_META[task.status] || STATUS_META.pending;
                                const cat = getCategory(task.categoryId);
                                return `
                                <div class="rounded-xl border border-slate-800 bg-slate-900/70 px-4 py-3 hover:border-slate-700">
                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="font-semibold text-sm text-white">${esc(task.title)}</span>
                                                <span class="rounded-full border px-2 py-0.5 text-[10px] font-semibold ${pMeta.badge}">${pMeta.label}</span>
                                                <span class="rounded-full border px-2 py-0.5 text-[10px] font-semibold ${sMeta.badge}">${sMeta.label}</span>
                                                ${cat ? `<span class="rounded-full border px-2 py-0.5 text-[10px] font-medium ${CAT_COLORS[cat.color] || ''}">${esc(cat.name)}</span>` : ''}
                                            </div>
                                            ${task.status === 'rejected' && task.reviewNote ? `<div class="mt-1 text-xs text-rose-300">Admin feedback: ${esc(task.reviewNote)}</div>` : ''}
                                            <div class="mt-1 text-xs text-slate-400">Due ${formatShortDate(task.dueDate)} · XP assigned by Admin</div>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            ${task.status === 'pending' ? `<button type="button" data-action="start-task" data-id="${task.id}" class="qb-btn-secondary py-1.5 px-2.5 text-xs">Start</button>` : ''}
                                            <button type="button" data-action="open-proof-modal" data-id="${task.id}" class="qb-btn-teal py-1.5 px-3 text-xs">📎 Submit Proof</button>
                                        </div>
                                    </div>
                                </div>`;
                            }).join('')}
                        </div>
                    </div>

                    <!-- 7-Day XP Velocity Chart -->
                    <div class="qb-card p-5">
                        <div class="flex items-center justify-between">
                            <div>
                                <h2 class="text-base font-bold text-white">7-Day XP Velocity</h2>
                                <p class="text-xs text-slate-400">Aggregated from admin-approved tasks, quests &amp; achievements (${completedTasks.length} approved)</p>
                            </div>
                            <span class="text-xs font-semibold text-teal-300">${computeWeeklyXpForUser()} XP this week</span>
                        </div>
                        <div class="mt-4 h-52">
                            <canvas id="qb-xp-chart"></canvas>
                        </div>
                    </div>
                </div>

                <div class="space-y-6 lg:col-span-5">
                    <div class="qb-card p-5">
                        <div class="flex items-center justify-between">
                            <h2 class="text-base font-bold text-white">Active Quests</h2>
                            <a href="#quests" class="text-xs font-semibold text-blue-400 hover:text-blue-300">View All →</a>
                        </div>
                        <div class="mt-4 space-y-3">
                            ${activeQuests.map((q) => {
                                const prog = q.completed ? q.targetCount : questProgressCount(q);
                                const pct = Math.round((prog / q.targetCount) * 100);
                                return `
                                <div class="rounded-xl border ${q.completed ? 'border-teal-500/40 bg-teal-500/5' : 'border-slate-800 bg-slate-900/70'} p-3.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-bold text-white">${esc(q.title)}</span>
                                        <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-bold ${q.completed ? 'bg-teal-500/20 text-teal-300' : 'bg-amber-500/15 text-amber-300'}">
                                            ${q.completed ? '✓ Claimed' : `+${q.xpReward} XP`}
                                        </span>
                                    </div>
                                    <div class="mt-2 flex items-center justify-between text-[11px] text-slate-400">
                                        <span class="uppercase tracking-wider">${esc(q.periodType)}</span>
                                        <span>${prog} / ${q.targetCount}</span>
                                    </div>
                                    <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-slate-800">
                                        <div class="h-full rounded-full ${q.completed ? 'bg-teal-400' : 'bg-blue-500'}" style="width: ${pct}%"></div>
                                    </div>
                                </div>`;
                            }).join('')}
                        </div>
                    </div>

                    <div class="qb-card p-5">
                        <div class="flex items-center justify-between">
                            <h2 class="text-base font-bold text-white">Recent Achievements</h2>
                            <a href="#achievements" class="text-xs font-semibold text-blue-400 hover:text-blue-300">All ${state.achievements.length} →</a>
                        </div>
                        <div class="mt-3 grid grid-cols-2 gap-2.5">
                            ${recentAch.map((a) => `
                                <div class="rounded-xl border border-amber-500/25 bg-amber-500/5 p-3">
                                    <div class="text-lg">${a.icon}</div>
                                    <div class="mt-1 text-xs font-bold text-white">${esc(a.name)}</div>
                                    <div class="text-[11px] font-semibold text-amber-300">+${a.xpBonus} XP</div>
                                </div>
                            `).join('')}
                        </div>
                    </div>

                    <div class="qb-card p-5">
                        <div class="flex items-center justify-between">
                            <h2 class="text-base font-bold text-white">Recent XP Ledger</h2>
                            <a href="#ledger" class="text-xs font-semibold text-blue-400 hover:text-blue-300">Full Ledger →</a>
                        </div>
                        <div class="mt-3 divide-y divide-slate-800/80">
                            ${recentTx.map((tx) => `
                                <div class="flex items-center justify-between gap-3 py-2.5">
                                    <div class="min-w-0">
                                        <div class="truncate text-xs font-medium text-slate-200">${esc(tx.description)}</div>
                                        <div class="text-[10px] text-slate-500">${formatDateTime(tx.createdAt)} · <code>${esc(tx.idempotencyKey)}</code></div>
                                    </div>
                                    <span class="shrink-0 text-xs font-bold text-teal-300">+${tx.amount} XP</span>
                                </div>
                            `).join('')}
                        </div>
                    </div>
                </div>
            </div>
        </div>`;
    }

    function renderTasks() {
        const filtered = state.tasks.filter((t) => {
            if (taskFilters.status !== 'all' && t.status !== taskFilters.status) return false;
            if (taskFilters.priority !== 'all' && t.priority !== taskFilters.priority) return false;
            if (taskFilters.categoryId !== 'all' && t.categoryId !== taskFilters.categoryId) return false;
            if (taskFilters.projectId !== 'all' && t.projectId !== taskFilters.projectId) return false;
            if (taskFilters.search) {
                const q = taskFilters.search.toLowerCase();
                if (!t.title.toLowerCase().includes(q) && !(t.description || '').toLowerCase().includes(q)) return false;
            }
            return true;
        });

        const renderTaskCard = (task, compact = false) => {
            const pMeta = PRIORITY_META[task.priority] || PRIORITY_META.medium;
            const sMeta = STATUS_META[task.status] || STATUS_META.pending;
            const cat = getCategory(task.categoryId);
            const proj = getProject(task.projectId);
            const proofsCount = (task.proofs || []).length;

            return `
            <div class="rounded-xl border border-slate-800 bg-slate-900/75 p-4 transition hover:border-slate-700">
                <div class="flex flex-wrap items-center gap-1.5">
                    <h3 class="text-sm font-bold ${task.status === 'completed' ? 'text-slate-400 line-through' : 'text-white'}">${esc(task.title)}</h3>
                    <span class="rounded-full border px-2 py-0.5 text-[10px] font-semibold ${pMeta.badge}">${pMeta.label}</span>
                    ${!compact ? `<span class="rounded-full border px-2 py-0.5 text-[10px] font-semibold ${sMeta.badge}">${sMeta.label}</span>` : ''}
                    ${task.xpReward !== null && task.status === 'completed'
                        ? `<span class="rounded-full border border-teal-500/40 bg-teal-500/15 px-2 py-0.5 text-[10px] font-bold text-teal-300">+${task.xpReward} XP Awarded</span>`
                        : `<span class="rounded-full border border-slate-700 bg-slate-800/80 px-2 py-0.5 text-[10px] text-slate-400">Admin sets XP</span>`}
                </div>
                ${task.description ? `<p class="mt-1.5 text-xs text-slate-400">${esc(task.description)}</p>` : ''}
                ${task.reviewNote ? `<div class="mt-2 rounded-lg border ${task.status === 'rejected' ? 'border-rose-500/35 bg-rose-500/10 text-rose-200' : 'border-teal-500/30 bg-teal-500/10 text-teal-200'} px-3 py-1.5 text-[11px]"><strong>${esc(task.reviewedBy || 'Admin')}:</strong> ${esc(task.reviewNote)}</div>` : ''}

                <div class="mt-2.5 flex flex-wrap items-center gap-2 text-[11px] text-slate-400">
                    ${cat ? `<span class="rounded-md border px-2 py-0.5 ${CAT_COLORS[cat.color] || ''}">${esc(cat.name)}</span>` : ''}
                    ${proj ? `<span class="rounded-md border border-slate-700 bg-slate-800/80 px-2 py-0.5 text-slate-300">📁 ${esc(proj.name)}</span>` : ''}
                    <span>📅 ${formatShortDate(task.dueDate)}</span>
                    ${proofsCount > 0 ? `<span class="text-amber-300">📎 ${proofsCount} proof${proofsCount === 1 ? '' : 's'}</span>` : ''}
                </div>

                <div class="mt-3.5 flex flex-wrap items-center gap-2 border-t border-slate-800/80 pt-3">
                    ${task.status === 'pending' ? `<button type="button" data-action="start-task" data-id="${task.id}" class="qb-btn-secondary py-1 px-2.5 text-xs">Start</button>` : ''}
                    ${(task.status === 'pending' || task.status === 'in_progress' || task.status === 'rejected') ? `<button type="button" data-action="open-proof-modal" data-id="${task.id}" class="qb-btn-teal py-1 px-3 text-xs">📎 ${task.status === 'rejected' ? 'Resubmit Proof' : 'Submit Proof for Review'}</button>` : ''}
                    ${task.status === 'pending_review' ? `<a href="#admin-reviews" class="qb-btn-primary py-1 px-3 text-xs">🛡️ Review as Admin →</a>` : ''}
                    ${task.status !== 'completed' && task.status !== 'pending_review' ? `<button type="button" data-action="edit-task" data-id="${task.id}" class="qb-btn-secondary py-1 px-2.5 text-xs">Edit</button>` : ''}
                    <button type="button" data-action="delete-task" data-id="${task.id}" class="qb-btn-danger py-1 px-2.5 text-xs ml-auto">Delete</button>
                </div>
            </div>`;
        };

        return `
        <div class="space-y-6 animate-fade-in">
            <div class="qb-card relative overflow-hidden">
                <div class="relative h-32 w-full overflow-hidden">
                    <img src="${resolveAsset('./assets/images/banner-tasks.jpg')}" alt="Tasks" class="h-full w-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-r from-[#0b1120] via-[#0b1120]/85 to-transparent"></div>
                    <div class="absolute inset-0 flex flex-wrap items-center justify-between gap-4 px-6">
                        <div>
                            <h1 class="text-2xl font-extrabold text-white">Task Board</h1>
                            <p class="mt-1 text-xs text-slate-300">Submit proof (image/file) on any task → Admin verifies completion and awards XP.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <div class="inline-flex rounded-lg border border-slate-700 bg-[#0b1120]/90 p-1 text-xs">
                                <button type="button" data-action="set-task-view" data-view="list" class="rounded-md px-3 py-1 font-semibold ${taskViewMode === 'list' ? 'bg-blue-600 text-white' : 'text-slate-400 hover:text-white'}">List</button>
                                <button type="button" data-action="set-task-view" data-view="board" class="rounded-md px-3 py-1 font-semibold ${taskViewMode === 'board' ? 'bg-blue-600 text-white' : 'text-slate-400 hover:text-white'}">Kanban</button>
                            </div>
                            <button type="button" data-action="open-task-modal" class="qb-btn-primary text-xs">+ New Task</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="qb-card p-4">
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <input type="search" id="filter-search" value="${esc(taskFilters.search)}" placeholder="Search tasks..." class="qb-input">
                    <select id="filter-status" class="qb-input">
                        <option value="all" ${taskFilters.status === 'all' ? 'selected' : ''}>All Statuses</option>
                        <option value="pending" ${taskFilters.status === 'pending' ? 'selected' : ''}>Pending</option>
                        <option value="in_progress" ${taskFilters.status === 'in_progress' ? 'selected' : ''}>In Progress</option>
                        <option value="pending_review" ${taskFilters.status === 'pending_review' ? 'selected' : ''}>Pending Review</option>
                        <option value="rejected" ${taskFilters.status === 'rejected' ? 'selected' : ''}>Needs Revision</option>
                        <option value="completed" ${taskFilters.status === 'completed' ? 'selected' : ''}>Completed</option>
                    </select>
                    <select id="filter-priority" class="qb-input">
                        <option value="all" ${taskFilters.priority === 'all' ? 'selected' : ''}>All Priorities</option>
                        <option value="urgent" ${taskFilters.priority === 'urgent' ? 'selected' : ''}>Urgent</option>
                        <option value="high" ${taskFilters.priority === 'high' ? 'selected' : ''}>High</option>
                        <option value="medium" ${taskFilters.priority === 'medium' ? 'selected' : ''}>Medium</option>
                        <option value="low" ${taskFilters.priority === 'low' ? 'selected' : ''}>Low</option>
                    </select>
                    <select id="filter-category" class="qb-input">
                        <option value="all">All Categories</option>
                        ${state.categories.map((c) => `<option value="${esc(c.id)}" ${taskFilters.categoryId === c.id ? 'selected' : ''}>${esc(c.name)}</option>`).join('')}
                    </select>
                    <select id="filter-project" class="qb-input">
                        <option value="all">All Projects</option>
                        ${state.projects.map((p) => `<option value="${esc(p.id)}" ${taskFilters.projectId === p.id ? 'selected' : ''}>${esc(p.name)}</option>`).join('')}
                    </select>
                </div>
            </div>

            ${taskViewMode === 'list' ? `
                <div class="space-y-3">
                    ${filtered.length === 0 ? `<div class="qb-card p-10 text-center text-sm text-slate-400">No tasks match your filters.</div>` : filtered.map((t) => renderTaskCard(t, false)).join('')}
                </div>
            ` : `
                <div class="grid gap-4 lg:grid-cols-4">
                    ${[
                        { key: 'pending', title: 'Pending', accent: 'text-slate-300 border-slate-700' },
                        { key: 'in_progress', title: 'In Progress', accent: 'text-sky-300 border-sky-500/40' },
                        { key: 'pending_review', title: 'Pending Review', accent: 'text-amber-300 border-amber-500/40' },
                        { key: 'completed', title: 'Approved & Done', accent: 'text-teal-300 border-teal-500/40' },
                    ].map((col) => {
                        const colTasks = filtered.filter((t) => col.key === 'in_progress' ? (t.status === 'in_progress' || t.status === 'rejected') : t.status === col.key);
                        return `
                        <div class="qb-card p-3.5">
                            <div class="mb-3 flex items-center justify-between border-b pb-2.5 ${col.accent}">
                                <h2 class="text-xs font-bold uppercase tracking-wider">${col.title}</h2>
                                <span class="rounded-full bg-slate-800 px-2 py-0.5 text-xs font-semibold text-slate-300">${colTasks.length}</span>
                            </div>
                            <div class="space-y-3">
                                ${colTasks.length === 0 ? `<div class="rounded-lg border border-dashed border-slate-800 p-5 text-center text-xs text-slate-500">Empty</div>` : colTasks.map((t) => renderTaskCard(t, true)).join('')}
                            </div>
                        </div>`;
                    }).join('')}
                </div>
            `}
        </div>`;
    }

    function renderAdminReviews() {
        const pendingCount = state.tasks.filter((t) => t.status === 'pending_review').length;
        const completedCount = state.tasks.filter((t) => t.status === 'completed').length;
        const rejectedCount = state.tasks.filter((t) => t.status === 'rejected').length;

        const items = state.tasks.filter((t) => {
            if (reviewFilter === 'all') return ['pending_review', 'completed', 'rejected'].includes(t.status);
            return t.status === reviewFilter;
        });

        return `
        <div class="space-y-6 animate-fade-in">
            <div class="qb-card relative overflow-hidden">
                <div class="relative h-36 w-full overflow-hidden">
                    <img src="${resolveAsset('./assets/images/banner-admin.jpg')}" alt="Admin Task Review" class="h-full w-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-r from-[#0b1120] via-[#0b1120]/85 to-transparent"></div>
                    <div class="absolute inset-0 flex flex-wrap items-center justify-between gap-4 px-6">
                        <div>
                            <div class="inline-flex items-center gap-1.5 rounded-full border border-amber-400/40 bg-amber-500/15 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-amber-300">
                                🛡️ Admin Console · Elena Vance (admin@questboard.test)
                            </div>
                            <h1 class="mt-1.5 text-2xl font-extrabold text-white">Task Proof Review &amp; XP Approval</h1>
                            <p class="mt-0.5 text-xs text-slate-300">Inspect user-submitted images/files, decide the exact XP earned (0–200 XP), and approve completion or request revisions.</p>
                        </div>
                        <div class="inline-flex rounded-lg border border-slate-700 bg-[#0b1120]/90 p-1 text-xs">
                            <button type="button" data-action="set-review-filter" data-filter="pending_review" class="rounded-md px-3 py-1 font-semibold ${reviewFilter === 'pending_review' ? 'bg-amber-500 text-slate-950' : 'text-slate-400 hover:text-white'}">Pending (${pendingCount})</button>
                            <button type="button" data-action="set-review-filter" data-filter="completed" class="rounded-md px-3 py-1 font-semibold ${reviewFilter === 'completed' ? 'bg-teal-600 text-white' : 'text-slate-400 hover:text-white'}">Approved (${completedCount})</button>
                            <button type="button" data-action="set-review-filter" data-filter="rejected" class="rounded-md px-3 py-1 font-semibold ${reviewFilter === 'rejected' ? 'bg-rose-600 text-white' : 'text-slate-400 hover:text-white'}">Rejected (${rejectedCount})</button>
                        </div>
                    </div>
                </div>
            </div>

            ${items.length === 0 ? `
                <div class="qb-card p-10 text-center">
                    <div class="text-sm font-semibold text-white">No submissions in this queue right now.</div>
                    <p class="mt-1 text-xs text-slate-400">Go to <a href="#tasks" class="text-teal-300 underline">Tasks</a> and click <strong>Submit Proof</strong> on any open task to test the Admin XP approval flow!</p>
                </div>
            ` : `
                <div class="space-y-4">
                    ${items.map((task) => {
                        const pMeta = PRIORITY_META[task.priority] || PRIORITY_META.medium;
                        const sMeta = STATUS_META[task.status] || STATUS_META.pending_review;
                        const suggested = SUGGESTED_PRIORITY_XP[task.priority] || 20;
                        const proofs = task.proofs || [];
                        return `
                        <div class="qb-card p-5">
                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-base font-bold text-white">${esc(task.title)}</span>
                                        <span class="rounded-full border px-2 py-0.5 text-[10px] font-semibold ${pMeta.badge}">${pMeta.label} (Suggested: ${suggested} XP)</span>
                                        <span class="rounded-full border px-2 py-0.5 text-[10px] font-semibold ${sMeta.badge}">${sMeta.label}</span>
                                    </div>
                                    <div class="mt-1 text-xs text-slate-400">
                                        Submitted by <strong class="text-slate-200">${esc(state.user.name)}</strong> (@${esc(state.user.username)}) · ${task.submittedAt ? formatDateTime(task.submittedAt) : formatDateTime(task.completedAt)}
                                    </div>
                                    ${task.description ? `<p class="mt-2 text-xs text-slate-300">${esc(task.description)}</p>` : ''}
                                </div>
                            </div>

                            <!-- Attached Proof Evidence -->
                            <div class="mt-4 rounded-xl border border-slate-800 bg-slate-900/70 p-4">
                                <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Submitted Proof Evidence (${proofs.length})</div>
                                ${proofs.length === 0 ? `<div class="mt-2 text-xs text-slate-500">No files attached.</div>` : `
                                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                        ${proofs.map((pr) => `
                                            <div class="rounded-lg border border-slate-800 bg-[#0b1120] p-3">
                                                ${pr.dataUrl && pr.type && pr.type.startsWith('image/') ? `
                                                    <button type="button" data-action="lightbox" data-src="${esc(resolveAsset(pr.dataUrl))}" data-caption="${esc(pr.name + (pr.note ? ' — ' + pr.note : ''))}" class="mb-2 block w-full overflow-hidden rounded-lg border border-slate-800">
                                                        <img src="${esc(resolveAsset(pr.dataUrl))}" alt="${esc(pr.name)}" class="max-h-40 w-full object-cover">
                                                    </button>
                                                ` : `
                                                    <div class="mb-2 flex items-center gap-2 rounded-lg border border-slate-800 bg-slate-900/80 px-3 py-2 text-xs text-blue-300">
                                                        <span>📄</span><span class="truncate font-mono">${esc(pr.name)}</span>
                                                    </div>
                                                `}
                                                <div class="text-xs font-semibold text-white truncate">${esc(pr.name)}</div>
                                                ${pr.note ? `<div class="mt-1 text-[11px] text-slate-400">${esc(pr.note)}</div>` : ''}
                                            </div>
                                        `).join('')}
                                    </div>
                                `}
                            </div>

                            ${task.status === 'pending_review' ? `
                                <!-- Admin Decision Controls -->
                                <form data-admin-review-form="${task.id}" class="mt-4 grid gap-4 border-t border-slate-800 pt-4 lg:grid-cols-12">
                                    <div class="lg:col-span-4">
                                        <label class="qb-label">Admin XP Decision (0 – 200 XP)</label>
                                        <div class="flex items-center gap-2">
                                            <input type="number" name="xp" min="0" max="200" value="${suggested}" required class="qb-input font-bold text-amber-300">
                                            <div class="flex gap-1">
                                                ${[15, 35, 50, 75].map((preset) => `<button type="button" data-xp-preset="${preset}" class="rounded-md border border-slate-700 bg-slate-800 px-2 py-1.5 text-[11px] font-semibold text-slate-300 hover:border-amber-400 hover:text-amber-300">${preset}</button>`).join('')}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="lg:col-span-5">
                                        <label class="qb-label">Review Note / Feedback (required if rejecting)</label>
                                        <input type="text" name="note" placeholder="Great evidence! Approved for XP..." class="qb-input">
                                    </div>
                                    <div class="flex items-end gap-2 lg:col-span-3">
                                        <button type="submit" class="qb-btn-teal flex-1 text-xs py-2.5">✓ Approve &amp; Award XP</button>
                                        <button type="button" data-action="reject-review" data-id="${task.id}" class="qb-btn-danger text-xs py-2.5">✕ Reject</button>
                                    </div>
                                </form>
                            ` : `
                                <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-800 pt-3 text-xs">
                                    <span class="text-slate-400">Reviewed by <strong class="text-slate-200">${esc(task.reviewedBy || 'Elena Vance')}</strong>: ${esc(task.reviewNote || 'Processed')}</span>
                                    ${task.status === 'completed' ? `<span class="font-bold text-teal-300">+${task.xpReward} XP Awarded</span>` : `<span class="font-bold text-rose-300">Returned for Revision</span>`}
                                </div>
                            `}
                        </div>`;
                    }).join('')}
                </div>
            `}
        </div>`;
    }

    function renderProjects() {
        return `
        <div class="space-y-6 animate-fade-in">
            <div class="qb-card relative overflow-hidden">
                <div class="relative h-32 w-full overflow-hidden">
                    <img src="${resolveAsset('./assets/images/banner-projects.jpg')}" alt="Projects" class="h-full w-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-r from-[#0b1120] via-[#0b1120]/80 to-transparent"></div>
                    <div class="absolute inset-0 flex flex-wrap items-center justify-between gap-4 px-6">
                        <div>
                            <h1 class="text-2xl font-extrabold text-white">Projects</h1>
                            <p class="mt-1 text-xs text-slate-300">Track milestone completion percentages. Deleting a project preserves its linked tasks.</p>
                        </div>
                        <button type="button" data-action="open-project-modal" class="qb-btn-primary text-xs">+ New Project</button>
                    </div>
                </div>
            </div>

            <div class="grid gap-5 md:grid-cols-2">
                ${state.projects.map((p) => {
                    const linked = state.tasks.filter((t) => t.projectId === p.id);
                    const done = linked.filter((t) => t.status === 'completed').length;
                    const pct = linked.length > 0 ? Math.round((done / linked.length) * 100) : (p.status === 'completed' ? 100 : 0);
                    return `
                    <div class="qb-card p-5 flex flex-col justify-between">
                        <div>
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h2 class="text-lg font-bold text-white">${esc(p.name)}</h2>
                                    <p class="mt-1 text-xs text-slate-400">${esc(p.description || 'No description')}</p>
                                </div>
                                <span class="shrink-0 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold ${p.status === 'completed' ? 'border-teal-500/40 bg-teal-500/15 text-teal-300' : 'border-blue-500/40 bg-blue-500/15 text-blue-300'}">${p.status === 'completed' ? 'Completed' : 'Active'}</span>
                            </div>
                            <div class="mt-4">
                                <div class="flex justify-between text-xs text-slate-400">
                                    <span>${done} of ${linked.length} tasks approved</span>
                                    <span class="font-semibold text-teal-300">${pct}%</span>
                                </div>
                                <div class="mt-1.5 h-2.5 w-full overflow-hidden rounded-full bg-slate-800">
                                    <div class="h-full rounded-full bg-gradient-to-r from-blue-500 to-teal-400" style="width: ${pct}%"></div>
                                </div>
                            </div>
                            <div class="mt-4 space-y-1.5">
                                ${linked.length === 0 ? `<div class="text-xs text-slate-500">No tasks linked yet.</div>` : linked.slice(0, 4).map((t) => `
                                    <div class="flex items-center justify-between rounded-lg border border-slate-800 bg-slate-900/60 px-3 py-1.5 text-xs">
                                        <span class="truncate ${t.status === 'completed' ? 'text-slate-500 line-through' : 'text-slate-200'}">${esc(t.title)}</span>
                                        <span class="shrink-0 text-[10px] ${t.status === 'completed' ? 'text-teal-400' : 'text-slate-400'}">${STATUS_META[t.status].label}</span>
                                    </div>
                                `).join('')}
                            </div>
                        </div>
                        <div class="mt-5 flex flex-wrap items-center justify-between gap-2 border-t border-slate-800 pt-4 text-xs">
                            <span class="text-slate-500">${formatShortDate(p.startsAt)} → ${formatShortDate(p.endsAt)}</span>
                            <div class="flex items-center gap-2">
                                <button type="button" data-action="toggle-project" data-id="${esc(p.id)}" class="${p.status === 'completed' ? 'qb-btn-secondary' : 'qb-btn-teal'} py-1 px-3 text-xs">${p.status === 'completed' ? 'Reopen' : 'Mark Completed'}</button>
                                <button type="button" data-action="delete-project" data-id="${esc(p.id)}" class="qb-btn-danger py-1 px-2.5 text-xs">Delete</button>
                            </div>
                        </div>
                    </div>`;
                }).join('')}
            </div>
        </div>`;
    }

    function renderQuests() {
        const active = state.quests.filter((q) => q.status === 'active');
        const other = state.quests.filter((q) => q.status !== 'active');
        return `
        <div class="space-y-6 animate-fade-in">
            <div class="qb-card relative overflow-hidden">
                <div class="relative h-32 w-full overflow-hidden">
                    <img src="${resolveAsset('./assets/images/banner-quests.jpg')}" alt="Quests" class="h-full w-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-r from-[#0b1120] via-[#0b1120]/80 to-transparent"></div>
                    <div class="absolute inset-0 flex items-center px-6">
                        <div>
                            <h1 class="text-2xl font-extrabold text-white">Daily &amp; Weekly Quests</h1>
                            <p class="mt-1 text-xs text-slate-300">Progress updates automatically when your submitted tasks are approved by an Admin.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-3">
                ${active.map((q) => {
                    const prog = q.completed ? q.targetCount : questProgressCount(q);
                    const pct = Math.round((prog / q.targetCount) * 100);
                    return `
                    <div class="qb-card p-5 ${q.completed ? 'border-teal-500/40' : ''}">
                        <div class="flex items-center justify-between">
                            <span class="rounded-full border border-blue-500/35 bg-blue-500/10 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-blue-300">${esc(q.periodType)}</span>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-bold ${q.completed ? 'bg-teal-500/20 text-teal-300' : 'bg-amber-500/15 text-amber-300'}">${q.completed ? '✓ Completed' : `+${q.xpReward} XP`}</span>
                        </div>
                        <h2 class="mt-3 text-base font-bold text-white">${esc(q.title)}</h2>
                        <p class="mt-1.5 text-xs leading-relaxed text-slate-400">${esc(q.description)}</p>
                        <div class="mt-4">
                            <div class="flex justify-between text-xs text-slate-300"><span>Progress</span><span class="font-bold text-teal-300">${prog} / ${q.targetCount}</span></div>
                            <div class="mt-1.5 h-2.5 w-full overflow-hidden rounded-full bg-slate-800"><div class="h-full rounded-full ${q.completed ? 'bg-teal-400' : 'bg-gradient-to-r from-blue-500 to-teal-400'}" style="width: ${pct}%"></div></div>
                        </div>
                    </div>`;
                }).join('')}
            </div>

            <div class="qb-card p-5">
                <h2 class="text-sm font-bold text-slate-200">Quest Lifecycle Examples (Admin Managed)</h2>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    ${other.map((q) => `
                        <div class="rounded-xl border border-slate-800 bg-slate-900/60 p-4">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-semibold text-slate-200">${esc(q.title)}</span>
                                <span class="rounded-full border border-slate-700 bg-slate-800 px-2 py-0.5 text-[10px] font-semibold uppercase text-slate-400">${esc(q.status)}</span>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">${esc(q.description)} · Reward: +${q.xpReward} XP</p>
                        </div>
                    `).join('')}
                </div>
            </div>
        </div>`;
    }

    function renderAchievements() {
        const unlocked = state.achievements.filter((a) => a.unlockedAt).length;
        return `
        <div class="space-y-6 animate-fade-in">
            <div class="qb-card relative overflow-hidden">
                <div class="relative h-32 w-full overflow-hidden">
                    <img src="${resolveAsset('./assets/images/banner-achievements.jpg')}" alt="Achievements" class="h-full w-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-r from-[#0b1120] via-[#0b1120]/80 to-transparent"></div>
                    <div class="absolute inset-0 flex flex-wrap items-center justify-between gap-4 px-6">
                        <div>
                            <h1 class="text-2xl font-extrabold text-white">Achievements</h1>
                            <p class="mt-1 text-xs text-slate-300">Evaluated automatically with one-time bonus XP payouts into your ledger.</p>
                        </div>
                        <span class="rounded-full border border-amber-400/40 bg-amber-500/15 px-4 py-1.5 text-xs font-bold text-amber-300">${unlocked} / ${state.achievements.length} Unlocked</span>
                    </div>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                ${state.achievements.map((a) => {
                    const current = Math.min(a.threshold, achievementMetric(a.criteriaType));
                    const pct = Math.round((current / a.threshold) * 100);
                    const isUnlocked = Boolean(a.unlockedAt);
                    return `
                    <div class="qb-card p-5 ${isUnlocked ? 'border-amber-400/35 bg-gradient-to-b from-amber-500/10 to-[#111827]' : 'opacity-85'}">
                        <div class="flex items-start justify-between">
                            <div class="flex h-11 w-11 items-center justify-center rounded-xl border ${isUnlocked ? 'border-amber-400/40 bg-amber-500/15' : 'border-slate-700 bg-slate-800/80 grayscale'} text-xl">${a.icon}</div>
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold ${isUnlocked ? 'bg-amber-500/20 text-amber-300' : 'bg-slate-800 text-slate-400'}">${isUnlocked ? 'Unlocked' : `+${a.xpBonus} XP`}</span>
                        </div>
                        <h3 class="mt-3 text-base font-bold text-white">${esc(a.name)}</h3>
                        <p class="mt-1 text-xs text-slate-400">${esc(a.description)}</p>
                        <div class="mt-4">
                            <div class="flex justify-between text-[11px] text-slate-400"><span>${isUnlocked ? `Earned +${a.xpBonus} XP` : 'Progress'}</span><span class="font-semibold ${isUnlocked ? 'text-amber-300' : 'text-slate-300'}">${current} / ${a.threshold}</span></div>
                            <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-slate-800"><div class="h-full rounded-full ${isUnlocked ? 'bg-amber-400' : 'bg-blue-500'}" style="width: ${isUnlocked ? 100 : pct}%"></div></div>
                        </div>
                    </div>`;
                }).join('')}
            </div>
        </div>`;
    }

    function renderLeaderboard() {
        const weeklyUserXp = computeWeeklyXpForUser();
        const entries = [
            { name: state.user.name, username: state.user.username, timezone: state.user.timezone, weeklyXp: weeklyUserXp, allTimeXp: state.user.totalXp, streak: state.user.currentStreak, optOut: state.user.leaderboardOptOut, isYou: true },
            ...state.peers.map((p) => ({ ...p, isYou: false })),
        ];
        const visible = entries.filter((e) => !e.optOut).sort((a, b) => (leaderboardPeriod === 'weekly' ? b.weeklyXp - a.weeklyXp : b.allTimeXp - a.allTimeXp) || a.username.localeCompare(b.username));
        const hiddenCount = entries.filter((e) => e.optOut).length;

        return `
        <div class="space-y-6 animate-fade-in">
            <div class="qb-card relative overflow-hidden">
                <div class="relative h-32 w-full overflow-hidden">
                    <img src="${resolveAsset('./assets/images/banner-leaderboard.jpg')}" alt="Leaderboard" class="h-full w-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-r from-[#0b1120] via-[#0b1120]/80 to-transparent"></div>
                    <div class="absolute inset-0 flex flex-wrap items-center justify-between gap-4 px-6">
                        <div>
                            <h1 class="text-2xl font-extrabold text-white">Leaderboard</h1>
                            <p class="mt-1 text-xs text-slate-300">Period-accurate Weekly &amp; All-Time rankings with privacy opt-out and zero email exposure.</p>
                        </div>
                        <div class="inline-flex rounded-lg border border-slate-700 bg-[#0b1120]/90 p-1 text-xs">
                            <button type="button" data-action="set-lb-period" data-period="weekly" class="rounded-md px-3 py-1 font-semibold ${leaderboardPeriod === 'weekly' ? 'bg-blue-600 text-white' : 'text-slate-400 hover:text-white'}">Weekly XP</button>
                            <button type="button" data-action="set-lb-period" data-period="all_time" class="rounded-md px-3 py-1 font-semibold ${leaderboardPeriod === 'all_time' ? 'bg-blue-600 text-white' : 'text-slate-400 hover:text-white'}">All-Time</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="qb-card flex flex-wrap items-center justify-between gap-4 p-4">
                <div>
                    <div class="text-sm font-bold text-white">Leaderboard Privacy Opt-Out</div>
                    <div class="text-xs text-slate-400">${hiddenCount} user${hiddenCount === 1 ? '' : 's'} currently hidden (including seeded user Sofia Patel).</div>
                </div>
                <button type="button" data-action="toggle-opt-out" class="${state.user.leaderboardOptOut ? 'qb-btn-teal' : 'qb-btn-secondary'} text-xs">
                    ${state.user.leaderboardOptOut ? 'Privacy ON (Hidden) · Show Me' : 'Visible on Board · Opt Out'}
                </button>
            </div>

            <div class="qb-card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-800 bg-slate-900/70 text-xs uppercase tracking-wider text-slate-400">
                            <tr>
                                <th class="px-5 py-3">Rank</th>
                                <th class="px-5 py-3">Adventurer</th>
                                <th class="px-5 py-3">Level</th>
                                <th class="px-5 py-3">Streak</th>
                                <th class="px-5 py-3 text-right">${leaderboardPeriod === 'weekly' ? 'Weekly XP' : 'All-Time XP'}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/80">
                            ${visible.map((e, idx) => {
                                const rank = idx + 1;
                                const medal = rank === 1 ? '🥇' : rank === 2 ? '🥈' : rank === 3 ? '🥉' : `#${rank}`;
                                const lp = levelProgress(e.allTimeXp);
                                const score = leaderboardPeriod === 'weekly' ? e.weeklyXp : e.allTimeXp;
                                return `
                                <tr class="${e.isYou ? 'bg-blue-500/10' : 'hover:bg-slate-900/40'}">
                                    <td class="px-5 py-3.5 font-bold text-white">${medal}</td>
                                    <td class="px-5 py-3.5">
                                        <div class="font-semibold text-white">${esc(e.name)} ${e.isYou ? '<span class="ml-1.5 rounded bg-blue-500/20 px-1.5 py-0.5 text-[10px] font-bold text-blue-300">YOU</span>' : ''}</div>
                                        <div class="text-xs text-slate-500">@${esc(e.username)} · ${esc(e.timezone)}</div>
                                    </td>
                                    <td class="px-5 py-3.5"><span class="rounded-full border border-amber-400/30 bg-amber-500/10 px-2.5 py-0.5 text-xs font-semibold text-amber-300">Lv. ${lp.level} ${lp.title}</span></td>
                                    <td class="px-5 py-3.5 text-xs text-teal-300 font-semibold">🔥 ${e.streak}d</td>
                                    <td class="px-5 py-3.5 text-right font-extrabold text-white">${score.toLocaleString()} XP</td>
                                </tr>`;
                            }).join('')}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>`;
    }

    function renderLedger() {
        const sorted = [...state.xpLedger].sort((a, b) => new Date(b.createdAt) - new Date(a.createdAt));
        const sourceBadge = {
            task_approval: 'border-blue-500/40 bg-blue-500/15 text-blue-300',
            quest: 'border-teal-500/40 bg-teal-500/15 text-teal-300',
            achievement: 'border-amber-500/40 bg-amber-500/15 text-amber-300',
        };
        return `
        <div class="space-y-6 animate-fade-in">
            <div class="qb-card p-6 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-extrabold text-white">Immutable XP Ledger</h1>
                    <p class="mt-1 text-xs text-slate-400">Every admin-approved task, quest, and achievement is recorded once with a unique <code class="text-teal-300">idempotency_key</code>.</p>
                </div>
                <div class="rounded-xl border border-teal-500/30 bg-teal-500/10 px-4 py-2 text-right">
                    <div class="text-[10px] uppercase tracking-wider text-teal-300">Ledger Total</div>
                    <div class="text-xl font-extrabold text-white">${state.user.totalXp.toLocaleString()} XP</div>
                </div>
            </div>

            <div class="qb-card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-slate-800 bg-slate-900/70 uppercase tracking-wider text-slate-400">
                            <tr>
                                <th class="px-4 py-3">Timestamp</th>
                                <th class="px-4 py-3">Source</th>
                                <th class="px-4 py-3">Description</th>
                                <th class="px-4 py-3">Idempotency Key</th>
                                <th class="px-4 py-3 text-right">Delta</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/80">
                            ${sorted.map((tx) => `
                                <tr class="hover:bg-slate-900/40">
                                    <td class="px-4 py-3 whitespace-nowrap text-slate-400">${formatDateTime(tx.createdAt)}</td>
                                    <td class="px-4 py-3 whitespace-nowrap"><span class="rounded-full border px-2 py-0.5 text-[10px] font-semibold uppercase ${sourceBadge[tx.source] || 'border-slate-700 text-slate-300'}">${esc(tx.source.replace('_', ' '))}</span></td>
                                    <td class="px-4 py-3 text-slate-200">${esc(tx.description)}</td>
                                    <td class="px-4 py-3 font-mono text-[11px] text-slate-400">${esc(tx.idempotencyKey)}</td>
                                    <td class="px-4 py-3 text-right font-bold text-teal-300">+${tx.amount} XP</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>`;
    }

    function renderShowcase() {
        return `
        <div class="space-y-8 animate-fade-in">
            <div class="qb-card relative overflow-hidden">
                <div class="relative h-36 w-full overflow-hidden">
                    <img src="${resolveAsset('./assets/images/banner-admin.jpg')}" alt="Instructor Guide & Screenshots" class="h-full w-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-r from-[#0b1120] via-[#0b1120]/85 to-transparent"></div>
                    <div class="absolute inset-0 flex flex-wrap items-center justify-between gap-4 px-6">
                        <div>
                            <h1 class="text-2xl font-extrabold text-white">Instructor Guide, ERD &amp; Screenshots</h1>
                            <p class="mt-1 text-xs text-slate-300">Complete documentation for the Laravel 13 + MySQL/MariaDB build (30 PHPUnit tests, 310 assertions passing).</p>
                        </div>
                        <a href="https://github.com/AsherDeGuzman/QuestsBoard" target="_blank" rel="noopener noreferrer" class="qb-btn-primary text-xs">View Repository on GitHub ↗</a>
                    </div>
                </div>
            </div>

            <!-- Instructor Credentials & Local Setup -->
            <div class="grid gap-6 lg:grid-cols-2">
                <div class="qb-card p-5">
                    <h2 class="text-base font-bold text-white">Instructor &amp; Evaluator Demo Accounts</h2>
                    <p class="mt-1 text-xs text-slate-400">Seeded automatically via <code class="text-teal-300">php artisan migrate:fresh --seed</code>. Visiting <code class="text-amber-300">/admin</code> as a standard user returns <code class="text-rose-300">403 Forbidden</code>.</p>
                    <div class="mt-3 overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="border-b border-slate-800 text-slate-400">
                                <tr><th class="py-2 pr-3">Role</th><th class="py-2 pr-3">Email</th><th class="py-2">Password</th></tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/70 text-slate-300">
                                <tr><td class="py-2 pr-3 font-semibold text-amber-300">Admin (/admin)</td><td class="py-2 pr-3 font-mono">admin@questboard.test</td><td class="py-2 font-mono">AdminPass123!</td></tr>
                                <tr><td class="py-2 pr-3 font-semibold text-blue-300">Primary User</td><td class="py-2 pr-3 font-mono">alex@questboard.test</td><td class="py-2 font-mono">Password123!</td></tr>
                                <tr><td class="py-2 pr-3">User</td><td class="py-2 pr-3 font-mono">maya@questboard.test</td><td class="py-2 font-mono">Password123!</td></tr>
                                <tr><td class="py-2 pr-3">User</td><td class="py-2 pr-3 font-mono">daniel@questboard.test</td><td class="py-2 font-mono">Password123!</td></tr>
                                <tr><td class="py-2 pr-3 text-slate-400">Opt-Out User</td><td class="py-2 pr-3 font-mono">sofia@questboard.test</td><td class="py-2 font-mono">Password123!</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="qb-card p-5">
                    <h2 class="text-base font-bold text-white">Run the Full Laravel 13 Backend Locally</h2>
                    <pre class="mt-3 overflow-x-auto rounded-xl border border-slate-800 bg-[#070b14] p-4 text-xs leading-relaxed text-teal-200"><code>git clone https://github.com/AsherDeGuzman/QuestsBoard.git
cd QuestsBoard
composer install &amp;&amp; npm install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan storage:link
npm run build
php artisan test      # 30 tests, 310 assertions
php artisan serve</code></pre>
                </div>
            </div>

            <!-- Entity Relationship Diagram -->
            <div class="qb-card p-6">
                <h2 class="text-lg font-bold text-white">Entity-Relationship Diagram (ERD)</h2>
                <p class="text-xs text-slate-400">Click the diagram to inspect full resolution.</p>
                <button type="button" data-action="lightbox" data-src="${resolveAsset('./erd.png')}" data-caption="QuestBoard Normalized Entity-Relationship Diagram" class="mt-4 block w-full overflow-hidden rounded-xl border border-slate-800 bg-slate-950/80 p-2 transition hover:border-blue-500/50">
                    <img src="${resolveAsset('./erd.png')}" alt="QuestBoard ERD" class="mx-auto max-h-[460px] w-auto rounded-lg object-contain">
                </button>
            </div>

            <!-- 10 App Screenshots -->
            <div>
                <h2 class="text-lg font-bold text-white">Laravel Application Screenshots (10 Views)</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    ${SCREENSHOTS.map((shot) => `
                        <button type="button" data-action="lightbox" data-src="${shot.file}" data-caption="${esc(shot.title + ' — ' + shot.caption)}" class="qb-card qb-card-hover group overflow-hidden text-left">
                            <div class="aspect-video overflow-hidden bg-slate-950">
                                <img src="${shot.file}" alt="${esc(shot.title)}" loading="lazy" class="h-full w-full object-cover object-top transition duration-300 group-hover:scale-105">
                            </div>
                            <div class="p-3.5">
                                <div class="text-xs font-bold text-white group-hover:text-blue-300">${esc(shot.title)}</div>
                                <div class="mt-1 text-[11px] text-slate-400">${esc(shot.caption)}</div>
                            </div>
                        </button>
                    `).join('')}
                </div>
            </div>
        </div>`;
    }

    // ---------- Chart ----------
    function mountXpChart() {
        const canvas = document.getElementById('qb-xp-chart');
        if (!canvas || typeof window.Chart === 'undefined') return;
        if (xpChartInstance) { xpChartInstance.destroy(); xpChartInstance = null; }
        const series = compute7DayXpSeries();
        xpChartInstance = new window.Chart(canvas, {
            type: 'bar',
            data: {
                labels: series.labels,
                datasets: [{
                    label: 'XP Earned',
                    data: series.totals,
                    backgroundColor: 'rgba(20, 184, 166, 0.72)',
                    hoverBackgroundColor: 'rgba(56, 189, 248, 0.9)',
                    borderColor: 'rgba(45, 212, 191, 1)',
                    borderWidth: 1,
                    borderRadius: 6,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false }, ticks: { color: '#94a3b8', font: { size: 11 } } },
                    y: { beginAtZero: true, grid: { color: 'rgba(148, 163, 184, 0.12)' }, ticks: { color: '#94a3b8', font: { size: 11 } } },
                },
            },
        });
    }

    // ---------- Modals ----------
    function openProofModal(taskId) {
        const task = state.tasks.find((t) => t.id === taskId);
        if (!task) return;
        const modal = document.getElementById('qb-modal-root');
        modal.innerHTML = `
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4 backdrop-blur-sm" data-modal-backdrop>
            <div class="qb-card w-full max-w-lg p-6 shadow-2xl animate-fade-in">
                <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                    <div>
                        <h2 class="text-base font-bold text-white">Submit Completion Proof</h2>
                        <p class="text-xs text-slate-400">Attach an image or file so an Admin can verify completion &amp; award XP.</p>
                    </div>
                    <button type="button" data-close-modal class="rounded-lg p-1 text-slate-400 hover:bg-slate-800 hover:text-white">✕</button>
                </div>
                <form id="proof-modal-form" class="mt-4 space-y-4">
                    <div class="rounded-xl border border-slate-800 bg-slate-900/60 px-3.5 py-2.5 text-xs">
                        <span class="text-slate-400">Task:</span> <strong class="text-white">${esc(task.title)}</strong>
                    </div>
                    <div>
                        <label class="qb-label">Upload Proof Image or File (optional in demo — sample screenshot used if blank)</label>
                        <input type="file" name="file" accept="image/*,.pdf,.doc,.docx,.txt,.zip" class="qb-input text-xs file:mr-3 file:rounded-md file:border-0 file:bg-blue-600 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-white hover:file:bg-blue-500">
                    </div>
                    <div>
                        <label class="qb-label">Proof Summary / Notes *</label>
                        <textarea name="note" rows="3" required placeholder="Describe what you completed or paste link/evidence details..." class="qb-input">Completed all deliverables and attached proof screenshot for admin verification.</textarea>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-slate-800 pt-4">
                        <button type="button" data-close-modal class="qb-btn-secondary">Cancel</button>
                        <button type="submit" class="qb-btn-teal">📎 Submit for Admin Review</button>
                    </div>
                </form>
            </div>
        </div>`;

        bindModalClose(modal);
        modal.querySelector('#proof-modal-form').addEventListener('submit', (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const note = String(fd.get('note') || '').trim();
            const file = e.target.querySelector('input[name="file"]')?.files?.[0];

            const finalize = (proofItem) => {
                submitTaskForReview(taskId, proofItem);
                modal.innerHTML = '';
            };

            if (file && file.type && file.type.startsWith('image/') && file.size <= 1500000) {
                const reader = new FileReader();
                reader.onload = () => finalize({ name: file.name, type: file.type, dataUrl: String(reader.result), note });
                reader.readAsDataURL(file);
            } else if (file) {
                finalize({ name: file.name, type: file.type || 'application/octet-stream', dataUrl: null, note });
            } else {
                finalize({ name: 'demo_proof_screenshot.png', type: 'image/png', dataUrl: resolveAsset('./screenshots/06_task_detail.png'), note });
            }
        });
    }

    function openTaskModal(taskId = null) {
        editingTaskId = taskId;
        const task = taskId ? state.tasks.find((t) => t.id === taskId) : null;
        const modal = document.getElementById('qb-modal-root');
        modal.innerHTML = `
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4 backdrop-blur-sm" data-modal-backdrop>
            <div class="qb-card w-full max-w-lg p-6 shadow-2xl animate-fade-in">
                <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                    <h2 class="text-base font-bold text-white">${task ? 'Edit Task' : 'Create New Task'}</h2>
                    <button type="button" data-close-modal class="rounded-lg p-1 text-slate-400 hover:bg-slate-800 hover:text-white">✕</button>
                </div>
                <form id="task-modal-form" class="mt-4 space-y-4">
                    <div>
                        <label class="qb-label">Title *</label>
                        <input type="text" name="title" required value="${esc(task ? task.title : '')}" placeholder="e.g., Ship feature tests" class="qb-input">
                    </div>
                    <div>
                        <label class="qb-label">Description</label>
                        <textarea name="description" rows="2" placeholder="Optional details..." class="qb-input">${esc(task ? task.description : '')}</textarea>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="qb-label">Priority (Admin decides final XP)</label>
                            <select name="priority" class="qb-input">
                                ${['low', 'medium', 'high', 'urgent'].map((p) => `<option value="${p}" ${(task ? task.priority : 'medium') === p ? 'selected' : ''}>${PRIORITY_META[p].label}</option>`).join('')}
                            </select>
                        </div>
                        <div>
                            <label class="qb-label">Due Date</label>
                            <input type="date" name="dueDate" value="${esc(task && task.dueDate ? task.dueDate : daysFromNowDate(1))}" class="qb-input">
                        </div>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="qb-label">Category</label>
                            <select name="categoryId" class="qb-input">
                                <option value="">None</option>
                                ${state.categories.map((c) => `<option value="${esc(c.id)}" ${task && task.categoryId === c.id ? 'selected' : ''}>${esc(c.name)}</option>`).join('')}
                            </select>
                        </div>
                        <div>
                            <label class="qb-label">Project</label>
                            <select name="projectId" class="qb-input">
                                <option value="">None</option>
                                ${state.projects.map((p) => `<option value="${esc(p.id)}" ${task && task.projectId === p.id ? 'selected' : ''}>${esc(p.name)}</option>`).join('')}
                            </select>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-slate-800 pt-4">
                        <button type="button" data-close-modal class="qb-btn-secondary">Cancel</button>
                        <button type="submit" class="qb-btn-primary">${task ? 'Save Changes' : 'Create Task'}</button>
                    </div>
                </form>
            </div>
        </div>`;

        bindModalClose(modal);
        modal.querySelector('#task-modal-form').addEventListener('submit', (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const title = String(fd.get('title') || '').trim();
            if (!title) return;
            createOrUpdateTask({
                title,
                description: String(fd.get('description') || '').trim(),
                priority: String(fd.get('priority') || 'medium'),
                dueDate: String(fd.get('dueDate') || ''),
                categoryId: String(fd.get('categoryId') || '') || null,
                projectId: String(fd.get('projectId') || '') || null,
            }, editingTaskId);
            modal.innerHTML = '';
        });
    }

    function openProjectModal() {
        const modal = document.getElementById('qb-modal-root');
        modal.innerHTML = `
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4 backdrop-blur-sm" data-modal-backdrop>
            <div class="qb-card w-full max-w-md p-6 shadow-2xl animate-fade-in">
                <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                    <h2 class="text-base font-bold text-white">Create New Project</h2>
                    <button type="button" data-close-modal class="rounded-lg p-1 text-slate-400 hover:bg-slate-800 hover:text-white">✕</button>
                </div>
                <form id="project-modal-form" class="mt-4 space-y-4">
                    <div><label class="qb-label">Project Name *</label><input type="text" name="name" required placeholder="e.g., Portfolio Launch Sprint" class="qb-input"></div>
                    <div><label class="qb-label">Description</label><textarea name="description" rows="2" class="qb-input"></textarea></div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div><label class="qb-label">Start Date</label><input type="date" name="startsAt" value="${localDateKey()}" class="qb-input"></div>
                        <div><label class="qb-label">End Date</label><input type="date" name="endsAt" value="${daysFromNowDate(14)}" class="qb-input"></div>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-slate-800 pt-4">
                        <button type="button" data-close-modal class="qb-btn-secondary">Cancel</button>
                        <button type="submit" class="qb-btn-primary">Create Project</button>
                    </div>
                </form>
            </div>
        </div>`;

        bindModalClose(modal);
        modal.querySelector('#project-modal-form').addEventListener('submit', (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            const name = String(fd.get('name') || '').trim();
            if (!name) return;
            createProject({ name, description: String(fd.get('description') || '').trim(), startsAt: String(fd.get('startsAt') || ''), endsAt: String(fd.get('endsAt') || '') });
            modal.innerHTML = '';
        });
    }

    function openLightbox(src, caption) {
        const modal = document.getElementById('qb-modal-root');
        modal.innerHTML = `
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/85 p-4 backdrop-blur-sm" data-modal-backdrop>
            <div class="relative max-h-[92vh] max-w-5xl overflow-hidden rounded-2xl border border-slate-700 bg-[#0b1120] p-3 shadow-2xl animate-fade-in">
                <div class="mb-2 flex items-center justify-between gap-4 px-2">
                    <div class="text-xs font-semibold text-slate-200">${esc(caption)}</div>
                    <button type="button" data-close-modal class="rounded-lg bg-slate-800 px-2.5 py-1 text-xs text-slate-200 hover:bg-slate-700">Close ✕</button>
                </div>
                <img src="${esc(src)}" alt="${esc(caption)}" class="max-h-[80vh] w-auto rounded-xl object-contain mx-auto">
            </div>
        </div>`;
        bindModalClose(modal);
    }

    function bindModalClose(modal) {
        modal.querySelectorAll('[data-close-modal]').forEach((btn) => btn.addEventListener('click', () => { modal.innerHTML = ''; }));
        modal.querySelector('[data-modal-backdrop]')?.addEventListener('click', (e) => { if (e.target === e.currentTarget) modal.innerHTML = ''; });
    }

    // ---------- Shell & Routing ----------
    function updateHeaderHud() {
        const lp = levelProgress(state.user.totalXp);
        const openCount = state.tasks.filter((t) => t.status !== 'completed').length;
        const pendingReviewCount = state.tasks.filter((t) => t.status === 'pending_review').length;

        const hudLevel = document.getElementById('hud-level');
        const hudXp = document.getElementById('hud-xp');
        const hudStreak = document.getElementById('hud-streak');
        const reviewBadge = document.getElementById('nav-review-badge');
        const roleBtn = document.getElementById('qb-role-toggle');
        const roleLabel = document.getElementById('qb-role-label');

        if (hudLevel) hudLevel.textContent = `Lv. ${lp.level}`;
        if (hudXp) hudXp.textContent = `${lp.totalXp.toLocaleString()} XP`;
        if (hudStreak) hudStreak.textContent = `🔥 ${state.user.currentStreak}d`;
        if (reviewBadge) {
            reviewBadge.textContent = String(pendingReviewCount);
            reviewBadge.classList.toggle('hidden', pendingReviewCount === 0);
        }
        if (roleLabel && roleBtn) {
            if (state.activeRole === 'admin') {
                roleLabel.textContent = '🛡️ Admin: Elena';
                roleBtn.className = 'hidden items-center gap-1.5 rounded-full border border-amber-400/45 bg-amber-500/15 px-2.5 py-1 text-[11px] font-semibold text-amber-200 hover:bg-amber-500/25 md:inline-flex';
            } else {
                roleLabel.textContent = '👤 User: Alex';
                roleBtn.className = 'hidden items-center gap-1.5 rounded-full border border-blue-500/35 bg-blue-500/10 px-2.5 py-1 text-[11px] font-semibold text-blue-200 hover:bg-blue-500/20 md:inline-flex';
            }
        }

        if (window.pipUpdateStats) {
            window.pipUpdateStats({ level: lp.level, streak: state.user.currentStreak, openCount, xpRemaining: lp.xpRemaining });
        }
    }

    function parseRoute() {
        const raw = (window.location.hash || '#landing').replace(/^#/, '').toLowerCase();
        const valid = ['landing', 'onboarding', 'dashboard', 'tasks', 'admin-reviews', 'projects', 'quests', 'achievements', 'leaderboard', 'ledger', 'showcase'];
        return valid.includes(raw) ? raw : 'landing';
    }

    function renderAll() {
        currentRoute = parseRoute();
        updateHeaderHud();

        document.querySelectorAll('[data-nav-route]').forEach((el) => {
            el.classList.toggle('active', el.getAttribute('data-nav-route') === currentRoute);
        });

        const viewRoot = document.getElementById('qb-view-root');
        if (!viewRoot) return;

        switch (currentRoute) {
            case 'onboarding': viewRoot.innerHTML = renderOnboarding(); break;
            case 'dashboard': viewRoot.innerHTML = renderDashboard(); mountXpChart(); break;
            case 'tasks': viewRoot.innerHTML = renderTasks(); break;
            case 'admin-reviews': viewRoot.innerHTML = renderAdminReviews(); break;
            case 'projects': viewRoot.innerHTML = renderProjects(); break;
            case 'quests': viewRoot.innerHTML = renderQuests(); break;
            case 'achievements': viewRoot.innerHTML = renderAchievements(); break;
            case 'leaderboard': viewRoot.innerHTML = renderLeaderboard(); break;
            case 'ledger': viewRoot.innerHTML = renderLedger(); break;
            case 'showcase': viewRoot.innerHTML = renderShowcase(); break;
            default: viewRoot.innerHTML = renderLanding(); break;
        }

        bindViewListeners();
    }

    function bindViewListeners() {
        const viewRoot = document.getElementById('qb-view-root');
        if (!viewRoot) return;

        // Onboarding listeners
        viewRoot.querySelectorAll('[data-ob-persona]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const pKey = btn.getAttribute('data-ob-persona');
                const p = ONBOARDING_CATALOG[pKey];
                if (!p) return;
                obDraft.persona = pKey;
                obDraft.fieldKey = p.fields[0].key;
                obDraft.customTitle = p.fields[0].defaultTitle;
                obDraft.stage = p.stages[0];
                obDraft.goals = [p.goals[0].key, p.goals[1]?.key].filter(Boolean);
                renderAll();
            });
        });
        viewRoot.querySelectorAll('[data-ob-field]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const fKey = btn.getAttribute('data-ob-field');
                const p = ONBOARDING_CATALOG[obDraft.persona];
                const f = p.fields.find((item) => item.key === fKey);
                if (f) {
                    obDraft.fieldKey = f.key;
                    obDraft.customTitle = f.defaultTitle;
                    renderAll();
                }
            });
        });
        viewRoot.querySelectorAll('[data-ob-goal]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const gKey = btn.getAttribute('data-ob-goal');
                if (obDraft.goals.includes(gKey)) {
                    obDraft.goals = obDraft.goals.filter((k) => k !== gKey);
                } else {
                    obDraft.goals.push(gKey);
                }
                renderAll();
            });
        });
        const obTitleInput = document.getElementById('ob-custom-title');
        if (obTitleInput) obTitleInput.addEventListener('input', () => { obDraft.customTitle = obTitleInput.value; });
        const obStageSelect = document.getElementById('ob-stage');
        if (obStageSelect) obStageSelect.addEventListener('change', () => { obDraft.stage = obStageSelect.value; });

        // Quick-add form
        const quickForm = document.getElementById('quick-add-form');
        if (quickForm) {
            quickForm.addEventListener('submit', (e) => {
                e.preventDefault();
                const fd = new FormData(quickForm);
                const title = String(fd.get('title') || '').trim();
                if (!title) return;
                createOrUpdateTask({ title, priority: String(fd.get('priority') || 'medium'), dueDate: localDateKey() });
            });
        }

        // Admin review forms
        viewRoot.querySelectorAll('[data-admin-review-form]').forEach((form) => {
            const taskId = Number(form.getAttribute('data-admin-review-form'));
            form.querySelectorAll('[data-xp-preset]').forEach((pBtn) => {
                pBtn.addEventListener('click', () => {
                    const xpInput = form.querySelector('input[name="xp"]');
                    if (xpInput) xpInput.value = pBtn.getAttribute('data-xp-preset');
                });
            });
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                const fd = new FormData(form);
                approveTaskReview(taskId, fd.get('xp'), String(fd.get('note') || '').trim());
            });
            form.querySelector('[data-action="reject-review"]')?.addEventListener('click', () => {
                const note = String(form.querySelector('input[name="note"]')?.value || '').trim();
                rejectTaskReview(taskId, note || 'Please attach clearer completion evidence and resubmit.');
            });
        });

        // Task filters
        const searchEl = document.getElementById('filter-search');
        if (searchEl) {
            searchEl.addEventListener('input', () => {
                taskFilters.search = searchEl.value;
                renderAll();
                const next = document.getElementById('filter-search');
                if (next) { next.focus(); next.setSelectionRange(next.value.length, next.value.length); }
            });
        }
        ['filter-status', 'filter-priority', 'filter-category', 'filter-project'].forEach((id) => {
            const el = document.getElementById(id);
            if (!el) return;
            el.addEventListener('change', () => {
                if (id === 'filter-status') taskFilters.status = el.value;
                if (id === 'filter-priority') taskFilters.priority = el.value;
                if (id === 'filter-category') taskFilters.categoryId = el.value;
                if (id === 'filter-project') taskFilters.projectId = el.value;
                renderAll();
            });
        });

        // Generic data-action buttons
        viewRoot.querySelectorAll('[data-action]').forEach((btn) => {
            const action = btn.getAttribute('data-action');
            if (action === 'reject-review') return; // handled in form block
            btn.addEventListener('click', () => {
                const idAttr = btn.getAttribute('data-id');
                switch (action) {
                    case 'generate-onboarding': runOnboardingGenerator(); break;
                    case 'start-task': setTaskStatus(Number(idAttr), 'in_progress'); break;
                    case 'open-proof-modal': openProofModal(Number(idAttr)); break;
                    case 'edit-task': openTaskModal(Number(idAttr)); break;
                    case 'delete-task': deleteTask(Number(idAttr)); break;
                    case 'open-task-modal': openTaskModal(null); break;
                    case 'set-task-view': taskViewMode = btn.getAttribute('data-view') || 'list'; renderAll(); break;
                    case 'set-review-filter': reviewFilter = btn.getAttribute('data-filter') || 'pending_review'; renderAll(); break;
                    case 'open-project-modal': openProjectModal(); break;
                    case 'toggle-project': toggleProjectStatus(idAttr); break;
                    case 'delete-project': deleteProject(idAttr); break;
                    case 'set-lb-period': leaderboardPeriod = btn.getAttribute('data-period') || 'weekly'; renderAll(); break;
                    case 'toggle-opt-out':
                        state.user.leaderboardOptOut = !state.user.leaderboardOptOut;
                        saveState(state);
                        renderAll();
                        break;
                    case 'lightbox': openLightbox(btn.getAttribute('data-src'), btn.getAttribute('data-caption') || ''); break;
                }
            });
        });
    }

    // ---------- Boot ----------
    document.addEventListener('DOMContentLoaded', () => {
        const mobileBtn = document.getElementById('qb-mobile-menu-btn');
        const mobileNav = document.getElementById('qb-mobile-nav');
        if (mobileBtn && mobileNav) {
            mobileBtn.addEventListener('click', () => mobileNav.classList.toggle('hidden'));
            mobileNav.querySelectorAll('a').forEach((a) => a.addEventListener('click', () => mobileNav.classList.add('hidden')));
        }

        document.getElementById('qb-reset-demo')?.addEventListener('click', resetDemoData);

        document.getElementById('qb-role-toggle')?.addEventListener('click', () => {
            state.activeRole = state.activeRole === 'user' ? 'admin' : 'user';
            saveState(state);
            if (state.activeRole === 'admin') {
                window.location.hash = '#admin-reviews';
                showToast('Switched to Admin Mode (Elena Vance)', 'Review submitted task proofs and assign XP rewards.', 'warn');
            } else {
                window.location.hash = '#dashboard';
                showToast('Switched to User Mode (Alex Rivera)', 'Submit task proofs, run onboarding, and track progression.', 'info');
            }
            renderAll();
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                const modal = document.getElementById('qb-modal-root');
                if (modal) modal.innerHTML = '';
            }
        });

        if (window.initQuestCompanion) window.initQuestCompanion();

        window.addEventListener('hashchange', () => {
            renderAll();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });

        renderAll();
    });
})();
