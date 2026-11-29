@extends('Layouts.master')

@section('title', 'Sales report')

@section('content')
  @include('reports._head', ['title' => 'Sales report'])
  @include('reports._filter', ['route' => 'reports.sales'])

  <div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><div class="card-x"><div class="card-b"><div class="text-muted small">Orders</div><div class="fs-4 fw-bold">{{ $totals->cnt }}</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card-x"><div class="card-b"><div class="text-muted small">Gross sales (with VAT)</div><div class="fs-4 fw-bold">৳{{ number_format($totals->total, 2) }}</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card-x"><div class="card-b"><div class="text-muted small">Refunds ({{ $returns->cnt }})</div><div class="fs-4 fw-bold text-danger">−৳{{ number_format($returns->refund, 2) }}</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card-x"><div class="card-b"><div class="text-muted small">Net sales</div><div class="fs-4 fw-bold">৳{{ number_format($net, 2) }}</div></div></div></div>
  </div>

  <div class="row g-3 mb-3">
    <div class="col-lg-8">
      <div class="card-x h-100">
        <div class="card-h">Day by day</div>
        <div class="table-responsive">
          <table class="table table-x align-middle mb-0">
            <thead>
              <tr>
                <th scope="col">Date</th>
                <th scope="col" class="text-end">Orders</th>
                <th scope="col" class="text-end">Subtotal</th>
                <th scope="col" class="text-end">Discount</th>
                <th scope="col" class="text-end">VAT</th>
                <th scope="col" class="text-end">Total</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($daily as $row)
                <tr>
                  <td>{{ \Illuminate\Support\Carbon::parse($row->d)->format('d M Y, D') }}</td>
                  <td class="text-end">{{ $row->cnt }}</td>
                  <td class="text-end">৳{{ number_format($row->subtotal, 2) }}</td>
                  <td class="text-end">৳{{ number_format($row->discount, 2) }}</td>
                  <td class="text-end">৳{{ number_format($row->vat, 2) }}</td>
                  <td class="text-end">৳{{ number_format($row->total, 2) }}</td>
                </tr>
              @empty
                <tr><td colspan="6" class="text-center text-muted py-4">No sales in this period.</td></tr>
              @endforelse
            </tbody>
            @if ($daily->isNotEmpty())
              <tfoot>
                <tr>
                  <th>Total</th>
                  <th class="text-end">{{ $totals->cnt }}</th>
                  <th class="text-end">৳{{ number_format($totals->subtotal, 2) }}</th>
                  <th class="text-end">৳{{ number_format($totals->discount, 2) }}</th>
                  <th class="text-end">৳{{ number_format($totals->vat, 2) }}</th>
                  <th class="text-end">৳{{ number_format($totals->total, 2) }}</th>
                </tr>
              </tfoot>
            @endif
          </table>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card-x mb-3">
        <div class="card-h">By payment method</div>
        <div class="table-responsive">
          <table class="table table-x mb-0">
            <tbody>
              @forelse ($byMethod as $row)
                <tr>
                  <td>{{ \App\Models\Order::PAYMENT_METHODS[$row->payment_method] ?? $row->payment_method }} <span class="text-muted small">({{ $row->cnt }})</span></td>
                  <td class="text-end">৳{{ number_format($row->total, 2) }}</td>
                </tr>
              @empty
                <tr><td class="text-muted">No data.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      <div class="card-x">
        <div class="card-h">By order type</div>
        <div class="table-responsive">
          <table class="table table-x mb-0">
            <tbody>
              @forelse ($byType as $row)
                <tr>
                  <td>{{ \App\Models\Order::TYPES[$row->type] ?? $row->type }} <span class="text-muted small">({{ $row->cnt }})</span></td>
                  <td class="text-end">৳{{ number_format($row->total, 2) }}</td>
                </tr>
              @empty
                <tr><td class="text-muted">No data.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="card-x">
    <div class="card-h">Top selling items</div>
    <div class="table-responsive">
      <table class="table table-x align-middle mb-0">
        <thead>
          <tr><th scope="col">Item</th><th scope="col" class="text-end">Qty sold</th><th scope="col" class="text-end">Revenue</th></tr>
        </thead>
        <tbody>
          @forelse ($topItems as $row)
            <tr>
              <td>{{ $row->item_name }}</td>
              <td class="text-end">{{ $row->qty }}</td>
              <td class="text-end">৳{{ number_format($row->revenue, 2) }}</td>
            </tr>
          @empty
            <tr><td colspan="3" class="text-center text-muted py-4">No items sold.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
