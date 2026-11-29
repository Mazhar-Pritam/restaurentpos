@extends('Layouts.master')

@section('title', 'Open register')

@section('content')
  <div class="page-head">
    <div>
      <h1>Open register</h1>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb small mb-0">
          <li class="breadcrumb-item"><a href="{{ route('cash-register.index') }}">Cash register</a></li>
          <li class="breadcrumb-item active" aria-current="page">Open</li>
        </ol>
      </nav>
    </div>
  </div>

  <div class="card-x">
    <div class="card-h">Starting cash</div>
    <div class="card-b">
      <form method="POST" action="{{ route('cash-register.store') }}">
        @csrf
        <label class="form-label" for="opening_cash">Cash in the drawer now (৳)</label>
        <input class="form-control @error('opening_cash') is-invalid @enderror" id="opening_cash" name="opening_cash" type="number"
               step="0.01" min="0" value="{{ old('opening_cash', $suggested) }}" required autofocus style="max-width:240px">
        @error('opening_cash') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
        @if ($suggested !== null)
          <div class="form-text">Filled from the cash counted when the last register was closed. Change it if the drawer holds a different amount.</div>
        @endif
        <div class="d-flex gap-2 mt-4">
          <button class="btn btn-accent" type="submit"><i class="bi bi-unlock"></i> Open register</button>
          <a class="btn btn-light" href="{{ route('cash-register.index') }}">Cancel</a>
        </div>
      </form>
    </div>
  </div>
@endsection
