<?php

use App\Http\Controllers\AchievementController;
use App\Http\Controllers\Admin\AdminAchievementController;
use App\Http\Controllers\Admin\AdminAuditLogController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminQuestController;
use App\Http\Controllers\Admin\AdminSettingController;
use App\Http\Controllers\Admin\AdminTaskReviewController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\QuestController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskProofController;
use Illuminate\Support\Facades\Route;

// Public landing page
Route::get('/', LandingController::class)->name('landing');

// Guest authentication routes
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:10,1');

    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:10,1');

    Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:6,1')
        ->name('password.email');

    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:6,1')
        ->name('password.update');
});

// Authenticated user routes
Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Visual Onboarding & Starter Quest Generator
    Route::get('/onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('/onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');

    // Tasks & state transitions
    Route::resource('tasks', TaskController::class);
    Route::post('/tasks/{task}/submit-review', [TaskController::class, 'submitForReview'])->name('tasks.submit-review');
    Route::patch('/tasks/{task}/withdraw-review', [TaskController::class, 'withdrawReview'])->name('tasks.withdraw-review');
    Route::patch('/tasks/{task}/reopen', [TaskController::class, 'reopen'])->name('tasks.reopen');
    Route::patch('/tasks/{task}/archive', [TaskController::class, 'archive'])->name('tasks.archive');
    Route::patch('/tasks/{task}/start', [TaskController::class, 'start'])->name('tasks.start');

    // Proof files (authorized for task owner or admin)
    Route::get('/task-proofs/{proof}', [TaskProofController::class, 'show'])->name('task-proofs.show');
    Route::delete('/task-proofs/{proof}', [TaskProofController::class, 'destroy'])->name('task-proofs.destroy');

    // Categories & Projects
    Route::resource('categories', CategoryController::class)->except(['show']);
    Route::resource('projects', ProjectController::class);

    // Progression & Social
    Route::get('/quests', [QuestController::class, 'index'])->name('quests.index');
    Route::get('/achievements', [AchievementController::class, 'index'])->name('achievements.index');
    Route::get('/leaderboard', [LeaderboardController::class, 'index'])->name('leaderboard.index');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Profile & Settings
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Administrator area
    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');

        Route::get('/task-reviews', [AdminTaskReviewController::class, 'index'])->name('task-reviews.index');
        Route::get('/task-reviews/{task}', [AdminTaskReviewController::class, 'show'])->name('task-reviews.show');
        Route::post('/task-reviews/{task}/approve', [AdminTaskReviewController::class, 'approve'])->name('task-reviews.approve');
        Route::post('/task-reviews/{task}/reject', [AdminTaskReviewController::class, 'reject'])->name('task-reviews.reject');

        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
        Route::patch('/users/{user}/toggle-active', [AdminUserController::class, 'toggleActive'])->name('users.toggle-active');
        Route::patch('/users/{user}/role', [AdminUserController::class, 'updateRole'])->name('users.role');
        Route::post('/users/{user}/adjust-xp', [AdminUserController::class, 'adjustXp'])->name('users.adjust-xp');

        Route::resource('categories', AdminCategoryController::class)->except(['show']);

        Route::resource('quests', AdminQuestController::class)->except(['show']);
        Route::patch('/quests/{quest}/publish', [AdminQuestController::class, 'publish'])->name('quests.publish');
        Route::patch('/quests/{quest}/expire', [AdminQuestController::class, 'expire'])->name('quests.expire');

        Route::resource('achievements', AdminAchievementController::class)->except(['show']);

        Route::get('/audit-logs', [AdminAuditLogController::class, 'index'])->name('audit-logs.index');

        Route::get('/settings', [AdminSettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [AdminSettingController::class, 'update'])->name('settings.update');
    });
});
