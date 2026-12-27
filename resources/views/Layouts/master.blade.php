@php
  // [group, [[label, icon, path (without .html), permission or null (সবাই দেখবে)], ...]]
  $menu = [
    ['Overview',   [['Dashboard', 'bi-speedometer2', 'dashboard', null]]],
    ['Orders',     [['POS terminal', 'bi-receipt', 'pos', 'orders.create'], ['All orders', 'bi-list-check', 'orders', 'orders.view'], ['Online payments', 'bi-credit-card', 'web-payments', 'orders.view'], ['Sales returns', 'bi-arrow-return-left', 'orders/returns', 'sales_returns.view']]],
    ['Restaurant', [['Tables', 'bi-grid-3x3-gap', 'tables', 'tables.view'], ['Kitchen display', 'bi-fire', 'kitchen', 'kitchen.view'], ['Reservations', 'bi-calendar-check', 'reservations', 'reservations.view']]],
    ['Menu',       [['Menu items', 'bi-egg-fried', 'menu', 'menu_items.view'], ['Categories', 'bi-tags', 'menu/categories', 'categories.view'], ['Recipes', 'bi-journal-text', 'menu/recipes', 'recipes.view']]],
    ['Inventory',  [['Ingredients', 'bi-box-seam', 'inventory', 'ingredients.view'], ['Low stock', 'bi-exclamation-triangle', 'inventory/low-stock', 'ingredients.view'], ['Stock adjustments', 'bi-sliders', 'stock-adjustments', 'stock_adjustments.view']]],
    ['Purchasing', [['Purchases', 'bi-truck', 'purchases', 'purchases.view'], ['Purchase returns', 'bi-box-arrow-left', 'purchases/returns', 'purchase_returns.view'], ['Suppliers', 'bi-shop', 'suppliers', 'suppliers.view']]],
    ['People',     [['Customers', 'bi-people', 'customers', 'customers.view'], ['Users and roles', 'bi-person-gear', 'users', 'users.view']]],
    ['Money',      [['Expenses', 'bi-wallet2', 'expenses', 'expenses.view'], ['Cash register', 'bi-cash-stack', 'expenses/cash-register', 'register.view']]],
    ['Reports',    [['Sales report', 'bi-bar-chart-line', 'reports/sales', 'reports.sales'], ['Purchase report', 'bi-bag', 'reports/purchases', 'reports.purchases'], ['Inventory report', 'bi-boxes', 'reports/inventory', 'reports.inventory'], ['Profit and loss', 'bi-graph-up-arrow', 'reports/profit-loss', 'reports.profit_loss']]],
            ['Admin',      [['Settings', 'bi-gear', 'settings', 'settings.view'], ['Delivery zones', 'bi-geo-alt', 'delivery-zones', 'settings.view'], ['Coupons', 'bi-ticket-perforated', 'coupons', 'settings.view']]],
             ['Orders',     [['POS terminal', 'bi-receipt', 'pos', 'orders.create'], ['All orders', 'bi-list-check', 'orders', 'orders.view'], ['Deliveries', 'bi-bicycle', 'deliveries', 'orders.update_status'], ['Online payments', 'bi-credit-card', 'web-payments', 'orders.view'], ['Sales returns', 'bi-arrow-return-left', 'orders/returns', 'sales_returns.view']]],

    ['People',     [['Customers', 'bi-people', 'customers', 'customers.view'], ['Riders', 'bi-person-badge', 'riders', 'settings.view'], ['Users and roles', 'bi-person-gear', 'users', 'users.view']]],

    ['Reports',    [['Sales report', 'bi-bar-chart-line', 'reports/sales', 'reports.sales'], ['Web orders', 'bi-globe', 'reports/web-orders', 'reports.sales'], ['Purchase report', 'bi-bag', 'reports/purchases', 'reports.purchases'], ['Inventory report', 'bi-boxes', 'reports/inventory', 'reports.inventory'], ['Profit and loss', 'bi-graph-up-arrow', 'reports/profit-loss', 'reports.profit_loss']]],

  ];
        

  

  // যে পারমিশন নেই সেই লিংক বাদ; ফাঁকা গ্রুপও বাদ
  $menu = collect($menu)
      ->map(fn ($g) => [$g[0], collect($g[1])->filter(fn ($i) => empty($i[3]) || auth()->user()?->can($i[3]))->values()->all()])
      ->filter(fn ($g) => count($g[1]) > 0)
      ->values()
      ->all();

  // সবচেয়ে লম্বা মিলে যাওয়া পাথটাই active (যেমন inventory/low-stock পেজে শুধু Low stock)
  $paths   = collect($menu)->flatMap(fn ($g) => collect($g[1])->pluck(2))->filter();
  $current = $paths->filter(fn ($p) => request()->is($p, $p.'/*'))->sortByDesc(fn ($p) => strlen($p))->first();
  
    $notes = \App\Support\TopbarNotifications::for(auth()->user());
  @endphp
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title', 'Dashboard') · Hidden Kitchen</title>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="{{ asset('assets/assets/css/theme.css') }}" rel="stylesheet">
</head>
<body>

  {{-- ===== SIDEBAR ===== --}}
  <aside class="sidebar" aria-label="Main navigation">
    <a class="brand" href="{{ url('dashboard') }}"><i class="bi bi-fire"></i>Hidden Kitchen</a>

    @foreach ($menu as [$group, $items])
      <div class="grp">{{ $group }}</div>
      @foreach ($items as [$label, $icon, $path])
        @if ($path)
        <a class="nav-item {{ $path === $current ? 'active' : '' }}" href="{{ url($path) }}">
            <i class="bi {{ $icon }}"></i>{{ $label }}
          </a>
        @else
          <a class="nav-item" href="#" aria-disabled="true"><i class="bi {{ $icon }}"></i>{{ $label }}<span class="soon">soon</span></a>
        @endif
      @endforeach
    @endforeach
  </aside>

  <div class="main">

  
  
<header class="topbar">
  <button class="btn btn-light" id="toggle" aria-label="Toggle sidebar"><i class="bi bi-list"></i></button>

  <form class="d-none d-md-block" method="GET" action="{{ route('search') }}" role="search">
    <input class="form-control search" type="search" name="q" value="{{ request('q') }}"
           placeholder="Search orders, items, tables" aria-label="Search" minlength="2">
  </form>

  <div class="ms-auto d-flex align-items-center gap-2">
    <div class="dropdown">
      <button class="btn btn-light position-relative" data-bs-toggle="dropdown" aria-label="Notifications" aria-expanded="false">
        <i class="bi bi-bell"></i>
        @if ($notes['count'] > 0)
          <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ $notes['count'] }}</span>
        @endif
      </button>
      <ul class="dropdown-menu dropdown-menu-end" style="min-width:300px">
        <li><h6 class="dropdown-header">Needs attention</h6></li>
        @forelse ($notes['items'] as $note)
          <li>
            <a class="dropdown-item d-flex justify-content-between align-items-center gap-3" href="{{ $note['url'] }}">
              <span><i class="bi {{ $note['icon'] }} me-2"></i>{{ $note['label'] }}</span>
              <span class="badge text-bg-light">{{ $note['count'] }}</span>
            </a>
          </li>
        @empty
          <li><span class="dropdown-item-text text-muted">All clear. Nothing needs attention.</span></li>
        @endforelse
      </ul>
    </div>

    <div class="dropdown">
      <button class="btn btn-light dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-person-circle"></i> {{ auth()->user()->name ?? 'Guest' }}</button>
      <ul class="dropdown-menu dropdown-menu-end">
        <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person me-1"></i>My profile</a></li>
        <li><hr class="dropdown-divider"></li>
        <li>
          <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="dropdown-item text-danger" type="submit"><i class="bi bi-box-arrow-right me-1"></i>Log out</button>
          </form>
        </li>
      </ul>
    </div>
  </div>
</header>
    <main class="content">
      @yield('content')
    </main>
    <footer class="footer">Hidden Kitchen demo theme. Sample data only.</footer>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
  <script src="{{ asset('assets/assets/js/theme.js') }}"></script>

  @stack('scripts')
</body>
</html>