@php
  $variant = $variant ?? 'default';
  $itemType = $itemType ?? 'general';
  $itemName = trim((string) ($itemName ?? ''));
  $subject = $itemName !== ''
    ? 'Inquiry about '.$itemName
    : 'Inquiry for '.($profile->company_name ?? 'your company');
  $waText = $itemName !== ''
    ? 'Hi, I would like to enquire about '.$itemName.' listed by '.($profile->company_name ?? 'your company').' on Just Goom.'
    : 'Hi, I would like to enquire about '.($profile->company_name ?? 'your company').' on Just Goom.';
  $itemWhatsappUrl = !empty($whatsappPhone)
    ? 'https://wa.me/91'.$whatsappPhone.'?text='.rawurlencode($waText)
    : null;
  $showCall = !empty($telUrl);
  $showWhatsapp = !empty($itemWhatsappUrl);
  $showEnquiry = ($showEnquiry ?? true) && empty($isOwner);
@endphp
@if($showCall || $showWhatsapp || $showEnquiry)
  <div class="profile-cta-bar profile-cta-bar--{{ $variant }}">
    @if($showCall)
      <a href="{{ $telUrl }}" class="profile-cta profile-cta-call" aria-label="Call">
        <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path fill="currentColor" d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/></svg>
        <span>Call</span>
      </a>
    @endif
    @if($showWhatsapp)
      <a href="{{ $itemWhatsappUrl }}" class="profile-cta profile-cta-wa" target="_blank" rel="noopener">
        <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path fill="currentColor" d="M17.47 14.38c-.29-.15-1.7-.84-1.96-.93-.26-.1-.45-.15-.64.15-.19.29-.74.93-.9 1.12-.17.19-.33.21-.62.08-.29-.15-1.22-.45-2.33-1.43-.86-.77-1.44-1.72-1.61-2.01-.17-.29-.02-.45.13-.59.13-.13.29-.33.43-.5.15-.17.19-.29.29-.48.1-.19.05-.36-.02-.51-.08-.15-.64-1.55-.88-2.12-.23-.56-.47-.48-.64-.49h-.55c-.19 0-.5.07-.76.36-.26.29-1 1-1 2.43s1.03 2.82 1.17 3.02c.15.19 2.03 3.1 4.92 4.35.69.3 1.22.48 1.64.61.69.22 1.31.19 1.8.12.55-.08 1.7-.7 1.94-1.37.24-.67.24-1.25.17-1.37-.07-.12-.26-.19-.55-.33zM12.04 21.5h-.01c-1.74 0-3.45-.47-4.95-1.35L3.5 21.5l1.38-3.5A9.96 9.96 0 0 1 2.05 12C2.06 6.5 6.55 2 12.05 2c2.66 0 5.16 1.04 7.04 2.93A9.9 9.9 0 0 1 22 12c0 5.5-4.48 9.99-9.96 9.5zm0-17.99h-.01C7.66 3.51 4.06 7.1 4.05 11.99c0 1.74.46 3.44 1.33 4.93l-.87 2.53 2.6-.83a8.48 8.48 0 0 0 4.92 1.54h.01c4.38 0 7.95-3.56 7.96-7.94 0-2.12-.83-4.12-2.34-5.62A7.93 7.93 0 0 0 12.04 3.51z"/></svg>
        <span>WhatsApp</span>
      </a>
    @endif
    @if($showEnquiry)
      <button
        type="button"
        class="profile-cta profile-cta-enquiry js-profile-enquiry"
        data-item-type="{{ $itemType }}"
        data-item-name="{{ $itemName }}"
        data-subject="{{ $subject }}"
      >
        <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path fill="currentColor" d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm0 14H5.17L4 17.17V4h16v12zM7 9h10v2H7V9zm0-3h10v2H7V6zm0 6h7v2H7v-2z"/></svg>
        <span>Send Enquiry</span>
      </button>
    @endif
  </div>
@endif
