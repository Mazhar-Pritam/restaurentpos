@extends('Layouts.master')

@section('title', 'New reservation')

@section('content')
  <div class="page-head">
    <div>
      <h1>New reservation</h1>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb small mb-0">
          <li class="breadcrumb-item"><a href="{{ route('reservations.index') }}">Reservations</a></li>
          <li class="breadcrumb-item active" aria-current="page">New</li>
        </ol>
      </nav>
    </div>
  </div>

  @include('reservations._form')
@endsection
