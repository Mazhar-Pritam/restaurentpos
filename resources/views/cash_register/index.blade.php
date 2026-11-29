@extends('Layouts.master')

@section('title', 'Cash register')

@section('content')
  @if (session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      {{ session('success') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  @endif
  @if (session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      {{ session('error') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  @endif

  <div class="page-head">
    <div>
      <h1>Cash register</h1>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb small mb-0">
          <li class="breadcrumb-item">Money</li>
          <li class="breadcrumb-item active" aria-current="page">Cash register</li>
        </ol>
      </nav>
    </div>
    @if (! $current)
      @can('register.open')
        <a class="btn btn-accent" href="{{ route('cash-register.open') }}"><i class="bi bi-unlock"></i> Open register</a>
      @endcan
    @endif
  </div>

  <div class="card-x mb-3">
    <div class="card-h">
      <span>Current register</span>
      @if ($current)
        @can('register.close')
          <a class="btn btn-sm btn-accent" href="{{ route('cash-register.close', $current) }}"><i class="bi bi-lock"></i> Close register</a>
        @endcan
      @endif
    </div>
    @if ($current)
      <div class="card-b">
        <div class="small text-muted mb-2">
          Opened {{ $current->opened_at->format('d M Y, h:i A') }} by {{ $current->opener?->name ?? '—' }} · live figures
        </div>
        @include('cash_register._summary', ['session' => $current, 'summary' => $summary])
      </div>
    @else
      <div class="card-b text-muted">No register is open. Open it at the start of the shift with the cash already in the drawer.</div>
    @endif
  </div>

  <div class="card-x">
    <div class="card-h">Closed registers</div>
    <div class="table-responsive">
      <table class="table table-x align-middle mb-0">
        <thead>
          <tr>
            <th scope="col">Opened</th>
            <th scope="col">Closed</th>
            <th scope="col" class="text-end">Expected</th>
            <th scope="col" class="text-end">Counted</th>
            <th scope="col" class="text-end">Difference</th>
            <th scope="col">Closed by</th>
            <th scope="col" class="text-end"></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($sessions as $s)
            <tr>
              <td>{{ $s->opened_at->format('d M Y, h:i A') }}</td>
              <td>{{ $s->closed_at?->format('d M Y, h:i A') }}</td>
              <td class="text-end">৳{{ number_format($s->expected_cash, 2) }}</td>
              <td class="text-end">৳{{ number_format($s->counted_cash, 2) }}</td>
              <td class="text-end {{ (float) $s->difference == 0 ? '' : ((float) $s->difference < 0 ? 'text-danger' : 'text-success') }}">
                {{ (float) $s->difference > 0 ? '+' : '' }}৳{{ number_format($s->difference, 2) }}
              </td>
              <td>{{ $s->closer?->name ?? '—' }}</td>
              <td class="text-end"><a class="btn btn-sm btn-light" href="{{ route('cash-register.show', $s) }}"><i class="bi bi-eye"></i> View</a></td>
            </tr>
          @empty
            <tr><td colspan="7" class="text-center text-muted py-4">No closed registers yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if ($sessions->hasPages())
      <div class="card-b">{{ $sessions->links('pagination::bootstrap-5') }}</div>
    @endif
  </div>
@endsection
