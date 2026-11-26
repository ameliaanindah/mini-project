<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | Mini ERP</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px;
            font-family: 'Poppins', sans-serif; color: #2f2540;
            background: linear-gradient(135deg, #2d1b3d, #8a2b60 55%, #ff7aa8); background-size: 200% 200%;
            animation: latar 12s ease infinite; }
        @keyframes latar { 0%, 100% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } }

        .lg-box { width: 100%; max-width: 900px; display: flex; background: #fff; border-radius: 24px; overflow: hidden;
            box-shadow: 0 25px 60px rgba(25, 5, 35, .35); animation: muncul .6s ease; }
        @keyframes muncul { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: none; } }

        .lg-brand { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center;
            text-align: center; padding: 40px; color: #fff; position: relative; overflow: hidden;
            background: linear-gradient(145deg, #ff7aa8, #b82d68); }
        .lg-brand::before, .lg-brand::after { content: ''; position: absolute; border-radius: 50%; background: rgba(255,255,255,.14); }
        .lg-brand::before { width: 220px; height: 220px; top: -70px; left: -60px; }
        .lg-brand::after { width: 280px; height: 280px; bottom: -110px; right: -80px; }
        .lg-brand > * { position: relative; z-index: 1; }
        .lg-logo { width: 110px; height: 110px; object-fit: contain; background: #fff; border-radius: 28px; padding: 8px;
            margin-bottom: 22px; box-shadow: 0 12px 30px rgba(80, 0, 40, .25); }
        .lg-brand h2 { font-size: 22px; font-weight: 700; margin-bottom: 8px; }
        .lg-brand p { font-size: 13px; opacity: .9; margin: 0; }

        .lg-form { flex: 1; padding: 48px 44px; }
        .lg-form h3 { font-size: 26px; font-weight: 700; margin-bottom: 4px; }
        .lg-sub { font-size: 13px; color: #8d839b; margin-bottom: 28px; }
        .lg-form .form-label { font-size: 13px; font-weight: 500; }
        .lg-form .form-control { height: 50px; font-size: 13px; border-radius: 12px; border: 1px solid #e8e2ef; background: #faf9fc; }
        .lg-form .form-control:focus { background: #fff; border-color: #e0567f; box-shadow: 0 0 0 4px rgba(224, 86, 127, .15); }
        .lg-pass { position: relative; }
        .lg-pass input { padding-right: 90px; }
        .lg-lihat { position: absolute; right: 10px; top: 50%; transform: translateY(-50%); border: 0; background: none;
            color: #c2356a; font: 500 12px 'Poppins', sans-serif; }
        .lg-btn { width: 100%; height: 50px; border: 0; border-radius: 12px; color: #fff; font: 600 14px 'Poppins', sans-serif;
            background: linear-gradient(135deg, #ff6f9c, #b82d68); transition: .25s; }
        .lg-btn:hover { transform: translateY(-2px); box-shadow: 0 12px 24px rgba(200, 50, 110, .35); }
        .lg-note { text-align: center; font-size: 11px; color: #a99fb5; margin-top: 26px; }

        @media (max-width: 768px) {
            .lg-box { flex-direction: column; max-width: 420px; }
            .lg-brand { padding: 28px; }
            .lg-logo { width: 76px; height: 76px; }
            .lg-form { padding: 30px 24px; }
        }
    </style>
</head>
<body>

<div class="lg-box">
    <div class="lg-brand">
        <img src="<?= base_url('assets/img/logo-skincare.png') ?>" alt="Logo" class="lg-logo">
        <h2>PT Nusantara Distribusi</h2>
        <p>Mini ERP System<br>Penjualan, pembelian, dan gudang dalam satu tempat.</p>
    </div>

    <div class="lg-form">
        <h3>Selamat datang!</h3>
        <div class="lg-sub">Silakan masuk ke akun Anda.</div>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger py-2 mb-3" role="alert">
                <?= esc(session()->getFlashdata('error')) ?>
            </div>
        <?php endif ?>

        <form action="<?= site_url('login') ?>" method="post" autocomplete="off">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label for="username" class="form-label">Username</label>
                <input type="text" id="username" name="username" class="form-control"
                       placeholder="Masukkan username" value="<?= esc(old('username')) ?>" required autofocus>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label">Password</label>
                <div class="lg-pass">
                    <input type="password" id="password" name="password" class="form-control"
                           placeholder="Masukkan password" required>
                    <button type="button" class="lg-lihat" id="lihat">Lihat</button>
                </div>
            </div>

            <button type="submit" class="lg-btn">Masuk ke Dashboard →</button>
        </form>

        <div class="lg-note">© <?= date('Y') ?> PT Nusantara Distribusi</div>
    </div>
</div>

<script>
document.getElementById('lihat').addEventListener('click', function () {
    var p = document.getElementById('password');
    var tampil = p.type === 'password';
    p.type = tampil ? 'text' : 'password';
    this.textContent = tampil ? 'Sembunyikan' : 'Lihat';
});
</script>
</body>
</html>