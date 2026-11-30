@extends('Layouts.master')

@section('title', 'My profile')

@section('content')
  @if (session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      {{ session('success') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  @endif

  <div class="page-head">
    <div>
      <h1>My profile</h1>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb small mb-0">
          <li class="breadcrumb-item">Account</li>
          <li class="breadcrumb-item active" aria-current="page">Profile</li>
        </ol>
      </nav>
    </div>
    <span class="text-muted small">Role: {{ $user->roles->pluck('name')->implode(', ') ?: '—' }}</span>
  </div>

  <div class="row g-3">
    <div class="col-lg-6">
      <div class="card-x">
        <div class="card-h">Your details</div>
        <div class="card-b">
          <form method="POST" action="{{ route('profile.update') }}">
            @csrf
            @method('PUT')

            <label class="form-label" for="name">Name</label>
            <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" type="text" maxlength="255"
                   value="{{ old('name', $user->name) }}" required>
            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror

            <label class="form-label mt-3" for="email">Email</label>
            <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" maxlength="255"
                   value="{{ old('email', $user->email) }}" required>
            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror

            <button class="btn btn-accent mt-4" type="submit"><i class="bi bi-check-lg"></i> Save changes</button>
          </form>
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="card-x">
        <div class="card-h">Change password</div>
        <div class="card-b">
          <form method="POST" action="{{ route('profile.password') }}">
            @csrf
            @method('PUT')

            <label class="form-label" for="current_password">Current password</label>
            <input class="form-control @error('current_password', 'password') is-invalid @enderror" id="current_password" name="current_password"
                   type="password" autocomplete="current-password" required>
            @error('current_password', 'password') <div class="invalid-feedback">{{ $message }}</div> @enderror

            <label class="form-label mt-3" for="password">New password</label>
            <input class="form-control @error('password', 'password') is-invalid @enderror" id="password" name="password"
                   type="password" autocomplete="new-password" required>
            @error('password', 'password') <div class="invalid-feedback">{{ $message }}</div> @enderror

            <label class="form-label mt-3" for="password_confirmation">Confirm new password</label>
            <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>

            <div class="form-text mt-2">At least 8 characters, and different from the current one.</div>

            <button class="btn btn-accent mt-4" type="submit"><i class="bi bi-key"></i> Change password</button>
          </form>
        </div>
      </div>
    </div>
  </div>
@endsection
