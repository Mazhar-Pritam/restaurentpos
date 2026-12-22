@extends('Layouts.master')

@section('title', 'Delivery zones')

@section('content')
  @if (session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      {{ session('success') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  @endif

  <div class="page-head">
    <div>
      <h1>Delivery zones</h1>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb small mb-0">
          <li class="breadcrumb-item">Website</li>
          <li class="breadcrumb-item active" aria-current="page">Delivery zones</li>
        </ol>
      </nav>
    </div>
    @can('settings.edit')
      <a class="btn btn-accent" href="{{ route('delivery-zones.create') }}"><i class="bi bi-plus-lg"></i> New zone</a>
    @endcan
  </div>

  <div class="card-x">
    <div class="card-h">Areas you deliver to. Customers pick one at checkout.</div>
    <div class="table-responsive">
      <table class="table table-x align-middle mb-0">
        <thead>
          <tr>
            <th scope="col">Zone</th>
            <th scope="col" class="text-end">Delivery fee</th>
            <th scope="col" class="text-end">Minimum order</th>
            <th scope="col" class="text-end">Free delivery over</th>
            <th scope="col">Status</th>
            <th scope="col" class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($zones as $zone)
            <tr>
              <td>{{ $zone->name }}</td>
              <td class="text-end">৳{{ number_format($zone->fee, 2) }}</td>
              <td class="text-end">{{ $zone->min_order > 0 ? '৳'.number_format($zone->min_order, 2) : '—' }}</td>
              <td class="text-end">{{ $zone->free_over !== null ? '৳'.number_format($zone->free_over, 2) : '—' }}</td>
              <td>
                @if ($zone->is_active)
                  <span class="badge text-bg-success">Active</span>
                @else
                  <span class="badge text-bg-secondary">Off</span>
                @endif
              </td>
              <td class="text-end">
                @can('settings.edit')
                  <a class="btn btn-sm btn-light" href="{{ route('delivery-zones.edit', $zone) }}"><i class="bi bi-pencil"></i> Edit</a>
                @endcan
              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center text-muted py-4">No zones yet. Until you add one, the website uses a flat delivery fee (Setting <code>delivery_fee</code>, default ৳60).</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
