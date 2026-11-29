<?php
declare(strict_types=1);
session_start();
$config = require __DIR__ . '/../config/config.php';
date_default_timezone_set($config['timezone']);

require __DIR__ . '/../app/Core/Database.php';
require __DIR__ . '/../app/Core/QueryBuilder.php';
require __DIR__ . '/../app/Core/Auth.php';
require __DIR__ . '/../app/Core/helpers.php';

$page = $_GET['page'] ?? (Auth::check() ? 'dashboard' : 'login');
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($page === 'login') {
        if ($method === 'POST') {
            verifyCsrf();
            $stmt = db()->prepare("SELECT * FROM pengguna WHERE username = :username AND status_akun = 'Aktif' LIMIT 1");
            $stmt->execute([':username' => trim((string)post('username'))]);
            $user = $stmt->fetch();
            if ($user && password_verify((string)post('password'), $user['password_hash'])) {
                Auth::login($user);
                redirect('?page=dashboard');
            }
            flash('Username atau password salah, atau akun sedang nonaktif.', 'error');
        }
        require __DIR__ . '/../app/Views/login.php';
        exit;
    }

    if ($page === 'logout') { Auth::requireLogin(); Auth::logout(); redirect('?page=login'); }
    Auth::requireLogin();

    if ($page === 'dashboard') {
        Auth::authorize('dashboard');
        $stats = [
            'produk' => (int)db()->query("SELECT COUNT(*) FROM produk")->fetchColumn(),
            'penitip' => (int)db()->query("SELECT COUNT(*) FROM penitip WHERE status_penitip='Aktif'")->fetchColumn(),
            'nota' => (int)db()->query("SELECT COUNT(*) FROM nota_penjualan WHERE tanggal=CURDATE()")->fetchColumn(),
            'omzet' => (float)db()->query("SELECT COALESCE(SUM(total),0) FROM nota_penjualan WHERE tanggal=CURDATE()")->fetchColumn(),
        ];
        $recent = db()->query("SELECT n.no_nota,n.tanggal,n.total,g.nama_gedung FROM nota_penjualan n JOIN gedung g ON g.id_gedung=n.id_gedung ORDER BY n.id_nota DESC LIMIT 7")->fetchAll();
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
        $sql = "SELECT n.no_nota,n.tanggal,n.total,g.nama_gedung,p.nama_pengguna FROM nota_penjualan n JOIN gedung g ON g.id_gedung=n.id_gedung JOIN pengguna p ON p.id_pengguna=n.id_pengguna WHERE n.tanggal BETWEEN :awal AND :akhir ORDER BY n.tanggal DESC,n.id_nota DESC";
        $stmt = db()->prepare($sql); $stmt->execute([':awal'=>$awal, ':akhir'=>$akhir]); $rows = $stmt->fetchAll();
        if (Auth::user()['peran'] === 'Penitip/Supplier') {
            $sql = "SELECT n.no_nota,n.tanggal,d.jumlah,d.subtotal,d.komisi_satuan,pr.nama_produk FROM detail_nota d JOIN nota_penjualan n ON n.id_nota=d.id_nota JOIN produk pr ON pr.id_produk=d.id_produk WHERE pr.id_penitip=:id AND n.tanggal BETWEEN :awal AND :akhir ORDER BY n.tanggal DESC";
            $stmt=db()->prepare($sql); $stmt->execute([':id'=>Auth::user()['id_penitip'], ':awal'=>$awal, ':akhir'=>$akhir]); $rows=$stmt->fetchAll();
        }
        require __DIR__ . '/../app/Views/layout.php';
        exit;
    }

    $resources = [
        'gedung' => ['title'=>'Data Gedung','table'=>'gedung','pk'=>'id_gedung','fields'=>[
            'nama_gedung'=>['label'=>'Nama Gedung','type'=>'text','required'=>true],
            'status_operasional'=>['label'=>'Status','type'=>'select','options'=>['Aktif','Nonaktif'],'required'=>true]]],
        'penitip' => ['title'=>'Data Penitip','table'=>'penitip','pk'=>'id_penitip','fields'=>[
            'nama_penitip'=>['label'=>'Nama Penitip','type'=>'text','required'=>true],
            'no_telepon'=>['label'=>'No. Telepon','type'=>'text','required'=>true],
            'no_rekening'=>['label'=>'No. Rekening','type'=>'text'],
            'status_penitip'=>['label'=>'Status','type'=>'select','options'=>['Aktif','Nonaktif'],'required'=>true]]],
        'pengguna' => ['title'=>'Data Pengguna','table'=>'pengguna','pk'=>'id_pengguna','fields'=>[
            'id_penitip'=>['label'=>'ID Penitip (kosongkan jika bukan supplier)','type'=>'number'],
            'nama_pengguna'=>['label'=>'Nama Pengguna','type'=>'text','required'=>true],
            'username'=>['label'=>'Username','type'=>'text','required'=>true],
            'password'=>['label'=>'Password (isi saat tambah / ganti)','type'=>'password'],
            'peran'=>['label'=>'Peran','type'=>'select','options'=>['Super Admin','Admin','Penjaga Kantin','Penitip/Supplier'],'required'=>true],
            'status_akun'=>['label'=>'Status Akun','type'=>'select','options'=>['Aktif','Nonaktif'],'required'=>true]]],
        'produk' => ['title'=>'Data Produk','table'=>'produk','pk'=>'id_produk','fields'=>[
            'id_penitip'=>['label'=>'ID Penitip','type'=>'number','required'=>true],
            'kategori'=>['label'=>'Kategori','type'=>'select','options'=>['Makanan Berat','Makanan Ringan','Minuman'],'required'=>true],
            'nama_produk'=>['label'=>'Nama Produk','type'=>'text','required'=>true],
            'harga_jual'=>['label'=>'Harga Jual','type'=>'number','required'=>true],
            'komisi_per_pcs'=>['label'=>'Komisi per Pcs','type'=>'number','required'=>true],
            'tanggal_kadaluarsa'=>['label'=>'Tanggal Kadaluarsa','type'=>'date']]],
        'stok' => ['title'=>'Stok Harian','table'=>'stok_harian','pk'=>'id_stok','fields'=>[
            'id_produk'=>['label'=>'ID Produk','type'=>'number','required'=>true],
            'id_gedung'=>['label'=>'ID Gedung','type'=>'number','required'=>true],
            'tanggal'=>['label'=>'Tanggal','type'=>'date','required'=>true],
            'stok_awal'=>['label'=>'Stok Awal','type'=>'number','required'=>true],
            'stok_masuk'=>['label'=>'Stok Masuk','type'=>'number','required'=>true]]],
    ];

    if (!isset($resources[$page])) { http_response_code(404); exit('Halaman tidak ditemukan.'); }
    $resource = $resources[$page];
    Auth::authorize($page === 'produk' && Auth::user()['peran']==='Penitip/Supplier' ? 'produk_milik' : ($page === 'stok' ? 'stok' : $page));
    if (Auth::user()['peran'] === 'Penitip/Supplier' && $page !== 'produk') { http_response_code(403); exit('Akses ditolak.'); }

    $table=$resource['table']; $pk=$resource['pk']; $fields=$resource['fields'];
    if ($method === 'POST') {
        verifyCsrf();
        $action=post('action');
        if ($action === 'delete') {
            $id=(int)post('id');
            if ($page==='pengguna' && $id===Auth::user()['id_pengguna']) { flash('Akun yang sedang digunakan tidak dapat dihapus.','error'); }
            else {
                $stmt=db()->prepare("DELETE FROM `{$table}` WHERE `{$pk}`=:id"); $stmt->execute([':id'=>$id]);
                flash('Data berhasil dihapus.');
            }
            redirect('?page='.$page);
        }
        $id=(int)post('id'); $data=[];
        foreach($fields as $name=>$meta) {
            if ($name==='password') continue;
            $value=trim((string)post($name));
            if (($meta['required']??false) && $value==='') { flash($meta['label'].' wajib diisi.','error'); redirect('?page='.$page); }
            $data[$name]=($value===''?null:$value);
        }
        if ($page==='pengguna') {
            if ($id===0 && trim((string)post('password'))==='') { flash('Password wajib diisi untuk pengguna baru.','error'); redirect('?page='.$page); }
            if (trim((string)post('password'))!=='') $data['password_hash']=password_hash((string)post('password'), PASSWORD_DEFAULT);
            unset($data['password']);
        }
        if ($page==='stok') {
            $data['stok_terjual']=0;
            $data['stok_akhir']=(int)$data['stok_awal']+(int)$data['stok_masuk'];
        }
        if ($page==='produk' && Auth::user()['peran']==='Penitip/Supplier') $data['id_penitip']=Auth::user()['id_penitip'];
        if ($id>0) {
            if (!$data) { flash('Tidak ada perubahan.','error'); redirect('?page='.$page); }
            $sets=[]; foreach($data as $k=>$v) $sets[]="`{$k}`=:{$k}";
            $data['__id']=$id; $stmt=db()->prepare("UPDATE `{$table}` SET ".implode(',',$sets)." WHERE `{$pk}`=:__id"); $stmt->execute($data);
            flash('Data berhasil diperbarui.');
        } else {
            $cols=array_keys($data); $sql="INSERT INTO `{$table}` (`".implode('`,`',$cols)."`) VALUES (:".implode(',:',$cols).")";
            $stmt=db()->prepare($sql); $stmt->execute($data); flash('Data berhasil ditambahkan.');
        }
        redirect('?page='.$page);
    }

    $edit=null;
    if (isset($_GET['edit'])) {
        $stmt=db()->prepare("SELECT * FROM `{$table}` WHERE `{$pk}`=:id"); $stmt->execute([':id'=>(int)$_GET['edit']]); $edit=$stmt->fetch() ?: null;
    }
    if ($page==='produk' && Auth::user()['peran']==='Penitip/Supplier') {
        $stmt=db()->prepare("SELECT pr.*,pt.nama_penitip FROM produk pr JOIN penitip pt ON pt.id_penitip=pr.id_penitip WHERE pr.id_penitip=:id ORDER BY pr.id_produk DESC");
        $stmt->execute([':id'=>Auth::user()['id_penitip']]); $rows=$stmt->fetchAll();
    } else {
        $rows=qb($table)->orderBy($pk,'DESC')->get();
    }
    $viewTitle=$resource['title'];
    require __DIR__ . '/../app/Views/layout.php';
} catch (Throwable $e) {
    http_response_code(500);
    $errorMessage = $e->getMessage();
    require __DIR__ . '/../app/Views/error.php';
}
