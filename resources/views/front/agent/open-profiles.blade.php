@extends('front.layouts.user')

@section('title', 'Assign profiles — Agent Portal')
@section('page_title', 'Assign profiles')
@section('body_attrs', 'class="user-panel-body" data-page="agent-open-profiles" data-title="Assign profiles"')

@section('content')
<div class="user-content">
  <div class="user-toolbar">
    <span class="user-text-muted">Unassigned customers and released open profiles. Use Switch login to open the customer area.</span>
  </div>
  <div class="user-table-wrap">
    <table class="user-table">
      <thead>
        <tr>
          <th>Customer</th>
          <th>Original agent</th>
          <th>Registered</th>
          <th>Profile</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($tasks as $task)
          @php $customer = $task->customer; @endphp
          <tr>
            <td>
              <strong>{{ $customer?->companyProfile?->company_name ?: $customer?->fullName() ?: 'Customer' }}</strong>
              <div class="user-text-muted" style="font-size:12px;">{{ $customer?->email }}</div>
            </td>
            <td>
              @if(! $customer?->referred_by_id || (int) ($task->source_agent_id ?? 0) < 1)
                <span class="user-text-muted">Unassigned</span>
              @else
                {{ $task->sourceAgent?->fullName() ?: '—' }}
              @endif
            </td>
            <td>{{ $customer?->created_at?->format('M j, Y g:i A') ?: '—' }}</td>
            <td>
              <span class="user-badge {{ ($customer->profile_level ?? '') === 'complete' ? 'user-badge-success' : (($customer->profile_level ?? '') === 'medium' ? 'user-badge-warning' : 'user-badge-danger') }}">{{ (int) ($customer->profile_percent ?? 0) }}%</span>
              <span class="user-badge user-badge-warning">Open</span>
            </td>
            <td>
              <div class="user-table-actions">
                @if($customer && $task->can_switch)
                  @include('front.partials.agent.switch-login-form', ['customer' => $customer])
                @endif
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="5" class="user-text-muted" style="text-align:center;padding:24px;">No profiles available to assign right now.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @include('front.partials.pagination-bar', ['paginator' => $tasks])
</div>
@endsection
