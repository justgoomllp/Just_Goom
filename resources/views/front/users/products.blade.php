@extends('front.layouts.user')

@section('title', 'My Products — Just Goom')
@section('page_title', 'My Products')
@section('body_attrs', 'class="user-panel-body" data-page="products" data-title="My Products"')

@section('content')
<div class="user-content">
      <div class="user-stat-row" style="grid-template-columns:repeat(2,1fr);margin-bottom:20px">
        <div class="user-stat-card red"><span class="user-stat-icon">📦</span><div class="user-stat-info"><h3>{{ $stats['products'] }}</h3><span>Products</span></div></div>
        <div class="user-stat-card yellow"><span class="user-stat-icon">🏷️</span><div class="user-stat-info"><h3>{{ $products->total() }}</h3><span>Listed</span></div></div>
      </div>
      <div class="user-toolbar">
        <span class="user-text-muted">Manage products shown on your public profile.</span>
        @include('front.partials.users.plan-limit-add', [
          'href' => route('front.users.product-add'),
          'label' => '+ Add Product',
          'quota' => $planQuota ?? [],
        ])
      </div>
      <div class="user-table-wrap">
        <table class="user-table">
          <thead><tr><th>#</th><th>Name</th><th>Price</th><th>Description</th><th>Added</th><th>Action</th></tr></thead>
          <tbody>
            @forelse($products as $product)
            <tr>
              <td>{{ $loop->iteration + ($products->currentPage() - 1) * $products->perPage() }}</td>
              <td><strong>{{ $product->product_name }}</strong></td>
              <td>{{ $product->formattedPrice() ?? '—' }}</td>
              <td>{{ Str::limit($product->product_desc, 60) ?: '—' }}</td>
              <td>{{ $product->created_at?->format('M j, Y') }}</td>
              <td>
                <a href="{{ route('front.users.products.edit', $product) }}" class="user-table-action">Edit</a>
                ·
                <form method="POST" action="{{ route('front.users.products.destroy', $product) }}" style="display:inline" onsubmit="return confirm('Remove this product?');">
                  @csrf @method('DELETE')
                  <button type="submit" class="user-table-action-muted" style="background:none;border:none;padding:0;cursor:pointer;font:inherit;">Delete</button>
                </form>
              </td>
            </tr>
            @empty
            <tr>
              <td colspan="6" class="user-text-muted" style="text-align:center;padding:24px;">No products yet. Add your first product to show it on your public profile.</td>
            </tr>
            @endforelse
          </tbody>
        </table>
      </div>
      {{ $products->links('front.partials.pagination') }}
    </div>
@endsection
