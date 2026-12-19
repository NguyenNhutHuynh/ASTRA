<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-theme="dark">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>ASTRA — {{ ucfirst($mode) }}</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="{{ asset('css/astra.css') }}" />
</head>
<body>
  <header class="topbar">
    <a href="{{ route('landing') }}" class="brand" style="width:auto;padding:0;">
      <span class="brand-mark" aria-hidden="true">✦</span>
      <span><span class="brand-title">ASTRA</span></span>
    </a>
    <div class="segmented" role="group" aria-label="Theme">
      <button type="button" data-theme-toggle="light">☀ Light</button>
      <button type="button" data-theme-toggle="dark" class="active">☾ Dark</button>
    </div>
  </header>

  <main class="screen-container" style="max-width: 480px; padding-top: 40px;">
    <section class="card stack-md" id="auth-card" data-mode="{{ $mode }}">
      @if ($mode === 'login')
        <h1 style="font-size: 1.5rem;">Đăng nhập ASTRA</h1>
        <p class="text-muted">Sử dụng tài khoản cá nhân hoặc tài khoản demo đã seed (`minhanh@astra.local` / `AstraUser@2026` hoặc `admin@astra.local` / `AstraAdmin@2026`).</p>
        <div id="auth-alert"></div>
        <form id="auth-form" class="stack-md" novalidate>
          <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" class="input" required autocomplete="email" placeholder="you@example.com" />
          </div>
          <div class="field">
            <label for="password">Mật khẩu</label>
            <input id="password" name="password" type="password" class="input" required minlength="8" autocomplete="current-password" />
          </div>
          <button type="submit" class="btn btn-primary" id="auth-submit">Đăng nhập</button>
        </form>
        <div class="flex-between text-muted">
          <a href="{{ route('password.request') }}" style="color:var(--accent-gold);">Quên mật khẩu?</a>
          <a href="{{ route('register') }}" style="color:var(--text-secondary);">Chưa có tài khoản? Đăng ký</a>
        </div>

      @elseif ($mode === 'register')
        <h1 style="font-size: 1.5rem;">Tạo tài khoản ASTRA</h1>
        <p class="text-muted">Miễn phí giai đoạn đầu. Mật khẩu tối thiểu 8 ký tự gồm chữ và số.</p>
        <div id="auth-alert"></div>
        <form id="auth-form" class="stack-md" novalidate>
          <div class="field">
            <label for="name">Họ và tên</label>
            <input id="name" name="name" type="text" class="input" required minlength="2" maxlength="120" />
          </div>
          <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" class="input" required autocomplete="email" />
          </div>
          <div class="field">
            <label for="password">Mật khẩu</label>
            <input id="password" name="password" type="password" class="input" required minlength="8" autocomplete="new-password" />
          </div>
          <div class="field">
            <label for="password_confirmation">Xác nhận mật khẩu</label>
            <input id="password_confirmation" name="password_confirmation" type="password" class="input" required minlength="8" autocomplete="new-password" />
          </div>
          <label class="checkbox-row">
            <input type="checkbox" id="disclaimer_accepted" name="disclaimer_accepted" required />
            <span>Tôi hiểu nội dung trên ASTRA mang tính tham khảo và tự chiêm nghiệm, không cam kết dự đoán tương lai chắc chắn.</span>
          </label>
          <button type="submit" class="btn btn-primary" id="auth-submit">Đăng ký tài khoản</button>
        </form>
        <div class="text-muted" style="text-align:center;">
          Đã có tài khoản? <a href="{{ route('login') }}" style="color:var(--accent-gold);">Đăng nhập</a>
        </div>

      @elseif ($mode === 'forgot')
        <h1 style="font-size: 1.5rem;">Quên mật khẩu</h1>
        <p class="text-muted">Nhập email đã đăng ký để nhận hướng dẫn đặt lại mật khẩu (trong môi trường local, link đặt lại được ghi an toàn vào `storage/logs/laravel.log`).</p>
        <div id="auth-alert"></div>
        <form id="auth-form" class="stack-md" novalidate>
          <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" class="input" required />
          </div>
          <button type="submit" class="btn btn-primary" id="auth-submit">Gửi yêu cầu đặt lại</button>
        </form>
        <div class="text-muted" style="text-align:center;">
          <a href="{{ route('login') }}" style="color:var(--accent-gold);">← Quay lại Đăng nhập</a>
        </div>

      @elseif ($mode === 'reset')
        <h1 style="font-size: 1.5rem;">Đặt lại mật khẩu mới</h1>
        <div id="auth-alert"></div>
        <form id="auth-form" class="stack-md" novalidate>
          <input type="hidden" name="token" value="{{ $token ?? '' }}" />
          <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" class="input" value="{{ $email ?? '' }}" required />
          </div>
          <div class="field">
            <label for="password">Mật khẩu mới</label>
            <input id="password" name="password" type="password" class="input" required minlength="8" />
          </div>
          <div class="field">
            <label for="password_confirmation">Xác nhận mật khẩu mới</label>
            <input id="password_confirmation" name="password_confirmation" type="password" class="input" required minlength="8" />
          </div>
          <button type="submit" class="btn btn-primary" id="auth-submit">Cập nhật mật khẩu</button>
        </form>
      @endif
    </section>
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

      const card = document.getElementById('auth-card');
      const form = document.getElementById('auth-form');
      const alertBox = document.getElementById('auth-alert');
      const mode = card.dataset.mode;
      const csrf = document.querySelector('meta[name="csrf-token"]').content;

      const showAlert = (type, msg) => {
        const cls = type === 'success' ? 'success-banner' : 'warning-banner';
        alertBox.innerHTML = `<div class="${cls}" role="alert"><span>${msg}</span></div>`;
      };

      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        alertBox.innerHTML = '';

        if (!form.checkValidity()) {
          form.reportValidity();
          return;
        }

        const fd = new FormData(form);
        const payload = Object.fromEntries(fd.entries());
        if (mode === 'register') {
          if (payload.password !== payload.password_confirmation) {
            showAlert('error', 'Mật khẩu xác nhận không khớp.');
            return;
          }
          payload.disclaimer_accepted = document.getElementById('disclaimer_accepted').checked;
          payload.preferred_theme = document.documentElement.getAttribute('data-theme') || 'dark';
        }

        const endpointMap = {
          login: '/api/v1/auth/login',
          register: '/api/v1/auth/register',
          forgot: '/api/v1/auth/forgot-password',
          reset: '/api/v1/auth/reset-password',
        };

        try {
          const res = await fetch(endpointMap[mode], {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': csrf,
            },
            credentials: 'same-origin',
            body: JSON.stringify(payload),
          });
          const body = await res.json();

          if (!res.ok || !body.success) {
            const detailMsg = body.error?.details
              ? Object.values(body.error.details).flat().join(' ')
              : (body.error?.message || 'Đã có lỗi xảy ra.');
            showAlert('error', detailMsg);
            return;
          }

          if (mode === 'forgot') {
            showAlert('success', body.data.message);
          } else if (mode === 'reset') {
            showAlert('success', 'Đặt lại mật khẩu thành công! Đang chuyển về trang đăng nhập...');
            setTimeout(() => { window.location.href = '/login'; }, 1200);
          } else {
            window.location.href = '/dashboard';
          }
        } catch (err) {
          showAlert('error', 'Không thể kết nối tới máy chủ. Vui lòng thử lại.');
        }
      });
    })();
  </script>
</body>
</html>
