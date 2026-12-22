@extends('layouts.app')

@section('title', $user ? 'Edit User' : 'Add User')

@section('actions')
    <a class="btn btn-outline" href="{{ route('admin.users.index') }}">Back to accounts</a>
@endsection

@section('content')
    <form method="POST" action="{{ $user ? route('admin.users.update', $user) : route('admin.users.store') }}">
        @csrf
        @if ($user)
            @method('PUT')
        @endif

        <div class="split">
            <section class="card">
                <div class="card-head">
                    <div>
                        <h2>{{ $user ? 'Account details' : 'New user account' }}</h2>
                        <p>Accounts are created by administrators. There is no public registration.</p>
                    </div>
                </div>
                <div class="card-body grid grid-2">
                    <div class="field">
                        <label for="name">Full name</label>
                        <input class="input" type="text" id="name" name="name" value="{{ old('name', $user?->name) }}" required maxlength="255">
                    </div>
                    <div class="field">
                        <label for="email">Email address</label>
                        <input class="input" type="email" id="email" name="email" value="{{ old('email', $user?->email) }}" required maxlength="255">
                    </div>
                    <div class="field">
                        <label for="position">Position</label>
                        <input class="input" type="text" id="position" name="position" value="{{ old('position', $user?->position) }}" maxlength="255">
                    </div>
                    <div class="field">
                        <label for="phone">Contact number</label>
                        <input class="input" type="text" id="phone" name="phone" value="{{ old('phone', $user?->phone) }}" maxlength="40">
                    </div>
                    <div class="field">
                        <label for="role">Role</label>
                        <select class="select" id="role" name="role" required>
                            @foreach (\App\Enums\UserRole::options() as $value => $label)
                                <option value="{{ $value }}" @selected(old('role', $user?->role?->value ?? 'employee') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="supplier_id">Linked supplier store</label>
                        <select class="select" id="supplier_id" name="supplier_id">
                            <option value="">Not applicable</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" @selected((int) old('supplier_id', $user?->supplier_id) === (int) $supplier->id)>{{ $supplier->name }}</option>
                            @endforeach
                        </select>
                        <p class="hint" id="supplierHint">Required when the role is Supplier.</p>
                    </div>
                    <div class="field">
                        <label for="password">Password {{ $user ? '(leave blank to keep current)' : '' }}</label>
                        <input class="input" type="password" id="password" name="password" {{ $user ? '' : 'required' }} minlength="8" autocomplete="new-password">
                    </div>
                    <div class="field">
                        <label for="password_confirmation">Confirm password</label>
                        <input class="input" type="password" id="password_confirmation" name="password_confirmation" {{ $user ? '' : 'required' }} minlength="8" autocomplete="new-password">
                    </div>
                    <label class="checkbox-line" style="grid-column:1/-1;">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user?->is_active ?? true))>
                        Account is active and may sign in
                    </label>
                </div>
                <div class="card-foot">
                    <div class="form-actions">
                        <button class="btn btn-primary" type="submit">{{ $user ? 'Save changes' : 'Create account' }}</button>
                        <a class="btn btn-ghost" href="{{ route('admin.users.index') }}">Cancel</a>
                    </div>
                </div>
            </section>

            <aside class="stack side-panel">
                <section class="card">
                    <div class="card-head"><h2>Roles</h2></div>
                    <div class="card-body stack-sm">
                        <p class="small"><strong>Employee</strong> creates requests, compares quotations, selects suppliers, and generates reports.</p>
                        <p class="small"><strong>Organization Head</strong> has oversight access to all canvassing requests and reports.</p>
                        <p class="small"><strong>Administrator</strong> manages users, suppliers, and supplier products.</p>
                        <p class="small"><strong>Supplier</strong> accesses only the RFQs assigned to the linked supplier store.</p>
                    </div>
                </section>
            </aside>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        (function () {
            const role = document.getElementById('role');
            const supplier = document.getElementById('supplier_id');
            const hint = document.getElementById('supplierHint');

            function sync() {
                const isSupplier = role.value === 'supplier';
                supplier.disabled = !isSupplier;
                supplier.required = isSupplier;
                hint.textContent = isSupplier
                    ? 'Required when the role is Supplier.'
                    : 'Only used for supplier portal accounts.';
            }

            role.addEventListener('change', sync);
            sync();
        })();
    </script>
@endpush
