<x-app-layout title="Admin · Users">
    <form method="GET" action="{{ route('admin.users.index') }}" class="qb-card mb-6 p-4">
        <div class="grid gap-3 sm:grid-cols-4">
            <input type="text" name="q" value="{{ $search }}" placeholder="Search name, username, email..." class="qb-input text-xs sm:col-span-2">

            <select name="role" class="qb-input text-xs">
                <option value="">All roles</option>
                @foreach (\App\Enums\UserRole::cases() as $r)
                    <option value="{{ $r->value }}" @selected($role === $r->value)>{{ $r->label() }}</option>
                @endforeach
            </select>

            <div class="flex gap-2">
                <select name="active" class="qb-input text-xs">
                    <option value="">Any status</option>
                    <option value="1" @selected($active === '1')>Active</option>
                    <option value="0" @selected($active === '0')>Deactivated</option>
                </select>
                <button type="submit" class="qb-btn-primary shrink-0 px-3 text-xs">Filter</button>
            </div>
        </div>
    </form>

    <div class="qb-card overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-800 text-left text-sm">
            <thead class="bg-slate-900/60 text-xs uppercase text-slate-400">
                <tr>
                    <th class="px-5 py-3.5">User</th>
                    <th class="px-5 py-3.5">Role</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5">Progression</th>
                    <th class="px-5 py-3.5">Tasks</th>
                    <th class="px-5 py-3.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/80">
                @forelse ($users as $u)
                    <tr class="hover:bg-slate-800/30">
                        <td class="px-5 py-3.5">
                            <div class="font-semibold text-white">{{ $u->name }}</div>
                            <div class="text-xs text-slate-400">{{ '@' . $u->username }} · {{ $u->email }}</div>
                        </td>
                        <td class="px-5 py-3.5">
                            <span class="rounded border px-2 py-0.5 text-xs font-semibold {{ $u->isAdmin() ? 'border-amber-500/40 bg-amber-500/15 text-amber-300' : 'border-slate-700 bg-slate-800 text-slate-300' }}">
                                {{ $u->role->label() }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5">
                            <span class="rounded border px-2 py-0.5 text-xs font-semibold {{ $u->is_active ? 'border-teal-500/40 bg-teal-500/15 text-teal-300' : 'border-rose-500/40 bg-rose-500/15 text-rose-300' }}">
                                {{ $u->is_active ? 'Active' : 'Deactivated' }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-xs">
                            <div class="font-semibold text-amber-300">LVL {{ $u->computed_level }}</div>
                            <div class="text-slate-400">{{ number_format($u->total_xp) }} XP</div>
                        </td>
                        <td class="px-5 py-3.5 text-xs text-slate-300">
                            {{ $u->completed_tasks_count }} / {{ $u->tasks_count }} done
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <a href="{{ route('admin.users.show', $u) }}" class="qb-btn-secondary px-3 py-1.5 text-xs">Manage</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-8 text-center text-slate-400">No users matched your filters.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-5">{{ $users->links() }}</div>
</x-app-layout>
