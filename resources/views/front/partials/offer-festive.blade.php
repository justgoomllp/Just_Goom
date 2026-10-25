@php
  $sealWord = collect(preg_split('/\s+/', trim($title ?? '')))
    ->filter(fn ($word) => $word !== '' && !preg_match('/^(offer|special|sale|the|a|an)$/i', $word))
    ->first() ?: 'Special';
  $daysLeft = isset($daysLeft) ? (int) $daysLeft : null;
  $endsOn = isset($endsOn) ? (string) $endsOn : '';
@endphp
<div class="offer-festive" aria-hidden="true">
  <span class="offer-festive-mandala"></span>
  <span class="offer-festive-dandiya offer-festive-dandiya-a"></span>
  <span class="offer-festive-dandiya offer-festive-dandiya-b"></span>
  <span class="offer-festive-sparkles"></span>
  <span class="offer-festive-glitter offer-festive-glitter-1"></span>
  <span class="offer-festive-glitter offer-festive-glitter-2"></span>
  <span class="offer-festive-glitter offer-festive-glitter-3"></span>
  <span class="offer-festive-glitter offer-festive-glitter-4"></span>
  <span class="offer-festive-burst"></span>
  <span class="offer-festive-burst offer-festive-burst-2"></span>
  <span class="offer-festive-seal{{ $daysLeft !== null ? ' is-timer' : '' }}">
    @if($daysLeft !== null)
      <small>{{ $daysLeft === 0 ? 'ENDS' : 'ENDS IN' }}</small>
      <strong>{{ $daysLeft === 0 ? 'Today' : $daysLeft }}</strong>
      <em>{{ $daysLeft === 0 ? 'LAST DAY' : ($daysLeft === 1 ? 'DAY' : 'DAYS') }}</em>
      @if($endsOn !== '')
        <span>{{ $endsOn }}</span>
      @endif
    @else
      <small>SPECIAL</small>
      <strong>{{ \Illuminate\Support\Str::limit($sealWord, 10) }}</strong>
      <em>OFFER</em>
      <span>Festive Discount</span>
    @endif
  </span>
</div>
