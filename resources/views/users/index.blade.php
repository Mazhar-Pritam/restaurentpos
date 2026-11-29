@extends('Layouts.master')

@section('title', 'Users and roles')

@section('content')
  @if (session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      {{ session('success') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  @endif

  <div class="page-head">
    <div>
      <h1>Users and roles</h1>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb small mb-0">
          <li class="breadcrumb-item">People</li>
          <li class="breadcrumb-item active" aria-current="page">Users and roles</li>
        </ol>
      </nav>
    </div>
    @can('users.create')
      <a class="btn btn-accent" href="{{ route('users.create') }}"><i class="bi bi-plus-lg"></i> New user</a>
    @endcan
  </div>

  <div class="card-x mb-3">
    <div class="card-h">
      <span>Users</span>
      <form class="d-flex flex-wrap gap-2" method="GET" action="{{ route('users.index') }}">
        <select class="form-select" name="role" aria-label="Role">
          <option value="">All roles</option>
          @foreach ($roles as $role)
            <option value="{{ $role->name }}" @selected(request('role') === $role->name)>{{ $role->name }}</option>
          @endforeach
        </select>
        <input class="form-control" type="search" name="search" value="{{ request('search') }}" placeholder="Name or email" aria-label="Search">
        <button class="btn btn-light" type="submit"><i class="bi bi-search"></i> Search</button>
        @if (request()->hasAny(['search', 'role']))
          <a class="btn btn-light" href="{{ route('users.index') }}">Reset</a>
        @endif
      </form>
    </div>

    <div class="table-responsive">
      <table class="table table-x align-middle mb-0">
        <thead>
          <tr>
            <th scope="col">Name</th>
            <th scope="col">Email</th>
            <th scope="col">Role</th>
            <th scope="col">Status</th>
            <th scope="col" class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($users as $user)
            <tr>
              <td>{{ $user->name }}@if ($user->id === auth()->id()) <span class="text-muted small">(you)</span>@endif</td>
              <td>{{ $user->email }}</td>
              <td>{{ $user->roles->pluck('name')->implode(', ') ?: '—' }}</td>
              <td><span class="status {{ $user->is_active ? 'paid' : 'low' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</span></td>
              <td class="text-end">
                @can('users.edit')
                  <a class="btn btn-sm btn-light" href="{{ route('users.edit', $user) }}"><i class="bi bi-pencil"></i> Edit</a>
                @endcan
              </td>
            </tr>
          @empty
            <tr><td colspan="5" class="text-center text-muted py-4">No users found.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if ($users->hasPages())
      <div class="card-b">{{ $users->links('pagination::bootstrap-5') }}</div>
    @endif
  </div>

  <div class="card-x">
    <div class="card-h">Roles and their permissions (read-only)</div>
    <div class="card-b">
      @foreach ($roles as $role)
        <div class="mb-3">
          <strong>{{ $role->name }}</strong>
          <span class="text-muted small">· {{ $role->users_count }} user(s) · {{ $role->permissions->count() }} permission(s)</span>
          <div class="small text-muted mt-1">
            {{ $role->permissions->pluck('name')->sort()->implode(', ') ?: 'No permissions' }}
          </div>
        </div>
      @endforeach
    </div>
  </div>
@endsection
