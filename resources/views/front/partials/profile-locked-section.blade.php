{{-- Public profile: placeholder for a premium section while payment is pending. No section content is rendered. --}}
<div class="profile-card profile-locked-card{{ !empty($compact) ? ' profile-locked-card--compact' : '' }}">
  <div class="profile-locked-badge" aria-hidden="true">{!! $lockIconSvg !!}</div>
  <h3>{{ $lockedTitle }}</h3>
  <p>This section is locked. It will become available once this business's payment is successfully verified.</p>
</div>
