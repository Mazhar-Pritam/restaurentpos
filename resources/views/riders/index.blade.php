@extends('Layouts.master')

@section('title', 'Riders')

@section('content')
  @if (session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">{{ session('success') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
  @endif
  @if ($errors->any())
    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
  @endif

  <div class="page-head">
    <div>
      <h1>Riders</h1>
      <nav aria-label="breadcrumb"><ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item">Website</li><li class="breadcrumb-item active" aria-current="page">Riders</li>
      </ol></nav>
    </div>
  </div>

  @can('settings.edit')
    <div class="card-x mb-3">
      <div class="card-h">Add a rider</div>
      <form method="post" action="{{ route('riders.store') }}" class="row g-2 p-3">
        @csrf
        <div class="col-md-5"><input class="form-control" name="name" required maxlength="80" placeholder="Name" aria-label="Name"></div>
        <div class="col-md-4"><input class="form-control" name="phone" required placeholder="01XXXXXXXXX" inputmode="numeric" aria-label="Mobile number"></div>
        <div class="col-md-3"><button class="btn btn-accent w-100"><i class="bi bi-plus-lg"></i> Add</button></div>
      </form>
    </div>
  @endcan

  <div class="card-x">
    <div class="table-responsive">
      <table class="table table-x align-middle mb-0">
        <thead><tr><th scope="col">Name</th><th scope="col">Mobile</th><th scope="col">Active</th><th scope="col" class="text-end">On delivery now</th><th scope="col" class="text-end">Save</th></tr></thead>
        <tbody>
          @forelse ($riders as $r)
            <tr>
              <td><form method="post" action="{{ route('riders.update', $r) }}" id="rider-{{ $r->id }}">@csrf @method('PUT')</form><input form="rider-{{ $r->id }}" class="form-control form-control-sm" name="name" value="{{ $r->name }}" required maxlength="80" aria-label="Name" @cannot('settings.edit') disabled @endcannot></td>
              <td><input form="rider-{{ $r->id }}" class="form-control form-control-sm" name="phone" value="{{ $r->phone }}" required aria-label="Mobile" @cannot('settings.edit') disabled @endcannot></td>
              <td><input form="rider-{{ $r->id }}" class="form-check-input" type="checkbox" name="is_active" value="1" @checked($r->is_active) aria-label="Active" @cannot('settings.edit') disabled @endcannot></td>
              <td class="text-end">{{ $busy[$r->id] ?? 0 }}</td>
              <td class="text-end">@can('settings.edit')<button form="rider-{{ $r->id }}" class="btn btn-sm btn-light">Save</button>@endcan</td>
            </tr>
          @empty
            <tr><td colspan="5" class="text-center text-muted py-4">No riders yet. Add one above.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
