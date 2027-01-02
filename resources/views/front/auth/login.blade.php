@extends('front.layouts.app', ['footerPartial' => 'front.partials.footer-mini'])

@section('title', 'Login — Just Goom LLP')
@section('meta_description', 'Sign in to your Just Goom account — manage business listings, inquiries, and your B2B dashboard.')
@section('body_attrs', 'class="auth-page-body auth-unified-page auth-login-page" data-page="login"')

@push('styles')
<style>
  .field-error { display: block; margin-top: 4px; font-size: 12px; color: #c0392b; min-height: 2px; overflow-wrap: break-word; word-wrap: break-word; word-break: break-word; }
  .form-input.is-invalid { border-color: #c0392b; }
  .auth-alert-error { background: #fdecea; color: #c0392b; border: 1px solid #f5c6cb; padding: 10px 12px; border-radius: 8px; margin-bottom: 12px; overflow-wrap: break-word; word-wrap: break-word; word-break: break-word; }
  .auth-alert-error p { margin: 0 0 4px; overflow-wrap: break-word; word-wrap: break-word; word-break: break-word; }
  .auth-alert-error p:last-child { margin-bottom: 0; }
  .auth-resend-verification { margin-top: 16px; font-size: 13px; color: #5a6473; }
  .auth-resend-verification summary { cursor: pointer; color: #2563eb; font-weight: 500; }
  .auth-resend-form { margin-top: 12px; }
  .password-input-wrap { position: relative; }
  .password-input-wrap .form-input { padding-right: 64px; }
  .password-visibility-toggle { position: absolute; top: 50%; right: 12px; transform: translateY(-50%); border: 0; padding: 4px; background: transparent; color: #2563eb; font-size: 16px; cursor: pointer; }
  .password-visibility-toggle:focus-visible { outline: 2px solid currentColor; outline-offset: 2px; }
</style>
@endpush

@section('content')
  <section class="auth-page auth-page-unified">
    <div class="container">
      <div class="auth-unified-card auth-unified-wide">

        <div class="auth-form-header auth-form-header-center">
          <h1>Login</h1>
          <p class="text-muted" style="margin:8px 0 0;font-size:14px;">Customers sign in with email. Agents can use email or Agent ID.</p>
        </div>
        @auth
        <div class="auth-alert-error" role="alert">
          <p>You are already logged in as Admin <strong>{{ auth()->user()->fullName() ?: auth()->user()->email }}</strong> in this browser. Please log out of Admin first, then log in as Customer or Agent.</p>
        </div>
        <form class="auth-form auth-form-compact" method="POST" action="{{ route('front.logout') }}">
          @csrf
          <button type="submit" class="btn btn-primary btn-block btn-lg">Log out of Admin</button>
        </form>
        <p class="auth-switch"><a href="{{ route('admin.dashboard') }}">Back to Admin panel</a></p>
        @else
        <form class="auth-form auth-form-compact" method="POST" action="{{ route('front.login.submit') }}">
          @csrf
          <div class="form-group" data-field="login">
            <label for="loginEmail">Email or Agent ID <span class="req">*</span></label>
            <input type="text" id="loginEmail" name="login" autocomplete="username" class="form-input @error('login') is-invalid @enderror" placeholder="you@example.com or Agent ID" value="{{ old('login') }}" maxlength="254">
            <span class="field-error">@error('login'){{ $message }}@enderror</span>
          </div>
          <div class="form-group" data-field="password">
            <label for="loginPassword">Password <span class="req">*</span></label>
            <div class="password-input-wrap">
              <input type="password" id="loginPassword" name="password" autocomplete="current-password" class="form-input @error('password') is-invalid @enderror" placeholder="Enter your password">
              <button type="button" class="password-visibility-toggle" data-password-toggle="loginPassword" aria-controls="loginPassword" aria-label="Show password" aria-pressed="false"><i class="fa fa-eye" aria-hidden="true"></i></button>
            </div>
            <span class="field-error">@error('password'){{ $message }}@enderror</span>
          </div>
          <div class="auth-options">
            <label><input type="checkbox" name="remember" value="1"> Remember me</label>
            <a href="{{ route('front.password.request') }}">Forgot password?</a>
          </div>
          <button type="submit" class="btn btn-primary btn-block btn-lg">Login</button>
        </form>

        <p class="auth-switch">Don't have an account? <a href="{{ route('front.register') }}">Register</a></p>

        <details class="auth-resend-verification">
          <summary>Didn't receive the verification email?</summary>
          <form class="auth-form auth-form-compact auth-resend-form" method="POST" action="{{ route('front.verification.send') }}">
            @csrf
            <div class="form-group" data-field="resend_email">
              <label for="resendEmail">Email Address <span class="req">*</span></label>
              <input type="email" id="resendEmail" name="email" autocomplete="email" class="form-input @error('email') is-invalid @enderror" placeholder="you@example.com" value="{{ old('email') }}" required>
              <span class="field-error">@error('email'){{ $message }}@enderror</span>
            </div>
            <button type="submit" class="btn btn-outline btn-block">Resend verification link</button>
          </form>
        </details>
        @endauth

      </div>
    </div>
  </section>
@endsection

@push('scripts')
<script>
  document.querySelectorAll('[data-password-toggle]').forEach(function (toggle) {
    toggle.addEventListener('click', function () {
      var password = document.getElementById(toggle.getAttribute('data-password-toggle'));
      var icon = toggle.querySelector('i');
      var isVisible = password.type === 'text';

      password.type = isVisible ? 'password' : 'text';
      icon.classList.toggle('fa-eye', isVisible);
      icon.classList.toggle('fa-eye-slash', !isVisible);
      toggle.setAttribute('aria-label', (isVisible ? 'Show' : 'Hide') + ' password');
      toggle.setAttribute('aria-pressed', String(!isVisible));
    });
  });
</script>
@endpush
