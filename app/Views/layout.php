<?php
$user = Auth::user();
$notice = takeFlash();
$menus = [
    'dashboard' => ['Dashboard', 'dashboard'],
    'gedung'    => ['Gedung', 'gedung'],
    'penitip'   => ['Penitip', 'penitip'],
    'pengguna'  => ['Pengguna', 'pengguna'],
    'produk'    => ['Produk', 'produk'],
    'stok'      => ['Stok Harian', 'stok'],
    'penjualan' => ['Penjualan', 'penjualan'],
    'pencairan' => ['Pencairan', 'pencairan'],
    'laporan'   => ['Laporan', 'laporan']
];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= e($viewTitle ?? 'KantinKu') ?> - KantinKu</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="app-shell">
        <aside class="sidebar">
            <a class="logo" href="?page=dashboard">
                <img src="assets/logo.png" alt="Logo" class="brand-img" style="width: 36px; height: 36px; object-fit: contain; border-radius: 8px;">
                <span>KantinKu<small>Consignment System</small></span>
            </a>
            
            <div class="side-label">MENU UTAMA</div>
            <nav>
                <?php foreach ($menus as $key => $menu): 
                    if (!Auth::can($key) && 
                        !($key === 'produk' && Auth::can('produk_milik')) && 
                        !($key === 'pencairan' && Auth::can('pencairan_milik')) && 
                        !($key === 'laporan' && Auth::can('laporan_milik'))
                    ) continue; 
                ?>
                    <a class="<?= $page === $key ? 'active' : '' ?>" href="?page=<?= $key ?>">
                        <span class="nav-dot"></span><?= e($menu[0]) ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="sidebar-bottom">
                <div class="avatar"><?= e(strtoupper(substr($user['nama_pengguna'], 0, 1))) ?></div>
                <div>
                    <b><?= e($user['nama_pengguna']) ?></b>
                    <small><?= e($user['peran']) ?></small>
                </div>
                <a class="logout" href="?page=logout">Keluar</a>
            </div>
        </aside>

        <main class="main">
            <header class="topbar">
                <div>
                    <span class="eyebrow">SISTEM MANAJEMEN KANTIN</span>
                    <h1><?= e($viewTitle ?? 'Dashboard') ?></h1>
                </div>
                <div class="date-pill"><?= date('d M Y') ?></div>
            </header>

            <?php if ($notice): ?>
                <div class="alert <?= e($notice['type']) ?>"><?= e($notice['message']) ?></div>
            <?php endif; ?>

            <?php if ($page === 'dashboard'): ?>
                <section class="welcome">
                    <div>
                        <span class="eyebrow light">RINGKASAN HARI INI</span>
                        <h2>Selamat datang, <?= e($user['nama_pengguna']) ?> 👋</h2>
                        <p>Pantau aktivitas penitipan dan penjualan kantin dalam satu tempat.</p>
                    </div>
                    <div class="welcome-icon">▦</div>
                </section>

                <?php $isSupplierDash = ($user['peran'] === 'Penitip/Supplier'); ?>
                <div class="stats-grid">
                    <article class="stat">
                        <span><?= $isSupplierDash ? 'Produk Saya' : 'Total Produk' ?></span>
                        <strong><?= number_format($stats['produk']) ?></strong>
                        <small>Produk terdaftar</small>
                    </article>
                    <article class="stat">
                        <span><?= $isSupplierDash ? 'Total Terjual' : 'Penitip Aktif' ?></span>
                        <strong><?= number_format($stats['penitip']) ?></strong>
                        <small><?= $isSupplierDash ? 'Pcs terjual keseluruhan' : 'Mitra penitipan' ?></small>
                    </article>
                    <article class="stat">
                        <span>Transaksi Hari Ini</span>
                        <strong><?= number_format($stats['nota']) ?></strong>
                        <small>Nota penjualan</small>
                    </article>
                    <article class="stat">
                        <span>Omzet Hari Ini</span>
                        <strong><?= rupiah($stats['omzet']) ?></strong>
                        <small><?= $isSupplierDash ? 'Penjualan produk saya' : 'Total penjualan' ?></small>
                    </article>
                </div>

                <section class="panel">
                    <div class="panel-head">
                        <div>
                            <h3>Transaksi Terbaru</h3>
                            <p>Aktivitas penjualan terakhir</p>
                        </div>
                        <?php if (Auth::can('penjualan')): ?>
                            <a href="?page=penjualan" class="btn primary">+ Transaksi Baru</a>
                        <?php endif; ?>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>No. Nota</th>
                                    <th>Tanggal</th>
                                    <th>Gedung</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent as $r): ?>
                                    <tr>
                                        <td><b><?= e($r['no_nota']) ?></b></td>
                                        <td><?= e($r['tanggal']) ?></td>
                                        <td><?= e($r['nama_gedung']) ?></td>
                                        <td><?= rupiah($r['total']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (!$recent): ?>
                                    <tr><td colspan="4" class="empty">Belum ada transaksi.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

            <?php elseif ($page === 'penjualan'): ?>
                <div class="two-col">
                    <section class="panel">
                        <div class="panel-head">
                            <div>
                                <h3>Buat Transaksi</h3>
                                <p>Pilih gedung, produk, dan jumlah.</p>
                            </div>
                        </div>
                        <form method="post" id="saleForm">
                            <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
                            <label>
                                Gedung
                                <select name="id_gedung" id="building" required>
                                    <option value="">Pilih gedung</option>
                                    <?php foreach ($gedungs as $g): ?>
                                        <option value="<?= $g['id_gedung'] ?>"><?= e($g['nama_gedung']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <div class="sale-items" id="saleItems">
                                <div class="sale-line">
                                    <select name="items[0][id_produk]" class="product-select" required>
                                        <option value="">Pilih produk</option>
                                        <?php foreach ($products as $p): ?>
                                            <option value="<?= $p['id_produk'] ?>" 
                                                    data-building="<?= $p['id_gedung'] ?>" 
                                                    data-price="<?= $p['harga_jual'] ?>" 
                                                    data-stock="<?= $p['stok_akhir'] ?>">
                                                <?= e($p['nama_produk']) ?> — <?= rupiah($p['harga_jual']) ?> (stok <?= $p['stok_akhir'] ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="number" name="items[0][jumlah]" min="1" value="1" required>
                                </div>
                            </div>
                            <button type="button" class="btn secondary" id="addLine">+ Tambah Produk</button>
                            <p id="saleTotal" style="margin:12px 0 8px;font-weight:700;color:#17233d;">Estimasi Total: Rp 0</p>
                            <div class="form-actions">
                                <button class="btn primary">Simpan Penjualan</button>
                            </div>
                        </form>
                    </section>

                    <section class="panel">
                        <div class="panel-head">
                            <div>
                                <h3>Nota Terakhir</h3>
                                <p>10 transaksi terbaru</p>
                            </div>
                        </div>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Nota</th>
                                        <th>Gedung</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent as $r): ?>
                                        <tr>
                                            <td>
                                                <?= e($r['no_nota']) ?>
                                                <small class="subline"><?= e($r['tanggal']) ?></small>
                                            </td>
                                            <td><?= e($r['nama_gedung']) ?></td>
                                            <td><?= rupiah($r['total']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (!$recent): ?>
                                        <tr><td colspan="3" class="empty">Belum ada transaksi.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>

            <?php elseif ($page === 'pencairan'): ?>
                <?php if (!$isSupplier): ?>
                    <section class="panel">
                        <div class="panel-head">
                            <div>
                                <h3>Hitung Pencairan</h3>
                                <p>Jumlah dihitung dari detail penjualan yang belum masuk pencairan.</p>
                            </div>
                        </div>
                        <form method="post" class="form-grid">
                            <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="action" value="create">
                            <label>
                                Penitip
                                <select name="id_penitip" required>
                                    <option value="">Pilih penitip</option>
                                    <?php foreach ($suppliers as $s): ?>
                                        <option value="<?= $s['id_penitip'] ?>"><?= e($s['nama_penitip']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label>Periode Awal<input type="date" name="periode_awal" required></label>
                            <label>Periode Akhir<input type="date" name="periode_akhir" required></label>
                            <div class="form-actions">
                                <button class="btn primary">Hitung & Buat Pencairan</button>
                            </div>
                        </form>
                    </section>
                <?php endif; ?>

                <section class="panel">
                    <div class="panel-head">
                        <div>
                            <h3>Riwayat Pencairan</h3>
                            <p>Rincian hak penitip setelah dikurangi komisi.</p>
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Penitip</th>
                                    <th>Periode</th>
                                    <th>Penjualan</th>
                                    <th>Komisi</th>
                                    <th>Diterima</th>
                                    <th>Status</th>
                                    <?php if (!$isSupplier): ?><th>Aksi</th><?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payouts as $r): ?>
                                    <tr>
                                        <td><?= e($r['nama_penitip']) ?></td>
                                        <td><?= e($r['periode_awal']) ?> – <?= e($r['periode_akhir']) ?></td>
                                        <td><?= rupiah($r['total_penjualan']) ?></td>
                                        <td><?= rupiah($r['total_komisi']) ?></td>
                                        <td><b><?= rupiah($r['total_dicairkan']) ?></b></td>
                                        <td>
                                            <span class="status <?= $r['status_pencairan'] === 'Sudah Dicairkan' ? 'done' : 'pending' ?>">
                                                <?= e($r['status_pencairan']) ?>
                                            </span>
                                        </td>
                                        <?php if (!$isSupplier): ?>
                                            <td>
                                                <?php if ($r['status_pencairan'] === 'Belum Dicairkan'): ?>
                                                    <form method="post" onsubmit="return confirm('Tandai pencairan ini sudah dibayar?')">
                                                        <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
                                                        <input type="hidden" name="action" value="paid">
                                                        <input type="hidden" name="id" value="<?= $r['id_pencairan'] ?>">
                                                        <button class="btn tiny secondary">Tandai Dibayar</button>
                                                    </form>
                                                <?php endif; ?>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (!$payouts): ?>
                                    <tr><td colspan="7" class="empty">Belum ada data pencairan.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

            <?php elseif ($page === 'laporan'): ?>
                <section class="panel">
                    <form method="get" class="filter-row">
                        <input type="hidden" name="page" value="laporan">
                        <label>Dari<input type="date" name="awal" value="<?= e($awal) ?>"></label>
                        <label>Sampai<input type="date" name="akhir" value="<?= e($akhir) ?>"></label>
                        <?php if ($user['peran'] !== 'Penitip/Supplier'): ?>
                            <label>
                                Gedung
                                <select name="gedung">
                                    <option value="0">Semua Gedung</option>
                                    <?php foreach ($gedungs as $g): ?>
                                        <option value="<?= $g['id_gedung'] ?>" <?= $filterGedung === (int)$g['id_gedung'] ? 'selected' : '' ?>>
                                            <?= e($g['nama_gedung']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label>
                                Penitip
                                <select name="penitip">
                                    <option value="0">Semua Penitip</option>
                                    <?php foreach ($penitips as $pt): ?>
                                        <option value="<?= $pt['id_penitip'] ?>" <?= $filterPenitip === (int)$pt['id_penitip'] ? 'selected' : '' ?>>
                                            <?= e($pt['nama_penitip']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                        <?php endif; ?>
                        <button class="btn primary">Tampilkan</button>
                    </form>
                    <div class="table-wrap">
                        <?php
                            $totalJumlah = 0;
                            $totalPenjualan = 0.0;
                            $totalKomisi = 0.0;
                            foreach ($rows as $r) {
                                $totalJumlah += (int)$r['jumlah'];
                                $totalPenjualan += (float)$r['subtotal'];
                                if ($user['peran'] === 'Penitip/Supplier') {
                                    $totalKomisi += (int)$r['jumlah'] * (float)$r['komisi_satuan'];
                                }
                            }
                        ?>
                        <table>
                            <thead>
                                <tr>
                                    <?php if ($user['peran'] === 'Penitip/Supplier'): ?>
                                        <th>Nota</th><th>Tanggal</th><th>Produk</th><th>Jumlah</th><th>Subtotal</th><th>Komisi/Pcs</th>
                                    <?php else: ?>
                                        <th>Nota</th><th>Tanggal</th><th>Gedung</th><th>Petugas</th><th>Produk</th><th>Penitip</th><th>Jumlah</th><th>Subtotal</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rows as $r): ?>
                                    <tr>
                                        <?php if ($user['peran'] === 'Penitip/Supplier'): ?>
                                            <td><?= e($r['no_nota']) ?></td>
                                            <td><?= e($r['tanggal']) ?></td>
                                            <td><?= e($r['nama_produk']) ?></td>
                                            <td><?= e($r['jumlah']) ?></td>
                                            <td><?= rupiah($r['subtotal']) ?></td>
                                            <td><?= rupiah($r['komisi_satuan']) ?></td>
                                        <?php else: ?>
                                            <td><?= e($r['no_nota']) ?></td>
                                            <td><?= e($r['tanggal']) ?></td>
                                            <td><?= e($r['nama_gedung']) ?></td>
                                            <td><?= e($r['nama_pengguna']) ?></td>
                                            <td><?= e($r['nama_produk']) ?></td>
                                            <td><?= e($r['nama_penitip']) ?></td>
                                            <td><?= e($r['jumlah']) ?></td>
                                            <td><?= rupiah($r['subtotal']) ?></td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (!$rows): ?>
                                    <tr><td colspan="<?= $user['peran'] === 'Penitip/Supplier' ? 6 : 8 ?>" class="empty">Tidak ada data pada rentang tanggal tersebut.</td></tr>
                                <?php endif; ?>
                            </tbody>
                            <?php if ($rows): ?>
                                <tfoot>
                                    <tr>
                                        <?php if ($user['peran'] === 'Penitip/Supplier'): ?>
                                            <th colspan="3">Grand Total</th>
                                            <th><?= $totalJumlah ?></th>
                                            <th><?= rupiah($totalPenjualan) ?></th>
                                            <th>Komisi: <?= rupiah($totalKomisi) ?></th>
                                        <?php else: ?>
                                            <th colspan="6">Grand Total</th>
                                            <th><?= $totalJumlah ?></th>
                                            <th><?= rupiah($totalPenjualan) ?></th>
                                        <?php endif; ?>
                                    </tr>
                                </tfoot>
                            <?php endif; ?>
                        </table>
                    </div>
                </section>

            <?php else: ?>
                <section class="panel">
                    <div class="panel-head">
                        <div>
                            <h3><?= e($resource['title']) ?></h3>
                            <p>Kelola data <?= strtolower(e($resource['title'])) ?>.</p>
                        </div>
                        <a class="btn primary" href="?page=<?= $page ?>#form-data">+ Tambah Data</a>
                    </div>
                    
                    <form method="post" class="form-grid" id="form-data">
                        <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
                        <input type="hidden" name="id" value="<?= e($edit[$pk] ?? '') ?>">
                        
                                <?php foreach ($fields as $name => $meta): 
                                    if ($name === 'password' && $edit) {
                                        $label = 'Password baru (kosongkan jika tidak diubah)';
                                    } else {
                                        $label = $meta['label'];
                                    }
                                ?>
                                    <label>
                                        <?= e($label) ?>
                                        <?php if (($meta['type'] ?? '') === 'select'): ?>
                                            <select name="<?= e($name) ?>" <?= !empty($meta['required']) ? 'required' : '' ?>>
                                                <option value="">Pilih</option>
                                                <?php foreach ($meta['options'] as $opt): ?>
                                                    <option value="<?= e($opt) ?>" <?= ($edit[$name] ?? '') === $opt ? 'selected' : '' ?>>
                                                        <?= e($opt) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        <?php elseif (($meta['type'] ?? '') === 'select_penitip'): ?>
                                            <?php $penitips = (new Penitip())->all(); ?>
                                            <select name="<?= e($name) ?>" <?= !empty($meta['required']) ? 'required' : '' ?>>
                                                <option value="">Pilih Penitip</option>
                                                <?php foreach ($penitips as $p): ?>
                                                    <option value="<?= $p['id_penitip'] ?>" <?= ($edit[$name] ?? '') == $p['id_penitip'] ? 'selected' : '' ?>>
                                                        <?= e($p['nama_penitip']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        <?php elseif (($meta['type'] ?? '') === 'select_produk'): ?>
                                            <?php $products = (new Produk())->all(); ?>
                                            <select name="<?= e($name) ?>" <?= !empty($meta['required']) ? 'required' : '' ?>>
                                                <option value="">Pilih Produk</option>
                                                <?php foreach ($products as $p): ?>
                                                    <option value="<?= $p['id_produk'] ?>" <?= ($edit[$name] ?? '') == $p['id_produk'] ? 'selected' : '' ?>>
                                                        <?= e($p['nama_produk']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        <?php elseif (($meta['type'] ?? '') === 'select_gedung'): ?>
                                            <?php $gedungs = (new Gedung())->all(); ?>
                                            <select name="<?= e($name) ?>" <?= !empty($meta['required']) ? 'required' : '' ?>>
                                                <option value="">Pilih Gedung</option>
                                                <?php foreach ($gedungs as $g): ?>
                                                    <option value="<?= $g['id_gedung'] ?>" <?= ($edit[$name] ?? '') == $g['id_gedung'] ? 'selected' : '' ?>>
                                                        <?= e($g['nama_gedung']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        <?php else: ?>
                                            <input type="<?= e($meta['type'] ?? 'text') ?>" 
                                                   name="<?= e($name) ?>" 
                                                   value="<?= e($edit[$name] ?? '') ?>" 
                                                   <?= !empty($meta['required']) ? 'required' : '' ?> 
                                                   <?= ($name === 'password' ? 'autocomplete="new-password"' : '') ?>>
                                        <?php endif; ?>
                                    </label>
                                <?php endforeach; ?>
                        
                        <div class="form-actions">
                            <button class="btn primary"><?= $edit ? 'Simpan Perubahan' : 'Simpan Data' ?></button>
                            <?php if ($edit): ?>
                                <a class="btn secondary" href="?page=<?= $page ?>">Batal</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </section>

                <section class="panel">
                    <div class="panel-head">
                        <div>
                            <h3>Daftar Data</h3>
                            <p><?= count($rows) ?> data ditampilkan</p>
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <?php foreach (array_keys($fields) as $col): 
                                        if ($col === 'password') continue;
                                        $headerLabel = $fields[$col]['label'] ?? ucwords(str_replace('_', ' ', $col));
                                    ?>
                                        <th><?= e($headerLabel) ?></th>
                                    <?php endforeach; ?>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rows as $r): ?>
                                    <tr>
                                        <?php foreach (array_keys($fields) as $col): 
                                            if ($col === 'password') continue;
                                            $val = $r[$col] ?? '—';
                                            if ($col === 'id_penitip') {
                                                $val = $r['nama_penitip'] ?? ($val ? (new Penitip())->find((int)$val)['nama_penitip'] ?? $val : '—');
                                            } elseif ($col === 'id_produk') {
                                                $val = $r['nama_produk'] ?? ($val ? (new Produk())->find((int)$val)['nama_produk'] ?? $val : '—');
                                            } elseif ($col === 'id_gedung') {
                                                $val = $r['nama_gedung'] ?? ($val ? (new Gedung())->find((int)$val)['nama_gedung'] ?? $val : '—');
                                            } elseif (str_contains($col, 'harga') || str_contains($col, 'komisi')) {
                                                $val = rupiah($val);
                                            }
                                        ?>
                                            <td><?= e((string)$val) ?></td>
                                        <?php endforeach; ?>
                                        <td class="actions">
                                            <a class="btn tiny secondary" href="?page=<?= $page ?>&edit=<?= $r[$pk] ?>#form-data">Edit</a>
                                            <form method="post" onsubmit="return confirm('Yakin ingin menghapus data ini?')">
                                                <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= $r[$pk] ?>">
                                                <button class="btn tiny danger">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (!$rows): ?>
                                    <tr><td colspan="12" class="empty">Belum ada data.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php endif; ?>
            
            <footer class="footer">KantinKu · Sistem Penitipan Kantin</footer>
        </main>
    </div>
    <script src="assets/app.js"></script>
</body>
</html>
