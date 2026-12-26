@extends('front.layouts.app', ['footerPartial' => 'front.partials.footer-mini'])

@section('title', 'Forgot Password — Just Goom LLP')
@section('meta_description', 'Reset your Just Goom account password. We will email a secure reset link to your registered address.')
@section('body_attrs', 'class="auth-page-body auth-unified-page auth-login-page" data-page="forgot-password"')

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
          <h1>Forgot password</h1>
          <p class="text-muted" style="margin:8px 0 0;font-size:14px;">Enter the email on your customer or agent account. We will send a reset link if it matches an account.</p>
        </div>
        <form class="auth-form auth-form-compact" method="POST" action="{{ route('front.password.email') }}">
          @csrf
          <div class="form-group" data-field="email">
            <label for="forgotEmail">Email Address <span class="req">*</span></label>
            <input type="email" id="forgotEmail" name="email" autocomplete="off" data-no-autofill class="form-input @error('email') is-invalid @enderror" placeholder="you@example.com" value="{{ old('email') }}" maxlength="254" required>
            <span class="field-error">@error('email'){{ $message }}@enderror</span>
          </div>
          <button type="submit" class="btn btn-primary btn-block btn-lg">Send reset link</button>
        </form>

        <p class="auth-switch">Remembered your password? <a href="{{ route('front.login') }}">Back to login</a></p>

      </div>
    </div>
  </section>
@endsection
