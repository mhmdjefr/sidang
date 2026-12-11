<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login — SIDANG</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="sweetalert2.min.css">
  <style>
    :root {
      --blue: #0756a5;
      --blue-dark: #063d78;
      --cyan: #21c4d5;
      --ink: #20252b;
    }
    * { box-sizing: border-box; }
    body {
      min-height: 100vh; margin: 0; display: grid; place-items: center;
      padding: 18px; background: #f1f3f6; font-family: 'Poppins', Arial, sans-serif;
      color: var(--ink);
    }

    /* ─── Shell ─── */
    .login-shell {
      width: min(1120px, 100%); min-height: 650px; background: #fff;
      display: grid; grid-template-columns: 58% 42%; overflow: hidden;
      box-shadow: 0 18px 55px rgba(15, 40, 75, .13);
      animation: shellAppear .8s cubic-bezier(.16,1,.3,1) both;
    }
    @keyframes shellAppear {
      from { opacity: 0; transform: translateY(30px) scale(.97); }
      to   { opacity: 1; transform: translateY(0) scale(1); }
    }

    /* ─── Visual Panel ─── */
    .visual-panel {
      position: relative; min-height: 650px; overflow: hidden;
      background: linear-gradient(145deg, #1769b1 0%, #0752a7 52%, #063d7d 100%);
    }
    .visual-panel svg { width: 100%; height: 100%; position: absolute; inset: 0; }

    /* ─── Turbine blade rotation ─── */
    @keyframes spin {
      from { transform: rotate(0deg); }
      to   { transform: rotate(360deg); }
    }
    .blades-left   { animation: spin 8s linear infinite; transform-origin: 0 0; }
    .blades-center { animation: spin 6s linear infinite; transform-origin: 0 0; }
    .blades-right  { animation: spin 10s linear infinite; transform-origin: 0 0; }

    /* ─── Cloud float ─── */
    @keyframes cloudDrift1 {
      0%, 100% { transform: translateX(0); }
      50%      { transform: translateX(25px); }
    }
    @keyframes cloudDrift2 {
      0%, 100% { transform: translateX(0); }
      50%      { transform: translateX(-20px); }
    }
    .cloud-1 { animation: cloudDrift1 12s ease-in-out infinite; }
    .cloud-2 { animation: cloudDrift2 15s ease-in-out infinite; }

    /* ─── Wind lines ─── */
    @keyframes windFlow {
      from { stroke-dashoffset: 0; }
      to   { stroke-dashoffset: -56; }
    }
    .wind-lines path {
      animation: windFlow 3s linear infinite;
    }

    /* ─── Floating particles ─── */
    @keyframes float1 {
      0%, 100% { transform: translateY(0) scale(1); opacity: .35; }
      50%      { transform: translateY(-15px) scale(1.3); opacity: .6; }
    }
    @keyframes float2 {
      0%, 100% { transform: translateY(0) scale(1); opacity: .25; }
      50%      { transform: translateY(-20px) scale(1.5); opacity: .55; }
    }
    @keyframes float3 {
      0%, 100% { transform: translateY(0) scale(1); opacity: .3; }
      50%      { transform: translateY(-12px) scale(1.2); opacity: .5; }
    }
    .particle-1 { animation: float1 4s ease-in-out infinite; }
    .particle-2 { animation: float2 5s ease-in-out 1s infinite; }
    .particle-3 { animation: float3 6s ease-in-out 2s infinite; }
    .particle-4 { animation: float1 7s ease-in-out .5s infinite; }
    .particle-5 { animation: float2 4.5s ease-in-out 1.5s infinite; }

    /* ─── Form Panel ─── */
    .form-panel {
      position: relative; display: flex; flex-direction: column;
      justify-content: center; padding: 70px clamp(32px, 6vw, 86px);
      background: #fff;
    }

    /* ─── Brand ─── */
    .brand {
      position: absolute; top: 42px; left: 38px; display: flex;
      align-items: center; gap: 12px;
      animation: fadeSlideDown .6s .3s cubic-bezier(.16,1,.3,1) both;
    }
    @keyframes fadeSlideDown {
      from { opacity: 0; transform: translateY(-12px); }
      to   { opacity: 1; transform: translateY(0); }
    }
    .brand-mark { width: 44px; height: 44px; flex: 0 0 auto; object-fit: contain; }
    .brand-name { color: #07579c; font-size: 19px; line-height: 1.1; font-weight: 800; letter-spacing: -.5px; }
    .brand-sub { color: #20b8c8; font-size: 8px; font-weight: 700; letter-spacing: .45px; margin-top: 3px; }

    /* ─── Form content with stagger animation ─── */
    .form-content { width: 100%; max-width: 390px; margin: 24px auto 0; }
    .form-content h1 {
      color: var(--ink); font-size: 29px; font-weight: 700; letter-spacing: -.6px; margin-bottom: 8px;
      animation: fadeSlideUp .6s .4s cubic-bezier(.16,1,.3,1) both;
    }
    .form-intro {
      color: #727b87; font-size: 13px; line-height: 1.55; margin: 0 0 26px;
    }
    @keyframes fadeSlideUp {
      from { opacity: 0; transform: translateY(20px); }
      to   { opacity: 1; transform: translateY(0); }
    }

    .field-group {
      margin-bottom: 26px;
      animation: fadeSlideUp .6s cubic-bezier(.16,1,.3,1) both;
    }
    .field-group:nth-child(1) { animation-delay: .5s; }
    .field-group:nth-child(2) { animation-delay: .6s; }

    .form-options {
      display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: -10px;
      animation: fadeSlideUp .6s .7s cubic-bezier(.16,1,.3,1) both;
    }

    /* ─── Form Controls ─── */
    .form-label {
      font-size: 10px; color: #858d98; font-weight: 600; letter-spacing: .2px;
      margin-bottom: 8px;
    }
    .form-control {
      border: 0; border-bottom: 2px solid #d9dee5; border-radius: 0;
      padding: 7px 0 10px; font-size: 13px; color: #303944;
      box-shadow: none !important; background: transparent;
      transition: border-color .3s, box-shadow .3s;
    }
    .form-control:focus {
      border-color: var(--blue);
      box-shadow: 0 2px 0 0 var(--blue) !important;
    }

    .form-check { min-height: auto; }
    .form-check-input {
      width: 14px; height: 14px; margin-top: 1px; border-color: #b8c0ca;
      transition: background-color .2s, border-color .2s;
    }
    .form-check-input:checked {
      background-color: var(--blue); border-color: var(--blue);
    }
    .form-check-label, .forgot-link { color: #727b87; font-size: 10px; }
    .form-check-label { white-space: nowrap; }
    .forgot-link { color: #39485d; font-weight: 600; text-decoration: none; white-space: nowrap; transition: color .2s; }
    .forgot-link:hover { color: var(--blue); text-decoration: underline; }

    /* ─── Login Button ─── */
    .btn-login {
      width: 100%; border: 0; border-radius: 30px; margin-top: 44px;
      padding: 13px 20px; background: linear-gradient(135deg, #0a6dcc 0%, #0759a7 50%, #064985 100%);
      color: #fff; font-size: 13px; font-weight: 700; letter-spacing: .1px;
      box-shadow: 0 6px 20px rgba(0, 77, 157, .3);
      transition: transform .25s cubic-bezier(.16,1,.3,1), box-shadow .25s, background .3s;
      animation: fadeSlideUp .6s .85s cubic-bezier(.16,1,.3,1) both;
      position: relative; overflow: hidden;
    }
    .btn-login::after {
      content: ''; position: absolute; inset: 0;
      background: linear-gradient(135deg, rgba(255,255,255,.15) 0%, transparent 60%);
      opacity: 0; transition: opacity .3s;
    }
    .btn-login:hover {
      transform: translateY(-2px);
      box-shadow: 0 10px 25px rgba(0, 77, 157, .35);
      color: #fff;
    }
    .btn-login:hover::after { opacity: 1; }
    .btn-login:active { transform: translateY(0) scale(.98); }
    .btn-login span { margin-left: 7px; font-size: 15px; vertical-align: -1px; transition: transform .3s; display: inline-block; }
    .btn-login:hover span { transform: translateX(4px); }

    /* ─── Error alert ─── */
    .alert-danger {
      animation: shake .5s cubic-bezier(.36,.07,.19,.97) both;
    }
    @keyframes shake {
      10%, 90% { transform: translateX(-1px); }
      20%, 80% { transform: translateX(2px); }
      30%, 50%, 70% { transform: translateX(-3px); }
      40%, 60% { transform: translateX(3px); }
    }

    /* ─── Responsive ─── */
    @media (max-width: 768px) {
      body { padding: 0; background: #fff; }
      .login-shell { min-height: 100vh; display: block; box-shadow: none; }
      .visual-panel { min-height: 230px; height: 30vh; max-height: 300px; }
      .form-panel { min-height: 70vh; padding: 100px 28px 50px; }
      .brand { top: 28px; left: 28px; }
      .form-content { margin: 12px auto 0; }
      .form-content h1 { font-size: 26px; }
      .form-intro { margin-bottom: 22px; }
      .btn-login { margin-top: 34px; }
    }
    @media (max-width: 380px) {
      .form-options { align-items: flex-start; flex-direction: column; }
    }
  </style>
</head>
<body>
  <main class="login-shell rounded-3">
    <section class="visual-panel" aria-label="Ilustrasi energi angin">
      <svg viewBox="0 0 700 900" preserveAspectRatio="xMidYMid slice" role="img" aria-hidden="true">
        <defs>
          <linearGradient id="sky" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="#2879bd"/><stop offset=".52" stop-color="#0752b5"/><stop offset="1" stop-color="#073d83"/>
          </linearGradient>
          <linearGradient id="hill" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#327ed5"/><stop offset="1" stop-color="#0752a8"/>
          </linearGradient>
          <linearGradient id="blade" x1="0" y1="0" x2="1" y2="0">
            <stop offset="0" stop-color="#d9e8ff"/><stop offset="1" stop-color="#fff"/>
          </linearGradient>
          <filter id="soft"><feGaussianBlur stdDeviation="1.5"/></filter>
          <filter id="glow">
            <feGaussianBlur stdDeviation="3" result="blur"/>
            <feMerge><feMergeNode in="blur"/><feMergeNode in="SourceGraphic"/></feMerge>
          </filter>
        </defs>
        <rect width="700" height="900" fill="url(#sky)"/>

        <!-- animated clouds -->
        <g fill="#a8c9ee" opacity=".23">
          <path class="cloud-1" d="M15 175c12-30 49-44 78-27 15-31 61-38 89-13 31-24 80-13 95 21 35-3 60 24 55 53H20c-18-8-17-24-5-34z"/>
          <path class="cloud-2" d="M275 196c18-31 62-39 89-15 22-29 69-28 88 4 35-4 58 20 56 47H267c-13-10-9-26 8-36z"/>
        </g>

        <!-- animated wind lines -->
        <g class="wind-lines" stroke="#d8e8ff" stroke-width="2" opacity=".35" fill="none" stroke-dasharray="12 16">
          <path d="M20 215c130 25 250 28 390-1"/>
          <path d="M12 390c115 28 255 16 390-5"/>
          <path d="M70 500c110 16 240 5 350-12"/>
        </g>

        <!-- distant hills -->
        <path d="M0 720Q170 690 310 650T700 640V900H0Z" fill="#2d79d0"/>
        <path d="M0 775Q180 740 330 715T700 700V900H0Z" fill="url(#hill)"/>
        <path d="M0 825Q170 765 350 790T700 850V900H0Z" fill="#073d75"/>

        <!-- turbine at left (spinning blades) -->
        <g transform="translate(88 480)">
          <path d="M0 0L-2 320" stroke="#eaf2ff" stroke-width="5"/>
          <g class="blades-left">
            <path d="M0 0L-3 -95Q-1 -105 2 -95L4 -2Z" fill="url(#blade)"/>
            <path d="M0 0L-74 43Q-85 47 -77 39L-5 -4Z" fill="url(#blade)"/>
            <path d="M0 0L69 40Q78 46 66 43L-4 5Z" fill="url(#blade)"/>
          </g>
          <circle r="5" fill="#eaf2ff"/>
        </g>

        <!-- central turbine (spinning blades) -->
        <g transform="translate(270 340)">
          <path d="M0 0L-2 490" stroke="#eaf2ff" stroke-width="10"/>
          <path d="M-5 488h12" stroke="#b9d4fa" stroke-width="4"/>
          <g class="blades-center">
            <path d="M0 0L-4 -180Q-1 -196 3 -180L5 -3Z" fill="url(#blade)"/>
            <path d="M0 0L-145 83Q-165 91 -150 78L-7 -7Z" fill="url(#blade)"/>
            <path d="M0 0L139 80Q158 91 139 84L-5 7Z" fill="url(#blade)"/>
          </g>
          <circle r="8" fill="#eaf2ff"/><circle r="3" fill="#3975d0"/>
        </g>

        <!-- smaller turbine right (spinning blades) -->
        <g transform="translate(470 425)">
          <path d="M0 0L-1 185" stroke="#eaf2ff" stroke-width="4"/>
          <g class="blades-right">
            <path d="M0 0L-2 -82Q0 -92 2 -82L3 -2Z" fill="url(#blade)"/>
            <path d="M0 0L-70 40Q-80 44 -70 34L-4 -5Z" fill="url(#blade)"/>
            <path d="M0 0L65 38Q75 43 65 39L-4 5Z" fill="url(#blade)"/>
          </g>
          <circle r="4" fill="#fff"/>
        </g>

        <!-- floating particles / sparkles -->
        <g filter="url(#glow)">
          <circle class="particle-1" cx="65" cy="180" r="3" fill="#d5e8ff" opacity=".35"/>
          <circle class="particle-2" cx="200" cy="285" r="2.5" fill="#d5e8ff" opacity=".25"/>
          <circle class="particle-3" cx="350" cy="160" r="2" fill="#d5e8ff" opacity=".3"/>
          <circle class="particle-4" cx="500" cy="250" r="2" fill="#d5e8ff" opacity=".2"/>
          <circle class="particle-5" cx="150" cy="420" r="2.5" fill="#d5e8ff" opacity=".25"/>
          <circle class="particle-1" cx="580" cy="350" r="1.5" fill="#d5e8ff" opacity=".3"/>
          <circle class="particle-3" cx="420" cy="550" r="2" fill="#d5e8ff" opacity=".2"/>
        </g>
      </svg>
    </section>

    <section class="form-panel">
      <a class="brand text-decoration-none" href="#" aria-label="SIDANG">
        <img class="brand-mark" src="<?= BASE_URL ?>/assets/img/logoTIK.png" alt="Logo Teknik Informatika dan Komputer">
        <span><span class="brand-name d-block">SIDANG</span><span class="brand-sub d-block">SISTEM PENILAIAN SEMPRO DAN SKRIPSI</span></span>
      </a>

      <div class="form-content">
        <h1>Masuk ke SIDANG</h1>
        <p class="form-intro">Gunakan email, NIM, atau NIP akun Anda.</p>
        <?php if (!empty($error_message)): ?>
          <div class="alert alert-danger py-2 px-3" style="font-size:12px; border-radius:8px;" role="alert">
            <?= htmlspecialchars($error_message) ?>
          </div>
        <?php endif; ?>
        <form action="<?= BASE_URL ?>/auth/login" method="POST" class="login-form">
          <div class="field-group">
            <label for="identifier" class="form-label">Email / NIM / NIP</label>
            <input type="text" class="form-control px-3 rounded-2" id="identifier" name="identifier" placeholder="Masukkan email, NIM, atau NIP" autocomplete="username" required>
          </div>
          <div class="field-group">
            <label for="password" class="form-label">Kata sandi</label>
            <input type="password" class="form-control px-3 rounded-2" id="password" name="password" placeholder="••••••••" required>
          </div>
          <div class="form-options">
            <div class="form-check d-flex align-items-center gap-2">
              <input class="form-check-input mt-0" type="checkbox" value="1" id="showPassword">
              <label class="form-check-label" for="showPassword">Tampilkan kata sandi</label>
            </div>
            <a class="forgot-link" href="#">Lupa kata sandi?</a>
          </div>
          <button class="btn btn-login" type="submit">Masuk <span>→</span></button>
        </form>
      </div>
    </section>
  </main>
  <script>
    const passwordInput = document.getElementById('password');
    document.getElementById('showPassword').addEventListener('change', function () {
      passwordInput.type = this.checked ? 'text' : 'password';
    });

    // Focus animation — underline glow
    document.querySelectorAll('.form-control').forEach(input => {
      input.addEventListener('focus', function() {
        this.parentElement.classList.add('focused');
      });
      input.addEventListener('blur', function() {
        this.parentElement.classList.remove('focused');
      });
    });
  </script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</body>
</html>
