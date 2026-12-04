<x-app-layout :title="'Manage User · '.$user->name">
    <div class="mb-5">
        <a href="{{ route('admin.users.index') }}" class="text-sm text-slate-400 hover:text-white">← Back to Users</a>
    </div>

    <div class="grid gap-6 lg:grid-cols-12">
        <!-- Left: Summary + Protected Admin Actions -->
        <div class="space-y-6 lg:col-span-5">
            <div class="qb-card p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-bold text-white">{{ $user->name }}</h2>
                        <p class="text-sm text-slate-400">{{ '@' . $user->username }}</p>
                        <p class="mt-1 text-xs text-slate-400">{{ $user->email }} · TZ: {{ $user->timezone }}</p>
                    </div>
                    <span class="rounded border px-2.5 py-0.5 text-xs font-semibold {{ $user->is_active ? 'border-teal-500/40 bg-teal-500/15 text-teal-300' : 'border-rose-500/40 bg-rose-500/15 text-rose-300' }}">
                        {{ $user->is_active ? 'Active' : 'Deactivated' }}
                    </span>
                </div>

                <div class="mt-5 grid grid-cols-2 gap-3 text-center">
                    <div class="rounded-xl border border-slate-800 bg-slate-900/70 p-3">
                        <div class="text-xs text-slate-400">Level</div>
                        <div class="text-xl font-bold text-amber-300">{{ $levelProgress['level'] }}</div>
                    </div>
                    <div class="rounded-xl border border-slate-800 bg-slate-900/70 p-3">
                        <div class="text-xs text-slate-400">Total XP</div>
                        <div class="text-xl font-bold text-teal-300">{{ number_format($user->total_xp) }}</div>
                    </div>
                    <div class="rounded-xl border border-slate-800 bg-slate-900/70 p-3">
                        <div class="text-xs text-slate-400">Tasks Done</div>
                        <div class="text-xl font-bold text-white">{{ $user->completed_tasks_count }} / {{ $user->tasks_count }}</div>
                    </div>
                    <div class="rounded-xl border border-slate-800 bg-slate-900/70 p-3">
                        <div class="text-xs text-slate-400">Achievements</div>
                        <div class="text-xl font-bold text-blue-300">{{ $user->user_achievements_count }}</div>
                    </div>
                </div>
            </div>

            <!-- Role & Status Controls -->
            <div class="qb-card space-y-5 p-6">
                <h3 class="text-sm font-semibold uppercase tracking-wider text-slate-300">Access &amp; Role Controls</h3>

                <form method="POST" action="{{ route('admin.users.role', $user) }}" class="space-y-3">
                    @csrf @method('PATCH')
                    <div>
                        <label for="role" class="qb-label">Account Role</label>
                        <select id="role" name="role" class="qb-input">
                            @foreach (\App\Enums\UserRole::cases() as $r)
                                <option value="{{ $r->value }}" @selected($user->role === $r)>{{ $r->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="qb-btn-primary w-full text-xs">Update Role (Logged)</button>
                </form>

                <div class="border-t border-slate-800 pt-4">
                    <form method="POST" action="{{ route('admin.users.toggle-active', $user) }}"
                          onsubmit="return confirm('Are you sure you want to {{ $user->is_active ? 'deactivate' : 'reactivate' }} this account?');">
                        @csrf @method('PATCH')
                        <button type="submit" class="{{ $user->is_active ? 'qb-btn-danger' : 'qb-btn-teal' }} w-full text-xs">
                            {{ $user->is_active ? 'Deactivate Account (Preserve History)' : 'Reactivate Account' }}
                        </button>
                    </form>
                </div>
            </div>

            <!-- Manual XP Adjustment -->
            <div class="qb-card p-6">
                <h3 class="text-sm font-semibold uppercase tracking-wider text-slate-300">Manual XP Ledger Adjustment</h3>
                <p class="mt-1 text-xs text-slate-400">Creates a compensating immutable XP entry and records an audit log.</p>

                <form method="POST" action="{{ route('admin.users.adjust-xp', $user) }}" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label for="amount" class="qb-label">XP Amount (positive or negative)</label>
                        <input id="amount" name="amount" type="number" required min="-10000" max="10000" class="qb-input" placeholder="e.g., 50 or -25">
                    </div>
                    <div>
                        <label for="reason" class="qb-label">Audit Reason <span class="text-rose-400">*</span></label>
                        <input id="reason" name="reason" type="text" required minlength="5" maxlength="200" class="qb-input" placeholder="Explain why this adjustment is being applied">
                    </div>
                    <button type="submit" class="qb-btn-secondary w-full text-xs">Record XP Adjustment</button>
                </form>
            </div>
        </div>

        <!-- Right: User XP Ledger -->
        <div class="lg:col-span-7">
            <div class="qb-card overflow-hidden">
                <div class="border-b border-slate-800 px-5 py-4">
                    <h3 class="text-base font-bold text-white">Immutable XP Ledger</h3>
                </div>
                @if ($xpHistory->isEmpty())
                    <p class="p-5 text-sm text-slate-400">No XP ledger entries for this user.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-800 text-left text-sm">
                            <thead class="bg-slate-900/60 text-xs uppercase text-slate-400">
                                <tr>
                                    <th class="px-4 py-3">Reason</th>
                                    <th class="px-4 py-3">Source</th>
                                    <th class="px-4 py-3 text-right">Amount</th>
                                    <th class="px-4 py-3">Date (UTC)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/80">
                                @foreach ($xpHistory as $tx)
                                    <tr>
                                        <td class="px-4 py-3 text-slate-200">{{ $tx->reason }}</td>
                                        <td class="px-4 py-3 text-xs text-slate-400">{{ $tx->source_type }}</td>
                                        <td class="px-4 py-3 text-right font-bold {{ $tx->amount >= 0 ? 'text-teal-300' : 'text-rose-300' }}">
                                            {{ $tx->amount >= 0 ? '+' : '' }}{{ $tx->amount }} XP
                                        </td>
                                        <td class="px-4 py-3 text-xs text-slate-400">{{ $tx->created_at?->format('M j, Y H:i') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
            <div class="mt-4">{{ $xpHistory->links() }}</div>
        </div>
    </div>
</x-app-layout>
