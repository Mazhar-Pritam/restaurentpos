<div class="card-x">
  <div class="card-h">{{ $zone->exists ? 'Update zone' : 'Zone details' }}</div>
  <div class="card-b">
    <form method="POST" action="{{ $zone->exists ? route('delivery-zones.update', $zone) : route('delivery-zones.store') }}">
      @csrf
      @if ($zone->exists)
        @method('PUT')
      @endif

      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label" for="name">Zone name</label>
          <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" type="text" maxlength="80"
                 value="{{ old('name', $zone->name) }}" placeholder="e.g. Agrabad, GEC, Nasirabad" required>
          @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-3">
          <label class="form-label" for="fee">Delivery fee (৳)</label>
          <input class="form-control @error('fee') is-invalid @enderror" id="fee" name="fee" type="number" step="0.01" min="0"
                 value="{{ old('fee', $zone->fee) }}" required>
          @error('fee') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-3">
          <label class="form-label" for="sort">Order in list</label>
          <input class="form-control @error('sort') is-invalid @enderror" id="sort" name="sort" type="number" min="0"
                 value="{{ old('sort', $zone->sort) }}">
          @error('sort') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-6">
          <label class="form-label" for="min_order">Minimum order (৳) <span class="text-muted">(0 = none)</span></label>
          <input class="form-control @error('min_order') is-invalid @enderror" id="min_order" name="min_order" type="number" step="0.01" min="0"
                 value="{{ old('min_order', $zone->min_order) }}">
          @error('min_order') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-6">
          <label class="form-label" for="free_over">Free delivery over (৳) <span class="text-muted">(optional)</span></label>
          <input class="form-control @error('free_over') is-invalid @enderror" id="free_over" name="free_over" type="number" step="0.01" min="0"
                 value="{{ old('free_over', $zone->free_over) }}" placeholder="Leave empty for never free">
          @error('free_over') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-12">
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $zone->is_active))>
            <label class="form-check-label" for="is_active">Active (shown on the website)</label>
          </div>
        </div>
      </div>

      <div class="d-flex gap-2 mt-4">
        <button class="btn btn-accent" type="submit"><i class="bi bi-check-lg"></i> {{ $zone->exists ? 'Save changes' : 'Save zone' }}</button>
        <a class="btn btn-light" href="{{ route('delivery-zones.index') }}">Cancel</a>
      </div>
    </form>
  </div>
</div>
