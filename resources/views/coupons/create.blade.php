@extends('Layouts.master')

@section('title', 'New coupon')

@section('content')
  <div class="page-head">
    <div>
      <h1>New coupon</h1>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb small mb-0">
          <li class="breadcrumb-item"><a href="{{ route('coupons.index') }}">Coupons</a></li>
          <li class="breadcrumb-item active" aria-current="page">New</li>
        </ol>
      </nav>
    </div>
  </div>

  @include('coupons._form')
@endsection
