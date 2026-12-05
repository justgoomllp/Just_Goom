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
            <input type="email" id="resetEmail" name="email" class="form-input @error('email') is-invalid @enderror" placeholder="you@example.com" value="{{ old('email', $email) }}" autocomplete="email" maxlength="191" required>
            <span class="field-error">@error('email'){{ $message }}@enderror</span>
          </div>
          <div class="form-group" data-field="password">
            <label for="resetPassword">New Password <span class="req">*</span></label>
            <input type="password" id="resetPassword" name="password" class="form-input @error('password') is-invalid @enderror" placeholder="Enter a new password" autocomplete="new-password" required minlength="8">
            <span class="form-hint-slug">{{ \App\Support\PasswordRules::hint() }}</span>
            <span class="field-error">@error('password'){{ $message }}@enderror</span>
          </div>
          <div class="form-group" data-field="password_confirmation">
            <label for="resetPasswordConfirmation">Confirm New Password <span class="req">*</span></label>
            <input type="password" id="resetPasswordConfirmation" name="password_confirmation" class="form-input" placeholder="Confirm your new password" autocomplete="new-password" required>
          </div>
          <button type="submit" class="btn btn-primary btn-block btn-lg">Update password</button>
        </form>

        <p class="auth-switch">Need a new link? <a href="{{ route('front.password.request') }}">Request another reset</a></p>

      </div>
    </div>
  </section>
@endsection
