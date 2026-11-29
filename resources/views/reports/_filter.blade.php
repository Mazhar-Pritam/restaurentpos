<div class="card-x mb-3">
  <div class="card-b d-flex flex-wrap align-items-end gap-2">
    <form class="d-flex flex-wrap align-items-end gap-2" method="GET" action="{{ route($route) }}">
      <div>
        <label class="form-label small mb-1" for="from">From</label>
        <input class="form-control" id="from" name="from" type="date" value="{{ $from->toDateString() }}">
      </div>
      <div>
        <label class="form-label small mb-1" for="to">To</label>
        <input class="form-control" id="to" name="to" type="date" value="{{ $to->toDateString() }}">
      </div>
      <button class="btn btn-accent" type="submit"><i class="bi bi-funnel"></i> Show report</button>
    </form>
    <div class="ms-md-auto d-flex flex-wrap gap-1">
      @foreach ($presets as $label => $range)
        <a class="btn btn-sm btn-light" href="{{ route($route, ['from' => $range[0], 'to' => $range[1]]) }}">{{ $label }}</a>
      @endforeach
    </div>
  </div>
</div>
@if ($errors->any())
  <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif
