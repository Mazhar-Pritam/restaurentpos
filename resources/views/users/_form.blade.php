<div class="card-x">
  <div class="card-h">{{ $user->exists ? 'Update user' : 'User details' }}</div>
  <div class="card-b">
    <form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" autocomplete="off">
      @csrf
      @if ($user->exists)
        @method('PUT')
      @endif

      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label" for="name">Name</label>
          <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" type="text" maxlength="255"
                 value="{{ old('name', $user->name) }}" required>
          @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-6">
          <label class="form-label" for="email">Email</label>
          <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" maxlength="255"
                 value="{{ old('email', $user->email) }}" required>
          @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-6">
          <label class="form-label" for="password">Password @if ($user->exists)<span class="text-muted">(leave blank to keep)</span>@endif</label>
          <input class="form-control @error('password') is-invalid @enderror" id="password" name="password" type="password"
                 autocomplete="new-password" {{ $user->exists ? '' : 'required' }}>
          @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-6">
          <label class="form-label" for="password_confirmation">Confirm password</label>
          <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password">
        </div>

        <div class="col-md-6">
          <label class="form-label" for="role">Role</label>
          <select class="form-select @error('role') is-invalid @enderror" id="role" name="role" required>
            <option value="">Choose role</option>
            @foreach ($roles as $role)
              <option value="{{ $role->name }}" @selected(old('role', $user->roles->first()?->name) === $role->name)>{{ $role->name }}</option>
            @endforeach
          </select>
          @error('role') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-6 d-flex align-items-end">
          <div class="form-check">
            <input type="hidden" name="is_active" value="0">
            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
                   @checked(old('is_active', $user->is_active))>
            <label class="form-check-label" for="is_active">Active (can log in)</label>
            @error('is_active') <div class="text-danger small">{{ $message }}</div> @enderror
          </div>
        </div>
      </div>

      <div class="d-flex gap-2 mt-4">
        <button class="btn btn-accent" type="submit"><i class="bi bi-check-lg"></i> {{ $user->exists ? 'Save changes' : 'Create user' }}</button>
        <a class="btn btn-light" href="{{ route('users.index') }}">Cancel</a>
      </div>
    </form>
  </div>
</div>
