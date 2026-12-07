<?php

namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $action = trim((string) $request->query('action', ''));
        $userId = (int) $request->query('user_id', 0);
        $from = trim((string) $request->query('from', ''));
        $to = trim((string) $request->query('to', ''));

        $logs = AuditLog::query()
            ->with('user')
            ->when($action !== '', fn ($query) => $query->where('action', 'like', '%'.$action.'%'))
            ->when($userId > 0, fn ($query) => $query->where('user_id', $userId))
            ->when($from !== '', fn ($query) => $query->whereDate('created_at', '>=', $from))
            ->when($to !== '', fn ($query) => $query->whereDate('created_at', '<=', $to))
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        $users = User::query()->orderBy('name')->get(['id', 'name']);
        $actions = AuditLog::query()
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        return view('management.audit-logs.index', compact(
            'logs', 'users', 'actions', 'action', 'userId', 'from', 'to',
        ));
    }

    public function show(AuditLog $auditLog): View
    {
        $auditLog->load('user');

        return view('management.audit-logs.show', compact('auditLog'));
    }
}
