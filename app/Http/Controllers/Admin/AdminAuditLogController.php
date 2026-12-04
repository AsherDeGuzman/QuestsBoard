<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminAuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $actionFilter = trim((string) $request->query('action', ''));

        $logs = AuditLog::query()
            ->with('actor')
            ->when($actionFilter !== '', fn ($q) => $q->where('action', 'like', "%{$actionFilter}%"))
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        $distinctActions = AuditLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        return view('admin.audit-logs.index', compact('logs', 'actionFilter', 'distinctActions'));
    }
}
