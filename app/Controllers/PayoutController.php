<?php
$viewTitle = 'Pencairan Dana';
$isSupplier = Auth::user()['peran'] === 'Penitip/Supplier';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    if (post('action') === 'create' && !$isSupplier) {
        $pid = (int)post('id_penitip');
        $awal = (string)post('periode_awal');
        $akhir = (string)post('periode_akhir');

        if (!$pid || !$awal || !$akhir || $awal > $akhir) {
            flash('Penitip dan periode pencairan harus valid.', 'error');
            redirect('?page=pencairan');
        }

        $sql = "SELECT COALESCE(SUM(d.subtotal), 0) penjualan, COALESCE(SUM(d.jumlah * d.komisi_satuan), 0) komisi
                FROM detail_nota d
                JOIN nota_penjualan n ON n.id_nota = d.id_nota
                JOIN produk p ON p.id_produk = d.id_produk
                WHERE p.id_penitip = :p AND n.tanggal BETWEEN :a AND :b AND d.id_pencairan IS NULL";
        $stmt = db()->prepare($sql);
        $stmt->execute([
            ':p' => $pid,
            ':a' => $awal,
            ':b' => $akhir,
        ]);
        $sum = $stmt->fetch();

        $net = (float)$sum['penjualan'] - (float)$sum['komisi'];
        if ($net < 0 || ((float)$sum['penjualan'] <= 0)) {
            flash('Tidak ada penjualan yang belum dicairkan pada periode tersebut.', 'error');
            redirect('?page=pencairan');
        }

        $stmt = db()->prepare(
            "INSERT INTO pencairan (id_penitip, periode_awal, periode_akhir, total_penjualan, total_komisi, total_dicairkan)
             VALUES (:p, :a, :b, :t, :k, :n)"
        );
        $stmt->execute([
            ':p' => $pid,
            ':a' => $awal,
            ':b' => $akhir,
            ':t' => $sum['penjualan'],
            ':k' => $sum['komisi'],
            ':n' => $net,
        ]);

        $id = (int)db()->lastInsertId();
        $stmt = db()->prepare(
            "UPDATE detail_nota d
             JOIN nota_penjualan n ON n.id_nota = d.id_nota
             JOIN produk p ON p.id_produk = d.id_produk
             SET d.id_pencairan = :c
             WHERE p.id_penitip = :p AND n.tanggal BETWEEN :a AND :b AND d.id_pencairan IS NULL"
        );
        $stmt->execute([
            ':c' => $id,
            ':p' => $pid,
            ':a' => $awal,
            ':b' => $akhir,
        ]);

        flash('Perhitungan pencairan berhasil dibuat. Dana bersih: ' . rupiah($net));
    } elseif (post('action') === 'paid' && !$isSupplier) {
        $id = (int)post('id');
        $stmt = db()->prepare(
            "UPDATE pencairan
             SET status_pencairan = 'Sudah Dicairkan', tanggal_cair = NOW(), id_pengguna_pencair = :u
             WHERE id_pencairan = :id AND status_pencairan = 'Belum Dicairkan'"
        );
        $stmt->execute([
            ':u' => Auth::user()['id_pengguna'],
            ':id' => $id,
        ]);
        flash(
            $stmt->rowCount() ? 'Status pencairan diperbarui.' : 'Pencairan tidak ditemukan atau sudah dibayar.',
            $stmt->rowCount() ? 'success' : 'error'
        );
    }

    redirect('?page=pencairan');
}

if ($isSupplier) {
    $stmt = db()->prepare(
        "SELECT c.*, p.nama_penitip
         FROM pencairan c
         JOIN penitip p ON p.id_penitip = c.id_penitip
         WHERE c.id_penitip = :id
         ORDER BY c.id_pencairan DESC"
    );
    $stmt->execute([':id' => Auth::user()['id_penitip']]);
    $payouts = $stmt->fetchAll();
} else {
    $payouts = db()->query(
        "SELECT c.*, p.nama_penitip
         FROM pencairan c
         JOIN penitip p ON p.id_penitip = c.id_penitip
         ORDER BY c.id_pencairan DESC"
    )->fetchAll();
    $suppliers = db()->query("SELECT id_penitip, nama_penitip FROM penitip ORDER BY nama_penitip")->fetchAll();
}

require __DIR__ . '/../Views/layout.php';
