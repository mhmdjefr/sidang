<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Ganti Password - SIDANG</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root {
      color-scheme: light;
      --blue: #004684;
      --blue-dark: #003763;
      --cyan: #00a6a6;
      --ink: #1e293b;
      --muted: #64748b;
      --border: #e2e8f0;
      --surface: #fff;
      --canvas: #f4f4f4;
      --success: #15803d;
    }

    * { box-sizing: border-box; }

    body {
      min-height: 100vh;
      margin: 0;
      display: grid;
      place-items: center;
      padding: 32px;
      background:
        radial-gradient(ellipse at 12% 12%, rgba(0, 166, 166, .08), transparent 30%),
        var(--canvas);
      color: var(--ink);
      font-family: 'Plus Jakarta Sans', sans-serif;
      -webkit-font-smoothing: antialiased;
    }

    .password-shell {
      display: grid;
      grid-template-columns: minmax(290px, .82fr) minmax(460px, 1.18fr);
      width: min(100%, 960px);
      min-height: 590px;
      overflow: hidden;
      border: 1px solid rgba(0, 70, 132, .08);
      border-radius: 20px;
      background: var(--surface);
      box-shadow: 0 24px 70px rgba(15, 40, 75, .13);
    }

    .brand-panel {
      position: relative;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      overflow: hidden;
      padding: 42px 38px 34px;
      background: linear-gradient(150deg, #07558f 0%, var(--blue) 58%, #003763 100%);
      color: #fff;
    }

    .brand-panel::before,
    .brand-panel::after {
      position: absolute;
      border: 1px solid rgba(255, 255, 255, .13);
      border-radius: 50%;
      content: '';
      pointer-events: none;
    }

    .brand-panel::before {
      width: 410px;
      height: 410px;
      right: -230px;
      bottom: 40px;
      box-shadow: 0 0 0 34px rgba(255,255,255,.035), 0 0 0 68px rgba(255,255,255,.025);
    }

    .brand-panel::after {
      width: 220px;
      height: 220px;
      right: 12px;
      bottom: -100px;
      border-color: rgba(0, 166, 166, .55);
      box-shadow: 0 0 0 25px rgba(0,166,166,.08);
    }

    .brand,
    .panel-copy,
    .panel-foot { position: relative; z-index: 1; }

    .brand {
      display: inline-flex;
      align-items: center;
      gap: 12px;
      color: #fff;
      text-decoration: none;
    }

    .brand-mark {
      display: grid;
      width: 42px;
      height: 42px;
      place-items: center;
      border: 1px solid rgba(255, 255, 255, .38);
      border-radius: 13px;
      background: rgba(255, 255, 255, .1);
      color: #7ce4e5;
    }

    .brand-mark svg { width: 24px; height: 24px; }
    .brand-name { display: block; font-size: 19px; font-weight: 800; letter-spacing: -.5px; line-height: 1.15; }
    .brand-tagline { display: block; margin-top: 3px; color: rgba(255,255,255,.72); font-size: 8px; font-weight: 700; letter-spacing: .55px; }

    .panel-copy { margin-top: 58px; }

    .step-tag {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      margin-bottom: 20px;
      padding: 7px 11px;
      border: 1px solid rgba(124, 228, 229, .35);
      border-radius: 999px;
      background: rgba(0, 166, 166, .12);
      color: #b7ffff;
      font-size: 10px;
      font-weight: 700;
      letter-spacing: .7px;
      text-transform: uppercase;
    }

    .step-dot { width: 7px; height: 7px; border-radius: 50%; background: #64e4dc; }

    .panel-copy h1 {
      max-width: 290px;
      margin: 0 0 14px;
      font-size: clamp(29px, 3.2vw, 38px);
      font-weight: 800;
      letter-spacing: -1.2px;
      line-height: 1.16;
    }

    .panel-copy p {
      max-width: 290px;
      margin: 0;
      color: rgba(255,255,255,.75);
      font-size: 13px;
      line-height: 1.8;
    }

    .panel-foot {
      display: flex;
      align-items: center;
      gap: 9px;
      color: rgba(255,255,255,.7);
      font-size: 10px;
      font-weight: 500;
    }

    .panel-foot svg { width: 15px; height: 15px; color: #7ce4e5; }

    .form-panel {
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 54px clamp(36px, 6vw, 72px);
    }

    .form-content { width: 100%; max-width: 390px; }

    .eyebrow {
      margin: 0 0 9px;
      color: var(--cyan);
      font-size: 10px;
      font-weight: 800;
      letter-spacing: 1.15px;
      text-transform: uppercase;
    }

    .form-content h2 {
      margin: 0 0 10px;
      color: var(--ink);
      font-size: 27px;
      font-weight: 800;
      letter-spacing: -.75px;
    }

    .intro {
      margin: 0 0 27px;
      color: var(--muted);
      font-size: 12px;
      line-height: 1.75;
    }

    .alert {
      margin-bottom: 20px;
      padding: 12px 14px;
      border: 1px solid #fecaca;
      border-radius: 10px;
      background: #fef2f2;
      color: #b91c1c;
      font-size: 12px;
      line-height: 1.5;
    }

    .field { margin-bottom: 20px; }

    .field label {
      display: block;
      margin-bottom: 8px;
      color: #475569;
      font-size: 11px;
      font-weight: 700;
    }

    .input-wrap { position: relative; }

    .input-wrap input {
      display: block;
      width: 100%;
      height: 48px;
      padding: 0 48px 0 14px;
      border: 1px solid var(--border);
      border-radius: 10px;
      outline: none;
      background: #f8fafc;
      color: var(--ink);
      font: inherit;
      font-size: 13px;
      transition: border-color .2s, box-shadow .2s, background .2s;
    }

    .input-wrap input::placeholder { color: #a0aab8; }

    .input-wrap input:focus {
      border-color: var(--blue);
      background: #fff;
      box-shadow: 0 0 0 3px rgba(0, 70, 132, .1);
    }

    .toggle-password {
      position: absolute;
      top: 50%;
      right: 10px;
      display: grid;
      width: 32px;
      height: 32px;
      transform: translateY(-50%);
      place-items: center;
      border: 0;
      border-radius: 7px;
      background: transparent;
      color: #64748b;
      cursor: pointer;
    }

    .toggle-password:hover { background: #e8f1fa; color: var(--blue); }
    .toggle-password svg { width: 17px; height: 17px; }

    .requirements {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 9px 12px;
      margin: -4px 0 20px;
      padding: 13px 14px;
      border: 1px solid #e8eef5;
      border-radius: 10px;
      background: #f8fafc;
      list-style: none;
    }

    .requirements li {
      display: flex;
      align-items: center;
      gap: 7px;
      color: #64748b;
      font-size: 10px;
      line-height: 1.45;
      transition: color .18s;
    }

    .requirement-icon {
      display: grid;
      width: 15px;
      height: 15px;
      flex: 0 0 15px;
      place-items: center;
      border: 1px solid #cbd5e1;
      border-radius: 50%;
      color: transparent;
      font-size: 9px;
      font-weight: 800;
    }

    .requirements li.is-valid { color: var(--success); }
    .requirements li.is-valid .requirement-icon { border-color: #86efac; background: #dcfce7; color: var(--success); }

    .btn-submit {
      display: flex;
      width: 100%;
      min-height: 48px;
      align-items: center;
      justify-content: center;
      gap: 9px;
      border: 0;
      border-radius: 10px;
      background: var(--blue);
      box-shadow: 0 7px 16px rgba(0,70,132,.18);
      color: #fff;
      cursor: pointer;
      font: inherit;
      font-size: 12px;
      font-weight: 700;
      transition: background .2s, transform .2s, box-shadow .2s;
    }

    .btn-submit:hover {
      transform: translateY(-1px);
      background: var(--blue-dark);
      box-shadow: 0 10px 20px rgba(0,70,132,.22);
    }

    .btn-submit:active { transform: translateY(0); }
    .btn-submit svg { width: 16px; height: 16px; }

    .form-note {
      margin: 16px 0 0;
      color: #94a3b8;
      font-size: 10px;
      line-height: 1.6;
      text-align: center;
    }

    @media (max-width: 700px) {
      body { display: block; padding: 16px; }
      .password-shell { display: block; width: min(100%, 520px); min-height: 0; margin: 0 auto; border-radius: 16px; }
      .brand-panel { min-height: 205px; padding: 22px 24px; }
      .brand-mark { width: 38px; height: 38px; }
      .panel-copy { margin-top: 25px; }
      .step-tag { margin-bottom: 10px; padding: 6px 9px; font-size: 9px; }
      .panel-copy h1 { max-width: 360px; margin-bottom: 7px; font-size: 26px; }
      .panel-copy p { max-width: 410px; font-size: 11px; }
      .panel-foot { display: none; }
      .form-panel { padding: 30px 24px 28px; }
      .form-content h2 { font-size: 24px; }
      .intro { margin-bottom: 22px; }
    }

    @media (max-width: 380px) {
      body { padding: 0; background: #fff; }
      .password-shell { border: 0; border-radius: 0; box-shadow: none; }
      .requirements { grid-template-columns: 1fr; gap: 8px; }
    }

    @media (max-height: 700px) and (min-width: 701px) {
      body { place-items: start center; padding-top: 20px; padding-bottom: 20px; }
      .brand-panel { padding-top: 28px; padding-bottom: 24px; }
      .panel-copy { margin-top: 32px; }
      .form-panel { padding-top: 30px; padding-bottom: 30px; }
      .intro { margin-bottom: 20px; }
      .field { margin-bottom: 14px; }
      .input-wrap input { height: 44px; }
      .requirements { gap: 7px 10px; margin-bottom: 14px; padding: 10px 12px; }
      .form-note { margin-top: 11px; }
    }

    @media (prefers-reduced-motion: reduce) {
      *, *::before, *::after { scroll-behavior: auto !important; transition-duration: .01ms !important; }
    }
  </style>
</head>
<body>
  <main class="password-shell">
    <aside class="brand-panel">
      <a class="brand" href="<?= BASE_URL ?>/auth" aria-label="SIDANG">
        <span class="brand-mark" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none">
            <path d="M12 2.5 19 6v5.3c0 4.7-2.8 8.3-7 10.2-4.2-1.9-7-5.5-7-10.2V6l7-3.5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
            <path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </span>
        <span>
          <span class="brand-name">SIDANG</span>
          <span class="brand-tagline">SISTEM PENILAIAN SEMPRO DAN SKRIPSI</span>
        </span>
      </a>

      <div class="panel-copy">
        <span class="step-tag"><span class="step-dot"></span> Langkah keamanan</span>
        <h1>Amankan akun Anda.</h1>
        <p>Password awal hanya untuk masuk pertama kali. Buat password pribadi sebelum mulai menggunakan SIDANG.</p>
      </div>

      <div class="panel-foot">
        <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
          <path d="M10 2.2 16 5v4.6c0 3.9-2.4 6.8-6 8.3-3.6-1.5-6-4.4-6-8.3V5l6-2.8Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
          <path d="m7.5 9.8 1.7 1.7 3.5-3.7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        Password Anda disimpan dengan aman.
      </div>
    </aside>

    <section class="form-panel" aria-labelledby="form-title">
      <div class="form-content">
        <p class="eyebrow">Pengaturan akun</p>
        <h2 id="form-title">Buat password baru</h2>
        <p class="intro">Pilih password yang kuat dan mudah Anda ingat. Anda perlu menyelesaikan langkah ini untuk melanjutkan.</p>

        <?php if (!empty($error_message)): ?>
          <div class="alert" role="alert"><?= htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form action="<?= BASE_URL ?>/auth/change-password" method="POST">
          <div class="field">
            <label for="password">PASSWORD BARU</label>
            <div class="input-wrap">
              <input id="password" name="password" type="password" minlength="12" autocomplete="new-password" placeholder="Buat password baru" aria-describedby="password-requirements" required>
              <button class="toggle-password" type="button" data-toggle-password="password" aria-label="Tampilkan password">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                  <path d="M2.5 12s3.3-6 9.5-6 9.5 6 9.5 6-3.3 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.7"/>
                  <circle cx="12" cy="12" r="2.7" stroke="currentColor" stroke-width="1.7"/>
                </svg>
              </button>
            </div>
          </div>

          <ul class="requirements" id="password-requirements" aria-label="Syarat password">
            <li data-rule="length"><span class="requirement-icon">✓</span>Minimal 12 karakter</li>
            <li data-rule="uppercase"><span class="requirement-icon">✓</span>Huruf besar</li>
            <li data-rule="lowercase"><span class="requirement-icon">✓</span>Huruf kecil</li>
            <li data-rule="number"><span class="requirement-icon">✓</span>Angka</li>
            <li data-rule="symbol"><span class="requirement-icon">✓</span>Simbol</li>
          </ul>

          <div class="field">
            <label for="password_confirmation">ULANGI PASSWORD BARU</label>
            <div class="input-wrap">
              <input id="password_confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" placeholder="Masukkan sekali lagi" required>
              <button class="toggle-password" type="button" data-toggle-password="password_confirmation" aria-label="Tampilkan password">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                  <path d="M2.5 12s3.3-6 9.5-6 9.5 6 9.5 6-3.3 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.7"/>
                  <circle cx="12" cy="12" r="2.7" stroke="currentColor" stroke-width="1.7"/>
                </svg>
              </button>
            </div>
          </div>

          <button class="btn-submit" type="submit">
            Simpan password
            <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
              <path d="M4 10h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
          </button>
          <p class="form-note">Simpan password baru dengan aman dan jangan membagikannya kepada orang lain.</p>
        </form>
      </div>
    </section>
  </main>

  <script>
    const passwordInput = document.getElementById('password');
    const requirementRules = {
      length: value => Array.from(value).length >= 12,
      uppercase: value => /\p{Lu}/u.test(value),
      lowercase: value => /\p{Ll}/u.test(value),
      number: value => /\p{Nd}/u.test(value),
      symbol: value => /[\p{P}\p{S}]/u.test(value)
    };

    passwordInput.addEventListener('input', () => {
      Object.entries(requirementRules).forEach(([rule, check]) => {
        const item = document.querySelector(`[data-rule="${rule}"]`);
        item.classList.toggle('is-valid', check(passwordInput.value));
      });
    });

    document.querySelectorAll('[data-toggle-password]').forEach(button => {
      button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.togglePassword);
        const showPassword = input.type === 'password';
        input.type = showPassword ? 'text' : 'password';
        button.setAttribute('aria-label', showPassword ? 'Sembunyikan password' : 'Tampilkan password');
      });
    });
  </script>
</body>
</html>
