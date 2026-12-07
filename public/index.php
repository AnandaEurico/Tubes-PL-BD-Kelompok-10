<?php
declare(strict_types=1);
session_start();
$config = require __DIR__ . '/../config/config.php';
date_default_timezone_set($config['timezone']);

require __DIR__ . '/../app/Core/Database.php';
require __DIR__ . '/../app/Core/QueryBuilder.php';
require __DIR__ . '/../app/Core/Validator.php';
require __DIR__ . '/../app/Core/Auth.php';
require __DIR__ . '/../app/Core/helpers.php';

require __DIR__ . '/../app/Models/Model.php';
require __DIR__ . '/../app/Models/Gedung.php';
require __DIR__ . '/../app/Models/Penitip.php';
require __DIR__ . '/../app/Models/Pengguna.php';
require __DIR__ . '/../app/Models/Produk.php';
require __DIR__ . '/../app/Models/StokHarian.php';

require __DIR__ . '/../app/Controllers/CrudController.php';

$page = $_GET['page'] ?? (Auth::check() ? 'dashboard' : 'login');
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($page === 'login') {
        if ($method === 'POST') {
            verifyCsrf();
            $penggunaModel = new Pengguna();
            $user = $penggunaModel->findActive(trim((string)post('username')));
            $inputPassword = (string)post('password');
            $validPassword = $user && (
                password_verify($inputPassword, $user['password_hash']) ||
                md5($inputPassword) === $user['password_hash']
            );
            if ($validPassword) {
                Auth::login($user);
                redirect('?page=dashboard');
            }
            flash('Username atau password salah, atau akun sedang nonaktif.', 'error');
        }
        require __DIR__ . '/../app/Views/login.php';
        exit;
    }

    if ($page === 'logout') {
        Auth::requireLogin();
        Auth::logout();
        redirect('?page=login');
    }
    Auth::requireLogin();

    if ($page === 'dashboard') {
        Auth::authorize('dashboard');
        $isSupplier = Auth::user()['peran'] === 'Penitip/Supplier';
        if ($isSupplier) {
            $pid = (int)Auth::user()['id_penitip'];
            $stmt = db()->prepare("SELECT COUNT(*) FROM produk WHERE id_penitip=:p");
            $stmt->execute([':p' => $pid]);
            $totalProduk = (int)$stmt->fetchColumn();

            $stmt = db()->prepare("SELECT COALESCE(SUM(d.jumlah),0) FROM detail_nota d JOIN produk pr ON pr.id_produk=d.id_produk WHERE pr.id_penitip=:p");
            $stmt->execute([':p' => $pid]);
            $totalTerjual = (int)$stmt->fetchColumn();

            $stmt = db()->prepare("SELECT COUNT(DISTINCT d.id_nota) FROM detail_nota d JOIN nota_penjualan n ON n.id_nota=d.id_nota JOIN produk pr ON pr.id_produk=d.id_produk WHERE pr.id_penitip=:p AND n.tanggal=CURDATE()");
            $stmt->execute([':p' => $pid]);
            $notaHariIni = (int)$stmt->fetchColumn();

            $stmt = db()->prepare("SELECT COALESCE(SUM(d.subtotal),0) FROM detail_nota d JOIN nota_penjualan n ON n.id_nota=d.id_nota JOIN produk pr ON pr.id_produk=d.id_produk WHERE pr.id_penitip=:p AND n.tanggal=CURDATE()");
            $stmt->execute([':p' => $pid]);
            $omzetHariIni = (float)$stmt->fetchColumn();

            $stats = [
                'produk' => $totalProduk,
                'penitip' => $totalTerjual,
                'nota' => $notaHariIni,
                'omzet' => $omzetHariIni,
            ];
            $stmt = db()->prepare("SELECT n.no_nota,n.tanggal,SUM(d.subtotal) AS total,g.nama_gedung FROM detail_nota d JOIN nota_penjualan n ON n.id_nota=d.id_nota JOIN gedung g ON g.id_gedung=n.id_gedung JOIN produk pr ON pr.id_produk=d.id_produk WHERE pr.id_penitip=:p GROUP BY n.id_nota,n.no_nota,n.tanggal,g.nama_gedung ORDER BY n.id_nota DESC LIMIT 7");
            $stmt->execute([':p' => $pid]);
            $recent = $stmt->fetchAll();
        } else {
            $stats = [
                'produk' => (int)db()->query("SELECT COUNT(*) FROM produk")->fetchColumn(),
                'penitip' => (int)db()->query("SELECT COUNT(*) FROM penitip")->fetchColumn(),
                'nota' => (int)db()->query("SELECT COUNT(*) FROM nota_penjualan WHERE tanggal=CURDATE()")->fetchColumn(),
                'omzet' => (float)db()->query("SELECT COALESCE(SUM(total),0) FROM nota_penjualan WHERE tanggal=CURDATE()")->fetchColumn(),
            ];
            $recent = db()->query("SELECT n.no_nota,n.tanggal,n.total,g.nama_gedung FROM nota_penjualan n JOIN gedung g ON g.id_gedung=n.id_gedung ORDER BY n.id_nota DESC LIMIT 7")->fetchAll();
        }
        $viewTitle = 'Dashboard';
        require __DIR__ . '/../app/Views/layout.php';
        exit;
    }

    if ($page === 'penjualan') {
        Auth::authorize('penjualan');
        require __DIR__ . '/../app/Controllers/SalesController.php';
        exit;
    }
    if ($page === 'pencairan') {
        Auth::authorize(Auth::user()['peran'] === 'Penitip/Supplier' ? 'pencairan_milik' : 'pencairan');
        require __DIR__ . '/../app/Controllers/PayoutController.php';
        exit;
    }
    if ($page === 'laporan') {
        Auth::authorize(Auth::user()['peran'] === 'Penitip/Supplier' ? 'laporan_milik' : 'laporan');
        $viewTitle = 'Laporan Penjualan';
        $awal = $_GET['awal'] ?? date('Y-m-01');
        $akhir = $_GET['akhir'] ?? date('Y-m-d');
        $filterGedung = (int)($_GET['gedung'] ?? 0);
        $filterPenitip = (int)($_GET['penitip'] ?? 0);
        if (Auth::user()['peran'] === 'Penitip/Supplier') {
            $sql = "SELECT n.no_nota,n.tanggal,d.jumlah,d.subtotal,d.komisi_satuan,pr.nama_produk
                    FROM detail_nota d
                    JOIN nota_penjualan n ON n.id_nota=d.id_nota
                    JOIN produk pr ON pr.id_produk=d.id_produk
                    WHERE pr.id_penitip=:id AND n.tanggal BETWEEN :awal AND :akhir
                    ORDER BY n.tanggal DESC,n.id_nota DESC,d.id_detail DESC";
            $stmt = db()->prepare($sql);
            $stmt->execute([':id' => Auth::user()['id_penitip'], ':awal' => $awal, ':akhir' => $akhir]);
            $rows = $stmt->fetchAll();
        } else {
            $gedungs = db()->query("SELECT id_gedung,nama_gedung FROM gedung ORDER BY nama_gedung")->fetchAll();
            $penitips = db()->query("SELECT id_penitip,nama_penitip FROM penitip ORDER BY nama_penitip")->fetchAll();
            $where = ['n.tanggal BETWEEN :awal AND :akhir'];
            $params = [':awal' => $awal, ':akhir' => $akhir];
            if ($filterGedung > 0) {
                $where[] = 'n.id_gedung = :gedung';
                $params[':gedung'] = $filterGedung;
            }
            if ($filterPenitip > 0) {
                $where[] = 'pr.id_penitip = :penitip';
                $params[':penitip'] = $filterPenitip;
            }
            $sql = "SELECT n.no_nota,n.tanggal,g.nama_gedung,p.nama_pengguna,pr.nama_produk,pt.nama_penitip,d.jumlah,d.subtotal
                    FROM detail_nota d
                    JOIN nota_penjualan n ON n.id_nota=d.id_nota
                    JOIN gedung g ON g.id_gedung=n.id_gedung
                    JOIN pengguna p ON p.id_pengguna=n.id_pengguna
                    JOIN produk pr ON pr.id_produk=d.id_produk
                    JOIN penitip pt ON pt.id_penitip=pr.id_penitip
                    WHERE " . implode(' AND ', $where) . "
                    ORDER BY n.tanggal DESC,n.id_nota DESC,d.id_detail DESC";
            $stmt = db()->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll();
        }
        require __DIR__ . '/../app/Views/layout.php';
        exit;
    }

    $resources = [
        'gedung' => [
            'title' => 'Data Gedung',
            'model' => new Gedung(),
            'pk' => 'id_gedung',
            'fields' => [
                'nama_gedung' => ['label' => 'Nama Gedung', 'type' => 'text', 'required' => true],
                'status_operasional' => ['label' => 'Status', 'type' => 'select', 'options' => ['Aktif', 'Nonaktif'], 'required' => true]
            ]
        ],
        'penitip' => [
            'title' => 'Data Penitip',
            'model' => new Penitip(),
            'pk' => 'id_penitip',
            'fields' => [
                'nama_penitip' => ['label' => 'Nama Penitip', 'type' => 'text', 'required' => true],
                'no_telepon' => ['label' => 'No. Telepon', 'type' => 'text', 'required' => true],
                'no_rekening' => ['label' => 'No. Rekening', 'type' => 'text'],
                'status_penitip' => ['label' => 'Status', 'type' => 'select', 'options' => ['Mahasiswa', 'Staf', 'Penitip Luar'], 'required' => true]
            ]
        ],
        'pengguna' => [
            'title' => 'Data Pengguna',
            'model' => new Pengguna(),
            'pk' => 'id_pengguna',
            'fields' => [
                'nama_pengguna' => ['label' => 'Nama Lengkap', 'type' => 'text', 'required' => true],
                'username' => ['label' => 'Username', 'type' => 'text', 'required' => true],
                'password' => ['label' => 'Password', 'type' => 'password'],
                'peran' => ['label' => 'Peran', 'type' => 'select', 'options' => ['Super Admin', 'Admin', 'Penjaga Kantin', 'Penitip/Supplier'], 'required' => true],
                'id_penitip' => ['label' => 'Nama Penitip (khusus Supplier)', 'type' => 'select_penitip'],
                'status_akun' => ['label' => 'Status', 'type' => 'select', 'options' => ['Aktif', 'Nonaktif'], 'required' => true]
            ]
        ],
        'produk' => [
            'title' => 'Data Produk',
            'model' => new Produk(),
            'pk' => 'id_produk',
            'fields' => [
                'id_penitip' => ['label' => 'Nama Penitip', 'type' => 'select_penitip', 'required' => true],
                'kategori' => ['label' => 'Kategori', 'type' => 'select', 'options' => ['Makanan Berat', 'Makanan Ringan', 'Minuman'], 'required' => true],
                'nama_produk' => ['label' => 'Nama Produk', 'type' => 'text', 'required' => true],
                'harga_jual' => ['label' => 'Harga Jual', 'type' => 'number', 'required' => true],
                'tanggal_kadaluarsa' => ['label' => 'Tanggal Kadaluarsa', 'type' => 'date']
            ]
        ],
        'stok' => [
            'title' => 'Stok Harian',
            'model' => new StokHarian(),
            'pk' => 'id_stok',
            'fields' => [
                'id_produk' => ['label' => 'Nama Produk', 'type' => 'select_produk', 'required' => true],
                'id_gedung' => ['label' => 'Gedung', 'type' => 'select_gedung', 'required' => true],
                'tanggal' => ['label' => 'Tanggal', 'type' => 'date', 'required' => true],
                'stok_awal' => ['label' => 'Stok Awal', 'type' => 'number', 'required' => true],
                'stok_masuk' => ['label' => 'Stok Masuk', 'type' => 'number', 'required' => true]
            ]
        ],
    ];

    if (!isset($resources[$page])) {
        http_response_code(404);
        exit('Halaman tidak ditemukan.');
    }
    
    $resource = $resources[$page];
    Auth::authorize($page === 'produk' && Auth::user()['peran'] === 'Penitip/Supplier' ? 'produk_milik' : ($page === 'stok' ? 'stok' : $page));
    if (Auth::user()['peran'] === 'Penitip/Supplier' && $page !== 'produk') {
        http_response_code(403);
        exit('Akses ditolak.');
    }

    $controller = new CrudController();
    $controller->handle($page, $resource);

} catch (Throwable $e) {
    http_response_code(500);
    $errorMessage = $e->getMessage();
    require __DIR__ . '/../app/Views/error.php';
}
