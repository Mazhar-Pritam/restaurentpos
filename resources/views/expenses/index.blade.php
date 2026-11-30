@extends('Layouts.master')

@section('title', 'Expenses')

@section('content')
  @if (session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      {{ session('success') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  @endif

  <div class="page-head">
    <div>
      <h1>Expenses and payments</h1>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb small mb-0">
          <li class="breadcrumb-item">Money</li>
          <li class="breadcrumb-item active" aria-current="page">Expenses</li>
        </ol>
      </nav>
    </div>
    <div class="d-flex flex-wrap gap-2">
      @if ($canSupplier)
        @can('supplier_payments.create')
          <a class="btn btn-light" href="{{ route('supplier-payments.create') }}"><i class="bi bi-cash-coin"></i> Pay supplier</a>
        @endcan
      @endif
      @can('expenses.create')
        <a class="btn btn-accent" href="{{ route('expenses.create') }}"><i class="bi bi-plus-lg"></i> New expense</a>
      @endcan
    </div>
  </div>

  {{-- সারসংক্ষেপ --}}
  <div class="row g-3 mb-3">
    <div class="col-6 col-lg-{{ $canSupplier ? '3' : '12' }}">
      <div class="card-x h-100"><div class="card-b">
        <div class="text-muted small">Expenses</div>
        <div class="fs-4 fw-bold">৳{{ number_format($total, 2) }}</div>
      </div></div>
    </div>
    @if ($canSupplier)
      <div class="col-6 col-lg-3">
        <div class="card-x h-100"><div class="card-b">
          <div class="text-muted small">Supplier payments</div>
          <div class="fs-4 fw-bold">৳{{ number_format($paymentsTotal, 2) }}</div>
        </div></div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card-x h-100"><div class="card-b">
          <div class="text-muted small">Total paid out</div>
          <div class="fs-4 fw-bold">৳{{ number_format($total + $paymentsTotal, 2) }}</div>
        </div></div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card-x h-100"><div class="card-b">
          <div class="text-muted small">Supplier dues (all time)</div>
          <div class="fs-4 fw-bold {{ $totalDue > 0 ? 'text-danger' : '' }}">৳{{ number_format($totalDue, 2) }}</div>
        </div></div>
      </div>
    @endif
  </div>

  {{-- বাকি ইনভয়েস --}}
  @if ($canSupplier)
    <div class="card-x mb-3">
      <div class="card-h">
        <span>Due payments to suppliers ({{ $dueCount }} unpaid invoice{{ $dueCount === 1 ? '' : 's' }})</span>
        <a class="small" href="{{ route('supplier-payments.index') }}">Supplier-wise dues and history</a>
      </div>
      <div class="table-responsive">
        <table class="table table-x align-middle mb-0">
          <thead>
            <tr>
              <th scope="col">Invoice</th>
              <th scope="col">Supplier</th>
              <th scope="col">Date</th>
              <th scope="col" class="text-end">Total</th>
              <th scope="col" class="text-end">Paid</th>
              <th scope="col" class="text-end">Due</th>
              <th scope="col" class="text-end"></th>
            </tr>
          </thead>
          <tbody>
            @forelse ($dueInvoices as $purchase)
              <tr>
                <td><a href="{{ route('purchases.show', $purchase) }}">{{ $purchase->invoice_no }}</a></td>
                <td>{{ $purchase->supplier?->name ?? '—' }}</td>
                <td>{{ $purchase->purchase_date->format('d M Y') }}</td>
                <td class="text-end">৳{{ number_format($purchase->total_amount, 2) }}</td>
                <td class="text-end">৳{{ number_format($purchase->paid_amount, 2) }}</td>
                <td class="text-end text-danger">৳{{ number_format($purchase->due, 2) }}</td>
                <td class="text-end">
                  @can('supplier_payments.create')
                    <a class="btn btn-sm btn-accent" href="{{ route('supplier-payments.create', ['purchase' => $purchase->id]) }}">
                      <i class="bi bi-cash-coin"></i> Pay
                    </a>
                  @endcan
                </td>
              </tr>
            @empty
              <tr><td colspan="7" class="text-center text-muted py-3">No dues. Every supplier invoice is paid.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      @if ($dueCount > $dueInvoices->count())
        <div class="card-b small text-muted">Showing the oldest {{ $dueInvoices->count() }} of {{ $dueCount }} unpaid invoices.</div>
      @endif
    </div>
  @endif

  {{-- খরচের তালিকা --}}
  <div class="card-x mb-3">
    <div class="card-h">
      <span>Expenses · total ৳{{ number_format($total, 2) }}</span>
      <form class="d-flex flex-wrap gap-2" method="GET" action="{{ route('expenses.index') }}">
        <select class="form-select" name="category" aria-label="Category">
          <option value="">All categories</option>
          @foreach (\App\Models\Expense::CATEGORIES as $value => $label)
            <option value="{{ $value }}" @selected(request('category') === $value)>{{ $label }}</option>
          @endforeach
        </select>
        <select class="form-select" name="payment_method" aria-label="Paid by">
          <option value="">All methods</option>
          @foreach (\App\Models\Expense::PAYMENT_METHODS as $value => $label)
            <option value="{{ $value }}" @selected(request('payment_method') === $value)>{{ $label }}</option>
          @endforeach
        </select>
        <input class="form-control" type="date" name="from" value="{{ $from }}" aria-label="From date">
        <input class="form-control" type="date" name="to" value="{{ request('to') }}" aria-label="To date">
        <input class="form-control" type="search" name="search" value="{{ request('search') }}" placeholder="Paid to or note" aria-label="Search">
        <button class="btn btn-light" type="submit"><i class="bi bi-search"></i> Filter</button>
        <a class="btn btn-light" href="{{ route('expenses.index', ['from' => '']) }}">All dates</a>
      </form>
    </div>

    <div class="table-responsive">
      <table class="table table-x align-middle mb-0">
        <thead>
          <tr>
            <th scope="col">Date</th>
            <th scope="col">Category</th>
            <th scope="col">Paid to</th>
            <th scope="col">Paid by</th>
            <th scope="col" class="text-end">Amount</th>
            <th scope="col" class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($expenses as $expense)
            <tr>
              <td>{{ $expense->expense_date->format('d M Y') }}</td>
              <td>
                {{ \App\Models\Expense::CATEGORIES[$expense->category] ?? $expense->category }}
                @if ($expense->note)
                  <div class="small text-muted">{{ $expense->note }}</div>
                @endif
              </td>
              <td>{{ $expense->paid_to ?: '—' }}</td>
              <td>{{ \App\Models\Expense::PAYMENT_METHODS[$expense->payment_method] ?? $expense->payment_method }}</td>
              <td class="text-end">৳{{ number_format($expense->amount, 2) }}</td>
              <td class="text-end">
                @can('expenses.edit')
                  <a class="btn btn-sm btn-light" href="{{ route('expenses.edit', $expense) }}"><i class="bi bi-pencil"></i> Edit</a>
                @endcan
                @can('expenses.delete')
                  <form class="d-inline" method="POST" action="{{ route('expenses.destroy', $expense) }}" onsubmit="return confirm('Delete this expense?');">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-light text-danger" type="submit"><i class="bi bi-trash"></i> Delete</button>
                  </form>
                @endcan
              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center text-muted py-4">No expenses found.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if ($expenses->hasPages())
      <div class="card-b">{{ $expenses->links('pagination::bootstrap-5') }}</div>
    @endif
  </div>

  {{-- সাপ্লায়ারকে দেওয়া পেমেন্ট --}}
  @if ($canSupplier)
    <div class="card-x">
      <div class="card-h">
        <span>Supplier payments in this period · ৳{{ number_format($paymentsTotal, 2) }}</span>
        <a class="small" href="{{ route('supplier-payments.index') }}">All payments</a>
      </div>
      @if ($categoryFiltered)
        <div class="card-b text-muted">Supplier payments are hidden while an expense category is selected.</div>
      @else
        <div class="table-responsive">
          <table class="table table-x align-middle mb-0">
            <thead>
              <tr>
                <th scope="col">Date</th>
                <th scope="col">Payment no</th>
                <th scope="col">Supplier</th>
                <th scope="col">Invoice</th>
                <th scope="col">Paid by</th>
                <th scope="col" class="text-end">Amount</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($payments as $payment)
                <tr>
                  <td>{{ $payment->paid_on->format('d M Y') }}</td>
                  <td>{{ $payment->payment_no }}</td>
                  <td>{{ $payment->supplier?->name ?? '—' }}</td>
                  <td>{{ $payment->purchase?->invoice_no ?? '—' }}</td>
                  <td>{{ \App\Models\Expense::PAYMENT_METHODS[$payment->method] ?? $payment->method }}</td>
                  <td class="text-end">৳{{ number_format($payment->amount, 2) }}</td>
                </tr>
              @empty
                <tr><td colspan="6" class="text-center text-muted py-3">No supplier payments in this period.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      @endif
    </div>
  @endif
@endsection
