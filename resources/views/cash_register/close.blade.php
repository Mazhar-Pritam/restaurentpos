@extends('Layouts.master')

@section('title', 'Close register')

@section('content')
  <div class="page-head">
    <div>
      <h1>Close register</h1>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb small mb-0">
          <li class="breadcrumb-item"><a href="{{ route('cash-register.index') }}">Cash register</a></li>
          <li class="breadcrumb-item active" aria-current="page">Close</li>
        </ol>
      </nav>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-lg-6">
      <div class="card-x">
        <div class="card-h">What the system expects</div>
        <div class="card-b">
          <div class="small text-muted mb-2">Since {{ $session->opened_at->format('d M Y, h:i A') }}</div>
          @include('cash_register._summary', ['session' => $session, 'summary' => $summary])
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="card-x">
        <div class="card-h">Count the drawer</div>
        <div class="card-b">
          <form method="POST" action="{{ route('cash-register.close.store', $session) }}">
            @csrf
            <label class="form-label" for="counted_cash">Cash counted (৳)</label>
            <input class="form-control @error('counted_cash') is-invalid @enderror" id="counted_cash" name="counted_cash" type="number"
                   step="0.01" min="0" value="{{ old('counted_cash') }}" required autofocus>
            @error('counted_cash') <div class="invalid-feedback">{{ $message }}</div> @enderror

            <label class="form-label mt-3" for="note">Note <span class="text-muted">(required if the amount does not match)</span></label>
            <input class="form-control @error('note') is-invalid @enderror" id="note" name="note" type="text" maxlength="255" value="{{ old('note') }}">
            @error('note') <div class="invalid-feedback">{{ $message }}</div> @enderror

            <div class="form-text mt-2">The final figures are calculated and saved when you press Close. A closed register cannot be changed.</div>

            <div class="d-flex gap-2 mt-4">
              <button class="btn btn-accent" type="submit"><i class="bi bi-lock"></i> Close register</button>
              <a class="btn btn-light" href="{{ route('cash-register.index') }}">Cancel</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
@endsection
