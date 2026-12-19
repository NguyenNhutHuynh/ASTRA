<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-theme="{{ auth()->user()?->preferred_theme ?? 'dark' }}">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>ASTRA — Khám phá bản thân & Chiêm nghiệm đa hệ thống</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="{{ asset('css/astra.css') }}" />
</head>
<body>
  <header class="topbar">
    <div class="topbar-left">
      <a href="{{ route('landing') }}" class="brand" style="width:auto;padding:0;">
        <span class="brand-mark" aria-hidden="true">✦</span>
        <span>
          <span class="brand-title">ASTRA</span>
          <span class="brand-sub">MVP Core Platform</span>
        </span>
      </a>
    </div>
    <div class="topbar-controls">
      <div class="segmented" role="group" aria-label="Theme">
        <button type="button" data-theme-toggle="light">☀ Light</button>
        <button type="button" data-theme-toggle="dark" class="active">☾ Dark</button>
      </div>
      @auth
        <a href="{{ route('dashboard') }}" class="btn btn-primary btn-sm">Vào Dashboard</a>
      @else
        <a href="{{ route('login') }}" class="btn btn-ghost btn-sm">Đăng nhập</a>
        <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Đăng ký miễn phí</a>
      @endauth
    </div>
  </header>

  <main class="screen-container" style="max-width: 980px;">
    <section class="card-elevated stack-md" style="padding: 36px 28px;">
      <div class="flex-wrap">
        <span class="badge badge-mvp">MVP 1.0 · Miễn phí giai đoạn đầu</span>
        <span class="badge badge-neutral">Song ngữ VI / EN</span>
        <span class="badge badge-neutral">Light & Dark Mode</span>
      </div>
      <h1 style="font-size: clamp(1.85rem, 3.6vw, 2.6rem); line-height: 1.2;">
        Một hồ sơ. Năm hệ thống Đông – Tây. Một góc nhìn chiêm nghiệm rõ ràng.
      </h1>
      <p class="text-secondary" style="max-width: 680px;">
        ASTRA là nền tảng khám phá bản thân và tự chiêm nghiệm kết hợp Tarot, Horoscope, Chiêm tinh học phương Tây, Thần số học và Tử vi phương Đông trên cơ sở tri thức chuẩn hóa.
      </p>
      <div class="flex-wrap">
        @auth
          <a href="{{ route('dashboard') }}" class="btn btn-primary">Mở Dashboard cá nhân →</a>
          <a href="{{ route('profile') }}" class="btn btn-secondary">Quản lý Hồ sơ Bản mệnh</a>
        @else
          <a href="{{ route('register') }}" class="btn btn-primary">Tạo tài khoản & Hồ sơ Bản mệnh</a>
          <a href="{{ route('login') }}" class="btn btn-secondary">Đăng nhập tài khoản demo</a>
        @endauth
      </div>
    </section>

    <section class="grid-3">
      <div class="card stack-sm">
        <span class="badge badge-neutral">01 · Bảo mật & Riêng tư</span>
        <h3>Hồ sơ Bản mệnh mã hóa</h3>
        <p class="text-secondary">Dữ liệu ngày giờ sinh & nhật ký riêng tư được mã hóa ở tầng ứng dụng, hỗ trợ chế độ thiếu giờ sinh minh bạch (BR-03).</p>
      </div>
      <div class="card stack-sm">
        <span class="badge badge-neutral">02 · Tri thức chuẩn hóa</span>
        <h3>Quy trình kiểm duyệt SME</h3>
        <p class="text-secondary">Tách biệt hoàn toàn tri thức huyền học chuẩn hóa và lớp diễn giải AI; chỉ bản ghi được SME duyệt mới xuất bản.</p>
      </div>
      <div class="card stack-sm">
        <span class="badge badge-neutral">03 · Kiến trúc mở rộng</span>
        <h3>Laravel Modular Monolith</h3>
        <p class="text-secondary">Sẵn sàng kích hoạt 5 Deterministic Engines, Unified Reading, AI Companion và Marketplace (Phase 1.5) bằng Feature Flags.</p>
      </div>
    </section>

    <div class="disclaimer-banner" role="note">
      <span aria-hidden="true">✦</span>
      <span>Lưu ý chiêm nghiệm: Nội dung trên ASTRA nhằm mục đích tham khảo và tự khám phá bản thân, không cam kết dự đoán tương lai chắc chắn và không thay thế tư vấn y tế, pháp lý hay tài chính.</span>
    </div>
  </main>

  <script>
    (function () {
      const saved = localStorage.getItem('astra-theme');
      if (saved === 'light' || saved === 'dark') document.documentElement.setAttribute('data-theme', saved);
      const sync = () => {
        const cur = document.documentElement.getAttribute('data-theme') || 'dark';
        document.querySelectorAll('[data-theme-toggle]').forEach((b) => b.classList.toggle('active', b.dataset.themeToggle === cur));
      };
      document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-theme-toggle]');
        if (!btn) return;
        document.documentElement.setAttribute('data-theme', btn.dataset.themeToggle);
        localStorage.setItem('astra-theme', btn.dataset.themeToggle);
        sync();
      });
      sync();
    })();
  </script>
</body>
</html>
