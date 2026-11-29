@extends('Layouts.master')

@section('title', 'Reservations')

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
      <h1>Reservations</h1>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb small mb-0">
          <li class="breadcrumb-item">Restaurant</li>
          <li class="breadcrumb-item active" aria-current="page">Reservations</li>
        </ol>
      </nav>
    </div>
    @can('reservations.create')
      <a class="btn btn-accent" href="{{ route('reservations.create') }}">
        <i class="bi bi-plus-lg"></i> New reservation
      </a>
    @endcan
  </div>

  <div class="card-x">
    <div class="card-h">
      <span>Bookings</span>
      <form class="d-flex flex-wrap gap-2" method="GET" action="{{ route('reservations.index') }}">
        <select class="form-select" name="status" aria-label="Status">
          <option value="">All statuses</option>
          @foreach (\App\Models\Reservation::STATUSES as $value => $label)
            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
          @endforeach
        </select>
        <input class="form-control" type="date" name="from" value="{{ $from }}" aria-label="From date">
        <input class="form-control" type="date" name="to" value="{{ request('to') }}" aria-label="To date">
        <input class="form-control" type="search" name="search" value="{{ request('search') }}" placeholder="Name or phone" aria-label="Search">
        <button class="btn btn-light" type="submit"><i class="bi bi-search"></i> Search</button>
        <a class="btn btn-light" href="{{ route('reservations.index', ['from' => '']) }}">Show all dates</a>
      </form>
    </div>

    <div class="table-responsive">
      <table class="table table-x align-middle mb-0">
        <thead>
          <tr>
            <th scope="col">When</th>
            <th scope="col">Guest</th>
            <th scope="col">Phone</th>
            <th scope="col">Table</th>
            <th scope="col">Guests</th>
            <th scope="col">Status</th>
            <th scope="col" class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($reservations as $reservation)
            <tr>
              <td>
                {{ $reservation->reserved_at->format('d M Y') }}
                <div class="small text-muted">{{ $reservation->reserved_at->format('h:i A') }}</div>
              </td>
              <td>
                {{ $reservation->name }}
                @if ($reservation->note)
                  <div class="small text-muted">{{ $reservation->note }}</div>
                @endif
              </td>
              <td>{{ $reservation->phone }}</td>
              <td>{{ $reservation->table?->name ?? '—' }}</td>
              <td>{{ $reservation->guests }}</td>
              <td>
                <span class="status {{ ['booked' => 'open', 'seated' => 'cooking', 'completed' => 'paid'][$reservation->status] ?? 'low' }}">
                  {{ \App\Models\Reservation::STATUSES[$reservation->status] ?? $reservation->status }}
                </span>
              </td>
              <td class="text-end">
                @can('reservations.update_status')
                  @if ($reservation->status === 'booked')
                    <form class="d-inline" method="POST" action="{{ route('reservations.status', $reservation) }}">
                      @csrf
                      @method('PATCH')
                      <input type="hidden" name="status" value="seated">
                      <button class="btn btn-sm btn-light" type="submit"><i class="bi bi-person-check"></i> Seat</button>
                    </form>
                    <form class="d-inline" method="POST" action="{{ route('reservations.status', $reservation) }}"
                          onsubmit="return confirm('Cancel this reservation?');">
                      @csrf
                      @method('PATCH')
                      <input type="hidden" name="status" value="cancelled">
                      <button class="btn btn-sm btn-light" type="submit"><i class="bi bi-x-lg"></i> Cancel</button>
                    </form>
                    <form class="d-inline" method="POST" action="{{ route('reservations.status', $reservation) }}"
                          onsubmit="return confirm('Mark this guest as no-show?');">
                      @csrf
                      @method('PATCH')
                      <input type="hidden" name="status" value="no_show">
                      <button class="btn btn-sm btn-light" type="submit"><i class="bi bi-person-x"></i> No-show</button>
                    </form>
                  @endif
                  @if ($reservation->status === 'seated')
                    <form class="d-inline" method="POST" action="{{ route('reservations.status', $reservation) }}">
                      @csrf
                      @method('PATCH')
                      <input type="hidden" name="status" value="completed">
                      <button class="btn btn-sm btn-light" type="submit"><i class="bi bi-check2-all"></i> Complete</button>
                    </form>
                  @endif
                @endcan
                @can('reservations.edit')
                  @if ($reservation->status === 'booked')
                    <a class="btn btn-sm btn-light" href="{{ route('reservations.edit', $reservation) }}">
                      <i class="bi bi-pencil"></i> Edit
                    </a>
                  @endif
                @endcan
                @can('reservations.delete')
                  <form class="d-inline" method="POST" action="{{ route('reservations.destroy', $reservation) }}"
                        onsubmit="return confirm('Delete this reservation?');">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-light text-danger" type="submit"><i class="bi bi-trash"></i> Delete</button>
                  </form>
                @endcan
              </td>
            </tr>
          @empty
            <tr><td colspan="7" class="text-center text-muted py-4">No reservations found.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if ($reservations->hasPages())
      <div class="card-b">{{ $reservations->links('pagination::bootstrap-5') }}</div>
    @endif
  </div>
@endsection
