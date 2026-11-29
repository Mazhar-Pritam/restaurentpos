@extends('Layouts.master')

@section('title', 'Purchase report')

@section('content')
  @include('reports._head', ['title' => 'Purchase report'])
  @include('reports._filter', ['route' => 'reports.purchases'])

  <div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><div class="card-x"><div class="card-b"><div class="text-muted small">Invoices</div><div class="fs-4 fw-bold">{{ $summary['count'] }}</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card-x"><div class="card-b"><div class="text-muted small">Purchased</div><div class="fs-4 fw-bold">৳{{ number_format($summary['total'], 2) }}</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card-x"><div class="card-b"><div class="text-muted small">Returned to suppliers</div><div class="fs-4 fw-bold">৳{{ number_format($summary['returned'], 2) }}</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card-x"><div class="card-b"><div class="text-muted small">Still owed (due)</div><div class="fs-4 fw-bold text-danger">৳{{ number_format($summary['due'], 2) }}</div></div></div></div>
  </div>

  <div class="card-x mb-3">
    <div class="card-h">By supplier</div>
    <div class="table-responsive">
      <table class="table table-x align-middle mb-0">
        <thead>
          <tr>
            <th scope="col">Supplier</th>
            <th scope="col" class="text-end">Invoices</th>
            <th scope="col" class="text-end">Purchased</th>
            <th scope="col" class="text-end">Returned</th>
            <th scope="col" class="text-end">Paid (net)</th>
            <th scope="col" class="text-end">Due</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($bySupplier as $row)
            <tr>
              <td>{{ $row['supplier'] }}</td>
              <td class="text-end">{{ $row['count'] }}</td>
              <td class="text-end">৳{{ number_format($row['total'], 2) }}</td>
              <td class="text-end">৳{{ number_format($row['returned'], 2) }}</td>
              <td class="text-end">৳{{ number_format($row['paid'], 2) }}</td>
              <td class="text-end {{ $row['due'] > 0 ? 'text-danger' : '' }}">৳{{ number_format($row['due'], 2) }}</td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center text-muted py-4">No purchases in this period.</td></tr>
          @endforelse
        </tbody>
        @if ($bySupplier->isNotEmpty())
          <tfoot>
            <tr>
              <th>Total</th>
              <th class="text-end">{{ $summary['count'] }}</th>
              <th class="text-end">৳{{ number_format($summary['total'], 2) }}</th>
              <th class="text-end">৳{{ number_format($summary['returned'], 2) }}</th>
              <th class="text-end">৳{{ number_format($summary['paid'], 2) }}</th>
              <th class="text-end">৳{{ number_format($summary['due'], 2) }}</th>
            </tr>
          </tfoot>
        @endif
      </table>
    </div>
  </div>

  <div class="card-x">
    <div class="card-h">Most purchased ingredients (by amount)</div>
    <div class="table-responsive">
      <table class="table table-x align-middle mb-0">
        <thead>
          <tr><th scope="col">Ingredient</th><th scope="col" class="text-end">Quantity</th><th scope="col" class="text-end">Amount</th></tr>
        </thead>
        <tbody>
          @forelse ($topIngredients as $row)
            <tr>
              <td>{{ $row->name }}</td>
              <td class="text-end">{{ rtrim(rtrim(number_format($row->qty, 3, '.', ''), '0'), '.') }} {{ $row->unit }}</td>
              <td class="text-end">৳{{ number_format($row->amount, 2) }}</td>
            </tr>
          @empty
            <tr><td colspan="3" class="text-center text-muted py-4">No data.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
