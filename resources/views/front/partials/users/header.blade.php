@php
  $user = auth()->user();
  $displayName = $user?->companyProfile?->company_name ?? $user?->fullName() ?? 'User';
  $nameParts = preg_split('/\s+/', trim($displayName), -1, PREG_SPLIT_NO_EMPTY);
  $initials = count($nameParts) >= 2
    ? strtoupper(substr($nameParts[0], 0, 1) . substr($nameParts[1], 0, 1))
    : strtoupper(substr($displayName, 0, 2));

  // Customer's agent: the assigned agent on the profile task, else the referring/assigned agent.
  $customerAgent = null;
  if ($user && $user->type === 'user' && ! request()->routeIs('front.agent.*')) {
    $customerAgent = $user->profileTask?->assignedAgent ?? $user->referredBy;
    if (! $customerAgent || ! $customerAgent->isAgent()) {
      $customerAgent = null;
    }
  }
@endphp
<header class="user-page-header">
  <div class="user-page-header-left">
    <button type="button" class="user-menu-btn" aria-label="Menu">☰</button>
    <h1 class="user-greeting"><strong data-user-name>{{ $displayName }}</strong></h1>
  </div>
  <div class="user-page-header-end">
    <div class="user-page-header-actions">
      <button type="button" class="user-theme-btn" aria-label="Toggle dark mode" title="Toggle dark mode">🌙</button>
      @unless(!empty($isAgentPortal) || request()->routeIs('front.agent.*'))
      <span class="user-plan-chip">{{ !empty($hasActivePlan) ? ($activeUserPlan?->plan?->name ?? 'Active') : 'No Plan' }}</span>
      @endunless
      @if($customerAgent)
      <button type="button" class="user-agent-chip" data-modal-open="userAgentModal" title="View your agent's contact details">
        <span class="user-agent-chip-label">Agent:</span>
        <span class="user-agent-chip-name">{{ trim($customerAgent->fname.' '.$customerAgent->lname) }}</span>
      </button>
      @endif
      <div class="user-header-dropdown">
        <button type="button" class="user-header-dropdown-toggle" aria-label="Account menu" aria-expanded="false" aria-haspopup="true">
          <span class="user-topbar-avatar">{{ $initials }}</span>
          <span class="user-header-dropdown-caret" aria-hidden="true">▾</span>
        </button>
        <div class="user-header-dropdown-menu" role="menu">
          <div class="user-header-dropdown-user">
            <strong data-user-name>{{ $displayName }}</strong>
            <span>{{ $user?->email }}</span>
          </div>
          @if(request()->routeIs('front.agent.*'))
            <a href="{{ route('front.agent.change-password') }}" class="user-header-dropdown-item" role="menuitem">
              <span class="user-header-dropdown-icon" aria-hidden="true">👤</span>
              Change Password
            </a>
          @else
            <a href="{{ route('front.users.profile') }}" class="user-header-dropdown-item" role="menuitem">
              <span class="user-header-dropdown-icon" aria-hidden="true">👤</span>
              My Profile
            </a>
          @endif
          @if(session()->has(\App\Services\Front\AgentPortalService::IMPERSONATOR_ID_KEY))
          <form method="POST" action="{{ route('front.agent.leave-customer') }}" class="user-header-dropdown-form">
            @csrf
            <button type="submit" class="user-header-dropdown-item" role="menuitem">
              <span class="user-header-dropdown-icon" aria-hidden="true">↩</span>
              Back to agent
            </button>
          </form>
          @endif
          <div class="user-header-dropdown-divider" role="separator"></div>
          <form method="POST" action="{{ route('front.logout') }}" class="user-header-dropdown-form">
            @csrf
            <button type="submit" class="user-header-dropdown-item user-header-dropdown-logout" role="menuitem">
              <span class="user-header-dropdown-icon" aria-hidden="true">🚪</span>
              Logout
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>
</header>
@if($customerAgent)
@php $agentPhone = trim((string) $customerAgent->phone); @endphp
<div id="userAgentModal" class="user-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="userAgentModalTitle">
  <div class="user-modal" style="max-width:420px;">
    <div class="user-modal-header">
      <h3 id="userAgentModalTitle">Your Agent</h3>
      <button type="button" class="user-modal-close" data-modal-close aria-label="Close">✕</button>
    </div>
    <div class="user-modal-body">
      <dl class="user-agent-details">
        <div><dt>Name</dt><dd>{{ trim($customerAgent->fname.' '.$customerAgent->lname) ?: '—' }}</dd></div>
        <div><dt>Email</dt><dd>@if($customerAgent->email)<a href="mailto:{{ $customerAgent->email }}">{{ $customerAgent->email }}</a>@else — @endif</dd></div>
        <div><dt>Phone</dt><dd>@if($agentPhone !== '')<a href="tel:{{ preg_replace('/[^0-9+]/', '', $agentPhone) }}">{{ $agentPhone }}</a>@else — @endif</dd></div>
      </dl>
    </div>
    <div class="user-modal-footer">
      <button type="button" class="user-btn user-btn-default" data-modal-close>Close</button>
    </div>
  </div>
</div>
@endif
