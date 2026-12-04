<?php

namespace Tests\Feature;

use App\Enums\QuestObjectiveType;
use App\Enums\QuestPeriodType;
use App\Enums\QuestStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\QuestDefinition;
use App\Models\User;
use App\Services\PlatformSettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAndAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_dashboard_and_audit_sensitive_actions(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create(['total_xp' => 100]);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();

        // 1. Role change is logged
        $this->actingAs($admin)->patch(route('admin.users.role', $member), [
            'role' => UserRole::Admin->value,
        ])->assertRedirect();

        $this->assertSame(UserRole::Admin, $member->fresh()->role);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'user.role_changed',
            'subject_id' => $member->id,
        ]);

        // 2. Deactivation is logged
        $this->actingAs($admin)->patch(route('admin.users.toggle-active', $member))->assertRedirect();
        $this->assertFalse($member->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'user.deactivated',
            'subject_id' => $member->id,
        ]);

        // 3. Manual XP adjustment updates ledger + total_xp and logs audit event
        $this->actingAs($admin)->post(route('admin.users.adjust-xp', $member), [
            'amount' => 75,
            'reason' => 'Compensation for bug report verification',
        ])->assertRedirect();

        $this->assertSame(175, $member->fresh()->total_xp);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'user.xp_adjusted',
            'subject_id' => $member->id,
        ]);

        // 4. Challenge creation & publication is logged
        $this->actingAs($admin)->post(route('admin.quests.store'), [
            'title' => 'Spring Focus Sprint',
            'description' => 'Finish 3 tasks today',
            'period_type' => QuestPeriodType::Daily->value,
            'objective_type' => QuestObjectiveType::CompleteTasks->value,
            'target_count' => 3,
            'xp_reward' => 90,
            'status' => QuestStatus::Draft->value,
        ])->assertRedirect(route('admin.quests.index'));

        $quest = QuestDefinition::query()->where('title', 'Spring Focus Sprint')->firstOrFail();
        $this->assertSame(QuestStatus::Draft, $quest->status);

        $this->actingAs($admin)->patch(route('admin.quests.publish', $quest))->assertRedirect();
        $this->assertSame(QuestStatus::Active, $quest->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'quest.published',
            'subject_id' => $quest->id,
        ]);

        // 5. Platform settings update is logged and persisted
        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'xp_reward_low' => 15,
            'xp_reward_medium' => 25,
            'xp_reward_high' => 40,
            'xp_reward_urgent' => 65,
            'max_task_xp' => 250,
        ])->assertRedirect();

        $this->assertSame(65, app(PlatformSettingService::class)->getInt('xp_reward_urgent', 50));
        $this->assertGreaterThanOrEqual(5, AuditLog::query()->count());
    }

    public function test_normal_user_cannot_invoke_admin_mutations(): void
    {
        $user = User::factory()->create();
        $target = User::factory()->create();

        $this->actingAs($user)->patch(route('admin.users.role', $target), ['role' => 'admin'])->assertForbidden();
        $this->actingAs($user)->patch(route('admin.users.toggle-active', $target))->assertForbidden();
        $this->actingAs($user)->post(route('admin.users.adjust-xp', $target), ['amount' => 500, 'reason' => 'Trying to cheat'])->assertForbidden();
    }
}
