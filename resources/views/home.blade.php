@extends('layouts.app')

@section('title', 'FoodFlow · Log in')

@section('content')
@php($tab = request('tab') === 'register' ? 'register' : 'login')
<section class="hero hero-auth">
    <div class="hero-media" aria-hidden="true"></div>
    <div class="shell hero-auth-layout">
        <div class="hero-brand-block">
            <h1>FoodFlow</h1>
            <p>Sign in to order, cook, deliver, or run the platform.</p>
        </div>

        <div class="auth-panel auth-panel-on-hero" data-auth-panel>
            <div class="auth-tabs" role="tablist">
                <button type="button" class="auth-tab {{ $tab === 'login' ? 'is-active' : '' }}" data-auth-tab="login" role="tab" aria-selected="{{ $tab === 'login' ? 'true' : 'false' }}">Log in</button>
                <button type="button" class="auth-tab {{ $tab === 'register' ? 'is-active' : '' }}" data-auth-tab="register" role="tab" aria-selected="{{ $tab === 'register' ? 'true' : 'false' }}">Sign up</button>
            </div>

            <div class="auth-pane {{ $tab === 'login' ? 'is-active' : '' }}" data-auth-pane="login">
                <h2>Welcome back</h2>
                <p class="muted">Use your account or a demo login.</p>
                <form class="form" method="POST" action="{{ route('login') }}" style="margin-top:1rem">
                    @csrf
                    <label>Email
                        <input type="email" name="email" value="{{ old('email') }}" required autocomplete="username">
                    </label>
                    <label>Password
                        <input type="password" name="password" required autocomplete="current-password">
                    </label>
                    <div class="check-row">
                        <input id="remember" type="checkbox" name="remember" value="1" @checked(old('remember'))>
                        <label for="remember">Remember me</label>
                    </div>
                    <button class="btn btn-primary" type="submit" style="width:100%">Log in</button>
                </form>
            </div>

            <div class="auth-pane {{ $tab === 'register' ? 'is-active' : '' }}" data-auth-pane="register">
                <h2>Create account</h2>
                <p class="muted">Join as a customer and start ordering.</p>
                <form class="form" method="POST" action="{{ route('register') }}" style="margin-top:1rem">
                    @csrf
                    <label>Name
                        <input type="text" name="name" value="{{ old('name') }}" required autocomplete="name">
                    </label>
                    <label>Email
                        <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
                    </label>
                    <label>Phone
                        <input type="text" name="phone" value="{{ old('phone') }}" autocomplete="tel">
                    </label>
                    <label>Password
                        <input type="password" name="password" required autocomplete="new-password">
                    </label>
                    <label>Confirm password
                        <input type="password" name="password_confirmation" required autocomplete="new-password">
                    </label>
                    <button class="btn btn-primary" type="submit" style="width:100%">Sign up</button>
                </form>
            </div>

        </div>
    </div>
</section>
@endsection