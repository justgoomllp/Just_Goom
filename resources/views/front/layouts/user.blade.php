<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', 'Dashboard — Just Goom')</title>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  @include('partials.favicon')
  <link rel="stylesheet" href="{{ asset('front/assets/css/users.css') }}?v=5">
  <link rel="stylesheet" href="{{ asset('assets/vendors/font-awesome/css/font-awesome.min.css') }}">
  @stack('styles')
</head>
<body class="user-panel-body" @yield('body_attrs')>

  <div class="user-sidebar-overlay"></div>
  <div class="user-wrap">
    <aside class="user-sidebar" id="userSidebar">
      @include(request()->routeIs('front.agent.*') ? 'front.partials.agent.sidebar' : 'front.partials.users.sidebar')
    </aside>
    <div class="user-main">
      @include('front.partials.agent.impersonation-bar')
      @include('front.partials.users.header')
      @yield('content')
      @include('front.partials.users.footer')
    </div>
  </div>

  @if(empty($hasActivePlan) && empty($isAgentPortal))
    @include('front.partials.users.plan-required-modal')
  @endif
  @include('front.partials.users.confirm-modal')

  <script src="{{ asset('assets/js/no-autofill.js') }}?v=1"></script>
  <script src="{{ asset('assets/js/email-check.js') }}?v=1"></script>
  @stack('scripts')
  @php
    $jgFlash = array_filter([
        'success' => session('success'),
        'error' => session('error'),
        'info' => session('info'),
        'warning' => session('warning'),
    ]);
  @endphp
  @if($jgFlash !== [])
    <script>
      window.JG_FLASH = @json($jgFlash);
    </script>
  @endif
  @if(session('celebrate'))
    <script>
      window.JG_CELEBRATE = @json(session('celebrate'));
    </script>
  @endif
  <script src="{{ asset('front/assets/js/celebrate.js') }}?v=3"></script>
  <script>if (typeof JGCelebrateBoot === 'function') JGCelebrateBoot();</script>
  <script>
    window.JG_USER = @json(['name' => auth()->user()?->companyProfile?->company_name ?? auth()->user()?->fullName() ?? 'User', 'email' => auth()->user()?->email]);
  </script>
  <script src="{{ asset('front/assets/js/users-nav.js') }}"></script>
  <script src="{{ asset('front/assets/js/users.js') }}"></script>
</body>
</html>
