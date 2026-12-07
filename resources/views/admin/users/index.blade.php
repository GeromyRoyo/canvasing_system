@extends('layouts.app')

@section('title', 'Accounts')

@section('actions')
    <a class="btn btn-primary" href="{{ route('admin.users.create') }}">+ New account</a>
@endsection

@section('content')
    <div class="page-head">
        <div>
            <h2>Member and head accounts</h2>
            <p>Only heads can create accounts. There is no public registration.</p>
        </div>
    </div>

    <div class="card">
        <form class="filter-bar" method="GET" action="{{ route('admin.users.index') }}">
            <div class="field is-grow">
                <label for="q">Search</label>
                <input class="input" id="q" name="q" type="search" value="{{ $term }}" placeholder="Name or email…">
            </div>

            <div class="field">
                <label for="role">Role</label>
                <select class="select" id="role" name="role">
                    <option value="">All roles</option>
                    @foreach (\App\Enums\UserRole::options() as $value => $label)
                        <option value="{{ $value }}" @selected($role === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <button class="btn btn-dark" type="submit">Filter</button>

            @if ($term !== '' || $role !== '')
                <a class="btn btn-ghost" href="{{ route('admin.users.index') }}">Clear</a>
            @endif
        </form>

        @if ($users->isEmpty())
            <div class="empty">
                <h3>No accounts found</h3>
                <p>Create the first member account so your team can start canvassing.</p>
                <a class="btn btn-primary" href="{{ route('admin.users.create') }}">Create account</a>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Account</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Canvasses</th>
                            <th>Created</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $member)
                            <tr>
                                <td>
                                    <div class="row" style="gap: 10px; flex-wrap: nowrap;">
                                        <span class="avatar avatar-lg">{{ $member->initials() }}</span>
                                        <div class="cell-main">
                                            <strong>{{ $member->name }}</strong>
                                            <span>{{ $member->email }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-{{ $member->role->value }}">{{ $member->role->label() }}</span>
                                </td>
                                <td>
                                    <span class="badge badge-{{ $member->is_active ? 'active' : 'inactive' }}">
                                        {{ $member->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td>{{ $member->canvasses_count }}</td>
                                <td class="small muted nowrap">{{ $member->created_at?->format('M d, Y') }}</td>
                                <td>
                                    <div class="table-actions">
                                        <a class="btn btn-sm btn-outline" href="{{ route('admin.users.edit', $member) }}">Edit</a>

                                        @if (! $member->is(auth()->user()))
                                            <form method="POST" action="{{ route('admin.users.toggle', $member) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button class="btn btn-sm btn-ghost {{ $member->is_active ? 'text-danger' : 'text-success' }}" type="submit">
                                                    {{ $member->is_active ? 'Deactivate' : 'Activate' }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $users->links() }}
        @endif
    </div>
@endsection
