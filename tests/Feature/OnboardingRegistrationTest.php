<?php

namespace Tests\Feature;

use App\Enums\PersonaType;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OnboardingRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_registration_persists_profile_and_auto_generates_tailored_tasks(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->post('/register', [
            'name' => 'Jamie Santos',
            'username' => 'jamie_cs',
            'email' => 'jamie@example.com',
            'timezone' => 'Asia/Manila',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'persona_type' => 'student',
            'persona_field' => 'computer_science',
            'persona_title' => 'BS Computer Science',
            'persona_stage' => 'senior',
            'onboarding_goals' => ['exams', 'capstone'],
            'onboarding_pace' => 'balanced',
        ]);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('status');

        $user = User::query()->where('email', 'jamie@example.com')->firstOrFail();

        $this->assertSame(UserRole::User, $user->role);
        $this->assertSame(PersonaType::Student, $user->persona_type);
        $this->assertSame('computer_science', $user->persona_field);
        $this->assertSame('BS Computer Science', $user->persona_title);
        $this->assertSame('senior', $user->persona_stage);
        $this->assertSame(['exams', 'capstone'], $user->onboarding_goals);
        $this->assertSame('balanced', $user->onboarding_pace);
        $this->assertNotNull($user->onboarding_completed_at);

        $project = Project::query()->where('user_id', $user->id)->first();
        $this->assertNotNull($project);
        $this->assertSame('BS Computer Science — Study Launchpad', $project->name);

        $tasks = Task::query()->where('user_id', $user->id)->get();
        $this->assertCount(5, $tasks);
        $this->assertTrue($tasks->contains(fn (Task $task): bool => str_contains($task->title, 'BS Computer Science')));
        $this->assertTrue($tasks->contains(fn (Task $task): bool => str_contains(strtolower($task->title), 'exam')));
        $this->assertTrue($tasks->contains(fn (Task $task): bool => str_contains(strtolower($task->title), 'capstone')));
        $this->assertTrue($tasks->every(fn (Task $task): bool => $task->xp_reward === null));
        $this->assertSame(1, $tasks->where('status', TaskStatus::InProgress)->count());

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Student · BS Computer Science')
            ->assertSee('BS Computer Science');
    }

    public function test_professional_registration_auto_generates_role_specific_light_pack(): void
    {
        $response = $this->post('/register', [
            'name' => 'Morgan Lee',
            'username' => 'morgan_design',
            'email' => 'morgan@example.com',
            'timezone' => 'America/New_York',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'persona_type' => 'professional',
            'persona_field' => 'design_creative',
            'persona_title' => 'Product Designer',
            'persona_stage' => 'freelancer',
            'onboarding_goals' => ['deliverables', 'clients'],
            'onboarding_pace' => 'light',
        ]);

        $response->assertRedirect(route('dashboard'));

        $user = User::query()->where('email', 'morgan@example.com')->firstOrFail();

        $this->assertSame(PersonaType::Professional, $user->persona_type);
        $this->assertSame('Product Designer', $user->persona_title);
        $this->assertSame(0, $user->total_xp);

        $project = Project::query()->where('user_id', $user->id)->first();
        $this->assertNotNull($project);
        $this->assertSame('Product Designer — Focus Sprint', $project->name);

        $tasks = Task::query()->where('user_id', $user->id)->get();
        $this->assertCount(3, $tasks);
        $this->assertTrue($tasks->contains(fn (Task $task): bool => str_contains($task->title, 'Product Designer')));
        $this->assertTrue($tasks->contains(fn (Task $task): bool => str_contains(strtolower($task->title), 'client')));
    }

    public function test_explorer_registration_with_ambitious_pace_generates_seven_tasks(): void
    {
        $response = $this->post('/register', [
            'name' => 'Samira Cruz',
            'username' => 'samira_builds',
            'email' => 'samira@example.com',
            'timezone' => 'UTC',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'persona_type' => 'explorer',
            'persona_field' => 'creative_project',
            'persona_title' => 'Launch Indie App',
            'persona_stage' => 'morning_builder',
            'onboarding_goals' => ['habits', 'milestone', 'learning', 'wellness'],
            'onboarding_pace' => 'ambitious',
        ]);

        $response->assertRedirect(route('dashboard'));

        $user = User::query()->where('email', 'samira@example.com')->firstOrFail();
        $tasks = Task::query()->where('user_id', $user->id)->get();

        $this->assertCount(7, $tasks);
        $this->assertTrue($tasks->contains(fn (Task $task): bool => str_contains($task->title, 'Launch Indie App')));
    }

    public function test_registration_rejects_invalid_onboarding_choices(): void
    {
        $response = $this->from(route('register'))->post('/register', [
            'name' => 'Invalid Persona',
            'username' => 'invalid_persona',
            'email' => 'invalid@example.com',
            'timezone' => 'UTC',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'persona_type' => 'wizard_king',
            'persona_field' => 'nonexistent_field',
            'onboarding_pace' => 'extreme',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors(['persona_type', 'persona_field', 'onboarding_pace']);
        $this->assertDatabaseMissing('users', ['email' => 'invalid@example.com']);
    }

    public function test_authenticated_onboarding_page_updates_profile_and_appends_tasks_without_deleting_existing(): void
    {
        $this->get(route('onboarding.show'))->assertRedirect(route('login'));

        $user = User::factory()->create();
        $existingTask = Task::factory()->for($user)->create(['title' => 'Existing Personal Task']);

        $this->actingAs($user)
            ->get(route('onboarding.show'))
            ->assertOk()
            ->assertSee('Smart Starter Quest Generator');

        $response = $this->actingAs($user)->post(route('onboarding.store'), [
            'persona_type' => 'student',
            'persona_field' => 'healthcare',
            'persona_title' => 'BS Nursing',
            'persona_stage' => 'junior',
            'onboarding_goals' => ['exams', 'notes'],
            'onboarding_pace' => 'light',
        ]);

        $response->assertRedirect(route('dashboard'));

        $user->refresh();
        $this->assertSame(PersonaType::Student, $user->persona_type);
        $this->assertSame('BS Nursing', $user->persona_title);
        $this->assertNotNull($user->onboarding_completed_at);

        $this->assertDatabaseHas('tasks', ['id' => $existingTask->id, 'title' => 'Existing Personal Task']);
        $this->assertSame(4, Task::query()->where('user_id', $user->id)->count());
    }
}
