@extends('Layouts.master')

@section('title', 'Edit coupon')

@section('content')
  <div class="page-head">
    <div>
      <h1>Edit coupon</h1>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb small mb-0">
          <li class="breadcrumb-item"><a href="{{ route('coupons.index') }}">Coupons</a></li>
          <li class="breadcrumb-item active" aria-current="page">{{ $coupon->code }}</li>
        </ol>
      </nav>
    </div>
  </div>

  @include('coupons._form')
@endsection
