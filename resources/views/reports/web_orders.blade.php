@extends('Layouts.master')

@section('title', 'Web orders report')

@section('content')
  @php
    $cod    = max(0, (float) $k->total - (float) $online->total);
    $all    = (float) $k->total + (float) $pos->total;
    $share  = $all > 0 ? round($k->total / $all * 100) : 0;
    $maxDay = max(1, (float) $daily->max('total'));
  @endphp

  <div class="page-head">
    <div>
      <h1>Web orders report</h1>
      <nav aria-label="breadcrumb"><ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item">Reports</li><li class="breadcrumb-item active" aria-current="page">Web orders</li>
      </ol></nav>
    </div>
    <form class="d-flex gap-2 align-items-end" method="get">
      <div><label class="form-label small mb-0" for="from">From</label><input class="form-control form-control-sm" type="date" id="from" name="from" value="{{ $from->toDateString() }}"></div>
      <div><label class="form-label small mb-0" for="to">To</label><input class="form-control form-control-sm" type="date" id="to" name="to" value="{{ $to->toDateString() }}"></div>
      <button class="btn btn-sm btn-accent">Show</button>
    </form>
  </div>

  @if ($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif

  <div class="row g-3 mb-3">
    @foreach ([
      ['Web orders', number_format($k->orders), $k->deliveries.' delivery · '.$k->pickups.' pickup'],
      ['Web sales', '৳'.number_format($k->total, 2), 'incl. VAT and delivery fees'],
      ['Share of all sales', $share.'%', 'POS: ৳'.number_format($pos->total, 2).' ('.$pos->orders.' orders)'],
      ['Coupon discounts', '৳'.number_format($k->discounts, 2), 'given away in this period'],
    ] as [$label, $value, $sub])
      <div class="col-6 col-lg-3"><div class="card-x p-3 h-100">
        <div class="small text-muted">{{ $label }}</div><div class="fs-4 fw-bold">{{ $value }}</div><div class="small text-muted">{{ $sub }}</div>
      </div></div>
    @endforeach
  </div>

  <div class="row g-3 mb-3">
    <div class="col-lg-6"><div class="card-x h-100">
      <div class="card-h">How customers paid</div>
      <table class="table table-x mb-0"><tbody>
        <tr><td>Online (bKash, cards...)</td><td class="text-end">{{ $online->n }} orders</td><td class="text-end">৳{{ number_format($online->total, 2) }}</td></tr>
        <tr><td>Cash on delivery / pickup</td><td class="text-end">{{ max(0, $k->orders - $online->n) }} orders</td><td class="text-end">৳{{ number_format($cod, 2) }}</td></tr>
        <tr><td>Delivery fees collected</td><td></td><td class="text-end">৳{{ number_format($k->fees, 2) }}</td></tr>
      </tbody></table>
    </div></div>
    <div class="col-lg-6"><div class="card-x h-100">
      <div class="card-h">Best sellers on the website</div>
      <table class="table table-x mb-0"><thead><tr><th scope="col">Item</th><th scope="col" class="text-end">Qty</th><th scope="col" class="text-end">Sales</th></tr></thead><tbody>
        @forelse ($topItems as $i)
          <tr><td>{{ $i->name }}</td><td class="text-end">{{ (int) $i->qty }}</td><td class="text-end">৳{{ number_format($i->revenue, 2) }}</td></tr>
        @empty
          <tr><td colspan="3" class="text-center text-muted py-3">No web orders in this period.</td></tr>
        @endforelse
      </tbody></table>
    </div></div>
  </div>

  <div class="row g-3">
    <div class="col-lg-7"><div class="card-x">
      <div class="card-h">Sales by day</div>
      <div class="table-responsive"><table class="table table-x align-middle mb-0">
        <thead><tr><th scope="col">Date</th><th scope="col" class="text-end">Orders</th><th scope="col" style="width:40%"></th><th scope="col" class="text-end">Sales</th></tr></thead>
        <tbody>
          @forelse ($daily as $d)
            <tr>
              <td>{{ \Illuminate\Support\Carbon::parse($d->d)->format('d M Y') }}</td>
              <td class="text-end">{{ $d->orders }}</td>
              <td><div class="progress" role="img" aria-label="Sales {{ number_format($d->total, 0) }}" style="height:8px"><div class="progress-bar" style="width: {{ round($d->total / $maxDay * 100) }}%"></div></div></td>
              <td class="text-end">৳{{ number_format($d->total, 2) }}</td>
            </tr>
          @empty
            <tr><td colspan="4" class="text-center text-muted py-3">No web orders in this period.</td></tr>
          @endforelse
        </tbody>
      </table></div>
    </div></div>
    <div class="col-lg-5"><div class="card-x">
      <div class="card-h">Coupons used</div>
      <table class="table table-x mb-0"><thead><tr><th scope="col">Code</th><th scope="col" class="text-end">Used</th><th scope="col" class="text-end">Discount</th></tr></thead><tbody>
        @forelse ($coupons as $c)
          <tr><td><strong>{{ $c->code }}</strong></td><td class="text-end">{{ $c->used }}</td><td class="text-end">৳{{ number_format($c->saved, 2) }}</td></tr>
        @empty
          <tr><td colspan="3" class="text-center text-muted py-3">No coupons used.</td></tr>
        @endforelse
      </tbody></table>
    </div></div>
  </div>
@endsection
