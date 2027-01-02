@extends('admin.layouts.auth')

@section('title', 'Admin Login')

@section('content')
    <div class="admin-auth-card">
        <div class="brand-logo d-lg-none">JUST GOOM</div>
        <h4>Welcome Back !</h4>
        <h6 class="fw-light">Sign in to continue to Just Goom.</h6>
        @auth
        <div class="alert alert-danger mt-3" role="alert">
            You are already logged in as {{ auth()->user()->isAgent() ? 'Agent' : 'User' }} <strong>{{ auth()->user()->fullName() ?: auth()->user()->email }}</strong> in this browser. Please log out of that account first, then sign in as Admin.
        </div>
        <form method="POST" action="{{ route('front.logout') }}">
            @csrf
            <input type="hidden" name="next" value="admin">
            <div class="mt-3 d-grid gap-2">
                <button type="submit" class="btn btn-block btn-primary btn-lg fw-medium auth-form-btn">Log out and continue</button>
            </div>
        </form>
        @else
        <form class="pt-2 js-admin-validate" method="POST" action="{{ route('login.submit') }}" novalidate>
            @csrf
            <div class="form-group">
                <label for="email">Email <span class="req">*</span></label>
                <input id="email" type="email" name="email" autocomplete="username" value="{{ old('email') }}" class="form-control form-control-lg @error('email') is-invalid @enderror" placeholder="Enter email" required data-required-message="Email is required." data-type-message="Enter a valid email address.">
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="form-group">
                <label for="password">Password <span class="req">*</span></label>
                <input id="password" type="password" name="password" autocomplete="current-password" class="form-control form-control-lg @error('password') is-invalid @enderror" placeholder="Enter password" required data-required-message="Password is required.">
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="mt-3 d-grid gap-2">
                <button type="submit" class="btn btn-block btn-primary btn-lg fw-medium auth-form-btn">Sign In</button>
            </div>
            <div class="my-3 d-flex justify-content-between align-items-center">
                <div class="form-check">
                    <label class="form-check-label text-muted">
                        <input type="checkbox" name="remember" class="form-check-input">
                        Remember me
                    </label>
                </div>
            </div>
        </form>
        @endauth
    </div>
@endsection
