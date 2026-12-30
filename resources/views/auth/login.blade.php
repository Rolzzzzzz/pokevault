@extends('layouts.site')

@section('title', 'Sign in')

@section('no-footer', '1')

@section('content')
    <div class="auth-wrap">
        <div class="auth-form">
            <div class="auth-card">
                <h1>Welcome back</h1>
                <p class="text-mist">Sign in to open your vault.</p>
                @env('local')
                    <button type="button" class="demo-login my-4" data-demo-email="alex@pokevault.test" data-demo-password="password">
                        <img class="avatar" src="{{ asset('images/avatars/avatar-1.svg') }}" alt="">
                        <span><b>Try the demo account</b><small>alex@pokevault.test, password: password</small></span>
                        <x-icon name="chevron-right" class="i i-sm" />
                    </button>
                @endenv

                <form method="POST" action="{{ route('login') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autocomplete="email" autofocus>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password">
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                            <label class="form-check-label fs-14" for="remember">Remember me</label>
                        </div>
                        <a class="fs-14" href="{{ route('password.request') }}">Forgot password?</a>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg w-100">Sign in</button>
                </form>

                <p class="text-mist mt-4 fs-14">New to PokéVault? <a href="{{ route('register') }}">Create your vault</a></p>
            </div>
        </div>
        <div class="auth-art"><img src="{{ asset('images/banners/hero-banner.svg') }}" alt=""></div>
    </div>
@endsection
