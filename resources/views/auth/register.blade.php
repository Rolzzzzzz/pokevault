@extends('layouts.site')

@section('title', 'Create your vault')

@section('no-footer', '1')

@section('content')
    <div class="auth-wrap">
        <div class="auth-form">
            <div class="auth-card">
                <h1>Create your vault</h1>
                <p class="text-mist">Free to use. Your vault stays private until you list a card.</p>

                <form method="POST" action="{{ route('register') }}" class="mt-4">
                    @csrf
                    <div class="mb-3">
                        <label for="name" class="form-label">Name</label>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required autocomplete="name" autofocus>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autocomplete="email">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="row g-3 mb-4">
                        <div class="col-sm-6">
                            <label for="password" class="form-label">Password</label>
                            <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password">
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">At least 8 characters.</div>
                        </div>
                        <div class="col-sm-6">
                            <label for="password-confirm" class="form-label">Confirm password</label>
                            <input id="password-confirm" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg w-100">Create your vault</button>
                </form>

                <p class="text-mist mt-4 fs-14">Already have a vault? <a href="{{ route('login') }}">Sign in</a></p>
            </div>
        </div>
        <div class="auth-art"><img src="{{ asset('images/banners/hero-banner.svg') }}" alt=""></div>
    </div>
@endsection
