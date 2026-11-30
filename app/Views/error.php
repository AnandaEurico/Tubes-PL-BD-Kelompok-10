<?php $notice = takeFlash(); ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Terjadi Kesalahan - KantinKu</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <main class="error-wrap">
        <h1>Terjadi kesalahan</h1>
        <p><?= e($errorMessage ?? 'Kesalahan tidak diketahui.') ?></p>
        <a class="btn primary" href="?page=dashboard">Kembali ke dashboard</a>
        <p class="muted">Periksa koneksi database dan konfigurasi pada config/config.php.</p>
    </main>
</body>
</html>
