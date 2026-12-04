@props(['title' => 'Dashboard'])

@php
    $navUser = auth()->user();
    $navLevel = app(\App\Services\LevelService::class)->progressForXp((int) $navUser->total_xp);
    $navStreak = app(\App\Services\StreakService::class)->summaryForUser($navUser);
    $unreadCount = $navUser->unreadNotifications()->count();
    $isAdminArea = request()->routeIs('admin.*');

    $userNavItems = [
        ['label' => 'Dashboard', 'route' => 'dashboard', 'match' => 'dashboard', 'icon' => 'dashboard'],
        ['label' => 'Tasks', 'route' => 'tasks.index', 'match' => 'tasks.*', 'icon' => 'tasks'],
        ['label' => 'Projects', 'route' => 'projects.index', 'match' => 'projects.*', 'icon' => 'briefcase'],
        ['label' => 'Categories', 'route' => 'categories.index', 'match' => 'categories.*', 'icon' => 'folder'],
        ['label' => 'Quests', 'route' => 'quests.index', 'match' => 'quests.*', 'icon' => 'flag'],
        ['label' => 'Achievements', 'route' => 'achievements.index', 'match' => 'achievements.*', 'icon' => 'trophy'],
        ['label' => 'Leaderboard', 'route' => 'leaderboard.index', 'match' => 'leaderboard.*', 'icon' => 'chart'],
        ['label' => 'Profile & Settings', 'route' => 'profile.edit', 'match' => 'profile.*', 'icon' => 'user'],
    ];

    $pendingReviewsCount = $navUser->isAdmin()
        ? \App\Models\Task::query()->where('status', \App\Enums\TaskStatus::PendingReview->value)->count()
        : 0;

    $adminNavItems = [
        ['label' => 'Overview', 'route' => 'admin.dashboard', 'match' => 'admin.dashboard', 'icon' => 'dashboard'],
        ['label' => 'Task Reviews', 'route' => 'admin.task-reviews.index', 'match' => 'admin.task-reviews.*', 'icon' => 'check', 'badge' => $pendingReviewsCount],
        ['label' => 'Users', 'route' => 'admin.users.index', 'match' => 'admin.users.*', 'icon' => 'users'],
        ['label' => 'Global Categories', 'route' => 'admin.categories.index', 'match' => 'admin.categories.*', 'icon' => 'folder'],
        ['label' => 'Quests', 'route' => 'admin.quests.index', 'match' => 'admin.quests.*', 'icon' => 'flag'],
        ['label' => 'Achievements', 'route' => 'admin.achievements.index', 'match' => 'admin.achievements.*', 'icon' => 'trophy'],
        ['label' => 'Platform Settings', 'route' => 'admin.settings.edit', 'match' => 'admin.settings.*', 'icon' => 'cog'],
        ['label' => 'Audit Logs', 'route' => 'admin.audit-logs.index', 'match' => 'admin.audit-logs.*', 'icon' => 'clipboard'],
    ];

    $activeNav = $isAdminArea ? $adminNavItems : $userNavItems;
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v=2">
    <title>{{ $title }} — QuestBoard</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full overflow-x-hidden bg-[#0b1120] text-slate-100 antialiased" x-data="{ mobileOpen: false, sidebarCollapsed: false }">
    <div class="flex min-h-screen overflow-x-hidden">
        <!-- Mobile Sidebar Backdrop -->
        <div x-show="mobileOpen" x-cloak @click="mobileOpen = false"
             class="fixed inset-0 z-40 bg-slate-950/75 backdrop-blur-xs lg:hidden"></div>

        <!-- Sidebar -->
        <aside :class="[
                    mobileOpen ? '!translate-x-0' : '',
                    sidebarCollapsed ? 'lg:w-20' : 'lg:w-64'
                ]"
               class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-slate-800/90 bg-[#0d1424] transition-all duration-200 lg:static lg:translate-x-0">
            <!-- Brand Header -->
            <div class="flex h-16 items-center justify-between border-b border-slate-800/80 px-4">
                <a href="{{ $isAdminArea ? route('admin.dashboard') : route('dashboard') }}" class="flex items-center gap-2.5 overflow-hidden">
                    <img src="{{ asset('images/questboard-logo.png') }}?v=2" alt="QuestBoard Logo"
                         class="h-9 w-9 shrink-0 rounded-xl object-cover ring-1 ring-amber-400/35 shadow-md shadow-blue-500/20">
                    <div x-show="!sidebarCollapsed" class="truncate">
                        <div class="text-base font-bold tracking-tight text-white">QuestBoard</div>
                        @if ($isAdminArea)
                            <div class="text-[10px] font-semibold uppercase tracking-wider text-amber-400">Admin Console</div>
                        @endif
                    </div>
                </a>
                <button type="button" @click="mobileOpen = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-800 hover:text-white lg:hidden" aria-label="Close navigation">
                    <x-icon name="x" class="h-5 w-5" />
                </button>
                <button type="button" @click="sidebarCollapsed = !sidebarCollapsed"
                        class="hidden rounded-lg p-1.5 text-slate-400 hover:bg-slate-800 hover:text-white lg:inline-flex"
                        :aria-label="sidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                        title="Toggle sidebar">
                    <x-icon name="menu" class="h-4 w-4" />
                </button>
            </div>

            <!-- Level Mini Card -->
            <div x-show="!sidebarCollapsed" class="border-b border-slate-800/80 px-4 py-3.5">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-semibold text-amber-400">LVL {{ $navLevel['level'] }}</span>
                    <span class="text-slate-400">{{ number_format($navLevel['total_xp']) }} XP</span>
                </div>
                <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-800">
                    <div class="h-full rounded-full bg-gradient-to-r from-blue-500 to-teal-400"
                         style="width: {{ $navLevel['progress_percent'] }}%"></div>
                </div>
                <div class="mt-1.5 flex items-center justify-between text-[11px] text-slate-400">
                    <span>{{ $navLevel['xp_into_level'] }} / {{ $navLevel['xp_needed_for_next'] }} XP</span>
                    <span class="inline-flex items-center gap-1 text-teal-300">
                        <x-icon name="flame" class="h-3.5 w-3.5 text-amber-400" />
                        {{ $navStreak['current_streak'] }}d
                    </span>
                </div>
            </div>

            <!-- Navigation Links -->
            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4" aria-label="Main navigation">
                @foreach ($activeNav as $item)
                    @php $active = request()->routeIs($item['match']); @endphp
                    <a href="{{ route($item['route']) }}"
                       class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors {{ $active ? 'bg-blue-600/20 text-blue-300 ring-1 ring-inset ring-blue-500/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}"
                       title="{{ $item['label'] }}">
                        <x-icon :name="$item['icon']" class="h-5 w-5 shrink-0 {{ $active ? 'text-blue-400' : 'text-slate-400' }}" />
                        <span x-show="!sidebarCollapsed" class="flex-1 truncate">{{ $item['label'] }}</span>
                        @if (! empty($item['badge']))
                            <span x-show="!sidebarCollapsed" class="rounded-full bg-amber-500/20 px-2 py-0.5 text-[11px] font-bold text-amber-300 ring-1 ring-inset ring-amber-500/40">
                                {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}
                            </span>
                        @endif
                    </a>
                @endforeach

                @if ($navUser->isAdmin())
                    <div class="my-3 border-t border-slate-800/80 pt-3">
                        @if ($isAdminArea)
                            <a href="{{ route('dashboard') }}"
                               class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-teal-300 hover:bg-teal-500/10">
                                <x-icon name="dashboard" class="h-5 w-5 shrink-0" />
                                <span x-show="!sidebarCollapsed" class="truncate">Switch to User App</span>
                            </a>
                        @else
                            <a href="{{ route('admin.dashboard') }}"
                               class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-amber-300 hover:bg-amber-500/10">
                                <x-icon name="shield" class="h-5 w-5 shrink-0" />
                                <span x-show="!sidebarCollapsed" class="truncate">Admin Console</span>
                            </a>
                        @endif
                    </div>
                @endif
            </nav>

            <!-- Footer Account Strip -->
            <div class="border-t border-slate-800/80 p-3">
                <div class="flex items-center justify-between gap-2">
                    <a href="{{ route('profile.edit') }}" class="flex min-w-0 items-center gap-2.5">
                        @if ($navUser->avatarUrl())
                            <img src="{{ $navUser->avatarUrl() }}" alt="{{ $navUser->name }}" class="h-8 w-8 shrink-0 rounded-full object-cover ring-1 ring-slate-700">
                        @else
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-blue-600/30 text-xs font-bold text-blue-200 ring-1 ring-blue-500/40">
                                {{ $navUser->initials() }}
                            </div>
                        @endif
                        <div x-show="!sidebarCollapsed" class="min-w-0">
                            <p class="truncate text-sm font-medium text-white">{{ $navUser->name }}</p>
                            <p class="truncate text-xs text-slate-400">{{ '@' . $navUser->username }}</p>
                        </div>
                    </a>
                    <form method="POST" action="{{ route('logout') }}" x-show="!sidebarCollapsed">
                        @csrf
                        <button type="submit" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-800 hover:text-rose-300" title="Log out" aria-label="Log out">
                            <x-icon name="logout" class="h-4 w-4" />
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Main Column -->
        <div class="flex min-w-0 flex-1 flex-col">
            <!-- Topbar -->
            <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-4 border-b border-slate-800/80 bg-[#0b1120]/90 px-4 backdrop-blur-md sm:px-6">
                <div class="flex items-center gap-3">
                    <button type="button" @click="mobileOpen = true"
                            class="rounded-lg border border-slate-700/80 bg-slate-900 p-2 text-slate-300 hover:bg-slate-800 hover:text-white lg:hidden"
                            aria-label="Open navigation">
                        <x-icon name="menu" class="h-5 w-5" />
                    </button>
                    <h1 class="truncate text-lg font-semibold tracking-tight text-white">{{ $title }}</h1>
                </div>

                <div class="flex items-center gap-2.5 sm:gap-3">
                    @unless ($isAdminArea)
                        <a href="{{ route('tasks.create') }}" class="qb-btn-primary px-3 py-2 text-xs sm:text-sm">
                            <x-icon name="plus" class="h-4 w-4" />
                            <span class="hidden sm:inline">New Task</span>
                        </a>
                    @endunless

                    <a href="{{ route('notifications.index') }}"
                       class="relative inline-flex items-center justify-center rounded-lg border border-slate-800 bg-slate-900/90 p-2 text-slate-300 hover:border-slate-700 hover:text-white"
                       aria-label="Notifications">
                        <x-icon name="bell" class="h-5 w-5" />
                        @if ($unreadCount > 0)
                            <span class="absolute -top-1 -right-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-blue-500 px-1 text-[10px] font-bold text-white">
                                {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                            </span>
                        @endif
                    </a>
                </div>
            </header>

            <!-- Page Content -->
            <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8">
                <x-flash />
                {{ $slot }}
            </main>
        </div>
    </div>
    <x-companion />
</body>
</html>
