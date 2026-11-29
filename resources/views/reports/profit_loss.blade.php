@extends('Layouts.master')

@section('title', 'Profit and loss')

@section('content')
  @include('reports._head', ['title' => 'Profit and loss'])
  @include('reports._filter', ['route' => 'reports.profit-loss'])

  <div class="row g-3">
    <div class="col-lg-8">
      <div class="card-x">
        <div class="card-h">Statement</div>
        <div class="table-responsive">
          <table class="table table-x align-middle mb-0">
            <tbody>
              <tr>
                <td>Net sales revenue <span class="text-muted small">(after discounts and refunds, VAT excluded)</span></td>
                <td class="text-end">৳{{ number_format($revenue, 2) }}</td>
              </tr>
              <tr>
                <td>− Cost of goods sold <span class="text-muted small">(ingredients used, from recipes)</span></td>
                <td class="text-end">৳{{ number_format($cogs, 2) }}</td>
              </tr>
              <tr>
                <th>Gross profit</th>
                <th class="text-end {{ $grossProfit < 0 ? 'text-danger' : '' }}">৳{{ number_format($grossProfit, 2) }}</th>
              </tr>
              <tr>
                <td>− Wastage and stock losses</td>
                <td class="text-end">৳{{ number_format($waste, 2) }}</td>
              </tr>
              <tr>
                <td>− Operating expenses</td>
                <td class="text-end">৳{{ number_format($expenseTotal, 2) }}</td>
              </tr>
              @foreach ($expenses as $e)
                <tr>
                  <td class="ps-4 text-muted small">{{ \App\Models\Expense::CATEGORIES[$e->category] ?? $e->category }}</td>
                  <td class="text-end text-muted small">৳{{ number_format($e->total, 2) }}</td>
                </tr>
              @endforeach
              <tr>
                <th>Net profit</th>
                <th class="text-end {{ $netProfit < 0 ? 'text-danger' : 'text-success' }}">৳{{ number_format($netProfit, 2) }}</th>
              </tr>
              @if ($margin !== null)
                <tr><td class="text-muted small">Net margin</td><td class="text-end text-muted small">{{ $margin }}%</td></tr>
              @endif
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card-x mb-3">
        <div class="card-h">VAT collected (not income)</div>
        <div class="card-b fs-4 fw-bold">৳{{ number_format($vat, 2) }}</div>
        <div class="card-b pt-0 small text-muted">This belongs to the government and is excluded from revenue above.</div>
      </div>
      <div class="card-x">
        <div class="card-h">How this is calculated</div>
        <div class="card-b small text-muted">
          Costs come from each recipe's ingredient cost at the time of sale. Purchases are not counted as expenses, because they turn into cost only when used. Expenses are grouped by their expense date. Stock count corrections are left out.
        </div>
      </div>
    </div>
  </div>
@endsection
