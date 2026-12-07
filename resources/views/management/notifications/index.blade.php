@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
    <div class="section-title">
        <div>
            <h2>Notifications</h2>
            <p class="muted small">Updates about RFQs, approvals and purchase orders.</p>
        </div>
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button class="btn btn-sm btn-outline" type="submit">Mark all as read</button>
        </form>
    </div>

    <div class="card">
        @if ($notifications->isEmpty())
            <div class="empty">
                <h3>No notifications</h3>
                <p>You will see procurement updates here as they happen.</p>
            </div>
        @else
            <div class="stack-sm">
                @foreach ($notifications as $notification)
                    <div class="notification-row {{ $notification->read_at ? '' : 'is-unread' }}">
                        <div>
                            <strong>{{ $notification->title }}</strong>
                            <div class="small">{{ $notification->message }}</div>
                            <div class="muted small">{{ $notification->created_at->format('M d, Y h:i A') }}</div>
                        </div>
                        @if (! $notification->read_at)
                            <form method="POST" action="{{ route('notifications.read', $notification) }}">
                                @csrf
                                <button class="btn btn-sm btn-ghost" type="submit">Mark read</button>
                            </form>
                        @else
                            <span class="badge badge-draft">Read</span>
                        @endif
                    </div>
                @endforeach
            </div>
            @include('partials.pagination', ['paginator' => $notifications])
        @endif
    </div>
@endsection
