@extends('Layouts.master')

@section('title', 'Supplier payments')

@section('content')
  @if (session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      {{ session('success') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  @endif

  <div class="page-head">
    <div>
      <h1>Supplier payments</h1>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb small mb-0">
          <li class="breadcrumb-item">Purchasing</li>
          <li class="breadcrumb-item active" aria-current="page">Payments</li>
        </ol>
      </nav>
    </div>
    @can('supplier_payments.create')
      <a class="btn btn-accent" href="{{ route('supplier-payments.create') }}"><i class="bi bi-plus-lg"></i> New payment</a>
    @endcan
  </div>

  <div class="card-x mb-3">
    <div class="card-h"><span>Outstanding dues</span><span class="fw-bold text-danger">৳{{ number_format($totalDue, 2) }}</span></div>
    <div class="table-responsive">
      <table class="table table-x align-middle mb-0">
        <thead>
          <tr><th scope="col">Supplier</th><th scope="col" class="text-end">Unpaid invoices</th><th scope="col" class="text-end">Due</th></tr>
        </thead>
        <tbody>
          @forelse ($dues as $row)
            <tr>
              <td>{{ $row['supplier'] }}</td>
              <td class="text-end">{{ $row['invoices'] }}</td>
              <td class="text-end text-danger">৳{{ number_format($row['due'], 2) }}</td>
            </tr>
          @empty
            <tr><td colspan="3" class="text-center text-muted py-3">No dues. Every invoice is paid.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="card-x">
    <div class="card-h">
      <span>Payment history · total ৳{{ number_format($total, 2) }}</span>
      <form class="d-flex flex-wrap gap-2" method="GET" action="{{ route('supplier-payments.index') }}">
        <select class="form-select" name="supplier" aria-label="Supplier">
          <option value="">All suppliers</option>
          @foreach ($suppliers as $supplier)
            <option value="{{ $supplier->id }}" @selected((string) request('supplier') === (string) $supplier->id)>{{ $supplier->name }}</option>
          @endforeach
        </select>
        <select class="form-select" name="method" aria-label="Method">
          <option value="">All methods</option>
          @foreach (\App\Models\Expense::PAYMENT_METHODS as $value => $label)
            <option value="{{ $value }}" @selected(request('method') === $value)>{{ $label }}</option>
          @endforeach
        </select>
        <input class="form-control" type="date" name="from" value="{{ request('from') }}" aria-label="From date">
        <input class="form-control" type="date" name="to" value="{{ request('to') }}" aria-label="To date">
        <input class="form-control" type="search" name="search" value="{{ request('search') }}" placeholder="Payment or invoice no" aria-label="Search">
        <button class="btn btn-light" type="submit"><i class="bi bi-search"></i> Search</button>
        @if (request()->hasAny(['search', 'supplier', 'method', 'from', 'to']))
          <a class="btn btn-light" href="{{ route('supplier-payments.index') }}">Reset</a>
        @endif
      </form>
    </div>

    <div class="table-responsive">
      <table class="table table-x align-middle mb-0">
        <thead>
          <tr>
            <th scope="col">Payment no</th>
            <th scope="col">Date</th>
            <th scope="col">Supplier</th>
            <th scope="col">Invoice</th>
            <th scope="col">Method</th>
            <th scope="col" class="text-end">Amount</th>
            <th scope="col" class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($payments as $payment)
            <tr>
              <td>{{ $payment->payment_no }}</td>
              <td>{{ $payment->paid_on->format('d M Y') }}@if ($payment->note)<div class="small text-muted">{{ $payment->note }}</div>@endif</td>
              <td>{{ $payment->supplier?->name ?? '—' }}</td>
              <td>
                @if ($payment->purchase)
                  <a href="{{ route('purchases.show', $payment->purchase) }}">{{ $payment->purchase->invoice_no }}</a>
                @else — @endif
              </td>
              <td>{{ \App\Models\Expense::PAYMENT_METHODS[$payment->method] ?? $payment->method }}</td>
              <td class="text-end">৳{{ number_format($payment->amount, 2) }}</td>
              <td class="text-end">
                @can('supplier_payments.delete')
                  <form class="d-inline" method="POST" action="{{ route('supplier-payments.destroy', $payment) }}"
                        onsubmit="return confirm('Delete this payment? The invoice due will increase again.');">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-light text-danger" type="submit"><i class="bi bi-trash"></i> Delete</button>
                  </form>
                @endcan
              </td>
            </tr>
          @empty
            <tr><td colspan="7" class="text-center text-muted py-4">No payments yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if ($payments->hasPages())
      <div class="card-b">{{ $payments->links('pagination::bootstrap-5') }}</div>
    @endif
  </div>
@endsection
