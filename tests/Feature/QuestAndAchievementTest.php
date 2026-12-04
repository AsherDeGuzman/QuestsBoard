<?php

namespace Tests\Feature;

use App\Enums\AchievementCriteriaType;
use App\Enums\ProjectStatus;
use App\Enums\QuestObjectiveType;
use App\Enums\QuestPeriodType;
use App\Enums\QuestStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\AchievementDefinition;
use App\Models\Project;
use App\Models\QuestDefinition;
use App\Models\Task;
use App\Models\User;
use App\Models\UserAchievement;
use App\Models\UserQuest;
use App\Models\XpTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QuestAndAchievementTest extends TestCase
{
    use RefreshDatabase;

    private function submitAndApprove(User $user, User $admin, Task $task, int $xpAwarded): void
    {
        $this->actingAs($user)->post(route('tasks.submit-review', $task), [
            'proofs' => [UploadedFile::fake()->image('proof.png')],
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('admin.task-reviews.approve', $task), [
            'xp_reward' => $xpAwarded,
        ])->assertRedirect();
    }

    public function test_quest_progress_updates_server_side_after_admin_approval_and_rewards_once_per_period(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $user = User::factory()->create(['total_xp' => 0]);

        $quest = QuestDefinition::factory()->create([
            'title' => 'Complete 2 High-Priority Tasks',
            'period_type' => QuestPeriodType::Daily,
            'objective_type' => QuestObjectiveType::CompleteHighPriority,
            'target_count' => 2,
            'xp_reward' => 80,
            'status' => QuestStatus::Active,
        ]);

        // Low priority task should NOT advance a high-priority quest
        $lowTask = Task::factory()->for($user)->create(['priority' => TaskPriority::Low, 'status' => TaskStatus::Pending]);
        $this->submitAndApprove($user, $admin, $lowTask, 10);

        $uq = UserQuest::query()->where('user_id', $user->id)->where('quest_definition_id', $quest->id)->firstOrFail();
        $this->assertSame(0, $uq->progress);
        $this->assertNull($uq->completed_at);

        // 1st high-priority task
        $h1 = Task::factory()->for($user)->create(['priority' => TaskPriority::High, 'status' => TaskStatus::Pending]);
        $this->submitAndApprove($user, $admin, $h1, 35);
        $this->assertSame(1, $uq->fresh()->progress);
        $this->assertNull($uq->fresh()->completed_at);

        // 2nd urgent task completes the quest and awards +80 XP
        $h2 = Task::factory()->for($user)->create(['priority' => TaskPriority::Urgent, 'status' => TaskStatus::Pending]);
        $this->submitAndApprove($user, $admin, $h2, 50);

        $uq->refresh();
        $this->assertSame(2, $uq->progress);
        $this->assertNotNull($uq->completed_at);
        $this->assertNotNull($uq->reward_claimed_at);

        // 3rd high-priority task in the same period must NOT reward the quest a second time
        $h3 = Task::factory()->for($user)->create(['priority' => TaskPriority::High, 'status' => TaskStatus::Pending]);
        $this->submitAndApprove($user, $admin, $h3, 35);

        $questTxCount = XpTransaction::query()
            ->where('user_id', $user->id)
            ->where('source_type', 'quest')
            ->where('source_id', $quest->id)
            ->count();

        $this->assertSame(1, $questTxCount);
        // Expected total XP: 10 + 35 + 50 + 80 (quest) + 35 = 210
        $this->assertSame(210, $user->fresh()->total_xp);
    }

    public function test_achievements_unlock_once_when_criteria_are_met(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $user = User::factory()->create(['total_xp' => 0]);

        $firstStep = AchievementDefinition::factory()->create([
            'name' => 'First Step',
            'criteria_type' => AchievementCriteriaType::TasksCompleted,
            'threshold' => 1,
            'xp_bonus' => 25,
            'is_active' => true,
        ]);

        $projectFinisher = AchievementDefinition::factory()->create([
            'name' => 'Project Finisher',
            'criteria_type' => AchievementCriteriaType::ProjectsCompleted,
            'threshold' => 1,
            'xp_bonus' => 100,
            'is_active' => true,
        ]);

        // Having 2 tasks approved unlocks First Step exactly once
        $t1 = Task::factory()->for($user)->create(['status' => TaskStatus::Pending]);
        $t2 = Task::factory()->for($user)->create(['status' => TaskStatus::Pending]);

        $this->submitAndApprove($user, $admin, $t1, 20);
        $this->submitAndApprove($user, $admin, $t2, 20);

        $this->assertSame(1, UserAchievement::query()->where('user_id', $user->id)->where('achievement_definition_id', $firstStep->id)->count());
        $this->assertSame(1, XpTransaction::query()->where('user_id', $user->id)->where('source_type', 'achievement')->where('source_id', $firstStep->id)->count());

        // Completing a project unlocks Project Finisher once
        $project = Project::factory()->for($user)->create(['status' => ProjectStatus::Active]);
        $this->actingAs($user)->put(route('projects.update', $project), [
            'name' => $project->name,
            'description' => $project->description,
            'status' => ProjectStatus::Completed->value,
        ])->assertRedirect();

        $this->assertSame(1, UserAchievement::query()->where('user_id', $user->id)->where('achievement_definition_id', $projectFinisher->id)->count());
        // Total XP: 20 + 25 (First Step) + 20 + 100 (Project Finisher) = 165
        $this->assertSame(165, $user->fresh()->total_xp);
    }
}
