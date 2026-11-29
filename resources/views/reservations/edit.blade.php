@extends('Layouts.master')

@section('title', 'Edit reservation')

@section('content')
  <div class="page-head">
    <div>
      <h1>Edit reservation</h1>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb small mb-0">
          <li class="breadcrumb-item"><a href="{{ route('reservations.index') }}">Reservations</a></li>
          <li class="breadcrumb-item active" aria-current="page">{{ $reservation->name }}</li>
        </ol>
      </nav>
    </div>
  </div>

  @include('reservations._form')
@endsection
