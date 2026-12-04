<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ManualXpAdjustmentRequest;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\LevelService;
use App\Services\XpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly XpService $xpService,
        private readonly LevelService $levelService,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $role = $request->query('role');
        $active = $request->query('active');

        $users = User::query()
            ->withCount([
                'tasks',
                'tasks as completed_tasks_count' => fn ($q) => $q->where('status', TaskStatus::Completed->value),
                'userAchievements',
            ])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($role && UserRole::tryFrom($role), fn ($q) => $q->where('role', $role))
            ->when($active === '1' || $active === '0', fn ($q) => $q->where('is_active', $active === '1'))
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        $users->getCollection()->transform(function (User $u) {
            $u->computed_level = $this->levelService->levelForXp((int) $u->total_xp);

            return $u;
        });

        return view('admin.users.index', compact('users', 'search', 'role', 'active'));
    }

    public function show(User $user): View
    {
        $user->load('streak');
        $user->loadCount([
            'tasks',
            'tasks as completed_tasks_count' => fn ($q) => $q->where('status', TaskStatus::Completed->value),
            'projects',
            'userAchievements',
        ]);

        $levelProgress = $this->levelService->progressForXp((int) $user->total_xp);
        $xpHistory = $user->xpTransactions()->latest('created_at')->paginate(15);

        return view('admin.users.show', compact('user', 'levelProgress', 'xpHistory'));
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'You cannot deactivate your own administrator account.']);
        }

        $previous = $user->is_active;
        $user->is_active = ! $user->is_active;
        $user->save();

        $this->auditLogService->log(
            actor: $request->user(),
            action: $user->is_active ? 'user.reactivated' : 'user.deactivated',
            subjectType: User::class,
            subjectId: $user->id,
            metadata: [
                'username' => $user->username,
                'from' => $previous,
                'to' => $user->is_active,
            ],
            ipAddress: $request->ip(),
        );

        $stateLabel = $user->is_active ? 'reactivated' : 'deactivated';

        return back()->with('status', "Account @{$user->username} has been {$stateLabel}.");
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', Rule::enum(UserRole::class)],
        ]);

        $newRole = UserRole::from($validated['role']);

        if ($user->id === $request->user()->id && $newRole !== UserRole::Admin) {
            return back()->withErrors(['role' => 'You cannot remove your own administrator role.']);
        }

        if ($user->role === UserRole::Admin && $newRole !== UserRole::Admin) {
            $adminCount = User::query()->where('role', UserRole::Admin->value)->where('is_active', true)->count();
            if ($adminCount <= 1) {
                return back()->withErrors(['role' => 'Cannot demote the last active administrator.']);
            }
        }

        $oldRole = $user->role->value;
        if ($oldRole === $newRole->value) {
            return back()->with('status', 'No role change required.');
        }

        $user->role = $newRole;
        $user->save();

        $this->auditLogService->log(
            actor: $request->user(),
            action: 'user.role_changed',
            subjectType: User::class,
            subjectId: $user->id,
            metadata: [
                'username' => $user->username,
                'old_role' => $oldRole,
                'new_role' => $newRole->value,
            ],
            ipAddress: $request->ip(),
        );

        return back()->with('status', "Updated @{$user->username}'s role from {$oldRole} to {$newRole->value}.");
    }

    public function adjustXp(ManualXpAdjustmentRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        $amount = (int) $data['amount'];
        $reason = $data['reason'];

        $tx = $this->xpService->award(
            user: $user,
            amount: $amount,
            sourceType: 'admin_adjustment',
            sourceId: $request->user()->id,
            reason: "Admin adjustment: {$reason}",
            idempotencyKey: 'admin_adj:'.$user->id.':'.Str::uuid()->toString(),
        );

        $this->auditLogService->log(
            actor: $request->user(),
            action: 'user.xp_adjusted',
            subjectType: User::class,
            subjectId: $user->id,
            metadata: [
                'username' => $user->username,
                'amount' => $amount,
                'reason' => $reason,
                'xp_transaction_id' => $tx?->id,
                'new_total_xp' => $user->fresh()->total_xp,
            ],
            ipAddress: $request->ip(),
        );

        $signed = $amount > 0 ? "+{$amount}" : (string) $amount;

        return back()->with('status', "Recorded {$signed} XP adjustment for @{$user->username}.");
    }
}
