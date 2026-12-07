@extends('layouts.app')

@section('title', 'Audit entry #'.$auditLog->id)

@section('actions')
    <a class="btn btn-outline" href="{{ route('audit-logs.index') }}">&larr; All audit logs</a>
@endsection

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $auditLog->action }}</h2>
            <p>{{ $auditLog->created_at->format('F d, Y h:i A') }} &middot; {{ $auditLog->user_name }}</p>
        </div>
        <span class="badge badge-draft">Read only</span>
    </div>

    <div class="split">
        <div class="stack">
            <div class="card">
                <div class="card-head"><h2>Record details</h2></div>
                <div class="card-body stack-sm small">
                    <div class="row-between"><span class="muted">User</span><strong>{{ $auditLog->user_name }}</strong></div>
                    <div class="row-between"><span class="muted">Role</span><strong>{{ $auditLog->user_role ?: '—' }}</strong></div>
                    <div class="row-between"><span class="muted">Action</span><strong>{{ $auditLog->action }}</strong></div>
                    <div class="row-between"><span class="muted">Affected record</span><strong>{{ $auditLog->auditable_type ?: '—' }} #{{ $auditLog->auditable_id ?: '—' }}</strong></div>
                    <div class="row-between"><span class="muted">Transaction</span><strong>{{ $auditLog->transaction_type ?: '—' }} #{{ $auditLog->transaction_id ?: '—' }}</strong></div>
                    <div class="row-between"><span class="muted">IP address</span><strong>{{ $auditLog->ip_address ?: '—' }}</strong></div>
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h2>Previous values</h2></div>
                <div class="card-body">
                    <pre class="json-block">{{ json_encode($auditLog->previous_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '—' }}</pre>
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h2>New values</h2></div>
                <div class="card-body">
                    <pre class="json-block">{{ json_encode($auditLog->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '—' }}</pre>
                </div>
            </div>
        </div>

        <aside class="stack side-panel">
            <div class="card">
                <div class="card-head"><h2>User agent</h2></div>
                <div class="card-body small muted">{{ $auditLog->user_agent ?: 'Not recorded' }}</div>
            </div>
        </aside>
    </div>
@endsection
