<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ config('canvass.org_name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('head')
</head>
<body class="app-body">
    @php
        $user = auth()->user();
    @endphp

    <div class="shell">
        <aside class="sidebar">
            <a class="brand" href="{{ route($user->isSupplier() ? 'portal.dashboard' : 'dashboard') }}">
                <span class="brand-mark">C</span>
                <span class="brand-text">
                    <strong>Canvass</strong>
                    <span>Procurement</span>
                </span>
            </a>

            <nav class="nav" aria-label="Main navigation">
                @if ($user->isSupplier())
                    <span class="nav-label">Supplier Portal</span>
                    <a class="nav-link {{ request()->routeIs('portal.dashboard', 'portal.rfq.*', 'portal.quote.*') ? 'is-active' : '' }}" href="{{ route('portal.dashboard') }}">
                        <span class="nav-dot"></span> Assigned RFQs
                    </a>
                    <a class="nav-link {{ request()->routeIs('portal.items.*') ? 'is-active' : '' }}" href="{{ route('portal.items.index') }}">
                        <span class="nav-dot"></span> Items &amp; Supplies
                    </a>
                    <span class="nav-label">Account</span>
                    <div class="nav-link" style="cursor:default;">
                        <span class="nav-dot"></span> {{ $user->supplier?->name ?? 'Supplier' }}
                    </div>
                @else
                    <span class="nav-label">Workspace</span>
                    <a class="nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}" href="{{ route('dashboard') }}">
                        <span class="nav-dot"></span> Dashboard
                    </a>
                    <a class="nav-link {{ request()->routeIs('canvassing.*') ? 'is-active' : '' }}" href="{{ route('canvassing.index') }}">
                        <span class="nav-dot"></span> Canvassing Requests
                    </a>
                    @php($readyToCanvassCount = \App\Models\CanvassingRequest::forUser($user)->where('status', \App\Enums\CanvassingStatus::QuotationsReceived)->count())
                    <a class="nav-link {{ request()->routeIs('canvass.index') ? 'is-active' : '' }}" href="{{ route('canvass.index') }}">
                        <span class="nav-dot"></span> Canvass
                        @if ($readyToCanvassCount > 0)
                            <span class="badge badge-approved">{{ $readyToCanvassCount }}</span>
                        @endif
                    </a>

                    <span class="nav-label">Registry</span>
                    <a class="nav-link {{ request()->routeIs('suppliers.*') ? 'is-active' : '' }}" href="{{ route('suppliers.index') }}">
                        <span class="nav-dot"></span> Suppliers
                    </a>

                    @if ($user->isAdmin())
                        <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}" href="{{ route('admin.users.index') }}">
                            <span class="nav-dot"></span> User Accounts
                        </a>
                    @endif
                @endif
            </nav>

            <div class="sidebar-foot">
                <div class="user-chip">
                    <span class="avatar">{{ $user->initials() }}</span>
                    <span class="user-meta">
                        <strong>{{ $user->name }}</strong>
                        <span>{{ $user->role->label() }}</span>
                    </span>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="logout-btn">Sign out</button>
                </form>
            </div>
        </aside>

        <main class="main">
            <header class="topbar">
                <div>
                    <p class="topbar-eyebrow">{{ $user->isSupplier() ? 'Supplier portal' : $user->role->label().' workspace' }}</p>
                    <h1 class="topbar-title">@yield('title', 'Dashboard')</h1>
                </div>

                <div class="topbar-actions">
                    @yield('actions')
                </div>
            </header>

            <div class="content">
                @include('partials.flash')
                @include('partials.errors')

                @yield('content')
            </div>
        </main>
    </div>

    @stack('scripts')
</body>
</html>
