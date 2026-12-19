<!DOCTYPE html>
<html lang="{{ auth()->user()?->preferred_locale ?? 'vi' }}" data-theme="{{ auth()->user()?->preferred_theme ?? 'dark' }}">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>ASTRA — Khám phá bản thân</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="{{ asset('css/astra.css') }}" />
</head>
<body>
  <div class="drawer-backdrop" id="drawer-backdrop" aria-hidden="true"></div>

  <div class="app-shell">
    <aside class="sidebar" id="sidebar" aria-label="Điều hướng ASTRA">
      <a href="{{ route('dashboard') }}" class="brand">
        <span class="brand-mark" aria-hidden="true">✦</span>
        <span>
          <span class="brand-title">ASTRA</span>
          <span class="brand-sub">Khám phá bản thân</span>
        </span>
      </a>

      <nav class="nav-group" aria-label="Trang chủ">
        <div class="nav-group-label">Trang chủ</div>
        <a href="{{ route('dashboard') }}" class="nav-item {{ $initialPage === 'dashboard' ? 'active' : '' }}">
          <span class="nav-item-left"><span class="nav-icon">⊞</span><span>Tổng quan</span></span>
        </a>
      </nav>

      <nav class="nav-group" aria-label="Khám phá Huyền học">
        <div class="nav-group-label">Khám phá Huyền học</div>
        <a href="{{ route('tarot') }}" class="nav-item {{ $initialPage === 'tarot' ? 'active' : '' }}">
          <span class="nav-item-left"><span class="nav-icon">❖</span><span>Tarot</span></span>
        </a>
        <a href="{{ route('horoscope') }}" class="nav-item {{ $initialPage === 'horoscope' ? 'active' : '' }}">
          <span class="nav-item-left"><span class="nav-icon">☀</span><span>Cung Hoàng Đạo</span></span>
        </a>
        <a href="{{ route('astrology') }}" class="nav-item {{ $initialPage === 'astrology' ? 'active' : '' }}">
          <span class="nav-item-left"><span class="nav-icon">☉</span><span>Bản Đồ Sao</span></span>
        </a>
        <a href="{{ route('numerology') }}" class="nav-item {{ $initialPage === 'numerology' ? 'active' : '' }}">
          <span class="nav-item-left"><span class="nav-icon">△</span><span>Thần Số Học</span></span>
        </a>
        <a href="{{ route('tuvi') }}" class="nav-item {{ $initialPage === 'tuvi' ? 'active' : '' }}">
          <span class="nav-item-left"><span class="nav-icon">▦</span><span>Tử Vi Phương Đông</span></span>
        </a>
        <a href="{{ route('esoteric') }}" class="nav-item {{ $initialPage === 'esoteric' ? 'active' : '' }}">
          <span class="nav-item-left"><span class="nav-icon">☯</span><span>Huyền Học</span></span>
        </a>
      </nav>

      @if (auth()->user()?->role === 'READER' || auth()->user()?->hasPermission('admin.access'))
      <nav class="nav-group" aria-label="Quản trị">
        <div class="nav-group-label">Quản trị</div>
        @if (auth()->user()?->role === 'READER' || auth()->user()?->role === 'SUPER_ADMIN')
        <a href="{{ route('reader.dashboard') }}" class="nav-item {{ $initialPage === 'reader_dashboard' ? 'active' : '' }}">
          <span class="nav-item-left"><span class="nav-icon">◷</span><span>Reader Dashboard</span></span>
        </a>
        @endif
        @if (auth()->user()?->hasPermission('admin.access'))
        <a href="{{ route('admin') }}" class="nav-item {{ $initialPage === 'admin' ? 'active' : '' }}">
          <span class="nav-item-left"><span class="nav-icon">⚙</span><span>Admin Dashboard</span></span>
        </a>
        @endif
      </nav>
      @endif

      <div style="margin-top:auto;" class="stack-sm">
        <a href="{{ route('profile') }}" class="card-subtle" style="padding:12px 14px; text-decoration:none; color:inherit; display:block;" title="Cập nhật Hồ sơ ngày sinh">
          <div style="font-size:0.95rem; font-weight:600; color:var(--text-primary);">Hồ sơ ngày sinh</div>
          <div class="text-muted" style="font-size:0.78rem; margin-top:2px;">Nhập ngày giờ sinh để luận giải →</div>
        </a>
      </div>
    </aside>

    <div class="main-column">
      <header class="topbar">
        <div class="topbar-left">
          <button type="button" class="menu-btn" id="menu-btn" aria-label="Mở menu">☰</button>
          <div class="topbar-title-wrap">
            <h1 class="topbar-title" id="page-title">Tổng quan</h1>
          </div>
        </div>

        <div class="topbar-controls">
          <div class="segmented" role="group" aria-label="Theme" id="theme-switcher">
            <button type="button" data-theme-val="light">☀ Light</button>
            <button type="button" data-theme-val="dark">☾ Dark</button>
          </div>
          <div class="segmented" role="group" aria-label="Language" id="lang-switcher">
            <button type="button" data-lang-val="vi">VI</button>
            <button type="button" data-lang-val="en">EN</button>
          </div>
        </div>
      </header>

      <main class="screen-container" id="app-root" data-page="{{ $initialPage }}" data-role="{{ auth()->user()?->role ?? 'USER' }}"></main>
    </div>
  </div>

  <!-- Mobile Bottom Navigation -->
  <nav class="mobile-bottom-nav" aria-label="Điều hướng di động">
    <a href="{{ route('dashboard') }}" class="mob-nav-link"><span>⊞</span><span>Tổng quan</span></a>
    <a href="{{ route('tarot') }}" class="mob-nav-link"><span>❖</span><span>Tarot</span></a>
    <a href="{{ route('horoscope') }}" class="mob-nav-link"><span>☀</span><span>Hoàng Đạo</span></a>
    <a href="{{ route('numerology') }}" class="mob-nav-link"><span>△</span><span>Thần Số</span></a>
    <a href="{{ route('tuvi') }}" class="mob-nav-link"><span>▦</span><span>Tử Vi</span></a>
  </nav>

  <script src="{{ asset('js/astra-app.js') }}"></script>
  <script src="{{ asset('js/astra-divination.js') }}"></script>
</body>
</html>
