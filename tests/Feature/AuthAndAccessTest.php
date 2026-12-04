<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_always_creates_normal_user_even_if_admin_role_is_injected(): void
    {
        $response = $this->post('/register', [
            'name' => 'Sneaky Adventurer',
            'username' => 'sneaky_user',
            'email' => 'sneaky@example.com',
            'timezone' => 'UTC',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'role' => 'admin',
            'total_xp' => 99999,
            'is_active' => true,
        ]);

        $response->assertRedirect(route('dashboard'));

        $user = User::query()->where('email', 'sneaky@example.com')->firstOrFail();
        $this->assertSame(UserRole::User, $user->role);
        $this->assertSame(0, $user->total_xp);
        $this->assertTrue($user->is_active);
    }

    public function test_unauthenticated_users_cannot_access_protected_pages(): void
    {
        $protectedRoutes = [
            '/dashboard',
            '/tasks',
            '/projects',
            '/categories',
            '/quests',
            '/achievements',
            '/leaderboard',
            '/profile',
            '/notifications',
            '/admin',
            '/admin/users',
            '/admin/audit-logs',
        ];

        foreach ($protectedRoutes as $uri) {
            $this->get($uri)->assertRedirect(route('login'));
        }
    }

    public function test_normal_users_cannot_access_admin_routes(): void
    {
        $user = User::factory()->create();

        $adminRoutes = [
            '/admin',
            '/admin/task-reviews',
            '/admin/users',
            '/admin/categories',
            '/admin/quests',
            '/admin/achievements',
            '/admin/audit-logs',
            '/admin/settings',
        ];

        foreach ($adminRoutes as $uri) {
            $this->actingAs($user)->get($uri)->assertForbidden();
        }
    }

    public function test_user_cannot_view_or_modify_another_users_task_project_or_category(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $task = Task::factory()->for($owner)->create();
        $project = Project::factory()->for($owner)->create();
        $category = Category::factory()->for($owner)->create();

        // Task isolation
        $this->actingAs($intruder)->get(route('tasks.show', $task))->assertForbidden();
        $this->actingAs($intruder)->get(route('tasks.edit', $task))->assertForbidden();
        $this->actingAs($intruder)->put(route('tasks.update', $task), [
            'title' => 'Hijacked',
            'priority' => 'urgent',
        ])->assertForbidden();
        $this->actingAs($intruder)->post(route('tasks.submit-review', $task))->assertForbidden();
        $this->actingAs($intruder)->patch(route('tasks.withdraw-review', $task))->assertForbidden();
        $this->actingAs($intruder)->patch(route('tasks.reopen', $task))->assertForbidden();
        $this->actingAs($intruder)->delete(route('tasks.destroy', $task))->assertForbidden();

        // Project isolation
        $this->actingAs($intruder)->get(route('projects.show', $project))->assertForbidden();
        $this->actingAs($intruder)->put(route('projects.update', $project), [
            'name' => 'Hijacked Project',
            'status' => 'active',
        ])->assertForbidden();
        $this->actingAs($intruder)->delete(route('projects.destroy', $project))->assertForbidden();

        // Category isolation
        $this->actingAs($intruder)->get(route('categories.edit', $category))->assertForbidden();
        $this->actingAs($intruder)->put(route('categories.update', $category), [
            'name' => 'Hijacked Cat',
            'color' => 'blue',
            'icon' => 'folder',
        ])->assertForbidden();
        $this->actingAs($intruder)->delete(route('categories.destroy', $category))->assertForbidden();
    }

    public function test_deactivated_user_cannot_log_in_or_access_app(): void
    {
        $user = User::factory()->inactive()->create([
            'email' => 'locked@example.com',
        ]);

        $this->post('/login', [
            'email' => 'locked@example.com',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('login'));
    }
}
