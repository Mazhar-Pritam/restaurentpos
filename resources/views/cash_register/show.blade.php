@extends('Layouts.master')

@section('title', 'Register report')

@section('content')
  @if (session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      {{ session('success') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  @endif

  <div class="page-head">
    <div>
      <h1>Register report</h1>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb small mb-0">
          <li class="breadcrumb-item"><a href="{{ route('cash-register.index') }}">Cash register</a></li>
          <li class="breadcrumb-item active" aria-current="page">{{ $session->opened_at->format('d M Y') }}</li>
        </ol>
      </nav>
    </div>
    <a class="btn btn-light" href="{{ route('cash-register.index') }}"><i class="bi bi-arrow-left"></i> Back</a>
  </div>

  <div class="card-x mb-3">
    <div class="card-b">
      <div class="row g-3">
        <div class="col-md-3"><div class="text-muted small">Opened</div>{{ $session->opened_at->format('d M Y, h:i A') }}<div class="small text-muted">{{ $session->opener?->name }}</div></div>
        <div class="col-md-3"><div class="text-muted small">Closed</div>
          @if ($session->closed_at) {{ $session->closed_at->format('d M Y, h:i A') }}<div class="small text-muted">{{ $session->closer?->name }}</div>
          @else <span class="status cooking">Open</span> @endif
        </div>
        @if ($session->note)
          <div class="col-md-6"><div class="text-muted small">Note</div>{{ $session->note }}</div>
        @endif
      </div>
    </div>
  </div>

  <div class="card-x">
    <div class="card-h">Cash summary</div>
    <div class="card-b">
      @include('cash_register._summary', ['session' => $session, 'summary' => $summary])
      @unless ($session->isOpen())
        <table class="table table-x mb-0 mt-2">
          <tbody>
            <tr><td>Cash counted</td><td class="text-end">৳{{ number_format($session->counted_cash, 2) }}</td></tr>
            <tr>
              <th>Difference</th>
              <th class="text-end {{ (float) $session->difference == 0 ? '' : ((float) $session->difference < 0 ? 'text-danger' : 'text-success') }}">
                {{ (float) $session->difference > 0 ? '+' : '' }}৳{{ number_format($session->difference, 2) }}
                <span class="small text-muted">{{ (float) $session->difference < 0 ? '(short)' : ((float) $session->difference > 0 ? '(over)' : '(balanced)') }}</span>
              </th>
            </tr>
          </tbody>
        </table>
      @endunless
    </div>
  </div>
@endsection
