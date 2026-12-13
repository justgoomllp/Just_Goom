{{-- Public profile: shown while the business's payment is not yet verified. --}}
<div class="profile-pending-notice" role="status">
  <div class="container profile-pending-notice-inner">
    <span class="profile-pending-notice-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="20" height="20"><path fill="currentColor" d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/></svg>
    </span>
    <div class="profile-pending-notice-body">
      <h2>Profile Activation Pending</h2>
      <p>This business profile is awaiting payment confirmation. Additional business information and features will become available once payment is successfully verified.</p>
    </div>
    @if(!empty($isOwner))
      <div class="profile-pending-notice-cta">
        <a href="{{ route('front.users.subscription') }}" class="btn btn-primary btn-sm">Complete Payment</a>
      </div>
    @endif
  </div>
</div>
