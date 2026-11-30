@extends('Layouts.master')

@section('title', 'New supplier payment')

@section('content')
  <div class="page-head">
    <div>
      <h1>New supplier payment</h1>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb small mb-0">
          <li class="breadcrumb-item"><a href="{{ route('supplier-payments.index') }}">Supplier payments</a></li>
          <li class="breadcrumb-item active" aria-current="page">New</li>
        </ol>
      </nav>
    </div>
  </div>

  @if (! $purchase)
    <div class="card-x">
      <div class="card-h">Step 1 · Choose the unpaid invoice</div>
      <div class="card-b">
        @if ($purchases->isEmpty())
          <div class="text-muted">There are no unpaid invoices.</div>
        @else
          <form method="GET" action="{{ route('supplier-payments.create') }}">
            <label class="form-label" for="purchase">Invoice</label>
            <select class="form-select" id="purchase" name="purchase" required>
              <option value="">Choose invoice</option>
              @foreach ($purchases as $p)
                <option value="{{ $p->id }}">
                  {{ $p->invoice_no }} · {{ $p->supplier?->name }} · {{ $p->purchase_date->format('d M Y') }} · due ৳{{ number_format($p->due, 2) }}
                </option>
              @endforeach
            </select>
            <button class="btn btn-accent mt-3" type="submit">Next <i class="bi bi-arrow-right"></i></button>
          </form>
        @endif
      </div>
    </div>
  @else
    <div class="card-x">
      <div class="card-h">
        <span>Step 2 · {{ $purchase->invoice_no }} · {{ $purchase->supplier?->name }}</span>
        <a class="btn btn-sm btn-light" href="{{ route('supplier-payments.create') }}">Change invoice</a>
      </div>
      <div class="card-b">
        <div class="row g-3 mb-3">
          <div class="col-6 col-md-3"><div class="text-muted small">Invoice total</div>৳{{ number_format($purchase->total_amount, 2) }}</div>
          <div class="col-6 col-md-3"><div class="text-muted small">Returned</div>৳{{ number_format($purchase->returned_amount, 2) }}</div>
          <div class="col-6 col-md-3"><div class="text-muted small">Paid so far</div>৳{{ number_format($purchase->paid_amount, 2) }}</div>
          <div class="col-6 col-md-3"><div class="text-muted small">Due</div><strong class="text-danger">৳{{ number_format($purchase->due, 2) }}</strong></div>
        </div>

        @if ($purchase->due <= 0.005)
          <div class="alert alert-success mb-0">This invoice is fully paid.</div>
        @else
          <form method="POST" action="{{ route('supplier-payments.store') }}">
            @csrf
            <input type="hidden" name="purchase_id" value="{{ $purchase->id }}">

            <div class="row g-3">
              <div class="col-md-4">
                <label class="form-label" for="amount">Amount (৳)</label>
                <input class="form-control @error('amount') is-invalid @enderror" id="amount" name="amount" type="number" step="0.01"
                       min="0.01" max="{{ $purchase->due }}" value="{{ old('amount', $purchase->due) }}" required>
                @error('amount') <div class="invalid-feedback">{{ $message }}</div> @enderror
              </div>
              <div class="col-md-4">
                <label class="form-label" for="method">Paid by</label>
                <select class="form-select @error('method') is-invalid @enderror" id="method" name="method" required>
                  @foreach (\App\Models\Expense::PAYMENT_METHODS as $value => $label)
                    <option value="{{ $value }}" @selected(old('method', 'cash') === $value)>{{ $label }}</option>
                  @endforeach
                </select>
                @error('method') <div class="invalid-feedback">{{ $message }}</div> @enderror
              </div>
              <div class="col-md-4">
                <label class="form-label" for="paid_on">Date</label>
                <input class="form-control @error('paid_on') is-invalid @enderror" id="paid_on" name="paid_on" type="date"
                       value="{{ old('paid_on', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                @error('paid_on') <div class="invalid-feedback">{{ $message }}</div> @enderror
              </div>
              <div class="col-12">
                <label class="form-label" for="note">Note <span class="text-muted">(optional)</span></label>
                <input class="form-control @error('note') is-invalid @enderror" id="note" name="note" type="text" maxlength="255" value="{{ old('note') }}">
                @error('note') <div class="invalid-feedback">{{ $message }}</div> @enderror
              </div>
            </div>
            @error('purchase_id') <div class="text-danger small mt-2">{{ $message }}</div> @enderror

            <div class="form-text mt-2">Payments made in cash are also deducted from the cash register's expected cash.</div>

            <div class="d-flex gap-2 mt-4">
              <button class="btn btn-accent" type="submit"><i class="bi bi-check-lg"></i> Save payment</button>
              <a class="btn btn-light" href="{{ route('supplier-payments.index') }}">Cancel</a>
            </div>
          </form>
        @endif
      </div>
    </div>
  @endif
@endsection
