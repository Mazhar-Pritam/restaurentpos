@extends('Layouts.master')

@section('title', 'Online payments')

@section('content')
  @if (session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      {{ session('success') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  @endif
  @if ($errors->any())
    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
  @endif

  <div class="page-head">
    <div>
      <h1>Online payments</h1>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb small mb-0">
          <li class="breadcrumb-item">Website</li>
          <li class="breadcrumb-item active" aria-current="page">Online payments</li>
        </ol>
      </nav>
    </div>
  </div>

  @if ($attention > 0)
    <div class="alert alert-warning" role="alert">
      <strong>{{ $attention }}</strong> payment(s) were received but the order could not be placed (for example the stock ran out while the customer was paying).
      Refund the customer from the SSLCommerz merchant panel, then mark it as refunded below.
    </div>
  @endif

  <div class="card-x">
    <div class="card-h">
      <form class="row g-2 align-items-center" method="get">
        <div class="col-auto">
          <select class="form-select form-select-sm" name="status" aria-label="Status">
            <option value="">All statuses</option>
            @foreach (\App\Models\WebPayment::STATUSES as $value => $label)
              <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-auto"><input class="form-control form-control-sm" name="q" value="{{ request('q') }}" placeholder="Transaction ID" aria-label="Transaction ID"></div>
        <div class="col-auto"><button class="btn btn-sm btn-light">Filter</button></div>
      </form>
    </div>
    <div class="table-responsive">
      <table class="table table-x align-middle mb-0">
        <thead>
          <tr>
            <th scope="col">Date</th>
            <th scope="col">Transaction</th>
            <th scope="col">Customer</th>
            <th scope="col">Paid with</th>
            <th scope="col" class="text-end">Amount</th>
            <th scope="col">Order</th>
            <th scope="col">Status</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($payments as $p)
            <tr>
              <td class="small">{{ $p->created_at->format('d M Y, h:i A') }}</td>
              <td class="small"><code>{{ $p->tran_id }}</code></td>
              <td>{{ $p->account?->name ?? '—' }}<div class="small text-muted">{{ $p->account?->phone ?: $p->account?->email }}</div></td>
              <td class="small">{{ $p->card_type ?: '—' }}</td>
              <td class="text-end">৳{{ number_format($p->amount, 2) }}</td>
              <td>
                @if ($p->order)
                  <a href="{{ route('orders.show', $p->order) }}">{{ $p->order->order_no }}</a>
                @else — @endif
              </td>
              <td>
                @php $badge = ['paid' => 'success', 'pending' => 'secondary', 'failed' => 'danger', 'cancelled' => 'secondary', 'needs_review' => 'warning', 'refunded' => 'info'][$p->status] ?? 'secondary'; @endphp
                <span class="badge text-bg-{{ $badge }}">{{ \App\Models\WebPayment::STATUSES[$p->status] ?? $p->status }}</span>
                @if ($p->failure_reason)<div class="small text-muted">{{ $p->failure_reason }}</div>@endif
                @if ($p->admin_note)<div class="small text-muted">Note: {{ $p->admin_note }}</div>@endif
                @if ($p->status === 'needs_review')
                  @can('settings.edit')
                    <form method="post" action="{{ route('web-payments.refund', $p) }}" class="mt-2 d-flex gap-1">
                      @csrf
                      <input class="form-control form-control-sm" name="admin_note" required maxlength="200" placeholder="Refund note (e.g. refunded via panel)" aria-label="Refund note">
                      <button class="btn btn-sm btn-light" onclick="return confirm('Mark this payment as refunded?')">Refunded</button>
                    </form>
                  @endcan
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="7" class="text-center text-muted py-4">No online payments yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if ($payments->hasPages())<div class="p-3">{{ $payments->links() }}</div>@endif
  </div>
@endsection
