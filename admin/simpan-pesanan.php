<?php

require_once __DIR__ . '/../includes/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: tambah-pesanan.php');
    exit;
}

try {
    $idUser = $_POST['pelanggan'] ?? '';
    $jenisPesanan = $_POST['jenis_pesanan'] ?? '';
    $layananJson = $_POST['layanan_json'] ?? '';
    $waktuBayar = $_POST['waktu_bayar'] ?? '';
    $metodeBayar = $_POST['metode_bayar'] ?? '';

    if ($idUser == '') {
        throw new Exception('Silakan pilih pelanggan.');
    }

    if (!in_array($jenisPesanan, ['Walk-in', 'Antar-Jemput'])) {
        throw new Exception('Jenis pesanan tidak valid.');
    }

    if (!in_array($waktuBayar, ['sekarang', 'nanti'])) {
        throw new Exception('Pilihan pembayaran tidak valid.');
    }

    if ($waktuBayar === 'sekarang' && !in_array($metodeBayar, ['Cash', 'Transfer Bank'], true)) {
        throw new Exception('Metode pembayaran tidak valid.');
    }

    $layananDipilih = json_decode($layananJson, true);

    if (!is_array($layananDipilih) || empty($layananDipilih)) {
        throw new Exception('Silakan pilih minimal satu layanan.');
    }

    // TAMBAH PESANAN KE YANG SUDAH ADA
    $idPesananLama = $_POST['id_pesanan'] ?? '';
    
    if ($idPesananLama !== '') {
    $pdo->beginTransaction();

    // Pastikan pesanan tersedia
    $stmt = $pdo->prepare(
        "SELECT id_pesanan
         FROM pesanan
         WHERE id_pesanan = ?"
    );
    $stmt->execute([$idPesananLama]);

    if (!$stmt->fetch()) {
        throw new Exception('Pesanan tidak ditemukan.');
    }
    $totalTambahan = 0;

    // Siapkan query layanan
    $stmtLayanan = $pdo->prepare(
        "SELECT harga_per_layanan
         FROM layanan
         WHERE id_layanan = ?"
    );

    // Siapkan query tambah detail
    $stmtDetail = $pdo->prepare(
        "INSERT INTO detail_pesanan
         (id_pesanan, id_layanan, jumlah, subtotal)
         VALUES (?, ?, ?, ?)"
    );

    foreach ($layananDipilih as $item) {
        $idLayanan = $item['id_layanan'] ?? 0;
        $jumlah = $item['jumlah'] ?? 0;
        if (!filter_var($idLayanan, FILTER_VALIDATE_INT) ||!is_numeric($jumlah) ||
            (float)$jumlah <= 0
        ) {
            throw new Exception('Data layanan atau jumlah tidak valid.');
        }
        $stmtLayanan->execute([$idLayanan]);
        $layanan = $stmtLayanan->fetch(PDO::FETCH_ASSOC);

        if (!$layanan) {
            throw new Exception('Layanan tidak ditemukan.');
        }
        $jumlah = (float)$jumlah;
        $harga = (float)$layanan['harga_per_layanan'];
        $subtotal = $jumlah * $harga;
        $totalTambahan += $subtotal;
        $stmtDetail->execute([$idPesananLama, $idLayanan, $jumlah, $subtotal]);
    }

    // Perbarui total pesanan lama
    $stmtTotal = $pdo->prepare(
        "UPDATE pesanan
         SET total_harga = (
             SELECT COALESCE(SUM(subtotal), 0)
             FROM detail_pesanan
             WHERE id_pesanan = ?
         )
         WHERE id_pesanan = ?"
    );

    $stmtTotal->execute([
        $idPesananLama,
        $idPesananLama
    ]);
    $pdo->commit();

    // untuk refres mv laporan
        $pdo->exec("REFRESH MATERIALIZED VIEW mv_laporan_bulanan");
        $pdo->exec("REFRESH MATERIALIZED VIEW mv_laporan_tahunan");

    // Kembali ke halaman edit pesanan yang sama
    header('Location: edit-pesanan.php?id_pesanan=' . urlencode($idPesananLama));
    exit;
}

    $pdo->beginTransaction();

    $sql = "SELECT id_user, alamat
            FROM users
            WHERE id_user = :id_user
            AND LOWER(role) = 'pelanggan'";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id_user' => $idUser]);
    $pelanggan = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$pelanggan) {
        throw new Exception('Data pelanggan tidak ditemukan.');
    }

    $alamat = null;

    if ($jenisPesanan == 'Antar-Jemput') {
        $alamat = trim($pelanggan['alamat'] ?? '');
        if ($alamat == '') {
            throw new Exception('Alamat pelanggan belum tersedia.');
        }
    }

    $totalHarga = 0;
    $estimasiHari = 0;
    $detailLayanan = [];

    foreach ($layananDipilih as $item) {
        $idLayanan = $item['id_layanan'] ?? 0;
        $jumlah = $item['jumlah'] ?? 0;

        if (!filter_var($idLayanan, FILTER_VALIDATE_INT) ||
            !filter_var($jumlah) ||
            $jumlah <= 0) {
            throw new Exception('Data layanan atau jumlah tidak valid.');
        }
        $jumlah = (float) $jumlah;

        $sql = "SELECT harga_per_layanan, estimasi_hari
                FROM layanan
                WHERE id_layanan = :id_layanan";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id_layanan' => $idLayanan]);
        $layanan = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$layanan) {
            throw new Exception('Layanan tidak ditemukan.');
        }

        $harga = (float) $layanan['harga_per_layanan'];
        $subtotal = $harga * $jumlah;
        $totalHarga += $subtotal;

        if ($layanan['estimasi_hari'] > $estimasiHari) {
            $estimasiHari = (int) $layanan['estimasi_hari'];
        }

        $detailLayanan[] = [
            'id_layanan' => $idLayanan,
            'jumlah' => $jumlah,
            'subtotal' => $subtotal
        ];
    }

    $tanggalMasuk = date('Y-m-d');
    $tanggalEstimasi = date('Y-m-d', strtotime('+' . $estimasiHari . ' days'));

    $sql = "INSERT INTO pesanan
            (id_user, jenis_pesanan, tgl_masuk, estimasi_selesai,
             alamat_antar_jemput, status_pesanan, waktu_update_status, total_harga)
            VALUES
            (:id_user, :jenis_pesanan, CURRENT_TIMESTAMP, :estimasi_selesai,
             :alamat, :status_pesanan, CURRENT_TIMESTAMP, :total_harga)
            RETURNING id_pesanan";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'id_user' => $idUser,
        'jenis_pesanan' => $jenisPesanan,
        'estimasi_selesai' => $tanggalEstimasi,
        'alamat' => $alamat,
        'status_pesanan' => 'Menunggu',
        'total_harga' => $totalHarga
    ]);

    $idPesanan = $stmt->fetchColumn();

    $sql = "INSERT INTO detail_pesanan
            (id_pesanan, id_layanan, jumlah, subtotal)
            VALUES
            (:id_pesanan, :id_layanan, :jumlah, :subtotal)";

    $stmt = $pdo->prepare($sql);

    foreach ($detailLayanan as $detail) {
        $stmt->execute([
            'id_pesanan' => $idPesanan,
            'id_layanan' => $detail['id_layanan'],
            'jumlah' => $detail['jumlah'],
            'subtotal' => $detail['subtotal']
        ]);
    }

    if ($waktuBayar == 'sekarang') {
        $statusPembayaran = 'Lunas';
        $jumlahBayar = $totalHarga;
        $sql = "INSERT INTO pembayaran
            (id_pesanan, metode_pembayaran, status_pembayaran, tgl_pembayaran, jml_bayar)
            VALUES
            (:id_pesanan, :metode_pembayaran, :status_pembayaran, CURRENT_TIMESTAMP, :jml_bayar)";
    } else {
        $statusPembayaran = 'Belum Lunas';
        $jumlahBayar = 0;
        $sql = "INSERT INTO pembayaran
            (id_pesanan, metode_pembayaran, status_pembayaran, tgl_pembayaran, jml_bayar)
            VALUES
            (:id_pesanan, :metode_pembayaran, :status_pembayaran, NULL, :jml_bayar)";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'id_pesanan' => $idPesanan,
        'metode_pembayaran' => $waktuBayar === 'sekarang' ? $metodeBayar : null,
        'status_pembayaran' => $statusPembayaran,
        'jml_bayar' => $jumlahBayar
    ]);
    $pdo->commit();

    // untuk refres mv laporan
        $pdo->exec("REFRESH MATERIALIZED VIEW mv_laporan_bulanan");
        $pdo->exec("REFRESH MATERIALIZED VIEW mv_laporan_tahunan");

    header('Location: kelola-pesanan.php?berhasil=1');
    exit;

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    die('Gagal menyimpan pesanan: ' . htmlspecialchars(
        $e->getMessage(),
        ENT_QUOTES,
        'UTF-8'
    ));
}