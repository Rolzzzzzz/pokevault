@extends('layouts.site')

@section('title', 'Reset your password')

@section('no-footer', '1')

@section('content')
    <div class="auth-wrap">
        <div class="auth-form">
            <div class="auth-card">
                <h1>Reset your password</h1>
                <p class="text-mist">Enter your email and we'll send you a link to choose a new password.</p>

                @if (session('status'))
                    <div class="alert alert-success mt-3" role="status"><x-icon name="circle-check" /><div>{{ session('status') }}</div></div>
                @endif

                <form method="POST" action="{{ route('password.email') }}" class="mt-4">
                    @csrf
                    <div class="mb-4">
                        <label for="email" class="form-label">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autocomplete="email" autofocus>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">In this demo the email is written to storage/logs/laravel.log.</div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg w-100">Send reset link</button>
                </form>
                <p class="text-mist mt-4 fs-14"><a href="{{ route('login') }}">Back to sign in</a></p>
            </div>
        </div>
        <div class="auth-art"><img src="{{ asset('images/banners/hero-banner.svg') }}" alt=""></div>
    </div>
@endsection
