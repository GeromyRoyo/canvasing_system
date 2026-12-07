@extends('layouts.app')

@section('title', $user->exists ? 'Edit account' : 'Create account')

@section('actions')
    <a class="btn btn-outline" href="{{ route('admin.users.index') }}">&larr; Back to accounts</a>
@endsection

@section('content')
    <div @class(['split' => $user->exists])>
        <div class="card">
            <div class="card-head">
                <div>
                    <h2>{{ $user->exists ? 'Account details' : 'New account' }}</h2>
                    <p>
                        {{ $user->exists
                            ? 'Update the profile, role or password. Leave the password blank to keep the current one.'
                            : 'The member will sign in with this email and password. Share it with them securely.' }}
                    </p>
                </div>
            </div>

            <form
                method="POST"
                action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}"
                class="card-body stack"
            >
                @csrf
                @if ($user->exists)
                    @method('PUT')
                @endif

                <div class="grid grid-2">
                    <div class="field">
                        <label for="name">Full name</label>
                        <input class="input" id="name" name="name" value="{{ old('name', $user->name) }}" required>
                    </div>

                    <div class="field">
                        <label for="email">Email address</label>
                        <input class="input" id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required>
                    </div>
                </div>

                <div @class(['grid', 'grid-2' => $user->exists])>
                    <div class="field">
                        <label for="phone">Phone (optional)</label>
                        <input class="input" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="09xx xxx xxxx">
                    </div>

                    @if ($user->exists)
                        <div class="field">
                            <label for="role">Role</label>
                            <select class="select" id="role" name="role" required>
                                @foreach (\App\Enums\UserRole::options() as $value => $label)
                                    <option value="{{ $value }}" @selected(old('role', $user->role?->value ?? 'member') === $value)>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>

                @unless ($user->exists)
                    <p class="hint">New accounts are always created with the <strong>Member</strong> role.</p>
                @endunless

                <div class="divider"></div>

                <div class="grid grid-2">
                    <div class="field">
                        <label for="password">
                            Password {{ $user->exists ? '(leave blank to keep)' : '' }}
                        </label>
                        <input
                            class="input"
                            id="password"
                            type="password"
                            name="password"
                            autocomplete="new-password"
                            @if (! $user->exists) required @endif
                        >
                    </div>

                    <div class="field">
                        <label for="password_confirmation">Confirm password</label>
                        <input class="input" id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password">
                    </div>
                </div>

                <label class="checkbox-line">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active ?? true))>
                    Account is active and can sign in
                </label>

                <div class="form-actions">
                    <button class="btn btn-primary" type="submit">
                        {{ $user->exists ? 'Save changes' : 'Create account' }}
                    </button>
                    <a class="btn btn-ghost" href="{{ route('admin.users.index') }}">Cancel</a>
                </div>
            </form>
        </div>

        @if ($user->exists)
            <aside class="stack">
                <div class="card">
                    <div class="card-head">
                        <h2>Account info</h2>
                    </div>
                    <div class="card-body stack-sm small">
                        <div class="row-between">
                            <span class="muted">Created</span>
                            <strong>{{ $user->created_at?->format('M d, Y g:i A') }}</strong>
                        </div>
                        <div class="row-between">
                            <span class="muted">Canvasses</span>
                            <strong>{{ $user->canvasses()->count() }}</strong>
                        </div>
                        <div class="row-between">
                            <span class="muted">Last updated</span>
                            <strong>{{ $user->updated_at?->diffForHumans() }}</strong>
                        </div>
                    </div>
                </div>
            </aside>
        @endif
    </div>
@endsection
