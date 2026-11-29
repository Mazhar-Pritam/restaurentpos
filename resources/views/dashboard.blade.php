@extends('Layouts.master')

@section('title', 'Dashboard')

@section('content')
  <div class="page-head">
    <div>
      <h1>Dashboard</h1>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb small mb-0">
          <li class="breadcrumb-item">Overview</li>
          <li class="breadcrumb-item active" aria-current="page">{{ now()->format('l, d M Y') }}</li>
        </ol>
      </nav>
    </div>
    @can('orders.create')
      <a class="btn btn-accent" href="{{ route('pos') }}"><i class="bi bi-receipt"></i> New order</a>
    @endcan
  </div>

  {{-- KPI --}}
  <div class="row g-3 mb-3">
    @can('orders.view')
      <div class="col-6 col-xl-3">
        <div class="card-x h-100"><div class="card-b">
          <div class="text-muted small">Today's sales</div>
          <div class="fs-4 fw-bold">৳{{ number_format($todaySales, 2) }}</div>
          <div class="small text-muted">{{ $todayOrders }} order(s)@if ($todayRefunds > 0) · refunds ৳{{ number_format($todayRefunds, 2) }}@endif</div>
        </div></div>
      </div>
      <div class="col-6 col-xl-3">
        <div class="card-x h-100"><div class="card-b">
          <div class="text-muted small">Orders in progress</div>
          <div class="fs-4 fw-bold">{{ $activeOrders }}</div>
          @can('kitchen.view')
            <a class="small" href="{{ route('kitchen') }}">Open kitchen display</a>
          @endcan
        </div></div>
      </div>
    @endcan

    @can('reports.sales')
      <div class="col-6 col-xl-3">
        <div class="card-x h-100"><div class="card-b">
          <div class="text-muted small">This month · net sales</div>
          <div class="fs-4 fw-bold">৳{{ number_format($monthNet, 2) }}</div>
          <a class="small" href="{{ route('reports.sales') }}">Sales report</a>
        </div></div>
      </div>
    @endcan

    @can('reports.profit_loss')
      <div class="col-6 col-xl-3">
        <div class="card-x h-100"><div class="card-b">
          <div class="text-muted small">This month · expenses</div>
          <div class="fs-4 fw-bold">৳{{ number_format($monthExpense, 2) }}</div>
          <a class="small" href="{{ route('reports.profit-loss') }}">Profit and loss</a>
        </div></div>
      </div>
    @endcan

    @can('ingredients.view')
      <div class="col-6 col-xl-3">
        <div class="card-x h-100"><div class="card-b">
          <div class="text-muted small">Low / out of stock</div>
          <div class="fs-4 fw-bold {{ $lowCount > 0 ? 'text-danger' : '' }}">{{ $lowCount }}</div>
          <a class="small" href="{{ route('low-stock') }}">View list</a>
        </div></div>
      </div>
    @endcan

    @can('tables.view')
      <div class="col-6 col-xl-3">
        <div class="card-x h-100"><div class="card-b">
          <div class="text-muted small">Tables</div>
          <div class="fs-4 fw-bold">{{ $tables['available'] ?? 0 }} free</div>
          <div class="small text-muted">{{ $tables['occupied'] ?? 0 }} occupied · {{ $tables['reserved'] ?? 0 }} reserved</div>
        </div></div>
      </div>
    @endcan
  </div>

  <div class="row g-3 mb-3">
    @can('orders.view')
      <div class="col-lg-8">
        <div class="card-x h-100">
          <div class="card-h">Sales · last 7 days</div>
          <div class="card-b"><div style="position:relative;height:260px"><canvas id="dbSalesChart" aria-label="Sales for the last 7 days"></canvas></div></div>
        </div>
      </div>
      <div class="col-lg-4">
        <div class="card-x h-100">
          <div class="card-h">Top items this month</div>
          <div class="table-responsive">
            <table class="table table-x mb-0">
              <tbody>
                @forelse ($topItems as $row)
                  <tr><td>{{ $row->item_name }}</td><td class="text-end">{{ $row->qty }} sold</td></tr>
                @empty
                  <tr><td class="text-center text-muted py-4">No sales yet this month.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    @endcan
  </div>

  <div class="row g-3">
    @can('orders.view')
      <div class="col-lg-6">
        <div class="card-x h-100">
          <div class="card-h"><span>Recent orders</span><a class="small" href="{{ route('orders.index') }}">All orders</a></div>
          <div class="table-responsive">
            <table class="table table-x align-middle mb-0">
              <tbody>
                @forelse ($recentOrders as $order)
                  <tr>
                    <td><a href="{{ route('orders.show', $order) }}">{{ $order->order_no }}</a>
                      <div class="small text-muted">{{ $order->created_at->format('d M, h:i A') }}</div></td>
                    <td>{{ \App\Models\Order::TYPES[$order->type] ?? $order->type }}{{ $order->table ? ' · ' . $order->table->name : '' }}</td>
                    <td><span class="status {{ $order->status === 'cooking' ? 'cooking' : ($order->status === 'ready' ? 'open' : 'paid') }}">{{ \App\Models\Order::STATUSES[$order->status] ?? $order->status }}</span></td>
                    <td class="text-end">৳{{ number_format($order->total, 2) }}</td>
                  </tr>
                @empty
                  <tr><td class="text-center text-muted py-4">No orders yet.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    @endcan

    <div class="col-lg-6">
      @can('reservations.view')
        <div class="card-x mb-3">
          <div class="card-h"><span>Today's reservations</span><a class="small" href="{{ route('reservations.index') }}">All</a></div>
          <div class="table-responsive">
            <table class="table table-x align-middle mb-0">
              <tbody>
                @forelse ($reservations as $r)
                  <tr>
                    <td>{{ $r->reserved_at->format('h:i A') }}</td>
                    <td>{{ $r->name }} <span class="text-muted small">· {{ $r->guests }} guests</span></td>
                    <td>{{ $r->table?->name }}</td>
                    <td><span class="status {{ $r->status === 'seated' ? 'cooking' : 'open' }}">{{ \App\Models\Reservation::STATUSES[$r->status] }}</span></td>
                  </tr>
                @empty
                  <tr><td class="text-center text-muted py-3">No reservations today.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      @endcan

      @can('ingredients.view')
        <div class="card-x">
          <div class="card-h"><span>Needs restocking</span><a class="small" href="{{ route('low-stock') }}">All</a></div>
          <div class="table-responsive">
            <table class="table table-x align-middle mb-0">
              <tbody>
                @forelse ($lowItems as $item)
                  <tr>
                    <td>{{ $item->name }}</td>
                    <td class="text-end">{{ rtrim(rtrim(number_format($item->stock_quantity, 3, '.', ''), '0'), '.') ?: '0' }} {{ $item->unit }}</td>
                    <td class="text-end"><span class="status low">{{ (float) $item->stock_quantity <= 0 ? 'Out' : 'Low' }}</span></td>
                  </tr>
                @empty
                  <tr><td class="text-center text-muted py-3">Everything is well stocked.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      @endcan
    </div>
  </div>
@endsection

@push('scripts')
<script>
  (function () {
    var el = document.getElementById('dbSalesChart');
    if (!el || typeof Chart === 'undefined') { return; }
    var labels = {!! json_encode($chartLabels) !!};
    var data = {!! json_encode($chartData) !!};
    var accent = getComputedStyle(document.documentElement).getPropertyValue('--accent').trim() || '#f97316';
    new Chart(el, {
      type: 'bar',
      data: { labels: labels, datasets: [{ label: 'Sales (৳)', data: data, backgroundColor: accent, borderRadius: 6 }] },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { callback: function (v) { return '৳' + v; } } } }
      }
    });
  })();
</script>
@endpush
