@extends('Layouts.master')

@section('title', 'Deliveries')

@section('content')
  @if (session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">{{ session('success') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
  @endif
  @if (session('error'))<div class="alert alert-danger" role="alert">{{ session('error') }}</div>@endif

  <div class="page-head">
    <div>
      <h1>Deliveries</h1>
      <nav aria-label="breadcrumb"><ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item">Orders</li><li class="breadcrumb-item active" aria-current="page">Deliveries</li>
      </ol></nav>
    </div>
    <span class="text-muted small">Delivered today: <strong>{{ $deliveredToday }}</strong></span>
  </div>

  <div class="card-x">
    <div class="card-h">Open delivery orders. Pick a rider; when the food reaches the customer, press Delivered.</div>
    <div class="table-responsive">
      <table class="table table-x align-middle mb-0">
        <thead>
          <tr>
            <th scope="col">Order</th><th scope="col">Deliver to</th><th scope="col">Status</th>
            <th scope="col" class="text-end">Collect</th><th scope="col">Rider</th><th scope="col" class="text-end">Action</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($orders as $o)
            @php $cod = $o->payment_method === 'cash'; @endphp
            <tr>
              <td><a href="{{ route('orders.show', $o) }}"><strong>{{ $o->order_no }}</strong></a>
                <div class="small text-muted">{{ $o->created_at->format('h:i A') }}</div></td>
              <td class="small">{{ $o->customer_name }} · {{ $o->delivery_phone }}<br>{{ $o->delivery_address }}@if ($o->delivery_zone), {{ $o->delivery_zone }}@endif</td>
              <td><span class="status {{ $o->status === 'cooking' ? 'cooking' : 'open' }}">{{ \App\Models\Order::STATUSES[$o->status] ?? $o->status }}</span></td>
              <td class="text-end">@if ($cod) ৳{{ number_format($o->total, 2) }}<div class="small text-muted">cash</div> @else <span class="text-muted small">Paid</span> @endif</td>
              <td>
                <form method="post" action="{{ route('deliveries.assign', $o) }}" class="d-flex gap-1">
                  @csrf
                  <select class="form-select form-select-sm" name="rider_id" aria-label="Rider for {{ $o->order_no }}">
                    <option value="">— none —</option>
                    @foreach ($riders as $r)
                      <option value="{{ $r->id }}" @selected((int) $o->rider_id === (int) $r->id)>{{ $r->name }}</option>
                    @endforeach
                  </select>
                  <button class="btn btn-sm btn-light">Set</button>
                </form>
              </td>
              <td class="text-end">
                @if ($o->status === 'ready')
                  <form method="post" action="{{ route('orders.status', $o) }}">@csrf @method('PATCH')
                    <input type="hidden" name="status" value="completed">
                    <button class="btn btn-sm btn-accent"><i class="bi bi-check2-circle"></i> Delivered</button>
                  </form>
                @else
                  <span class="text-muted small">In kitchen</span>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center text-muted py-4">No open delivery orders.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
