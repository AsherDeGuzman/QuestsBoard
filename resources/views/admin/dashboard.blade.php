<x-app-layout title="Admin Overview">
    <!-- Illustrated Admin Command Banner -->
    <div class="qb-card relative mb-6 overflow-hidden p-5 sm:p-6">
        <img src="{{ asset('images/banner-admin.jpg') }}" alt="" aria-hidden="true"
             class="pointer-events-none absolute inset-0 h-full w-full object-cover object-right opacity-50">
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-[#0d1424] via-[#0d1424]/88 to-[#0d1424]/35"></div>

        <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-400/35 bg-amber-500/15 px-3 py-0.5 text-xs font-semibold text-amber-200">
                    <x-icon name="shield" class="h-3.5 w-3.5" />
                    Command Citadel
                </span>
                <h2 class="mt-2 text-xl font-bold text-white">Platform Analytics &amp; Moderation</h2>
                <p class="mt-1 text-sm text-slate-300">Aggregate SQL telemetry, quest governance, and security audit visibility.</p>
            </div>
            <div class="inline-flex shrink-0 rounded-lg border border-slate-700/80 bg-[#0b1120]/85 p-1 backdrop-blur-xs">
                @foreach ([7 => '7 Days', 14 => '14 Days', 30 => '30 Days'] as $d => $label)
                    <a href="{{ route('admin.dashboard', ['days' => $d]) }}"
                       class="rounded-md px-3 py-1.5 text-xs font-semibold {{ $days === $d ? 'bg-blue-600 text-white' : 'text-slate-300 hover:text-white' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Metric Cards -->
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="qb-card p-5">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-400">Total Users</div>
            <div class="mt-2 text-3xl font-bold text-white">{{ number_format($metrics['total_users']) }}</div>
            <p class="mt-1.5 text-xs text-slate-400">
                {{ number_format($metrics['active_accounts']) }} active · <span class="text-teal-300">{{ number_format($metrics['active_users_period']) }} active in {{ $days }}d</span>
            </p>
        </div>

        <div class="qb-card p-5">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-400">Tasks Completed</div>
            <div class="mt-2 text-3xl font-bold text-teal-300">{{ number_format($metrics['tasks_completed_total']) }}</div>
            <p class="mt-1.5 text-xs text-slate-400">
                +{{ number_format($metrics['tasks_completed_period']) }} in {{ $days }}d ·
                <a href="{{ route('admin.task-reviews.index') }}" class="font-semibold text-amber-300 hover:underline">
                    {{ number_format($metrics['tasks_pending_review']) }} pending review
                </a>
            </p>
        </div>

        <div class="qb-card p-5">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-400">XP Awarded</div>
            <div class="mt-2 text-3xl font-bold text-blue-300">{{ number_format($metrics['xp_awarded_total']) }}</div>
            <p class="mt-1.5 text-xs text-slate-400">
                +{{ number_format($metrics['xp_awarded_period']) }} XP in last {{ $days }} days
            </p>
        </div>

        <div class="qb-card p-5">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-400">Live Game Content</div>
            <div class="mt-2 text-3xl font-bold text-amber-300">{{ number_format($metrics['active_quests']) }}</div>
            <p class="mt-1.5 text-xs text-slate-400">
                Active quests ({{ $metrics['draft_quests'] }} drafts) · {{ number_format($metrics['achievements_unlocked']) }} unlocks
            </p>
        </div>
    </div>

    <!-- Chart & Quick Actions -->
    <div class="mt-6 grid gap-6 lg:grid-cols-12">
        <div class="qb-card p-5 lg:col-span-8">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-white">Platform Activity ({{ $days }}-Day Trend)</h2>
                    <p class="text-xs text-slate-400">Daily XP awarded and completed tasks across all users</p>
                </div>
            </div>
            <div class="h-64">
                <canvas id="adminActivityChart" aria-label="Platform activity chart"></canvas>
            </div>
        </div>

        <div class="qb-card p-5 lg:col-span-4">
            <h2 class="text-base font-bold text-white">Quick Administration</h2>
            <p class="mt-1 text-xs text-slate-400">Jump directly into protected management tools.</p>

            <div class="mt-4 space-y-2.5">
                <a href="{{ route('admin.task-reviews.index') }}" class="qb-btn-teal w-full justify-between">
                    <span class="inline-flex items-center gap-2">
                        <x-icon name="check" class="h-4 w-4" />
                        <span>Review Submitted Tasks</span>
                    </span>
                    <span class="rounded-full bg-slate-950/50 px-2 py-0.5 text-xs font-bold">{{ $metrics['tasks_pending_review'] }}</span>
                </a>
                <a href="{{ route('admin.quests.create') }}" class="qb-btn-primary w-full justify-start">
                    <x-icon name="plus" class="h-4 w-4" />
                    <span>Create New Challenge</span>
                </a>
                <a href="{{ route('admin.achievements.create') }}" class="qb-btn-secondary w-full justify-start">
                    <x-icon name="trophy" class="h-4 w-4 text-amber-400" />
                    <span>Add Achievement Definition</span>
                </a>
                <a href="{{ route('admin.users.index') }}" class="qb-btn-secondary w-full justify-start">
                    <x-icon name="users" class="h-4 w-4 text-blue-400" />
                    <span>Manage Users &amp; Roles</span>
                </a>
                <a href="{{ route('admin.settings.edit') }}" class="qb-btn-secondary w-full justify-start">
                    <x-icon name="cog" class="h-4 w-4 text-teal-400" />
                    <span>Configure Task XP Rewards</span>
                </a>
                <a href="{{ route('admin.audit-logs.index') }}" class="qb-btn-secondary w-full justify-start">
                    <x-icon name="clipboard" class="h-4 w-4 text-slate-300" />
                    <span>Inspect Security Audit Logs</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Recent Audit Logs -->
    <div class="qb-card mt-6 overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-800 px-5 py-4">
            <h2 class="text-base font-bold text-white">Recent Moderation &amp; Audit Events</h2>
            <a href="{{ route('admin.audit-logs.index') }}" class="text-xs font-medium text-blue-400 hover:text-blue-300">Full audit log →</a>
        </div>

        @if ($recentLogs->isEmpty())
            <p class="p-5 text-sm text-slate-400">No audit events recorded yet.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-800 text-left text-sm">
                    <thead class="bg-slate-900/60 text-xs uppercase text-slate-400">
                        <tr>
                            <th class="px-5 py-3">Action</th>
                            <th class="px-5 py-3">Actor</th>
                            <th class="px-5 py-3">Details</th>
                            <th class="px-5 py-3">Timestamp (UTC)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @foreach ($recentLogs as $log)
                            <tr>
                                <td class="px-5 py-3 font-mono text-xs text-blue-300">{{ $log->action }}</td>
                                <td class="px-5 py-3 text-slate-200">{{ $log->actor?->username ? '@'.$log->actor->username : 'System' }}</td>
                                <td class="px-5 py-3 text-xs text-slate-400">
                                    {{ $log->metadata ? \Illuminate\Support\Str::limit(json_encode($log->metadata), 90) : '—' }}
                                </td>
                                <td class="px-5 py-3 text-xs text-slate-400">{{ $log->created_at?->format('M j, Y H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const canvas = document.getElementById('adminActivityChart');
            if (!canvas || !window.Chart) return;
            const d = @js($chartData);
            new window.Chart(canvas, {
                type: 'line',
                data: {
                    labels: d.labels,
                    datasets: [
                        {
                            label: 'XP Awarded',
                            data: d.xp,
                            borderColor: '#3b82f6',
                            backgroundColor: 'rgba(59, 130, 246, 0.15)',
                            fill: true,
                            tension: 0.3,
                            yAxisID: 'y',
                        },
                        {
                            label: 'Tasks Completed',
                            data: d.tasks,
                            borderColor: '#14b8a6',
                            backgroundColor: 'rgba(20, 184, 166, 0.12)',
                            fill: false,
                            tension: 0.3,
                            yAxisID: 'y1',
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { labels: { color: '#cbd5e1' } }
                    },
                    scales: {
                        x: { ticks: { color: '#94a3b8' }, grid: { display: false } },
                        y: {
                            type: 'linear',
                            position: 'left',
                            beginAtZero: true,
                            ticks: { color: '#93c5fd', precision: 0 },
                            grid: { color: 'rgba(148, 163, 184, 0.1)' }
                        },
                        y1: {
                            type: 'linear',
                            position: 'right',
                            beginAtZero: true,
                            ticks: { color: '#5eead4', precision: 0 },
                            grid: { drawOnChartArea: false }
                        }
                    }
                }
            });
        });
    </script>
</x-app-layout>
