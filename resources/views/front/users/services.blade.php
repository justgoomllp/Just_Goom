@extends('front.layouts.user')

@section('title', 'My Services — Just Goom')
@section('page_title', 'My Services')
@section('body_attrs', 'class="user-panel-body" data-page="services" data-title="My Services"')

@section('content')
<div class="user-content">
      <div class="user-stat-row" style="grid-template-columns:repeat(2,1fr);margin-bottom:20px">
        <div class="user-stat-card green"><span class="user-stat-icon">💼</span><div class="user-stat-info"><h3>{{ $stats['services'] }}</h3><span>Services</span></div></div>
        <div class="user-stat-card yellow"><span class="user-stat-icon">🔧</span><div class="user-stat-info"><h3>{{ $services->total() }}</h3><span>Listed</span></div></div>
      </div>
      <div class="user-toolbar">
        <span class="user-text-muted">Manage services shown on your public profile.</span>
        @include('front.partials.users.plan-limit-add', [
          'href' => route('front.users.service-add'),
          'label' => '+ Add Service',
          'quota' => $planQuota ?? [],
        ])
      </div>
      <div class="user-table-wrap">
        <table class="user-table">
          <thead><tr><th>#</th><th>Name</th><th>Price</th><th>Description</th><th>Added</th><th>Action</th></tr></thead>
          <tbody>
            @forelse($services as $service)
            <tr>
              <td>{{ $loop->iteration + ($services->currentPage() - 1) * $services->perPage() }}</td>
              <td><strong>{{ $service->product_name }}</strong></td>
              <td>{{ $service->formattedPrice() ?? '—' }}</td>
              <td>{{ Str::limit($service->product_desc, 60) ?: '—' }}</td>
              <td>{{ $service->created_at?->format('M j, Y') }}</td>
              <td>
                <a href="{{ route('front.users.services.edit', $service) }}" class="user-table-action">Edit</a>
                ·
                <form method="POST" action="{{ route('front.users.services.destroy', $service) }}" style="display:inline" onsubmit="return confirm('Remove this service?');">
                  @csrf @method('DELETE')
                  <button type="submit" class="user-table-action-muted" style="background:none;border:none;padding:0;cursor:pointer;font:inherit;">Delete</button>
                </form>
              </td>
            </tr>
            @empty
            <tr>
              <td colspan="6" class="user-text-muted" style="text-align:center;padding:24px;">No services yet. Add your first service to show it on your public profile.</td>
            </tr>
            @endforelse
          </tbody>
        </table>
      </div>
      {{ $services->links('front.partials.pagination') }}
    </div>
@endsection
