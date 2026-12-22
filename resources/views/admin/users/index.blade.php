@extends('layouts.app')

@section('title', 'User Accounts')

@section('actions')
    <a class="btn btn-primary" href="{{ route('admin.users.create') }}">Add user</a>
@endsection

@section('content')
    <div class="page-head">
        <div>
            <h2>User account management</h2>
            <p>Manage employees, organization heads, administrators, and supplier portal accounts.</p>
        </div>
    </div>

    <div class="card">
        <form class="filter-bar" method="GET" action="{{ route('admin.users.index') }}">
            <div class="field is-grow">
                <label for="q">Search</label>
                <input class="input" type="search" id="q" name="q" value="{{ request('q') }}" placeholder="Name, email, or position">
            </div>
            <div class="field">
                <label for="role">Role</label>
                <select class="select" id="role" name="role">
                    <option value="">All roles</option>
                    @foreach (\App\Enums\UserRole::options() as $value => $label)
                        <option value="{{ $value }}" @selected(request('role') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Filter</button>
            <a class="btn btn-outline" href="{{ route('admin.users.index') }}">Reset</a>
        </form>

        @if ($users->isEmpty())
            <div class="empty">
                <h3>No users found</h3>
                <p>Adjust the filters or create a new account.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Role</th>
                            <th>Position</th>
                            <th>Supplier link</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th class="right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $account)
                            <tr>
                                <td>
                                    <div class="cell-main">
                                        <strong>{{ $account->name }}</strong>
                                        <span>{{ $account->email }}</span>
                                    </div>
                                </td>
                                <td><span class="badge {{ $account->role->badgeClass() }}">{{ $account->role->label() }}</span></td>
                                <td class="small">{{ $account->position ?: '—' }}</td>
                                <td class="small">{{ $account->supplier?->name ?: '—' }}</td>
                                <td><span class="badge {{ $account->is_active ? 'badge-active' : 'badge-inactive' }}">{{ $account->is_active ? 'Active' : 'Inactive' }}</span></td>
                                <td class="small nowrap">{{ $account->created_at->format('M j, Y') }}</td>
                                <td>
                                    <div class="table-actions">
                                        <a class="btn btn-sm btn-outline" href="{{ route('admin.users.edit', $account) }}">Edit</a>
                                        @if ((int) $account->id !== (int) auth()->id())
                                            <form method="POST" action="{{ route('admin.users.toggle', $account) }}" onsubmit="return confirm('{{ $account->is_active ? 'Deactivate' : 'Activate' }} this account?');">
                                                @csrf
                                                <button class="btn btn-sm {{ $account->is_active ? 'btn-danger' : 'btn-primary' }}" type="submit">{{ $account->is_active ? 'Deactivate' : 'Activate' }}</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @include('partials.pagination', ['paginator' => $users])
        @endif
    </div>
@endsection
