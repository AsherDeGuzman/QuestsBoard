<?php

namespace Database\Seeders;

use App\Enums\AchievementCriteriaType;
use App\Enums\ProjectStatus;
use App\Enums\QuestObjectiveType;
use App\Enums\QuestPeriodType;
use App\Enums\QuestStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\AchievementDefinition;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Project;
use App\Models\QuestDefinition;
use App\Models\Task;
use App\Models\TaskProof;
use App\Models\User;
use App\Services\AchievementService;
use App\Services\AuditLogService;
use App\Services\PlatformSettingService;
use App\Services\TaskCompletionService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $settingService = app(PlatformSettingService::class);
        $completionService = app(TaskCompletionService::class);
        $achievementService = app(AchievementService::class);
        $auditLogService = app(AuditLogService::class);

        // 1. Default Platform Settings
        $settingService->updateMany([
            'xp_reward_low' => 10,
            'xp_reward_medium' => 20,
            'xp_reward_high' => 35,
            'xp_reward_urgent' => 50,
            'max_task_xp' => 200,
        ]);

        // 2. Global Categories (user_id = null)
        $globalCategories = collect([
            ['name' => 'Academic & Study', 'color' => 'blue', 'icon' => 'book'],
            ['name' => 'Engineering & Code', 'color' => 'teal', 'icon' => 'code'],
            ['name' => 'Work & Career', 'color' => 'indigo', 'icon' => 'briefcase'],
            ['name' => 'Health & Habits', 'color' => 'emerald', 'icon' => 'heart'],
            ['name' => 'Personal & Errands', 'color' => 'amber', 'icon' => 'home'],
        ])->mapWithKeys(function (array $cat) {
            $model = Category::query()->firstOrCreate(
                ['user_id' => null, 'name' => $cat['name']],
                ['color' => $cat['color'], 'icon' => $cat['icon']],
            );

            return [$cat['name'] => $model];
        });

        // 3. Achievement Definitions
        $achievements = [
            [
                'name' => 'First Step',
                'description' => 'Complete your very first task on QuestBoard.',
                'icon' => 'star',
                'criteria_type' => AchievementCriteriaType::TasksCompleted,
                'threshold' => 1,
                'xp_bonus' => 25,
            ],
            [
                'name' => 'Momentum Builder',
                'description' => 'Complete 5 tasks to build strong productivity momentum.',
                'icon' => 'bolt',
                'criteria_type' => AchievementCriteriaType::TasksCompleted,
                'threshold' => 5,
                'xp_bonus' => 50,
            ],
            [
                'name' => 'Getting Serious',
                'description' => 'Complete 25 tasks across your board.',
                'icon' => 'shield',
                'criteria_type' => AchievementCriteriaType::TasksCompleted,
                'threshold' => 25,
                'xp_bonus' => 150,
            ],
            [
                'name' => 'Priority Crusher',
                'description' => 'Complete 5 high or urgent priority tasks.',
                'icon' => 'flag',
                'criteria_type' => AchievementCriteriaType::HighPriorityCompleted,
                'threshold' => 5,
                'xp_bonus' => 75,
            ],
            [
                'name' => 'Three-Day Spark',
                'description' => 'Maintain a 3-day consecutive completion streak.',
                'icon' => 'flame',
                'criteria_type' => AchievementCriteriaType::StreakDays,
                'threshold' => 3,
                'xp_bonus' => 50,
            ],
            [
                'name' => 'Consistency',
                'description' => 'Maintain a 7-day consecutive completion streak.',
                'icon' => 'flame',
                'criteria_type' => AchievementCriteriaType::StreakDays,
                'threshold' => 7,
                'xp_bonus' => 120,
            ],
            [
                'name' => 'Project Finisher',
                'description' => 'Bring a project all the way to Completed status.',
                'icon' => 'trophy',
                'criteria_type' => AchievementCriteriaType::ProjectsCompleted,
                'threshold' => 1,
                'xp_bonus' => 100,
            ],
            [
                'name' => 'Quest Seeker',
                'description' => 'Complete 2 daily or weekly platform quests.',
                'icon' => 'sparkles',
                'criteria_type' => AchievementCriteriaType::QuestsCompleted,
                'threshold' => 2,
                'xp_bonus' => 80,
            ],
            [
                'name' => 'Rising Vanguard',
                'description' => 'Accumulate 400 total XP and reach Level 3.',
                'icon' => 'crown',
                'criteria_type' => AchievementCriteriaType::TotalXp,
                'threshold' => 400,
                'xp_bonus' => 60,
            ],
        ];

        foreach ($achievements as $ach) {
            AchievementDefinition::query()->updateOrCreate(
                ['name' => $ach['name']],
                array_merge($ach, ['is_active' => true]),
            );
        }

        // 4. Demo Accounts (Admin + Realistic Users)
        $admin = User::query()->where('email', 'admin@questboard.test')->first();
        if (! $admin) {
            $admin = new User([
                'name' => 'Elena Vance',
                'username' => 'admin_elena',
                'email' => 'admin@questboard.test',
                'password' => Hash::make('AdminPass123!'),
                'timezone' => 'UTC',
                'leaderboard_opt_out' => true,
            ]);
            $admin->role = UserRole::Admin;
            $admin->is_active = true;
            $admin->total_xp = 0;
            $admin->email_verified_at = now();
            $admin->save();
        }

        $demoUsers = [
            [
                'name' => 'Alex Rivera',
                'username' => 'alex_rivera',
                'email' => 'alex@questboard.test',
                'password' => 'Password123!',
                'timezone' => 'Asia/Manila',
                'opt_out' => false,
            ],
            [
                'name' => 'Maya Lin',
                'username' => 'maya_lin',
                'email' => 'maya@questboard.test',
                'password' => 'Password123!',
                'timezone' => 'America/New_York',
                'opt_out' => false,
            ],
            [
                'name' => 'Daniel Okafor',
                'username' => 'dan_okafor',
                'email' => 'daniel@questboard.test',
                'password' => 'Password123!',
                'timezone' => 'Europe/London',
                'opt_out' => false,
            ],
            [
                'name' => 'Sofia Patel',
                'username' => 'sofia_patel',
                'email' => 'sofia@questboard.test',
                'password' => 'Password123!',
                'timezone' => 'UTC',
                'opt_out' => true, // Opted-out user to demonstrate leaderboard privacy!
            ],
        ];

        $seededUsers = [];
        foreach ($demoUsers as $u) {
            $user = User::query()->where('email', $u['email'])->first();
            if (! $user) {
                $user = new User([
                    'name' => $u['name'],
                    'username' => $u['username'],
                    'email' => $u['email'],
                    'password' => Hash::make($u['password']),
                    'timezone' => $u['timezone'],
                    'leaderboard_opt_out' => $u['opt_out'],
                ]);
                $user->role = UserRole::User;
                $user->is_active = true;
                $user->total_xp = 0;
                $user->email_verified_at = now();
                $user->save();
            }
            $seededUsers[$u['username']] = $user;
        }

        // 5. Quest Definitions (Active Daily, Active Weekly, Draft, and Expired for reporting)
        $quests = [
            [
                'title' => 'Daily Momentum: Clear 3 Tasks',
                'description' => 'Complete any 3 tasks within today to earn a solid daily XP boost.',
                'period_type' => QuestPeriodType::Daily,
                'objective_type' => QuestObjectiveType::CompleteTasks,
                'target_count' => 3,
                'xp_reward' => 60,
                'starts_at' => now()->utc()->subDays(7),
                'ends_at' => now()->utc()->addDays(60),
                'status' => QuestStatus::Active,
            ],
            [
                'title' => 'Beat the Clock',
                'description' => 'Finish 2 tasks before their due date today.',
                'period_type' => QuestPeriodType::Daily,
                'objective_type' => QuestObjectiveType::CompleteBeforeDue,
                'target_count' => 2,
                'xp_reward' => 50,
                'starts_at' => now()->utc()->subDays(7),
                'ends_at' => now()->utc()->addDays(60),
                'status' => QuestStatus::Active,
            ],
            [
                'title' => 'Weekly Vanguard: 5 High-Priority Tasks',
                'description' => 'Tackle 5 High or Urgent priority tasks this week to sharpen focus.',
                'period_type' => QuestPeriodType::Weekly,
                'objective_type' => QuestObjectiveType::CompleteHighPriority,
                'target_count' => 5,
                'xp_reward' => 150,
                'starts_at' => now()->utc()->subDays(14),
                'ends_at' => now()->utc()->addDays(60),
                'status' => QuestStatus::Active,
            ],
            [
                'title' => 'Weekend Sprint Preview',
                'description' => 'Draft challenge prepared by admin for next sprint cycle.',
                'period_type' => QuestPeriodType::Weekly,
                'objective_type' => QuestObjectiveType::CompleteUrgent,
                'target_count' => 3,
                'xp_reward' => 120,
                'starts_at' => now()->utc()->addDays(7),
                'ends_at' => now()->utc()->addDays(21),
                'status' => QuestStatus::Draft,
            ],
            [
                'title' => 'Midterm Launch Challenge',
                'description' => 'Past seasonal challenge retained for historical analytics.',
                'period_type' => QuestPeriodType::Weekly,
                'objective_type' => QuestObjectiveType::CompleteTasks,
                'target_count' => 8,
                'xp_reward' => 200,
                'starts_at' => now()->utc()->subDays(30),
                'ends_at' => now()->utc()->subDays(10),
                'status' => QuestStatus::Expired,
            ],
        ];

        foreach ($quests as $qData) {
            $quest = QuestDefinition::query()->firstOrNew(['title' => $qData['title']]);
            $quest->fill($qData);
            $quest->created_by = $admin->id;
            $quest->save();
        }

        // 6. Seed realistic Projects, Personal Categories, and Tasks for primary demo user (Alex)
        $alex = $seededUsers['alex_rivera'];
        if ($alex->tasks()->count() === 0) {
            $alexCat = new Category(['name' => 'Capstone Thesis', 'color' => 'violet', 'icon' => 'sparkles']);
            $alexCat->user_id = $alex->id;
            $alexCat->save();

            $project1 = new Project([
                'name' => 'CS401 Laravel Capstone',
                'description' => 'Design, implement, and test the QuestBoard gamified productivity application.',
                'status' => ProjectStatus::Active,
                'starts_at' => now()->subDays(10)->toDateString(),
                'ends_at' => now()->addDays(18)->toDateString(),
            ]);
            $project1->user_id = $alex->id;
            $project1->save();

            $project2 = new Project([
                'name' => 'Exam Prep Sprint',
                'description' => 'Completed study sprint for database systems midterm.',
                'status' => ProjectStatus::Completed,
                'starts_at' => now()->subDays(20)->toDateString(),
                'ends_at' => now()->subDays(4)->toDateString(),
            ]);
            $project2->user_id = $alex->id;
            $project2->save();

            // Historical completed tasks over 4 consecutive days (builds real streak, XP ledger, quests & achievements!)
            $completedSpecs = [
                ['title' => 'Draft ER diagram and normalized schema', 'priority' => TaskPriority::High, 'project' => $project2, 'cat' => $globalCategories['Academic & Study'], 'daysAgo' => 3],
                ['title' => 'Review indexing & query optimization notes', 'priority' => TaskPriority::Medium, 'project' => $project2, 'cat' => $globalCategories['Academic & Study'], 'daysAgo' => 2],
                ['title' => 'Implement authentication and role middleware', 'priority' => TaskPriority::Urgent, 'project' => $project1, 'cat' => $globalCategories['Engineering & Code'], 'daysAgo' => 1],
                ['title' => 'Write XP ledger transaction unit tests', 'priority' => TaskPriority::High, 'project' => $project1, 'cat' => $globalCategories['Engineering & Code'], 'daysAgo' => 1],
                ['title' => 'Set up daily workout routine', 'priority' => TaskPriority::Low, 'project' => null, 'cat' => $globalCategories['Health & Habits'], 'daysAgo' => 0],
                ['title' => 'Polish dashboard responsive layout', 'priority' => TaskPriority::High, 'project' => $project1, 'cat' => $alexCat, 'daysAgo' => 0],
            ];

            foreach ($completedSpecs as $spec) {
                $completedAt = now()->setTimezone($alex->timezone)->subDays($spec['daysAgo'])->setTime(14, 0)->utc();
                $task = new Task([
                    'title' => $spec['title'],
                    'description' => 'Seeded task demonstrating admin-verified completion, proof review, XP ledger, streak, and quest progression.',
                    'priority' => $spec['priority'],
                    'status' => TaskStatus::Pending,
                    'category_id' => $spec['cat']->id,
                    'project_id' => $spec['project']?->id,
                    'due_at' => $completedAt->copy()->addHours(6),
                    'estimated_minutes' => 45,
                ]);
                $task->user_id = $alex->id;
                $task->xp_reward = null;
                $task->submission_note = 'Completed all milestones and attached proof for review.';
                $task->submitted_at = $completedAt->copy()->subMinutes(20);
                $task->save();

                $completionService->approve(
                    admin: $admin,
                    task: $task,
                    xpReward: $settingService->taskXpForPriority($spec['priority']),
                    reviewNotes: 'Proof verified and approved.',
                    approvedAt: $completedAt,
                    ipAddress: '127.0.0.1',
                    requirePendingReview: false,
                    sendNotifications: false,
                );
            }

            // Evaluate project achievement for Alex
            $achievementService->evaluate($alex);

            // Seed a task currently awaiting admin review (with an actual proof file!) so Admin Task Reviews has live data
            $pendingReviewTask = new Task([
                'title' => 'Submit normalized database schema proof',
                'description' => 'Export schema diagram and verification notes for admin XP review.',
                'priority' => TaskPriority::High,
                'status' => TaskStatus::PendingReview,
                'category_id' => $globalCategories['Engineering & Code']->id,
                'project_id' => $project1->id,
                'due_at' => now()->addDays(1)->setTime(18, 0),
                'estimated_minutes' => 50,
            ]);
            $pendingReviewTask->user_id = $alex->id;
            $pendingReviewTask->xp_reward = null;
            $pendingReviewTask->submission_note = 'Attached completion summary and verification checklist for admin review.';
            $pendingReviewTask->submitted_at = now()->subHours(2)->utc();
            $pendingReviewTask->save();

            $sampleProofPath = "task-proofs/{$pendingReviewTask->id}/verification-summary.txt";
            $sampleContent = "QuestBoard Task Completion Proof\nTask: {$pendingReviewTask->title}\nSubmitted by: {$alex->name}\nAll migrations, indexes, and test assertions verified.\n";
            Storage::disk('local')->put($sampleProofPath, $sampleContent);

            TaskProof::query()->create([
                'task_id' => $pendingReviewTask->id,
                'user_id' => $alex->id,
                'file_path' => $sampleProofPath,
                'original_name' => 'verification-summary.txt',
                'mime_type' => 'text/plain',
                'file_size' => strlen($sampleContent),
            ]);

            // Active pending / in_progress tasks for Alex to interact with immediately
            $activeSpecs = [
                ['title' => 'Finalize slide deck for project defense', 'priority' => TaskPriority::Urgent, 'status' => TaskStatus::InProgress, 'project' => $project1, 'cat' => $alexCat, 'dueDays' => 1],
                ['title' => 'Record 3-minute walkthrough demo video', 'priority' => TaskPriority::High, 'status' => TaskStatus::Pending, 'project' => $project1, 'cat' => $globalCategories['Engineering & Code'], 'dueDays' => 2],
                ['title' => 'Read Chapter 9: Distributed Transactions', 'priority' => TaskPriority::Medium, 'status' => TaskStatus::Pending, 'project' => null, 'cat' => $globalCategories['Academic & Study'], 'dueDays' => 3],
                ['title' => 'Organize weekly grocery & meal prep list', 'priority' => TaskPriority::Low, 'status' => TaskStatus::Pending, 'project' => null, 'cat' => $globalCategories['Personal & Errands'], 'dueDays' => 0],
                ['title' => 'Run security & N+1 audit checklist', 'priority' => TaskPriority::High, 'status' => TaskStatus::InProgress, 'project' => $project1, 'cat' => $globalCategories['Engineering & Code'], 'dueDays' => 0],
            ];

            foreach ($activeSpecs as $spec) {
                $task = new Task([
                    'title' => $spec['title'],
                    'description' => 'Active task ready for work and proof submission.',
                    'priority' => $spec['priority'],
                    'status' => $spec['status'],
                    'category_id' => $spec['cat']->id,
                    'project_id' => $spec['project']?->id,
                    'due_at' => now()->addDays($spec['dueDays'])->setTime(18, 0),
                    'estimated_minutes' => 40,
                ]);
                $task->user_id = $alex->id;
                $task->xp_reward = null;
                $task->save();
            }
        }

        // 7. Seed activity for other demo users so Leaderboard & Admin analytics look rich and authentic
        $otherPlans = [
            'maya_lin' => [
                ['title' => 'Publish UX research synthesis', 'priority' => TaskPriority::Urgent, 'daysAgo' => 2],
                ['title' => 'Refactor component token palette', 'priority' => TaskPriority::High, 'daysAgo' => 1],
                ['title' => 'Conduct accessibility keyboard sweep', 'priority' => TaskPriority::High, 'daysAgo' => 1],
                ['title' => 'Complete weekly sprint retrospective', 'priority' => TaskPriority::Medium, 'daysAgo' => 0],
                ['title' => 'Update portfolio case study draft', 'priority' => TaskPriority::High, 'daysAgo' => 0],
                ['title' => 'Ship design system documentation', 'priority' => TaskPriority::Urgent, 'daysAgo' => 0],
            ],
            'dan_okafor' => [
                ['title' => 'Optimize SQL composite indexes', 'priority' => TaskPriority::High, 'daysAgo' => 1],
                ['title' => 'Configure automated CI test pipeline', 'priority' => TaskPriority::Medium, 'daysAgo' => 0],
                ['title' => 'Review pull requests for API v2', 'priority' => TaskPriority::Low, 'daysAgo' => 0],
            ],
            'sofia_patel' => [
                ['title' => 'Complete data structures problem set', 'priority' => TaskPriority::Urgent, 'daysAgo' => 1],
                ['title' => 'Summarize operating systems lecture', 'priority' => TaskPriority::High, 'daysAgo' => 0],
            ],
        ];

        foreach ($otherPlans as $username => $items) {
            $u = $seededUsers[$username];
            if ($u->tasks()->count() > 0) {
                continue;
            }
            foreach ($items as $item) {
                $completedAt = now()->setTimezone($u->timezone)->subDays($item['daysAgo'])->setTime(11, 0)->utc();
                $t = new Task([
                    'title' => $item['title'],
                    'priority' => $item['priority'],
                    'status' => TaskStatus::Pending,
                    'category_id' => $globalCategories['Engineering & Code']->id,
                    'due_at' => $completedAt->copy()->addHours(4),
                    'estimated_minutes' => 30,
                ]);
                $t->user_id = $u->id;
                $t->xp_reward = null;
                $t->submission_note = 'Work completed and verified.';
                $t->submitted_at = $completedAt->copy()->subMinutes(15);
                $t->save();

                $completionService->approve(
                    admin: $admin,
                    task: $t,
                    xpReward: $settingService->taskXpForPriority($item['priority']),
                    reviewNotes: 'Approved by admin.',
                    approvedAt: $completedAt,
                    ipAddress: '127.0.0.1',
                    requirePendingReview: false,
                    sendNotifications: false,
                );
            }
        }

        // 8. Seed initial Audit Logs for Admin Dashboard
        if (AuditLog::query()->count() === 0) {
            $auditLogService->log(
                actor: $admin,
                action: 'settings.initialized',
                subjectType: 'PlatformSettings',
                metadata: ['low' => 10, 'medium' => 20, 'high' => 35, 'urgent' => 50],
                ipAddress: '127.0.0.1',
            );
            $auditLogService->log(
                actor: $admin,
                action: 'quest.published',
                subjectType: QuestDefinition::class,
                subjectId: QuestDefinition::query()->first()?->id,
                metadata: ['title' => 'Daily Momentum: Clear 3 Tasks'],
                ipAddress: '127.0.0.1',
            );
        }
    }
}
