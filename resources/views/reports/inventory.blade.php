@extends('Layouts.master')

@section('title', 'Inventory report')

@section('content')
  @include('reports._head', ['title' => 'Inventory report'])
  @include('reports._filter', ['route' => 'reports.inventory'])

  <div class="row g-3 mb-3">
    <div class="col-6 col-lg-4"><div class="card-x"><div class="card-b"><div class="text-muted small">Stock value now</div><div class="fs-4 fw-bold">৳{{ number_format($totalValue, 2) }}</div></div></div></div>
    <div class="col-6 col-lg-4"><div class="card-x"><div class="card-b"><div class="text-muted small">Low / out of stock</div><div class="fs-4 fw-bold {{ $lowCount > 0 ? 'text-danger' : '' }}">{{ $lowCount }}</div></div></div></div>
    <div class="col-12 col-lg-4"><div class="card-x"><div class="card-b"><div class="text-muted small">Wastage and losses in period</div><div class="fs-4 fw-bold">৳{{ number_format($wasteLoss, 2) }}</div></div></div></div>
  </div>

  <div class="card-x">
    <div class="card-h">
      <span>Stock and movement</span>
      <span class="small text-muted">Stock and value are as of now; the other columns cover the chosen period.</span>
    </div>
    <div class="table-responsive">
      <table class="table table-x align-middle mb-0">
        <thead>
          <tr>
            <th scope="col">Ingredient</th>
            <th scope="col" class="text-end">In stock</th>
            <th scope="col" class="text-end">Avg cost</th>
            <th scope="col" class="text-end">Value</th>
            <th scope="col" class="text-end">Bought</th>
            <th scope="col" class="text-end">Used in sales</th>
            <th scope="col" class="text-end">Wasted</th>
            <th scope="col">Status</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($rows as $r)
            <tr>
              <td>{{ $r['name'] }}</td>
              <td class="text-end">{{ rtrim(rtrim(number_format($r['stock'], 3, '.', ''), '0'), '.') ?: '0' }} {{ $r['unit'] }}</td>
              <td class="text-end">৳{{ number_format($r['avg'], 2) }}</td>
              <td class="text-end">৳{{ number_format($r['value'], 2) }}</td>
              <td class="text-end">{{ rtrim(rtrim(number_format($r['bought'], 3, '.', ''), '0'), '.') ?: '0' }}</td>
              <td class="text-end">{{ rtrim(rtrim(number_format($r['used'], 3, '.', ''), '0'), '.') ?: '0' }}</td>
              <td class="text-end">{{ rtrim(rtrim(number_format($r['wasted'], 3, '.', ''), '0'), '.') ?: '0' }}</td>
              <td>@if ($r['low']) <span class="status low">Low</span> @else — @endif</td>
            </tr>
          @empty
            <tr><td colspan="8" class="text-center text-muted py-4">No ingredients.</td></tr>
          @endforelse
        </tbody>
        @if ($rows->isNotEmpty())
          <tfoot>
            <tr><th colspan="3">Total stock value</th><th class="text-end">৳{{ number_format($totalValue, 2) }}</th><th colspan="4"></th></tr>
          </tfoot>
        @endif
      </table>
    </div>
  </div>
@endsection
