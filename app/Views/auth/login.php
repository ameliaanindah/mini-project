<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk | Mini ERP</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="<?= base_url('css/app.css') ?>" rel="stylesheet">
</head>
<body>
<div class="container-fluid">
  <div class="row login-wrap">

    <div class="col-lg-6 d-none d-lg-flex login-side flex-column justify-content-between p-5">
      <div class="d-flex align-items-center gap-3">
        <div class="brand-mark">N</div>
        <div>
          <div class="fw-semibold fs-5">PT Nusantara Distribusi</div>
          <small class="opacity-75">Mini ERP</small>
        </div>
      </div>

      <div style="position:relative; z-index:2; max-width:420px">
        <h1 class="fw-bold display-6 mb-3">Kelola stok, pembelian, dan penjualan skincare dalam satu tempat.</h1>
        <p class="opacity-75 mb-0">Masuk untuk mengelola data master, transaksi, dan laporan.</p>
      </div>

      <small class="opacity-50">&copy; <?= date('Y') ?> Mini ERP</small>
    </div>

    <div class="col-lg-6 d-flex align-items-center justify-content-center bg-white p-4">
      <div class="login-card">

        <div class="d-lg-none d-flex align-items-center gap-2 mb-4">
          <div class="brand-mark" style="width:40px;height:40px;font-size:1rem">N</div>
          <span class="fw-semibold text-erp-brown">Mini ERP</span>
        </div>

        <h2 class="mb-1">Selamat datang</h2>
        <p class="text-secondary mb-4">Silakan masuk dengan akun kamu.</p>

        <?php if (session()->getFlashdata('error')): ?>
          <div class="alert alert-danger py-2 d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-exclamation-circle"></i>
            <div><?= esc(session()->getFlashdata('error')) ?></div>
          </div>
        <?php endif ?>

        <form method="post" action="<?= site_url('login') ?>" autocomplete="off">
          <?= csrf_field() ?>

          <div class="mb-3">
            <label for="username" class="form-label fw-medium">Username</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-person"></i></span>
              <input type="text" id="username" name="username" class="form-control"
                     placeholder="Masukkan username" value="<?= esc(old('username')) ?>" required autofocus>
            </div>
          </div>

          <div class="mb-4">
            <label for="password" class="form-label fw-medium">Password</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-lock"></i></span>
              <input type="password" id="password" name="password" class="form-control"
                     placeholder="Masukkan password" required>
              <button class="btn btn-outline-secondary" type="button" id="togglePw" aria-label="Tampilkan password">
                <i class="bi bi-eye"></i>
              </button>
            </div>
          </div>

          <button type="submit" class="btn btn-primary w-100 py-2">Masuk</button>
        </form>

      </div>
    </div>

  </div>
</div>

<script>
  const pw = document.getElementById('password');
  const btn = document.getElementById('togglePw');
  btn.addEventListener('click', () => {
    const show = pw.type === 'password';
    pw.type = show ? 'text' : 'password';
    btn.innerHTML = show ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
  });
</script>
</body>
</html>