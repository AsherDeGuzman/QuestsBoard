<?php

namespace Tests\Feature;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Category;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\XpTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_validation_rejects_invalid_inputs_and_ignores_client_xp_reward(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $foreignProject = Project::factory()->for($otherUser)->create();

        $this->actingAs($user)->post(route('tasks.store'), [
            'title' => '',
            'priority' => 'super_legendary',
            'status' => 'completed',
            'due_at' => 'not-a-date',
            'project_id' => $foreignProject->id,
        ])->assertSessionHasErrors(['title', 'priority', 'status', 'due_at', 'project_id']);

        // Attempt to inject arbitrary xp_reward on a valid low-priority task
        $this->actingAs($user)->post(route('tasks.store'), [
            'title' => 'Legit Task',
            'priority' => TaskPriority::Low->value,
            'xp_reward' => 9999,
        ])->assertRedirect();

        $task = Task::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame(10, $task->xp_reward);
    }

    public function test_completing_a_task_creates_one_xp_transaction_and_updates_progression(): void
    {
        $user = User::factory()->create(['total_xp' => 0]);
        $task = Task::factory()->for($user)->create([
            'priority' => TaskPriority::Urgent,
            'status' => TaskStatus::Pending,
            'xp_reward' => 50,
        ]);

        $this->actingAs($user)->patch(route('tasks.complete', $task))->assertRedirect();

        $task->refresh();
        $user->refresh();

        $this->assertSame(TaskStatus::Completed, $task->status);
        $this->assertNotNull($task->completed_at);
        $this->assertSame(50, $user->total_xp);
        $this->assertSame(1, XpTransaction::query()->where('user_id', $user->id)->where('source_type', 'task')->count());
        $this->assertSame(1, $user->streak()->first()?->current_streak);
    }

    public function test_repeated_completion_and_reopen_do_not_duplicate_xp(): void
    {
        $user = User::factory()->create(['total_xp' => 0]);
        $task = Task::factory()->for($user)->create([
            'priority' => TaskPriority::High,
            'status' => TaskStatus::Pending,
            'xp_reward' => 35,
        ]);

        // 1st completion
        $this->actingAs($user)->patch(route('tasks.complete', $task))->assertRedirect();
        $this->assertSame(35, $user->fresh()->total_xp);

        // Repeat completion while already completed
        $this->actingAs($user)->patch(route('tasks.complete', $task))->assertRedirect();
        $this->assertSame(35, $user->fresh()->total_xp);

        // Reopen and complete again -> MUST NOT award XP twice
        $this->actingAs($user)->patch(route('tasks.reopen', $task))->assertRedirect();
        $this->assertSame(TaskStatus::Pending, $task->fresh()->status);

        $this->actingAs($user)->patch(route('tasks.complete', $task))->assertRedirect();

        $this->assertSame(35, $user->fresh()->total_xp);
        $this->assertSame(1, XpTransaction::query()->where('user_id', $user->id)->where('source_type', 'task')->count());
    }

    public function test_deleting_category_or_project_preserves_linked_tasks(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->for($user)->create();
        $project = Project::factory()->for($user)->create();
        $task = Task::factory()->for($user)->create([
            'category_id' => $category->id,
            'project_id' => $project->id,
        ]);

        $this->actingAs($user)->delete(route('categories.destroy', $category))->assertRedirect();
        $this->actingAs($user)->delete(route('projects.destroy', $project))->assertRedirect();

        $task->refresh();
        $this->assertDatabaseHas('tasks', ['id' => $task->id]);
        $this->assertNull($task->category_id);
        $this->assertNull($task->project_id);
    }
}
