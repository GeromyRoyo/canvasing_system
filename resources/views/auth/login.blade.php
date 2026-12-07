@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
    <div class="auth-shell">
        <aside class="auth-aside">
            <div class="auth-brand">
                <span class="brand-mark">C</span>
                <span class="brand-text">
                    <strong>Canvass</strong>
                    <span>Procurement</span>
                </span>
            </div>

            <div class="auth-copy">
                <h2>Canvass smarter.<br>Approve with confidence.</h2>
                <p>
                    One workspace for your team to compare nearby store prices, save a
                    canvass sheet, and route it to the head for approval.
                </p>

                <ul class="auth-points">
                    <li><span class="dot">&check;</span><span>Search an item and instantly see nearby stores and prices.</span></li>
                    <li><span class="dot">&check;</span><span>Pick at least three stores and generate a saved PDF sheet.</span></li>
                    <li><span class="dot">&check;</span><span>The head reviews the file and approves or rejects with remarks.</span></li>
                </ul>
            </div>

            <p class="auth-foot">&copy; {{ date('Y') }} {{ config('canvass.org_name') }} &middot; Internal procurement tool</p>
        </aside>

        <main class="auth-main">
            <div class="auth-card">
                @include('partials.flash')
                @include('partials.errors')

                <h1>Sign in</h1>
                <p>Use the account your head created for you. There is no self-registration.</p>

                <form method="POST" action="{{ route('login.store') }}">
                    @csrf

                    <div class="field">
                        <label for="email">Email address</label>
                        <input
                            class="input"
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="you@organization.test"
                            autocomplete="email"
                            required
                            autofocus
                        >
                    </div>

                    <div class="field">
                        <label for="password">Password</label>
                        <input
                            class="input"
                            id="password"
                            type="password"
                            name="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                        >
                    </div>

                    <label class="checkbox-line">
                        <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                        Keep me signed in
                    </label>

                    <button class="btn btn-primary btn-lg btn-block" type="submit">Sign in</button>
                </form>

                <p class="auth-footer-note">Forgot your password? Ask the head to reset it.</p>
            </div>
        </main>
    </div>
@endsection
