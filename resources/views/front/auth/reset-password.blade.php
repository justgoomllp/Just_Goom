@extends('front.layouts.app', ['footerPartial' => 'front.partials.footer-mini'])

@section('title', 'Reset Password — Just Goom LLP')
@section('meta_description', 'Choose a new password for your Just Goom account.')
@section('body_attrs', 'class="auth-page-body auth-unified-page auth-login-page" data-page="reset-password"')

@push('styles')
<style>
  .field-error { display: block; margin-top: 4px; font-size: 12px; color: #c0392b; min-height: 2px; overflow-wrap: break-word; word-wrap: break-word; word-break: break-word; }
  .form-input.is-invalid { border-color: #c0392b; }
  .auth-alert-error { background: #fdecea; color: #c0392b; border: 1px solid #f5c6cb; padding: 10px 12px; border-radius: 8px; margin-bottom: 12px; overflow-wrap: break-word; word-wrap: break-word; word-break: break-word; }
  .auth-alert-error p { margin: 0 0 4px; overflow-wrap: break-word; word-wrap: break-word; word-break: break-word; }
  .auth-alert-error p:last-child { margin-bottom: 0; }
  .password-input-wrap { position: relative; }
  .password-input-wrap .form-input { padding-right: 64px; }
  .password-visibility-toggle { position: absolute; top: 50%; right: 12px; transform: translateY(-50%); border: 0; padding: 4px; background: transparent; color: #2563eb; font-size: 16px; cursor: pointer; }
  .password-visibility-toggle:focus-visible { outline: 2px solid currentColor; outline-offset: 2px; }
  #resetEmail[readonly] { background-color: #f3f4f6; color: #6b7280; cursor: not-allowed; }
</style>
@endpush

@section('content')
  <section class="auth-page auth-page-unified">
    <div class="container">
      <div class="auth-unified-card auth-unified-wide">

        <div class="auth-form-header auth-form-header-center">
          <h1>Reset password</h1>
          <p class="text-muted" style="margin:8px 0 0;font-size:14px;">Enter your email and a new password to finish resetting your account.</p>
        </div>
        @if (session('error'))
          <div class="auth-alert-error">
            <p>{{ session('error') }}</p>
          </div>
        @endif
        @if ($errors->any() && ! $errors->has('email') && ! $errors->has('password'))
          <div class="auth-alert-error">
            @foreach ($errors->all() as $error)
              <p>{{ $error }}</p>
            @endforeach
          </div>
        @endif
        <form class="auth-form auth-form-compact" method="POST" action="{{ route('front.password.update') }}">
          @csrf
          <input type="hidden" name="token" value="{{ $token }}">
          <div class="form-group" data-field="email">
            <label for="resetEmail">Email Address <span class="req">*</span></label>
            <input type="email" id="resetEmail" name="email" autocomplete="off" data-no-autofill class="form-input @error('email') is-invalid @enderror" placeholder="you@example.com" value="{{ old('email', $email) }}" readonly="true" maxlength="254" required>
            <span class="field-error">@error('email'){{ $message }}@enderror</span>
          </div>
          <div class="form-group" data-field="password">
            <label for="resetPassword">New Password <span class="req">*</span></label>
            <div class="password-input-wrap">
              <input type="password" id="resetPassword" name="password" autocomplete="new-password" data-no-autofill maxlength="{{ \App\Support\PasswordRules::MAX_LENGTH }}" class="form-input @error('password') is-invalid @enderror" placeholder="Enter a new password" required minlength="8">
              <button type="button" class="password-visibility-toggle" data-password-toggle="resetPassword" aria-controls="resetPassword" aria-label="Show new password" aria-pressed="false"><i class="fa fa-eye" aria-hidden="true"></i></button>
            </div>
            <span class="field-error">@error('password'){{ $message }}@enderror</span>
          </div>
          <div class="form-group" data-field="password_confirmation">
            <label for="resetPasswordConfirmation">Confirm New Password <span class="req">*</span></label>
            <div class="password-input-wrap">
              <input type="password" id="resetPasswordConfirmation" name="password_confirmation" autocomplete="new-password" data-no-autofill maxlength="{{ \App\Support\PasswordRules::MAX_LENGTH }}" class="form-input" placeholder="Confirm your new password" required>
              <button type="button" class="password-visibility-toggle" data-password-toggle="resetPasswordConfirmation" aria-controls="resetPasswordConfirmation" aria-label="Show password confirmation" aria-pressed="false"><i class="fa fa-eye" aria-hidden="true"></i></button>
            </div>
            <span class="field-error">@error('password_confirmation'){{ $message }}@enderror</span>
          </div>
          <button type="submit" class="btn btn-primary btn-block btn-lg">Update password</button>
        </form>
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
      toggle.setAttribute('aria-label', (isVisible ? 'Show' : 'Hide') + ' ' + (password.id === 'resetPassword' ? 'new password' : 'password confirmation'));
      toggle.setAttribute('aria-pressed', String(!isVisible));
    });
  });
</script>
@endpush
