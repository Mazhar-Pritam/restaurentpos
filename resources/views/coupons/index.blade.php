@extends('Layouts.master')

@section('title', 'Coupons')

@section('content')
  @if (session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      {{ session('success') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  @endif

  <div class="page-head">
    <div>
      <h1>Coupons</h1>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb small mb-0">
          <li class="breadcrumb-item">Website</li>
          <li class="breadcrumb-item active" aria-current="page">Coupons</li>
        </ol>
      </nav>
    </div>
    @can('settings.edit')
      <a class="btn btn-accent" href="{{ route('coupons.create') }}"><i class="bi bi-plus-lg"></i> New coupon</a>
    @endcan
  </div>

  <div class="card-x">
    <div class="card-h">Discount codes customers can use on the website at checkout.</div>
    <div class="table-responsive">
      <table class="table table-x align-middle mb-0">
        <thead>
          <tr>
            <th scope="col">Code</th>
            <th scope="col">Discount</th>
            <th scope="col">Rules</th>
            <th scope="col">Valid</th>
            <th scope="col" class="text-end">Used</th>
            <th scope="col" class="text-end">Given away</th>
            <th scope="col">Status</th>
            <th scope="col" class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($coupons as $c)
            @php
              $expired = $c->expires_at && $c->expires_at->isPast();
              $waiting = $c->starts_at && $c->starts_at->isFuture();
              $full    = $c->usage_limit !== null && $c->used >= $c->usage_limit;
            @endphp
            <tr>
              <td>
                <strong>{{ $c->code }}</strong>
                @if ($c->description)<div class="small text-muted">{{ $c->description }}</div>@endif
              </td>
              <td>
                {{ $c->label() }}
                @if ($c->type === 'percent' && $c->max_discount !== null)
                  <div class="small text-muted">up to ৳{{ number_format($c->max_discount, 0) }}</div>
                @endif
              </td>
              <td class="small">
                @if ($c->min_order > 0) Min ৳{{ number_format($c->min_order, 0) }}<br>@endif
                {{ \App\Models\Coupon::APPLIES_TO[$c->applies_to] ?? $c->applies_to }}<br>
                @if ($c->per_user_limit !== null) {{ $c->per_user_limit }}× per customer<br>@endif
                @if ($c->first_order_only) First order only @endif
              </td>
              <td class="small">
                {{ $c->starts_at ? $c->starts_at->format('d M Y') : 'Now' }} →
                {{ $c->expires_at ? $c->expires_at->format('d M Y') : 'No end' }}
              </td>
              <td class="text-end">{{ $c->used }}{{ $c->usage_limit !== null ? ' / '.$c->usage_limit : '' }}</td>
              <td class="text-end">৳{{ number_format($c->saved ?? 0, 2) }}</td>
              <td>
                @if (! $c->is_active)
                  <span class="badge text-bg-secondary">Off</span>
                @elseif ($expired)
                  <span class="badge text-bg-secondary">Expired</span>
                @elseif ($waiting)
                  <span class="badge text-bg-info">Scheduled</span>
                @elseif ($full)
                  <span class="badge text-bg-warning">Fully used</span>
                @else
                  <span class="badge text-bg-success">Active</span>
                @endif
              </td>
              <td class="text-end">
                @can('settings.edit')
                  <a class="btn btn-sm btn-light" href="{{ route('coupons.edit', $c) }}"><i class="bi bi-pencil"></i> Edit</a>
                @endcan
              </td>
            </tr>
          @empty
            <tr><td colspan="8" class="text-center text-muted py-4">No coupons yet. Create one, for example <code>WELCOME10</code> for 10% off a first order.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
