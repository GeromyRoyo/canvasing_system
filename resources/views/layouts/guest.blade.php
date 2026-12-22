<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Sign in') · {{ config('canvass.org_name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="auth-body">
    <div class="auth-shell">
        <aside class="auth-aside">
            <div class="auth-brand">
                <span class="brand-mark">C</span>
                <div class="brand-text">
                    <strong>Canvass</strong>
                    <span>Procurement</span>
                </div>
            </div>

            <div class="auth-copy">
                <h2>Canvassing and supplier quotation management, end to end.</h2>
                <p>Request products, generate the request and canvassing forms, send formal RFQs to three suppliers, compare quotations, and produce a completed canvassing report.</p>

                <ul class="auth-points">
                    <li><span class="dot">1</span> Employees build multi-item requests and generate printable forms.</li>
                    <li><span class="dot">2</span> The request and canvassing forms are generated immediately.</li>
                    <li><span class="dot">3</span> Processed requests go to three suppliers with a quotation deadline.</li>
                    <li><span class="dot">4</span> Suppliers submit prices, availability, lead times, and alternatives.</li>
                    <li><span class="dot">5</span> Employees compare quotations and justify their final selections.</li>
                </ul>
            </div>

            <p class="auth-foot">{{ config('canvass.org_name') }} · {{ config('canvass.org_address') }}</p>
        </aside>

        <main class="auth-main">
            <div class="auth-card">
                @yield('content')
            </div>
        </main>
    </div>
</body>
</html>
