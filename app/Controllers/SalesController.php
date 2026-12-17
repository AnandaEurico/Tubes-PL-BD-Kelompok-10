<?php
$viewTitle = 'Transaksi Penjualan';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $gedung = (int)post('id_gedung');
    $items = $_POST['items'] ?? [];

    if ($gedung < 1 || !is_array($items) || !$items) {
        flash('Pilih gedung dan minimal satu produk.', 'error');
        redirect('?page=penjualan');
    }

    $validItems = [];
    $total = 0;

    foreach ($items as $item) {
        $pid = (int)($item['id_produk'] ?? 0);
        $qty = (int)($item['jumlah'] ?? 0);
        if ($pid < 1 || $qty < 1) {
            continue;
        }

        $stmt = db()->prepare(
            "SELECT p.*, s.id_stok, s.stok_akhir
             FROM produk p
             JOIN stok_harian s ON s.id_produk = p.id_produk
             WHERE p.id_produk = :p AND s.id_gedung = :g AND s.tanggal = CURDATE()
               AND (p.tanggal_kadaluarsa IS NULL OR p.tanggal_kadaluarsa >= CURDATE())
             LIMIT 1"
        );
        $stmt->execute([
            ':p' => $pid,
            ':g' => $gedung,
        ]);
        $product = $stmt->fetch();

        if (!$product) {
            flash('Produk tidak tersedia pada stok gedung yang dipilih.', 'error');
            redirect('?page=penjualan');
        }
        if ((int)$product['stok_akhir'] < $qty) {
            flash('Stok ' . $product['nama_produk'] . ' tidak mencukupi.', 'error');
            redirect('?page=penjualan');
        }

        $subtotal = $qty * (float)$product['harga_jual'];
        $total += $subtotal;
        $validItems[] = [
            'product' => $product,
            'qty' => $qty,
            'subtotal' => $subtotal,
        ];
    }

    if (!$validItems) {
        flash('Jumlah produk harus lebih dari nol.', 'error');
        redirect('?page=penjualan');
    }

    // MyISAM tidak menyediakan transaksi rollback. Validasi dilakukan sebelum penulisan,
    // lalu setiap langkah diperiksa dan dicatat untuk kompensasi jika terjadi kegagalan.
    $pdo = db();
    $notaId = null;
    $done = [];

    try {
        $noNota = 'KTN-' . date('Ymd-His') . '-' . random_int(100, 999);
        $stmt = $pdo->prepare(
            "INSERT INTO nota_penjualan (no_nota, id_gedung, id_pengguna, tanggal, total)
             VALUES (:no, :g, :u, CURDATE(), :t)"
        );
        $stmt->execute([
            ':no' => $noNota,
            ':g' => $gedung,
            ':u' => Auth::user()['id_pengguna'],
            ':t' => $total,
        ]);
        $notaId = (int)$pdo->lastInsertId();

        foreach ($validItems as $line) {
            $p = $line['product'];
            $qty = $line['qty'];

            $stmt = $pdo->prepare(
                "INSERT INTO detail_nota (id_nota, id_produk, jumlah, harga_satuan, komisi_satuan, subtotal)
                 VALUES (:n, :p, :q, :h, :k, :s)"
            );
            $stmt->execute([
                ':n' => $notaId,
                ':p' => $p['id_produk'],
                ':q' => $qty,
                ':h' => $p['harga_jual'],
                ':k' => $p['komisi_per_pcs'],
                ':s' => $line['subtotal'],
            ]);

            $done[] = [
                'id_stok' => $p['id_stok'],
                'qty' => $qty,
            ];

            $stmt = $pdo->prepare(
                "UPDATE stok_harian
                 SET stok_terjual = stok_terjual + :q1, stok_akhir = stok_akhir - :q2
                 WHERE id_stok = :id AND stok_akhir >= :q3"
            );
            $stmt->execute([
                ':q1' => $qty,
                ':q2' => $qty,
                ':q3' => $qty,
                ':id' => $p['id_stok'],
            ]);

            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException('Stok berubah saat transaksi diproses. Silakan ulangi.');
            }
        }

        flash("Transaksi {$noNota} berhasil. Total " . rupiah($total) . '.');
    } catch (Throwable $e) {
        foreach ($done as $change) {
            $stmt = $pdo->prepare(
                "UPDATE stok_harian
                 SET stok_terjual = GREATEST(0, stok_terjual - :q1), stok_akhir = stok_akhir + :q2
                 WHERE id_stok = :id"
            );
            $stmt->execute([
                ':q1' => $change['qty'],
                ':q2' => $change['qty'],
                ':id' => $change['id_stok'],
            ]);
        }

        if ($notaId) {
            $stmt = $pdo->prepare("DELETE FROM detail_nota WHERE id_nota = :id");
            $stmt->execute([':id' => $notaId]);
            $stmt = $pdo->prepare("DELETE FROM nota_penjualan WHERE id_nota = :id");
            $stmt->execute([':id' => $notaId]);
        }

        throw $e;
    }

    redirect('?page=penjualan');
}

$gedungs = db()->query("SELECT * FROM gedung WHERE status_operasional = 'Aktif' ORDER BY nama_gedung")->fetchAll();
$products = db()->query(
    "SELECT p.id_produk, p.nama_produk, p.harga_jual, p.komisi_per_pcs, s.id_gedung, s.stok_akhir
     FROM produk p
     JOIN stok_harian s ON s.id_produk = p.id_produk
     WHERE s.tanggal = CURDATE() AND s.stok_akhir > 0
       AND (p.tanggal_kadaluarsa IS NULL OR p.tanggal_kadaluarsa >= CURDATE())
     ORDER BY p.nama_produk"
)->fetchAll();
$recent = db()->query(
    "SELECT n.*, g.nama_gedung
     FROM nota_penjualan n
     JOIN gedung g ON g.id_gedung = n.id_gedung
     ORDER BY n.id_nota DESC
     LIMIT 10"
)->fetchAll();

require __DIR__ . '/../Views/layout.php';
