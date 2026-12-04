<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagesRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_public_user_and_admin_pages_render_cleanly_with_seeded_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        // Public pages
        $this->get('/')->assertOk()->assertSee('QuestBoard');
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
        $this->get('/forgot-password')->assertOk();

        // Normal seeded user
        $alex = User::query()->where('email', 'alex@questboard.test')->firstOrFail();
        $task = $alex->tasks()->firstOrFail();
        $project = $alex->projects()->firstOrFail();
        $category = $alex->categories()->firstOrFail();

        $userUrls = [
            route('dashboard'),
            route('tasks.index'),
            route('tasks.index', ['view' => 'board']),
            route('tasks.create'),
            route('tasks.show', $task),
            route('tasks.edit', $task),
            route('projects.index'),
            route('projects.create'),
            route('projects.show', $project),
            route('projects.edit', $project),
            route('categories.index'),
            route('categories.create'),
            route('categories.edit', $category),
            route('quests.index'),
            route('achievements.index'),
            route('leaderboard.index', ['tab' => 'weekly']),
            route('leaderboard.index', ['tab' => 'all-time']),
            route('profile.edit'),
            route('notifications.index'),
        ];

        foreach ($userUrls as $url) {
            $this->actingAs($alex)->get($url)->assertOk();
        }

        // Seeded Admin
        $admin = User::query()->where('email', 'admin@questboard.test')->firstOrFail();

        $adminUrls = [
            route('admin.dashboard'),
            route('admin.task-reviews.index'),
            route('admin.task-reviews.show', $task),
            route('admin.users.index'),
            route('admin.users.show', $alex),
            route('admin.categories.index'),
            route('admin.categories.create'),
            route('admin.quests.index'),
            route('admin.quests.create'),
            route('admin.achievements.index'),
            route('admin.achievements.create'),
            route('admin.settings.edit'),
            route('admin.audit-logs.index'),
        ];

        foreach ($adminUrls as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }
}
