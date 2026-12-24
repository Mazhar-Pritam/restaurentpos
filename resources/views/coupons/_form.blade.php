<div class="card-x">
  <div class="card-h">{{ $coupon->exists ? 'Update coupon' : 'Coupon details' }}</div>
  <div class="card-b">
    <form method="POST" action="{{ $coupon->exists ? route('coupons.update', $coupon) : route('coupons.store') }}">
      @csrf
      @if ($coupon->exists) @method('PUT') @endif

      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label" for="code">Code</label>
          <input class="form-control text-uppercase @error('code') is-invalid @enderror" id="code" name="code" type="text" maxlength="30"
                 value="{{ old('code', $coupon->code) }}" placeholder="WELCOME10" required>
          @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-8">
          <label class="form-label" for="description">Description <span class="text-muted">(shown to the customer)</span></label>
          <input class="form-control @error('description') is-invalid @enderror" id="description" name="description" type="text" maxlength="120"
                 value="{{ old('description', $coupon->description) }}" placeholder="10% off your first order">
          @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-4">
          <label class="form-label" for="type">Type</label>
          <select class="form-select @error('type') is-invalid @enderror" id="type" name="type" required>
            @foreach (\App\Models\Coupon::TYPES as $value => $label)
              <option value="{{ $value }}" @selected(old('type', $coupon->type) === $value)>{{ $label }}</option>
            @endforeach
          </select>
          @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-4">
          <label class="form-label" for="value">Value <span class="text-muted">(% or ৳)</span></label>
          <input class="form-control @error('value') is-invalid @enderror" id="value" name="value" type="number" step="0.01" min="0.01"
                 value="{{ old('value', $coupon->value) }}" required>
          @error('value') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-4">
          <label class="form-label" for="max_discount">Maximum discount (৳) <span class="text-muted">(% only, optional)</span></label>
          <input class="form-control @error('max_discount') is-invalid @enderror" id="max_discount" name="max_discount" type="number" step="0.01" min="0.01"
                 value="{{ old('max_discount', $coupon->max_discount) }}" placeholder="e.g. 150">
          @error('max_discount') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-4">
          <label class="form-label" for="min_order">Minimum order (৳)</label>
          <input class="form-control @error('min_order') is-invalid @enderror" id="min_order" name="min_order" type="number" step="0.01" min="0"
                 value="{{ old('min_order', $coupon->min_order) }}">
          @error('min_order') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-4">
          <label class="form-label" for="applies_to">Works for</label>
          <select class="form-select @error('applies_to') is-invalid @enderror" id="applies_to" name="applies_to" required>
            @foreach (\App\Models\Coupon::APPLIES_TO as $value => $label)
              <option value="{{ $value }}" @selected(old('applies_to', $coupon->applies_to) === $value)>{{ $label }}</option>
            @endforeach
          </select>
          @error('applies_to') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-4">
          <label class="form-label" for="per_user_limit">Uses per customer <span class="text-muted">(empty = unlimited)</span></label>
          <input class="form-control @error('per_user_limit') is-invalid @enderror" id="per_user_limit" name="per_user_limit" type="number" min="1"
                 value="{{ old('per_user_limit', $coupon->per_user_limit) }}">
          @error('per_user_limit') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-4">
          <label class="form-label" for="starts_at">Starts <span class="text-muted">(optional)</span></label>
          <input class="form-control @error('starts_at') is-invalid @enderror" id="starts_at" name="starts_at" type="datetime-local"
                 value="{{ old('starts_at', $coupon->starts_at?->format('Y-m-d\TH:i')) }}">
          @error('starts_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-4">
          <label class="form-label" for="expires_at">Ends <span class="text-muted">(optional)</span></label>
          <input class="form-control @error('expires_at') is-invalid @enderror" id="expires_at" name="expires_at" type="datetime-local"
                 value="{{ old('expires_at', $coupon->expires_at?->format('Y-m-d\TH:i')) }}">
          @error('expires_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-4">
          <label class="form-label" for="usage_limit">Total uses <span class="text-muted">(empty = unlimited)</span></label>
          <input class="form-control @error('usage_limit') is-invalid @enderror" id="usage_limit" name="usage_limit" type="number" min="1"
                 value="{{ old('usage_limit', $coupon->usage_limit) }}">
          @error('usage_limit') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-6">
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="first_order_only" name="first_order_only" value="1" @checked(old('first_order_only', $coupon->first_order_only))>
            <label class="form-check-label" for="first_order_only">First website order only</label>
          </div>
        </div>

        <div class="col-md-6">
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $coupon->is_active))>
            <label class="form-check-label" for="is_active">Active</label>
          </div>
        </div>
      </div>

      <div class="d-flex gap-2 mt-4">
        <button class="btn btn-accent" type="submit"><i class="bi bi-check-lg"></i> {{ $coupon->exists ? 'Save changes' : 'Save coupon' }}</button>
        <a class="btn btn-light" href="{{ route('coupons.index') }}">Cancel</a>
      </div>
    </form>
  </div>
</div>
