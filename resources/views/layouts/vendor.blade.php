<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Vendor portal') · {{ config('canvass.org_name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('head')
</head>
<body class="app-body">
    @php($user = auth()->user())

    <div class="shell">
        <aside class="sidebar">
            <a class="brand" href="{{ route('vendor.dashboard') }}">
                <span class="brand-mark">V</span>
                <span class="brand-text">
                    <strong>Vendor Portal</strong>
                    <span>{{ $user->supplier?->displayName() ?? 'No supplier linked' }}</span>
                </span>
            </a>

            <nav class="nav" aria-label="Vendor navigation">
                <span class="nav-label">Workspace</span>
                <a class="nav-link {{ request()->routeIs('vendor.dashboard') ? 'is-active' : '' }}" href="{{ route('vendor.dashboard') }}">
                    <span class="nav-dot"></span> My RFQs
                </a>
                <a class="nav-link {{ request()->routeIs('notifications.*') ? 'is-active' : '' }}" href="{{ route('notifications.index') }}">
                    <span class="nav-dot"></span> Notifications
                </a>
            </nav>

            <div class="sidebar-foot">
                <div class="user-chip">
                    <span class="avatar">{{ $user->initials() }}</span>
                    <span class="user-meta">
                        <strong>{{ $user->name }}</strong>
                        <span>Vendor</span>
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
                    <p class="topbar-eyebrow">Supplier workspace</p>
                    <h1 class="topbar-title">@yield('title', 'Vendor portal')</h1>
                </div>
            </header>

            <div class="content">
                @include('partials.flash')
                @yield('content')
            </div>
        </main>
    </div>

    @stack('scripts')
</body>
</html>
