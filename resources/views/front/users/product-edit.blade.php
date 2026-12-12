@extends('front.layouts.user')

@section('title', 'Edit Product — Just Goom')
@section('page_title', 'My Products')
@section('body_attrs', 'class="user-panel-body" data-page="products" data-title="My Products"')

@section('content')
<div class="user-content">
      <nav class="user-form-breadcrumb"><a href="{{ route('front.users.products') }}">My Products</a> <span>/</span> <span>Edit Product</span></nav>
      <h2 class="user-form-page-title">Edit Product</h2>
      <p class="user-form-page-desc">Update this product on your public profile.</p>

      @if($errors->any())
        <div class="user-alert user-alert-error" style="margin-bottom:16px;padding:12px 14px;border-radius:8px;background:#fdecea;color:#c0392b;border:1px solid #f5c6cb;">
          @foreach($errors->all() as $error)
            <p style="margin:0 0 4px;">{{ $error }}</p>
          @endforeach
        </div>
      @endif

      <div class="user-form-card user-form-card-wide">
        <form method="POST" action="{{ route('front.users.products.update', $product) }}" enctype="multipart/form-data" id="serviceForm" data-item-label="Product" novalidate>
          @csrf
          @method('PUT')
          <input type="hidden" name="type" value="product">
          <div class="user-form-group" data-field="product_name">
            <label>Product Name *</label>
            <input type="text" name="product_name" class="user-form-control @error('product_name') is-invalid @enderror" value="{{ old('product_name', $product->product_name) }}" maxlength="200">
            <small class="user-field-error">@error('product_name'){{ $message }}@enderror</small>
          </div>
          <div class="user-form-group" data-field="product_desc">
            <label>Short Description</label>
            <textarea name="product_desc" class="user-form-control @error('product_desc') is-invalid @enderror" rows="3" maxlength="5000">{{ old('product_desc', $product->product_desc) }}</textarea>
            <small class="user-field-error">@error('product_desc'){{ $message }}@enderror</small>
          </div>
          <div class="user-form-group" data-field="price">
            <label>Price (optional)</label>
            <input type="text" name="price" class="user-form-control @error('price') is-invalid @enderror" value="{{ old('price', $product->price) }}" placeholder="e.g. 1500, 1500.00, or 1500+" inputmode="decimal" maxlength="20">
            <small class="user-field-error">@error('price'){{ $message }}@enderror</small>
          </div>
          <div class="user-form-group" data-field="product_image">
            <label>Product Image</label>
            @if($product->product_image)
              <img src="{{ asset($product->product_image) }}" alt="{{ $product->product_name }}" class="user-preview-thumb" style="display:block;margin-bottom:12px;max-width:160px;max-height:120px;object-fit:cover;border-radius:8px;">
            @endif
            <div class="user-upload-zone">
              <input type="file" name="product_image" accept="image/jpeg,image/png,image/webp,image/gif" hidden>
              <p>@if($product->product_image)Replace product image (optional)@else Upload product image (optional)@endif</p>
            </div>
            <p class="user-form-hint">JPG, PNG, WebP or GIF · max 2 MB</p>
            <small class="user-field-error">@error('product_image'){{ $message }}@enderror</small>
          </div>
          <div class="user-form-actions">
            <div class="user-form-actions-left">
              <button type="submit" form="productDeleteForm" class="user-btn user-btn-danger" onclick="return confirm('Remove this product?');">Remove Product</button>
            </div>
            <a href="{{ route('front.users.products') }}" class="user-btn user-btn-default">Cancel</a>
            <button type="submit" id="serviceUpdateBtn" class="user-btn user-btn-primary" disabled>Update Product</button>
          </div>
        </form>
        <form id="productDeleteForm" method="POST" action="{{ route('front.users.products.destroy', $product) }}">
          @csrf
          @method('DELETE')
        </form>
      </div>
    </div>
@endsection

@push('scripts')
<script src="{{ asset('front/assets/js/service-form.js') }}"></script>
@endpush
