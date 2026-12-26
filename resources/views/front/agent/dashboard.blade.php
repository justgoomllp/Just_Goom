@extends('front.layouts.user')

@section('title', 'Agent Dashboard — Just Goom')
@section('page_title', 'Dashboard')
@section('body_attrs', 'class="user-panel-body" data-page="agent-dashboard" data-title="Dashboard"')

@push('styles')
<style>
  .agent-dash-panel { min-height: 0; }
  .agent-dash-copy {
    display: flex;
    gap: 8px;
    align-items: center;
  }
  .agent-dash-copy input {
    flex: 1;
    min-width: 0;
    height: 38px;
    border: 1px solid var(--user-border);
    border-radius: 8px;
    padding: 0 12px;
    font-size: 13px;
    background: var(--user-surface);
    color: inherit;
  }
  .agent-share-options {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 12px;
  }
  .agent-share-options[hidden], .agent-share-option[hidden] { display: none; }
  .agent-share-option {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 12px;
    border: 1px solid var(--user-border);
    border-radius: 8px;
    background: var(--user-surface);
    color: inherit;
    font: inherit;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
  }
  .agent-share-option:hover { border-color: currentColor; }
  .agent-share-option .fa { font-size: 17px; }
  @media (max-width: 480px) {
    .agent-dash-copy { flex-wrap: wrap; }
    .agent-dash-copy input { flex-basis: 100%; }
    .agent-dash-copy .user-btn { flex: 1; justify-content: center; }
  }
  .agent-referral-code {
    font-size: 22px;
    letter-spacing: 0.12em;
    font-weight: 700;
    margin: 0 0 8px;
  }
  .agent-tracking-table thead th {
    background: #1e4b7b;
    color: #fff;
    text-transform: none;
    letter-spacing: 0;
    font-size: 12px;
    font-weight: 700;
  }
  .agent-tracking-table tbody tr.is-linked { cursor: pointer; }
  .agent-tracking-table tfoot td {
    font-weight: 700;
    background: var(--user-surface-muted);
  }
</style>
@endpush

@section('content')
<div class="user-content">
  <div class="user-content-intro">
    <p>You earn commission for customers assigned to you: registration commission on the customer's first payment, and profile commission when you complete the profile to Green (paid after admin approval). Pending approval: {{ $pending_label }} · Paid to you: {{ $paid_label }}.</p>
  </div>

  <div class="user-stat-row">
    <div class="user-stat-card yellow">
      <span class="user-stat-icon">👛</span>
      <div class="user-stat-info">
        <h3>{{ $wallet_label }}</h3>
        <span>Approved — to be paid</span>
      </div>
    </div>
    <div class="user-stat-card grey">
      <span class="user-stat-icon">📅</span>
      <div class="user-stat-info">
        <h3>{{ $this_month_label }}</h3>
        <span>This month</span>
      </div>
    </div>
    <a href="{{ route('front.agent.customers') }}" class="user-stat-card green">
      <span class="user-stat-icon">👥</span>
      <div class="user-stat-info">
        <h3>{{ $customers }}</h3>
        <span>Customers</span>
      </div>
    </a>
    <a href="{{ route('front.agent.open-profiles') }}" class="user-stat-card yellow">
      <span class="user-stat-icon">🔓</span>
      <div class="user-stat-info">
        <h3>{{ $open_profiles }}</h3>
        <span>Assign profiles</span>
      </div>
    </a>
    <a href="{{ route('front.agent.earnings') }}" class="user-stat-card red">
      <span class="user-stat-icon">💰</span>
      <div class="user-stat-info">
        <h3>{{ $earned_label }}</h3>
        <span>Total commission</span>
      </div>
    </a>
  </div>

  <div class="user-panels-row" style="margin-bottom:24px;">
    <div class="user-panel agent-dash-panel">
      <div class="user-panel-head">My profile</div>
      <div class="user-panel-body">
        <div class="user-list-item"><div><strong>Name</strong><span>{{ $agent->fullName() }}</span></div></div>
        <div class="user-list-item"><div><strong>Email</strong><span>{{ $agent->email }}</span></div></div>
        <div class="user-list-item"><div><strong>Agent ID</strong><span>{{ $referral_code !== '' ? $referral_code : '—' }}</span></div></div>
        <div class="user-list-item"><div><strong>Phone</strong><span>{{ $agent->phone ?: '—' }}</span></div></div>
        <div class="user-list-item"><div><strong>Location</strong><span>{{ collect([$agent->city, $agent->state, $agent->country])->filter()->implode(', ') ?: '—' }}</span></div></div>
      </div>
    </div>

    <div class="user-panel agent-dash-panel">
      <div class="user-panel-head">Referral link</div>
      <div class="user-panel-body">
        @if ($referral_code !== '')
          @php
            $shareText = 'Register your business on Just Goom with my referral code '.$referral_code.':';
            $shareUrl = rawurlencode($referral_link);
            $shareMessage = rawurlencode($shareText.' '.$referral_link);
            $shareOptions = [
                ['WhatsApp', 'fa-whatsapp', '#25d366', 'https://wa.me/?text='.$shareMessage],
                ['Facebook', 'fa-facebook-square', '#1877f2', 'https://www.facebook.com/sharer/sharer.php?u='.$shareUrl],
                ['Instagram', 'fa-instagram', '#e1306c', 'https://www.instagram.com/direct/inbox/'],
                ['Telegram', 'fa-telegram', '#229ed9', 'https://t.me/share/url?url='.$shareUrl.'&text='.rawurlencode($shareText)],
                ['LinkedIn', 'fa-linkedin-square', '#0a66c2', 'https://www.linkedin.com/sharing/share-offsite/?url='.$shareUrl],
                ['Email', 'fa-envelope', '#64748b', 'mailto:?subject='.rawurlencode('Join Just Goom').'&body='.$shareMessage],
            ];
          @endphp
          <p class="agent-referral-code">{{ $referral_code }}</p>
          <p class="user-text-muted" style="margin:0 0 12px;">Share this code or link. New customers who register with it are linked to you.</p>
          <div class="agent-dash-copy">
            <input type="text" id="agentReferralLink" value="{{ $referral_link }}" readonly>
            <button type="button" class="user-btn user-btn-primary js-copy-referral">Copy</button>
            <button type="button" class="user-btn user-btn-primary js-share-referral" aria-expanded="false" aria-controls="agentShareOptions"><i class="fa fa-share-alt" aria-hidden="true"></i>&nbsp;Share</button>
          </div>
          <div class="agent-share-options" id="agentShareOptions" hidden>
            @foreach ($shareOptions as [$shareName, $shareIcon, $shareColor, $shareHref])
              <a href="{{ $shareHref }}" target="_blank" rel="noopener" class="agent-share-option{{ $shareName === 'Instagram' ? ' js-share-instagram' : '' }}"><i class="fa {{ $shareIcon }}" style="color:{{ $shareColor }}" aria-hidden="true"></i>{{ $shareName }}</a>
            @endforeach
            <button type="button" class="agent-share-option js-share-more" data-text="{{ $shareText }}" hidden><i class="fa fa-ellipsis-h" aria-hidden="true"></i>More apps</button>
          </div>
          <p class="user-text-muted" id="agentShareNote" role="status" style="margin:10px 0 0;" hidden></p>
        @else
          <div class="user-list-item">
            <div>
              <strong>No referral code</strong>
              <span>Ask admin to set your 8-character agent ID.</span>
            </div>
          </div>
        @endif
      </div>
    </div>
  </div>

  <div class="user-panel agent-dash-panel" style="margin-bottom:24px;min-height:0;">
    <div class="user-panel-head">Commission tracking</div>
    <div class="user-panel-body" style="padding:0;">
      <div class="user-table-wrap" style="border:0;box-shadow:none;border-radius:0;">
        <table class="user-table agent-tracking-table">
          <thead>
            <tr>
              <th>Region</th>
              <th>Plan</th>
              <th>Event</th>
              <th>Count</th>
              <th>Rate</th>
              <th>Total commission</th>
            </tr>
          </thead>
          <tbody>
            @foreach($tracking['rows'] as $row)
              <tr class="{{ $row['url'] ? 'is-linked' : '' }}" @if($row['url']) data-href="{{ $row['url'] }}" @endif>
                <td>{{ $row['region_label'] }}</td>
                <td>{{ $row['plan'] }}</td>
                <td>
                  @if($row['url'])
                    <a href="{{ $row['url'] }}">{{ $row['event_label'] }}</a>
                  @else
                    {{ $row['event_label'] }}
                  @endif
                </td>
                <td>{{ $row['count'] }}</td>
                <td>{{ $row['rate_label'] }}</td>
                <td>{{ $row['amount_label'] }}</td>
              </tr>
            @endforeach
          </tbody>
          <tfoot>
            <tr>
              <td colspan="3">Total</td>
              <td>{{ $tracking['total_count'] }}</td>
              <td>—</td>
              <td>{{ $tracking['total_amount_label'] }}</td>
            </tr>
          </tfoot>
        </table>
      </div>
      <p class="user-text-muted" style="margin:0;padding:12px 18px 16px;">Click Registration or Profile complete to see customer-wise commission.</p>
    </div>
  </div>

  <div class="user-panel agent-dash-panel">
    <div class="user-panel-head">Recent earnings <a href="{{ route('front.agent.earnings') }}" class="user-text-muted" style="font-weight:500;font-size:13px;">View all</a></div>
    <div class="user-panel-body">
      @forelse($recent as $row)
        <div class="user-list-item">
          <div>
            <strong>{{ $row->customer?->companyProfile?->company_name ?: $row->customer?->fullName() }} — {{ $row->typeLabel() }}</strong>
            <span>{{ $row->plan?->name ?? 'Plan' }} · {{ $row->created_at?->diffForHumans() }}</span>
          </div>
          <span class="user-badge user-badge-success">{{ $row->formattedAmount() }}</span>
        </div>
      @empty
        <div class="user-list-item">
          <div>
            <strong>No earnings yet</strong>
            <span>Commission appears when a referred customer pays for a plan.</span>
          </div>
        </div>
      @endforelse
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
  (function () {
    var copyBtn = document.querySelector('.js-copy-referral');
    var shareBtn = document.querySelector('.js-share-referral');
    var input = document.getElementById('agentReferralLink');
    var panel = document.getElementById('agentShareOptions');
    var note = document.getElementById('agentShareNote');

    // Copies straight away, so it also works when the click opens another tab.
    function copyLink(onResult) {
      input.focus();
      input.select();
      input.setSelectionRange(0, input.value.length);
      if (document.execCommand('copy')) {
        onResult(true);
        return;
      }
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(input.value).then(function () { onResult(true); }, function () { onResult(false); });
        return;
      }
      onResult(false);
    }

    if (copyBtn && input) {
      copyBtn.addEventListener('click', function () {
        copyLink(function (ok) {
          copyBtn.textContent = ok ? 'Copied' : 'Press Ctrl+C';
          window.setTimeout(function () { copyBtn.textContent = 'Copy'; }, 1600);
        });
      });
    }

    if (shareBtn && panel) {
      shareBtn.addEventListener('click', function () {
        panel.hidden = !panel.hidden;
        shareBtn.setAttribute('aria-expanded', String(!panel.hidden));
      });

      // Instagram has no web link that accepts a message, so the link is copied for pasting.
      panel.querySelector('.js-share-instagram').addEventListener('click', function () {
        copyLink(function (ok) {
          note.textContent = ok
            ? 'Link copied. Paste it in your Instagram message, story or bio.'
            : 'Copy the link above and paste it in Instagram.';
          note.hidden = false;
        });
      });

      // The phone's own share menu lists every installed app.
      var moreBtn = panel.querySelector('.js-share-more');
      if (navigator.share) {
        moreBtn.hidden = false;
        moreBtn.addEventListener('click', function () {
          navigator.share({ title: 'Just Goom', text: moreBtn.getAttribute('data-text'), url: input.value }).catch(function () {});
        });
      }
    }

    document.addEventListener('click', function (event) {
      var row = event.target.closest('tr.is-linked[data-href]');
      if (!row || event.target.closest('a')) {
        return;
      }
      window.location.href = row.getAttribute('data-href');
    });
  })();
</script>
@endpush
