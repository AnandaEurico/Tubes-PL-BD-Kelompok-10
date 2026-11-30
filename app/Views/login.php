<?php $notice = takeFlash(); ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Masuk - KantinKu</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="login-body">
    <main class="login-card">
        <div class="brand-logo">
            <img src="assets/logo.png" alt="Logo" style="width: 64px; height: 64px; object-fit: contain; margin: 0 auto 1rem; display: block; border-radius: 12px;">
            <h1>KantinKu</h1>
            <p class="muted">Sistem Penitipan dan Penjualan Kantin</p>
        </div>

        <?php if ($notice): ?>
            <div class="alert <?= e($notice['type']) ?>"><?= e($notice['message']) ?></div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
            <label>
                Username
                <input name="username" required autofocus autocomplete="username">
            </label>
            <label>
                Password
                <input type="password" name="password" required autocomplete="current-password">
            </label>
            <button class="btn primary full">Masuk</button>
        </form>

        <p class="hint">Silakan masuk menggunakan akun yang terdaftar.</p>
    </main>
</body>
</html>
