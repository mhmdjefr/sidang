<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Ganti Password - SIDANG</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <main class="container min-vh-100 d-flex align-items-center justify-content-center py-4">
    <section class="card shadow-sm border-0" style="max-width: 440px; width: 100%;">
      <div class="card-body p-4 p-md-5">
        <h1 class="h4 mb-2">Ganti Password</h1>
        <p class="text-secondary mb-4">Untuk keamanan akun, silakan buat password baru sebelum melanjutkan.</p>
        <?php if (!empty($error_message)): ?>
          <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <form action="<?= BASE_URL ?>/auth/change-password" method="POST">
          <div class="mb-3">
            <label for="password" class="form-label">Password baru</label>
            <input id="password" name="password" type="password" class="form-control" minlength="8" autocomplete="new-password" required>
            <div class="form-text">Minimal 8 karakter.</div>
          </div>
          <div class="mb-4">
            <label for="password_confirmation" class="form-label">Konfirmasi password baru</label>
            <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" minlength="8" autocomplete="new-password" required>
          </div>
          <button type="submit" class="btn btn-primary w-100">Simpan password</button>
        </form>
        <form action="<?= BASE_URL ?>/auth/logout" method="POST" class="mt-3 text-center">
          <button type="submit" class="btn btn-link text-secondary text-decoration-none">Keluar</button>
        </form>
      </div>
    </section>
  </main>
</body>
</html>
