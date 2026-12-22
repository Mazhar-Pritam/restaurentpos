@extends('Layouts.master')

@section('title', 'New delivery zone')

@section('content')
  <div class="page-head">
    <div>
      <h1>New delivery zone</h1>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb small mb-0">
          <li class="breadcrumb-item"><a href="{{ route('delivery-zones.index') }}">Delivery zones</a></li>
          <li class="breadcrumb-item active" aria-current="page">New</li>
        </ol>
      </nav>
    </div>
  </div>

  @include('delivery_zones._form')
@endsection
