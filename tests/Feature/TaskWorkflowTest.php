<?php

namespace Tests\Feature;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Category;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskProof;
use App\Models\User;
use App\Models\XpTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TaskWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_validation_rejects_invalid_inputs_and_leaves_xp_unassigned_until_admin_review(): void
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

        // Attempt to inject arbitrary xp_reward on a valid task — must remain null until an admin reviews it.
        $this->actingAs($user)->post(route('tasks.store'), [
            'title' => 'Legit Task',
            'priority' => TaskPriority::Urgent->value,
            'xp_reward' => 9999,
        ])->assertRedirect();

        $task = Task::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertNull($task->xp_reward);
        $this->assertSame(TaskStatus::Pending, $task->status);
    }

    public function test_submitting_for_review_requires_valid_proof_files(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $task = Task::factory()->for($user)->create(['status' => TaskStatus::InProgress]);

        // Missing proof files must fail validation.
        $this->actingAs($user)->post(route('tasks.submit-review', $task), [
            'submission_note' => 'Done without proof',
        ])->assertSessionHasErrors(['proofs']);

        $this->assertSame(TaskStatus::InProgress, $task->fresh()->status);

        // Disallowed executable file extension must fail validation.
        $this->actingAs($user)->post(route('tasks.submit-review', $task), [
            'proofs' => [UploadedFile::fake()->create('script.exe', 120, 'application/x-msdownload')],
        ])->assertSessionHasErrors(['proofs.0']);
    }

    public function test_user_submits_image_and_file_proof_and_admin_decides_completion_and_xp(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $user = User::factory()->create(['total_xp' => 0]);
        $intruder = User::factory()->create();

        $task = Task::factory()->for($user)->create([
            'priority' => TaskPriority::Medium,
            'status' => TaskStatus::InProgress,
        ]);

        // User submits both an image screenshot and a PDF report as proof.
        $imageProof = UploadedFile::fake()->image('completed-ui.png', 640, 480);
        $docProof = UploadedFile::fake()->create('lab-report.pdf', 250, 'application/pdf');

        $this->actingAs($user)->post(route('tasks.submit-review', $task), [
            'submission_note' => 'Finished implementation and attached screenshot + PDF summary.',
            'proofs' => [$imageProof, $docProof],
        ])->assertRedirect(route('tasks.show', $task));

        $task->refresh();
        $this->assertSame(TaskStatus::PendingReview, $task->status);
        $this->assertNull($task->xp_reward);
        $this->assertNull($task->completed_at);
        $this->assertNotNull($task->submitted_at);
        $this->assertSame(2, $task->proofs()->count());
        $this->assertSame(0, $user->fresh()->total_xp);
        $this->assertSame(1, $admin->unreadNotifications()->count());

        // Proof file authorization: owner and admin can access; other user gets 403.
        $proof = $task->proofs()->firstOrFail();
        $this->actingAs($user)->get(route('task-proofs.show', $proof))->assertOk();
        $this->actingAs($admin)->get(route('task-proofs.show', $proof))->assertOk();
        $this->actingAs($intruder)->get(route('task-proofs.show', $proof))->assertForbidden();

        // Normal user CANNOT approve their own task.
        $this->actingAs($user)->post(route('admin.task-reviews.approve', $task), [
            'xp_reward' => 150,
        ])->assertForbidden();

        // Admin reviews proof and decides to mark Completed with a custom 42 XP reward.
        $this->actingAs($admin)->post(route('admin.task-reviews.approve', $task), [
            'xp_reward' => 42,
            'review_notes' => 'Thorough proof and clean report.',
        ])->assertRedirect(route('admin.task-reviews.index'));

        $task->refresh();
        $user->refresh();

        $this->assertSame(TaskStatus::Completed, $task->status);
        $this->assertSame(42, $task->xp_reward);
        $this->assertSame($admin->id, $task->reviewed_by);
        $this->assertNotNull($task->reviewed_at);
        $this->assertNotNull($task->completed_at);
        $this->assertSame('Thorough proof and clean report.', $task->review_notes);
        $this->assertSame(42, $user->total_xp);
        $this->assertSame(1, XpTransaction::query()->where('user_id', $user->id)->where('source_type', 'task')->count());
        $this->assertSame(1, $user->streak()->first()?->current_streak);
        $this->assertGreaterThanOrEqual(1, $user->unreadNotifications()->count());
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'task.approved',
            'subject_id' => $task->id,
        ]);
    }

    public function test_admin_rejection_requests_revision_and_resubmission_can_be_approved_without_duplicate_xp(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $user = User::factory()->create(['total_xp' => 0]);
        $task = Task::factory()->for($user)->create(['status' => TaskStatus::Pending]);

        // User submits initial proof.
        $this->actingAs($user)->post(route('tasks.submit-review', $task), [
            'proofs' => [UploadedFile::fake()->image('draft.png')],
        ])->assertRedirect();

        // Admin rejects because proof is incomplete.
        $this->actingAs($admin)->post(route('admin.task-reviews.reject', $task), [
            'review_notes' => 'Screenshot is cropped; please attach the full test output.',
        ])->assertRedirect(route('admin.task-reviews.index'));

        $task->refresh();
        $this->assertSame(TaskStatus::Rejected, $task->status);
        $this->assertNull($task->xp_reward);
        $this->assertNull($task->completed_at);
        $this->assertSame(0, $user->fresh()->total_xp);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'task.rejected',
            'subject_id' => $task->id,
        ]);

        // User attaches updated proof and resubmits.
        $this->actingAs($user)->post(route('tasks.submit-review', $task), [
            'submission_note' => 'Added full test output log.',
            'proofs' => [UploadedFile::fake()->create('test-output.txt', 10, 'text/plain')],
        ])->assertRedirect();

        $this->assertSame(TaskStatus::PendingReview, $task->fresh()->status);

        // Admin approves with 65 XP.
        $this->actingAs($admin)->post(route('admin.task-reviews.approve', $task), [
            'xp_reward' => 65,
            'review_notes' => 'Looks great now!',
        ])->assertRedirect();

        $this->assertSame(65, $user->fresh()->total_xp);

        // Repeating approval MUST NOT award duplicate XP.
        $this->actingAs($admin)->post(route('admin.task-reviews.approve', $task), [
            'xp_reward' => 65,
        ])->assertRedirect();

        $this->assertSame(65, $user->fresh()->total_xp);
        $this->assertSame(1, XpTransaction::query()->where('user_id', $user->id)->where('source_type', 'task')->count());
    }

    public function test_user_can_withdraw_pending_submission_and_remove_proof_before_review(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $task = Task::factory()->for($user)->create(['status' => TaskStatus::InProgress]);

        $this->actingAs($user)->post(route('tasks.submit-review', $task), [
            'proofs' => [UploadedFile::fake()->image('wrong-file.png')],
        ])->assertRedirect();

        $proof = TaskProof::query()->where('task_id', $task->id)->firstOrFail();

        // Cannot delete proof while Pending Review.
        $this->actingAs($user)->delete(route('task-proofs.destroy', $proof))
            ->assertSessionHasErrors('proofs');
        $this->assertDatabaseHas('task_proofs', ['id' => $proof->id]);

        // Withdraw submission back to In Progress, then remove proof.
        $this->actingAs($user)->patch(route('tasks.withdraw-review', $task))->assertRedirect();
        $this->assertSame(TaskStatus::InProgress, $task->fresh()->status);

        $this->actingAs($user)->delete(route('task-proofs.destroy', $proof))->assertRedirect();
        $this->assertDatabaseMissing('task_proofs', ['id' => $proof->id]);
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
