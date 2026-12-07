@extends('layouts.app')

@section('title', 'Audit logs')

@section('content')
    <div class="section-title">
        <div>
            <h2>Audit trail</h2>
            <p class="muted small">Append-only record of procurement actions. Entries cannot be edited or removed.</p>
        </div>
    </div>

    <div class="card" style="margin-bottom: 16px;">
        <form class="filter-bar" method="GET" action="{{ route('audit-logs.index') }}">
            <div class="field is-grow">
                <label for="action">Action</label>
                <input class="input" type="text" id="action" name="action" value="{{ $action }}"
                    list="auditActions" placeholder="e.g. approval.approved">
                <datalist id="auditActions">
                    @foreach ($actions as $option)
                        <option value="{{ $option }}"></option>
                    @endforeach
                </datalist>
            </div>
            <div class="field">
                <label for="user_id">User</label>
                <select class="select" id="user_id" name="user_id">
                    <option value="">All users</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected($userId === $user->id)>{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="from">From</label>
                <input class="input" type="date" id="from" name="from" value="{{ $from }}">
            </div>
            <div class="field">
                <label for="to">To</label>
                <input class="input" type="date" id="to" name="to" value="{{ $to }}">
            </div>
            <button class="btn btn-dark" type="submit">Filter</button>
        </form>
    </div>

    <div class="card">
        @if ($logs->isEmpty())
            <div class="empty">
                <h3>No audit entries found</h3>
                <p>Adjust the filters or try again after recording a procurement action.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date &amp; time</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Record</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td class="small">{{ $log->created_at->format('M d, Y h:i A') }}</td>
                                <td class="small">
                                    <strong>{{ $log->user_name }}</strong>
                                    @if ($log->user_role)<br><span class="muted">{{ $log->user_role }}</span>@endif
                                </td>
                                <td class="small"><span class="chip">{{ $log->action }}</span></td>
                                <td class="small muted">
                                    {{ $log->auditable_type ? class_basename($log->auditable_type).' #'.$log->auditable_id : '—' }}
                                </td>
                                <td><a href="{{ route('audit-logs.show', $log) }}">View</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $logs])
        @endif
    </div>
@endsection
