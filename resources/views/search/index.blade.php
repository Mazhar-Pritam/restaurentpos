@extends('Layouts.master')

@section('title', 'Search')

@section('content')
  <div class="page-head">
    <div>
      <h1>Search</h1>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb small mb-0">
          <li class="breadcrumb-item">Overview</li>
          <li class="breadcrumb-item active" aria-current="page">Search</li>
        </ol>
      </nav>
    </div>
  </div>

  <div class="card-x mb-3">
    <div class="card-b">
      <form class="d-flex gap-2" method="GET" action="{{ route('search') }}">
        <input class="form-control" type="search" name="q" value="{{ $q }}" placeholder="Order no, menu item, table, ingredient, customer, supplier" autofocus>
        <button class="btn btn-accent" type="submit"><i class="bi bi-search"></i> Search</button>
      </form>
    </div>
  </div>

  @if ($tooShort)
    <div class="text-muted">Type at least 2 characters to search.</div>
  @elseif (count($results) === 0)
    <div class="card-x"><div class="card-b text-muted">Nothing found for "{{ $q }}".</div></div>
  @else
    <div class="row g-3">
      @foreach ($results as $group => $rows)
        <div class="col-lg-6">
          <div class="card-x h-100">
            <div class="card-h">{{ $group }}</div>
            <div class="list-group list-group-flush">
              @foreach ($rows as $row)
                <a class="list-group-item list-group-item-action" href="{{ $row['url'] }}">
                  <div>{{ $row['title'] }}</div>
                  @if (! empty($row['sub']))
                    <div class="small text-muted">{{ $row['sub'] }}</div>
                  @endif
                </a>
              @endforeach
            </div>
          </div>
        </div>
      @endforeach
    </div>
  @endif
@endsection
