<?php $notice = takeFlash(); ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Masuk - KantinKu</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        #password::-ms-reveal,
        #password::-ms-clear {
            display: none;
        }
    </style>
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
                <span style="position: relative; display: block;">
                    <input id="password" type="password" name="password" required autocomplete="new-password" style="padding-right: 3rem;">
                    <button type="button" id="togglePassword" aria-label="Tampilkan password" hidden style="position: absolute; right: .75rem; top: 50%; transform: translateY(-50%); border: 0; background: transparent; color: #65738a; padding: .25rem; cursor: pointer; line-height: 1;">
                        <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <g id="eyeOpen">
                                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z" />
                                <circle cx="12" cy="12" r="3" />
                            </g>
                            <g id="eyeClosed" style="display: none;">
                                <path d="m3 3 18 18" />
                                <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8" />
                                <path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a14.8 14.8 0 0 1-3.1 3.9" />
                                <path d="M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10.8 10.8 0 0 0 4.1-.8" />
                            </g>
                        </svg>
                    </button>
                </span>
            </label>
            <script>
                const passwordInput = document.getElementById('password');
                const togglePassword = document.getElementById('togglePassword');

                passwordInput.addEventListener('input', function () {
                    togglePassword.hidden = this.value.length === 0;
                });

                togglePassword.addEventListener('click', function () {
                    const tampil = passwordInput.type === 'password';
                    passwordInput.type = tampil ? 'text' : 'password';
                    document.getElementById('eyeOpen').style.display = tampil ? 'none' : 'inline';
                    document.getElementById('eyeClosed').style.display = tampil ? 'inline' : 'none';
                    this.setAttribute('aria-label', tampil ? 'Sembunyikan password' : 'Tampilkan password');
                });
            </script>
            <button class="btn primary full">Masuk</button>
        </form>

        <p class="hint">Silakan masuk menggunakan akun yang terdaftar.</p>
    </main>
</body>
</html>
