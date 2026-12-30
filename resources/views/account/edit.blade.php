@extends('layouts.app')

@section('title', 'Account settings')
@section('mobile-title', 'Account settings')
@php($hideErrorSummary = true)

@section('content')
    <div class="topbar">
        <div class="topbar-title"><h1>Account settings</h1><div class="sub">Your name, avatar and bio are visible to other collectors</div></div>
        <div class="ms-auto d-flex gap-2">@include('partials.bell') @include('partials.account-menu')</div>
    </div>

    <div class="row g-4">
        <div class="col-xl-7">
            <form class="panel" method="POST" action="{{ route('account.update') }}">
                @csrf
                @method('PUT')
                <div class="panel-h"><h3>Profile</h3><a class="act" href="{{ route('collectors.show', $user) }}">View public profile<x-icon name="chevron-right" class="i i-sm" /></a></div>
                @php($picked = old('avatar', pathinfo($user->avatar ?: 'avatar-1', PATHINFO_FILENAME)))
                <fieldset class="mb-4">
                    <legend class="form-label">Avatar</legend>
                    <div class="avatar-pick">
                        @foreach (\App\Models\User::AVATARS as $i => $avatar)
                            <label><input type="radio" name="avatar" value="{{ $avatar }}" @checked($picked === $avatar)><img src="{{ asset('images/avatars/'.$avatar.'.svg') }}" alt="Avatar {{ $i + 1 }}"></label>
                        @endforeach
                    </div>
                </fieldset>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="name">Name</label>
                        <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="email">Email</label>
                        <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required maxlength="255" autocomplete="email">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="bio">Bio</label>
                        <textarea class="form-control @error('bio') is-invalid @enderror" id="bio" name="bio" rows="3" maxlength="280" placeholder="What do you collect?">{{ old('bio', $user->bio) }}</textarea>
                        @error('bio')<div class="invalid-feedback">{{ $message }}</div>@else<div class="form-text">Up to 280 characters</div>@enderror
                    </div>
                </div>
                <div class="mt-4"><button class="btn btn-primary">Save profile</button></div>
            </form>
        </div>

        <div class="col-xl-5">
            <form class="panel" method="POST" action="{{ route('account.password') }}">
                @csrf
                @method('PUT')
                <div class="panel-h"><h3>Password</h3></div>
                @foreach (['current_password' => ['Current password', 'current-password'], 'password' => ['New password', 'new-password'], 'password_confirmation' => ['Repeat the new password', 'new-password']] as $field => [$label, $auto])
                    <div class="mb-3">
                        <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                        <input class="form-control @error($field, 'password') is-invalid @enderror" type="password" id="{{ $field }}" name="{{ $field }}" required autocomplete="{{ $auto }}">
                        @error($field, 'password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if ($field === 'password')<div class="form-text">At least 8 characters</div>@endif
                    </div>
                @endforeach
                <button class="btn btn-outline-secondary">Change password</button>
            </form>

            <form class="mt-4" method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn btn-quiet"><x-icon name="logout" />Sign out of this device</button>
            </form>
        </div>
    </div>
@endsection
