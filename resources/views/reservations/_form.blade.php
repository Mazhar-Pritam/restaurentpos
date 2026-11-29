<div class="card-x">
  <div class="card-h">{{ $reservation->exists ? 'Update reservation' : 'Reservation details' }}</div>
  <div class="card-b">
    <form method="POST"
          action="{{ $reservation->exists ? route('reservations.update', $reservation) : route('reservations.store') }}">
      @csrf
      @if ($reservation->exists)
        @method('PUT')
      @endif

      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label" for="customer_id">Existing customer <span class="text-muted">(optional)</span></label>
          <select class="form-select @error('customer_id') is-invalid @enderror" id="customer_id" name="customer_id">
            <option value="">New / walk-in guest</option>
            @foreach ($customers as $customer)
              <option value="{{ $customer->id }}" data-name="{{ $customer->name }}" data-phone="{{ $customer->phone }}"
                @selected((string) old('customer_id', $reservation->customer_id) === (string) $customer->id)>
                {{ $customer->name }}{{ $customer->phone ? ' · ' . $customer->phone : '' }}
              </option>
            @endforeach
          </select>
          @error('customer_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-6"></div>

        <div class="col-md-6">
          <label class="form-label" for="name">Guest name</label>
          <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" type="text"
                 value="{{ old('name', $reservation->name) }}" maxlength="255" required>
          @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-6">
          <label class="form-label" for="phone">Phone</label>
          <input class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" type="text"
                 value="{{ old('phone', $reservation->phone) }}" maxlength="30" required>
          @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-4">
          <label class="form-label" for="reserved_at">Date and time</label>
          <input class="form-control @error('reserved_at') is-invalid @enderror" id="reserved_at" name="reserved_at" type="datetime-local"
                 value="{{ old('reserved_at', $reservation->reserved_at?->format('Y-m-d\TH:i')) }}" required>
          @error('reserved_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-4">
          <label class="form-label" for="table_id">Table</label>
          <select class="form-select @error('table_id') is-invalid @enderror" id="table_id" name="table_id" required>
            <option value="">Choose table</option>
            @foreach ($tables as $table)
              <option value="{{ $table->id }}" @selected((string) old('table_id', $reservation->table_id) === (string) $table->id)>
                {{ $table->name }} ({{ $table->capacity }} seats)
              </option>
            @endforeach
          </select>
          @error('table_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-md-4">
          <label class="form-label" for="guests">Guests</label>
          <input class="form-control @error('guests') is-invalid @enderror" id="guests" name="guests" type="number"
                 min="1" max="100" value="{{ old('guests', $reservation->guests) }}" required>
          @error('guests') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="col-12">
          <label class="form-label" for="note">Note <span class="text-muted">(optional)</span></label>
          <input class="form-control @error('note') is-invalid @enderror" id="note" name="note" type="text" maxlength="255"
                 value="{{ old('note', $reservation->note) }}" placeholder="Birthday, window seat, allergies...">
          @error('note') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
      </div>

      <div class="form-text mt-2">Each booking holds the table for {{ \App\Models\Reservation::SLOT_MINUTES }} minutes. The same table cannot be booked again inside that time.</div>

      <div class="d-flex gap-2 mt-4">
        <button class="btn btn-accent" type="submit">
          <i class="bi bi-check-lg"></i> {{ $reservation->exists ? 'Save changes' : 'Book table' }}
        </button>
        <a class="btn btn-light" href="{{ route('reservations.index') }}">Cancel</a>
      </div>
    </form>
  </div>
</div>

@push('scripts')
<script>
  (function () {
    var sel = document.getElementById('customer_id');
    sel.addEventListener('change', function () {
      var opt = sel.options[sel.selectedIndex];
      if (!opt || !opt.value) { return; }
      document.getElementById('name').value = opt.dataset.name || '';
      document.getElementById('phone').value = opt.dataset.phone || '';
    });
  })();
</script>
@endpush
