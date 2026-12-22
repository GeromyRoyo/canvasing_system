@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
    <h1>Welcome back</h1>
    <p>Sign in with your registered account.</p>

    <form method="POST" action="{{ route('login.store') }}">
        @csrf

        <div class="field">
            <label for="email">Email address</label>
            <input class="input" type="email" name="email" id="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        </div>

        <div class="field">
            <label for="password">Password</label>
            <input class="input" type="password" name="password" id="password" required autocomplete="current-password">
        </div>

        <label class="checkbox-line">
            <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
            Keep me signed in
        </label>

        <button type="submit" class="btn btn-primary btn-lg btn-block">Sign in</button>
    </form>

    <div class="divider"></div>
@endsection
