<div class="page-head">
  <div>
    <h1>{{ $title }}</h1>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item">Reports</li>
        <li class="breadcrumb-item active" aria-current="page">{{ $title }}</li>
      </ol>
    </nav>
  </div>
  <span class="text-muted small">{{ $from->format('d M Y') }} – {{ $to->format('d M Y') }}</span>
</div>
