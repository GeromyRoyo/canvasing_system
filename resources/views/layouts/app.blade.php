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
    @php($user = auth()->user())

    <div class="shell">
        <aside class="sidebar">
            <a class="brand" href="{{ route('dashboard') }}">
                <span class="brand-mark">C</span>
                <span class="brand-text">
                    <strong>Canvass</strong>
                    <span>Procurement</span>
                </span>
            </a>

            <nav class="nav" aria-label="Main navigation">
                <span class="nav-label">Workspace</span>

                <a class="nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}" href="{{ route('dashboard') }}">
                    <span class="nav-dot"></span> Dashboard
                </a>

                @if ($user->canAny([\App\Support\Permissions::PURCHASE_REQUESTS_VIEW_OWN, \App\Support\Permissions::PURCHASE_REQUESTS_VIEW_ALL]))
                    <span class="nav-label">Procurement</span>
                    <a class="nav-link {{ request()->routeIs('purchase-requests.*') ? 'is-active' : '' }}" href="{{ route('purchase-requests.index') }}">
                        <span class="nav-dot"></span> Purchase requests
                    </a>
                @endif

                @if ($user->can(\App\Support\Permissions::SUPPLIERS_VIEW))
                    <a class="nav-link {{ request()->routeIs('suppliers.*') ? 'is-active' : '' }}" href="{{ route('suppliers.index') }}">
                        <span class="nav-dot"></span> Suppliers
                    </a>
                @endif

                @if ($user->can(\App\Support\Permissions::RFQS_VIEW))
                    <a class="nav-link {{ request()->routeIs('rfqs.*') ? 'is-active' : '' }}" href="{{ route('rfqs.index') }}">
                        <span class="nav-dot"></span> Request for Quotations
                    </a>
                @endif

                @if ($user->can(\App\Support\Permissions::QUOTATIONS_VIEW))
                    <a class="nav-link {{ request()->routeIs('quotations.*') ? 'is-active' : '' }}" href="{{ route('quotations.index') }}">
                        <span class="nav-dot"></span> Quotations
                    </a>
                @endif

                @if ($user->can(\App\Support\Permissions::ABSTRACTS_VIEW))
                    <a class="nav-link {{ request()->routeIs('abstracts.*') ? 'is-active' : '' }}" href="{{ route('abstracts.index') }}">
                        <span class="nav-dot"></span> Abstract of Canvass
                    </a>
                @endif

                @if ($user->can(\App\Support\Permissions::APPROVALS_VIEW))
                    <a class="nav-link {{ request()->routeIs('workflow-approvals.*') ? 'is-active' : '' }}" href="{{ route('workflow-approvals.index') }}">
                        <span class="nav-dot"></span> Approval workflow
                    </a>
                @endif

                @if ($user->can(\App\Support\Permissions::PURCHASE_ORDERS_VIEW))
                    <a class="nav-link {{ request()->routeIs('purchase-orders.*') ? 'is-active' : '' }}" href="{{ route('purchase-orders.index') }}">
                        <span class="nav-dot"></span> Purchase orders
                    </a>
                @endif

                <a class="nav-link {{ request()->routeIs('notifications.*') ? 'is-active' : '' }}" href="{{ route('notifications.index') }}">
                    <span class="nav-dot"></span> Notifications
                    @if (($unreadNotificationsCount ?? 0) > 0)
                        <span class="nav-count">{{ $unreadNotificationsCount }}</span>
                    @endif
                </a>

                @if ($user->can(\App\Support\Permissions::AUDIT_LOGS_VIEW))
                    <a class="nav-link {{ request()->routeIs('audit-logs.*') ? 'is-active' : '' }}" href="{{ route('audit-logs.index') }}">
                        <span class="nav-dot"></span> Audit logs
                    </a>
                @endif

                @if ($user->can(\App\Support\Permissions::REPORTS_VIEW))
                    <a class="nav-link {{ request()->routeIs('reports.*') ? 'is-active' : '' }}" href="{{ route('reports.index') }}">
                        <span class="nav-dot"></span> Reports
                    </a>
                @endif

                @if ($user->isHead())
                    <a class="nav-link {{ request()->routeIs('requests.*') ? 'is-active' : '' }}" href="{{ route('requests.index') }}">
                        <span class="nav-dot"></span> Requests
                        @if (($openRequestsCount ?? 0) > 0)
                            <span class="nav-count">{{ $openRequestsCount }}</span>
                        @endif
                    </a>
                    <a class="nav-link {{ request()->routeIs('approvals.*') ? 'is-active' : '' }}" href="{{ route('approvals.index') }}">
                        <span class="nav-dot"></span> Approvals
                        @if (($pendingApprovalsCount ?? 0) > 0)
                            <span class="nav-count">{{ $pendingApprovalsCount }}</span>
                        @endif
                    </a>
                    <a class="nav-link {{ request()->routeIs('canvasses.*') ? 'is-active' : '' }}" href="{{ route('canvasses.index') }}">
                        <span class="nav-dot"></span> All canvasses
                    </a>

                    <span class="nav-label">Management</span>
                    <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'is-active' : '' }}" href="{{ route('admin.users.index') }}">
                        <span class="nav-dot"></span> Accounts
                    </a>
                @else
                    <a class="nav-link {{ request()->routeIs('canvass.create', 'canvass.item') ? 'is-active' : '' }}" href="{{ route('canvass.create') }}">
                        <span class="nav-dot"></span> New canvass
                    </a>
                    <a class="nav-link {{ request()->routeIs('requests.*') ? 'is-active' : '' }}" href="{{ route('requests.index') }}">
                        <span class="nav-dot"></span> Requests
                        @if (($openRequestsCount ?? 0) > 0)
                            <span class="nav-count">{{ $openRequestsCount }}</span>
                        @endif
                    </a>
                    <a class="nav-link {{ request()->routeIs('canvasses.*') ? 'is-active' : '' }}" href="{{ route('canvasses.index') }}">
                        <span class="nav-dot"></span> My canvasses
                    </a>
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
                    <p class="topbar-eyebrow">{{ $user->isHead() ? 'Head workspace' : 'Member workspace' }}</p>
                    <h1 class="topbar-title">@yield('title', 'Dashboard')</h1>
                </div>

                @if ($user->isMember())
                    <form class="topbar-search" method="GET" action="{{ route('canvass.create') }}" id="topbarSearchForm">
                        <input
                            class="input"
                            type="search"
                            name="q"
                            id="topbarSearchInput"
                            placeholder="Search item to canvass…"
                            aria-label="Search item to canvass"
                            aria-autocomplete="list"
                            aria-controls="topbarSuggestions"
                            aria-expanded="false"
                            autocomplete="off"
                        >
                        <button class="btn btn-sm btn-primary" type="submit">Canvass</button>
                        <div class="autocomplete" id="topbarSuggestions" role="listbox" hidden></div>
                    </form>
                @endif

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

    @if ($user->isMember())
        <script>
            (function () {
                const form = document.getElementById('topbarSearchForm');
                const input = document.getElementById('topbarSearchInput');
                const suggestionsEl = document.getElementById('topbarSuggestions');

                if (!form || !input || !suggestionsEl) {
                    return;
                }

                const suggestUrl = @json(route('canvass.suggest'));
                const currency = @json(config('canvass.currency_symbol'));

                let matches = [];
                let active = -1;
                let seq = 0;
                let timer = null;

                function money(value) {
                    return currency + Number(value).toLocaleString(undefined, {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    });
                }

                function escapeHtml(value) {
                    const element = document.createElement('div');
                    element.textContent = value == null ? '' : String(value);
                    return element.innerHTML;
                }

                function storedLocation() {
                    try {
                        return JSON.parse(sessionStorage.getItem('canvass.location') || 'null');
                    } catch (error) {
                        return null;
                    }
                }

                function withLocation(url) {
                    const target = new URL(url, window.location.origin);
                    const place = storedLocation();

                    if (place && place.lat && place.lng) {
                        target.searchParams.set('lat', place.lat);
                        target.searchParams.set('lng', place.lng);
                        target.searchParams.set('label', place.label || 'Current location');
                    }

                    return target.toString();
                }

                function positionSuggestions() {
                    const rect = input.getBoundingClientRect();

                    suggestionsEl.style.left = rect.left + 'px';
                    suggestionsEl.style.top = (rect.bottom + 6) + 'px';
                    suggestionsEl.style.width = Math.max(rect.width, 240) + 'px';
                    suggestionsEl.style.maxHeight = Math.min(
                        320,
                        Math.max(100, window.innerHeight - rect.bottom - 16),
                    ) + 'px';
                }

                function hideSuggestions() {
                    suggestionsEl.hidden = true;
                    suggestionsEl.innerHTML = '';
                    matches = [];
                    active = -1;
                    input.setAttribute('aria-expanded', 'false');
                }

                function highlight(index) {
                    suggestionsEl.querySelectorAll('.suggestion-item').forEach(function (button, position) {
                        button.classList.toggle('is-active', position === index);
                    });
                    active = index;
                }

                function openItem(index) {
                    const item = matches[index];

                    if (item) {
                        window.location.assign(withLocation(item.url));
                    }
                }

                function renderItems(items) {
                    matches = items;
                    active = -1;

                    if (!items.length) {
                        hideSuggestions();
                        return;
                    }

                    suggestionsEl.innerHTML = items.map(function (item, index) {
                        const meta = [item.category, item.sku]
                            .filter(Boolean)
                            .map(escapeHtml)
                            .join(' · ');
                        const price = item.lowest_price === null ? '—' : money(item.lowest_price);

                        return '<button type="button" class="suggestion-item" role="option" data-index="' + index + '">'
                            + '<span class="suggestion-name">' + escapeHtml(item.name) + '</span>'
                            + '<span class="suggestion-meta">' + meta + '</span>'
                            + '<span class="suggestion-price">' + price + '</span>'
                            + '</button>';
                    }).join('');

                    suggestionsEl.hidden = false;
                    positionSuggestions();
                    input.setAttribute('aria-expanded', 'true');
                }

                function loadSuggestions() {
                    const term = input.value.trim();

                    if (term.length < 2) {
                        hideSuggestions();
                        return;
                    }

                    const current = ++seq;
                    const url = new URL(suggestUrl, window.location.origin);
                    url.searchParams.set('q', term);

                    fetch(url.toString(), {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin'
                    })
                        .then(function (response) {
                            if (!response.ok) throw new Error('Suggestions unavailable.');
                            return response.json();
                        })
                        .then(function (items) {
                            if (current === seq) renderItems(items);
                        })
                        .catch(function () {
                            if (current === seq) hideSuggestions();
                        });
                }

                input.addEventListener('input', function () {
                    clearTimeout(timer);
                    timer = setTimeout(loadSuggestions, 180);
                });

                input.addEventListener('keydown', function (event) {
                    if (event.key === 'ArrowDown') {
                        event.preventDefault();

                        if (suggestionsEl.hidden) {
                            loadSuggestions();
                        } else if (matches.length) {
                            highlight((active + 1) % matches.length);
                        }

                        return;
                    }

                    if (event.key === 'ArrowUp') {
                        event.preventDefault();

                        if (matches.length) {
                            highlight((active - 1 + matches.length) % matches.length);
                        }

                        return;
                    }

                    if (event.key === 'Enter' && active >= 0) {
                        event.preventDefault();
                        openItem(active);
                        return;
                    }

                    if (event.key === 'Escape') {
                        hideSuggestions();
                    }
                });

                suggestionsEl.addEventListener('click', function (event) {
                    const button = event.target.closest('.suggestion-item');

                    if (button) {
                        openItem(Number(button.dataset.index));
                    }
                });

                document.addEventListener('click', function (event) {
                    if (!suggestionsEl.hidden
                        && !suggestionsEl.contains(event.target)
                        && event.target !== input) {
                        hideSuggestions();
                    }
                });

                window.addEventListener('resize', function () {
                    if (!suggestionsEl.hidden) positionSuggestions();
                });

                window.addEventListener('scroll', function () {
                    if (!suggestionsEl.hidden) positionSuggestions();
                }, true);

                form.addEventListener('submit', function (event) {
                    event.preventDefault();
                    hideSuggestions();

                    const target = new URL(form.action, window.location.origin);
                    const term = input.value.trim();

                    if (term) {
                        target.searchParams.set('q', term);
                    }

                    window.location.assign(withLocation(target.toString()));
                });
            })();
        </script>
    @endif
</body>
</html>
