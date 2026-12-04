<x-app-layout title="Admin · Audit Logs">
    <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="qb-card mb-6 flex flex-wrap items-center gap-3 p-4">
        <select name="action" class="qb-input max-w-xs text-xs">
            <option value="">All event actions</option>
            @foreach ($distinctActions as $act)
                <option value="{{ $act }}" @selected($actionFilter === $act)>{{ $act }}</option>
            @endforeach
        </select>
        <button type="submit" class="qb-btn-primary py-2 text-xs">Filter</button>
        @if ($actionFilter !== '')
            <a href="{{ route('admin.audit-logs.index') }}" class="qb-btn-secondary py-2 text-xs">Reset</a>
        @endif
    </form>

    <div class="qb-card overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-800 text-left text-sm">
            <thead class="bg-slate-900/60 text-xs uppercase text-slate-400">
                <tr>
                    <th class="px-5 py-3.5">Action</th>
                    <th class="px-5 py-3.5">Actor</th>
                    <th class="px-5 py-3.5">Subject</th>
                    <th class="px-5 py-3.5">Metadata</th>
                    <th class="px-5 py-3.5">IP</th>
                    <th class="px-5 py-3.5">Timestamp (UTC)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/80">
                @forelse ($logs as $log)
                    <tr>
                        <td class="px-5 py-3 font-mono text-xs text-blue-300">{{ $log->action }}</td>
                        <td class="px-5 py-3 text-slate-200">{{ $log->actor?->username ? '@'.$log->actor->username : 'System' }}</td>
                        <td class="px-5 py-3 text-xs text-slate-400">
                            {{ $log->subject_type ? class_basename($log->subject_type).($log->subject_id ? ' #'.$log->subject_id : '') : '—' }}
                        </td>
                        <td class="max-w-md px-5 py-3 font-mono text-[11px] text-slate-400">
                            {{ $log->metadata ? json_encode($log->metadata) : '—' }}
                        </td>
                        <td class="px-5 py-3 text-xs text-slate-500">{{ $log->ip_address ?? '—' }}</td>
                        <td class="px-5 py-3 text-xs text-slate-400">{{ $log->created_at?->format('M j, Y H:i:s') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-8 text-center text-slate-400">No audit entries found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-5">{{ $logs->links() }}</div>
</x-app-layout>
