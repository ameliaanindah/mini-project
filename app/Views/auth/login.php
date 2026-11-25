
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | Mini ERP</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= base_url('css/app.css') ?>" rel="stylesheet">
</head>
<body>

<div class="login-page">

    <div class="login-card">

        <!-- Logo dan Brand -->
        <div class="login-brand">
            <img src="<?= base_url('assets/img/logo-skincare.png') ?>"
                 alt="Logo"
                 class="login-logo">

            <h2>PT Nusantara Distribusi</h2>
            <p>Mini ERP System</p>
        </div>

        <div class="login-heading">
            <h3>Selamat datang!</h3>
            <p>Silakan masuk ke akun Anda.</p>
        </div>

        <!-- Alert Error -->
        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger py-2 mb-3" role="alert">
                <?= esc(session()->getFlashdata('error')) ?>
            </div>
        <?php endif ?>

        <!-- Form Login -->
        <form action="<?= site_url('login') ?>" method="post" autocomplete="off">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label for="username" class="form-label">Username</label>
                <input type="text"
                       id="username"
                       name="username"
                       class="form-control"
                       placeholder="Masukkan username"
                       value="<?= esc(old('username')) ?>"
                       required autofocus>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label">Password</label>
                <input type="password"
                       id="password"
                       name="password"
                       class="form-control"
                       placeholder="Masukkan password"
                       required>
            </div>

            <button type="submit" class="btn-login">
                Masuk ke Dashboard
                <span>→</span>
            </button>
        </form>

        <div class="login-note">
            © <?= date('Y') ?> PT Nusantara Distribusi
        </div>

    </div>

</div>

</body>
</html>
