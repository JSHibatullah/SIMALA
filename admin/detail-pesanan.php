<?php
$page_title = "Detail Pesanan";
$active_page = "kelola-pesanan";
require_once __DIR__ . '/../includes/koneksi.php';

// Mengambil ID dari URL
$id_pesanan = $_GET['id_pesanan'] ?? '';
// Jika pesanan tidak ditemukan

if (empty($id_pesanan)) {
    die("Pesanan tidak ditemukan.");
}

$halamanKembali = $_GET['from'] ?? 'kelola-pesanan.php';

$halamanYangDiizinkan = [
    'dashboard.php',
    'kelola-pesanan.php',
    'laporan-pesanan.php'
];

if (!in_array($halamanKembali, $halamanYangDiizinkan)) {
    $halamanKembali = 'kelola-pesanan.php';
}

// Mengambil data pesanan dan pelanggan
$sql = "SELECT p.*, u.nama_user, u.no_hp, u.email, u.alamat AS alamat_pelanggan
    FROM pesanan p
    JOIN users u
        ON p.id_user = u.id_user
    WHERE p.id_pesanan = :id_pesanan
";

$stmt = $pdo->prepare($sql);
$stmt->execute(['id_pesanan' => $id_pesanan]);
$pesanan = $stmt->fetch();
if (!$pesanan) {
    die("Data pesanan dengan ID $id_pesanan tidak ditemukan.");
}

// Mengambil rincian layanan
$sqlDetail = "SELECT l.jenis_layanan, l.harga_per_layanan, l.satuan, d.jumlah, d.subtotal
    FROM detail_pesanan d
    JOIN layanan l
        ON d.id_layanan = l.id_layanan
    WHERE d.id_pesanan = :id_pesanan
";

$stmtDetail = $pdo->prepare($sqlDetail);
$stmtDetail->execute(['id_pesanan' => $id_pesanan]);
$detailLayanan = $stmtDetail->fetchAll();

// Mengambil informasi pembayaran
$sqlBayar = "SELECT p.id_pesanan, p.total_harga, pm.tgl_pembayaran as tanggal_bayar,  
            pm.metode_pembayaran, pm.status_pembayaran, pm.jml_bayar
            FROM pesanan p
            LEFT JOIN pembayaran pm ON pm.id_pesanan = p.id_pesanan
            WHERE p.id_pesanan = :id_pesanan";

$stmtBayar = $pdo->prepare($sqlBayar);
$stmtBayar->execute(['id_pesanan' => $id_pesanan]);
$pembayaran = $stmtBayar->fetch();

// Cek status pembayaran
$pesananSudahLunas = ($pembayaran['status_pembayaran'] === 'Lunas');

$pesan = '';

// Simpan pembayaran
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['metode_pembayaran'], $_POST['jml_dibayar'])) {
    $metode = $_POST['metode_pembayaran'] ?? '';
    $jml_bayar = $_POST['jml_dibayar'] ?? '';

    try {
        $metodeValid = ['Cash', 'Transfer Bank'];
        if (!in_array($metode, $metodeValid, true)) {
            throw new Exception("Metode pembayaran tidak valid");
        }

        if (!is_numeric($jml_bayar) || (float) $jml_bayar <= 0) {
            throw new Exception("Jumlah pembayaran harus lebih dari ");
        }

        $totalTagihan = (float) $pembayaran['total_harga'];
        $jumlahBayar = (float) $jml_bayar;

        $stmtCek = $pdo->prepare("SELECT id_pembayaran, status_pembayaran 
                            FROM pembayaran WHERE id_pesanan = :id_pesanan");
        $stmtCek->execute(['id_pesanan' => $id_pesanan]);
        $pembayaranLama = $stmtCek->fetch(PDO::FETCH_ASSOC);

        if ($pembayaranLama && $pembayaranLama['status_pembayaran'] === 'Lunas') {
            throw new Exception("Pembayaran sudah lunas");
        }

        if ($pembayaranLama) {
            // Jika pesanan belum lunas, konfirmasi menjadi lunas
            $sqlUpdate = "UPDATE pembayaran 
                SET metode_pembayaran = :metode_pembayaran,
                    status_pembayaran = 'Lunas', 
                    tgl_pembayaran = CURRENT_TIMESTAMP,
                    jml_bayar = :jml_bayar
                WHERE id_pesanan = :id_pesanan";
            $stmtUpdate = $pdo->prepare($sqlUpdate);
            $stmtUpdate->execute([
                'metode_pembayaran' => $metode,
                'jml_bayar' => $jumlahBayar,
                'id_pesanan' => $id_pesanan]);
            
            header("Location: detail-pesanan.php?id_pesanan=" . urlencode($id_pesanan) . "&from=" . urldecode($halamanKembali));
            exit;
        } else {
            $sqlInsert = "INSERT INTO pembayaran (
                id_pesanan, metode_pembayaran, status_pembayaran,
                tgl_pembayaran, jml_bayar
                ) VALUES (
                    :id_pesanan, :metode_pembayaran, 'Lunas',
                    CURRENT_TIMESTAMP, :jml_dibayar)";
            $stmtInsert = $pdo->prepare($sqlInsert);
            $stmtInsert->execute([
                'id_pesanan' => $id_pesanan,
                'metode_pembayaran' => $metode,
                'jml_dibayar' => $jml_bayar
            ]);

            header("Location: detail-pesanan.php?id_pesanan=" . urlencode($id_pesanan) . "&from=" . urldecode($halamanKembali));
            exit;
        }
    } catch (Exception $e) {
        $pesan = "Gagal memperbarui pembayaran: " . $e->getMessage();
    }
}

//lanjut proses lewat button 
if (isset($_POST['lanjut_proses'])){
    $status_skrg = ucfirst(strtolower(trim($pesanan['status_pesanan'])));

    if ($pesanan['jenis_pesanan'] === 'Antar-Jemput'){
        $urutan_status = ['Menunggu', 'Dijemput', 'Diproses', 'Selesai', 'Diantar'];
    } else{
        $urutan_status = ['Menunggu', 'Diproses', 'Selesai', 'Diambil'];
    }
    
    $posisi = array_search($status_skrg, $urutan_status);
    
    if ($posisi !== false && isset($urutan_status[$posisi + 1])){
        $status_baru = $urutan_status[$posisi + 1];

        $sudahLunas = ($pembayaran['status_pembayaran']??'') === 'Lunas';
        if(in_array($status_baru, ['Diantar', 'Diambil']) && !$sudahLunas ){
             $pesan = "Pesanan belum dapat diantar karena pembayaran belum lunas. Silakan konfirmasi pembayaran terlebih dahulu.";
        } else{
            try {
                 // penggunaan trigger untuk update pada kolom waktu_update_status secara otomatis
                $sqlUpdate = "UPDATE pesanan SET status_pesanan = :status WHERE id_pesanan = :id_pesanan";
                $stmtUpdate = $pdo->prepare($sqlUpdate);
                $stmtUpdate->execute([
                    'status' => $status_baru,
                    'id_pesanan' => $id_pesanan
                ]);

                $halamanKembali = $_POST['from'] ?? 'kelola-pesanan.php';

                if($pesanan['jenis_pesanan'] === 'Antar-Jemput' && $status_skrg === 'Dijemput' && $status_baru === 'Diproses'){
                    header(
                        "Location: edit-pesanan.php?id_pesanan=" .
                        urlencode($id_pesanan) .
                        "&from=" . urlencode($halamanKembali) .
                        "&wajib_isi_berat=1"
                    );
                    exit;
                }

                // Selain kondisi tersebut, kembali ke Detail Pesanan
                header(
                    "Location: detail-pesanan.php?id_pesanan=" .
                    urlencode($id_pesanan) .
                    "&from=" . urlencode($halamanKembali)
                );
                exit;

            } catch (PDOException $e) {
                $pesan = "Gagal memperbarui status pesanan: " .
                         $e->getMessage();
            }
        }


    } else{
        $pesan = "Pesanan sudah mencapai proses terakhir";
    }
}

//kirim notif wa
$noHpWA = preg_replace('/\D/', '', $pesanan['no_hp'] ?? '');

if (substr($noHpWA, 0, 1) === '0') {
    $noHpWA = '62' . substr($noHpWA, 1);
}

$namaPelanggan = $pesanan['nama_user'];
$sudahLunas = ($pembayaran['status_pembayaran']?? '') === 'Lunas';

if ($sudahLunas){
$pesanWA = "Halo Kak {$namaPelanggan}, 
Kami dari Klin-Klin Laundry ingin menginformasikan bahwa pesanan laundry Kakak telah selesai diproses. 
Terima kasih!"; 

} else{
$pesanWA = "Halo Kak {$namaPelanggan}, 
Kami dari Klin-Klin Laundry ingin menginformasikan bahwa pesanan laundry Kakak telah selesai diproses. 
Kalau boleh tahu untuk pembayaran, Kakak ingin menggunakan metode pembayaran apa ya, Kak?

    1. Cash
    2. Transfer Bank

Silakan informasikan metode pembayaran yang diinginkan. Terima kasih!";
}

$linkWA = "https://wa.me/{$noHpWA}?text=" . urlencode($pesanWA);

include 'includes/header.php';
include 'includes/sidebar.php';

?>

<main class="main-content halaman-detail">
    <!-- Judul halaman -->
    <section class="judul-halaman">
        <div>
            <div class="judul-dengan-panah">
                <a href="<?= htmlspecialchars($halamanKembali) ?>"
                    class="btn-kembali">
                    <span class="panah-kembali">&lsaquo;</span>
                </a>

                <h1>
                    Detail Pesanan #<?= htmlspecialchars($pesanan['id_pesanan']) ?>
                </h1>
            </div>
            <p>Pantau pesanan dan aktivitas laundry hari ini</p>
        </div>
    </section>

    <!-- Informasi pelanggan -->
    <section class="kartu-pelanggan">
        <div class="foto-pelanggan">
            <span>
                <?= strtoupper(substr($pesanan['nama_user'], 0, 1)) ?>
            </span>
        </div>

        <div class="data-pelanggan">
            <h3>
                <?= htmlspecialchars($pesanan['nama_user']) ?>
                <span>|</span>
                <?= htmlspecialchars($pesanan['no_hp']) ?>
            </h3>

            <p>
                <?= htmlspecialchars($pesanan['jenis_pesanan']) ?>
                <span>•</span>
                <?= !empty($pesanan['tgl_masuk'])
                    ? date('Y-m-d H.i', strtotime($pesanan['tgl_masuk'])) : '-' ?>
            </p>
        </div>
    </section>

    <!-- Bagian progress dan pembayaran -->
    <div class="detail-grid">
        <!-- Progress pesanan -->
        <section class="kartu-detail">
            <h3>Progress Pesanan</h3>
            <?php 
                if ($pesanan['jenis_pesanan'] === 'Antar-Jemput'){
                    $tahapan = ['Menunggu', 'Dijemput', 'Diproses', 'Selesai', 'Diantar'];
                } else{
                    $tahapan = ['Menunggu', 'Diproses', 'Selesai', 'Diambil'];
                }

                $status = $pesanan['status_pesanan'];

                // Menentukan posisi progress berdasarkan status
                $progressAktif = array_search($status, $tahapan);

                // Jika status tidak ditemukan
                if ($progressAktif === false) {
                    $progressAktif = 0;
                }

                $sudahLunas = ($pembayaran['status_pembayaran'] ?? '') === 'Lunas';
                $bolehLanjut = true;

                if($status === 'Selesai' && !$sudahLunas){
                    $bolehLanjut = false;
                }
            ?>
            
            <div class="progress-pesanan">
                <?php foreach ($tahapan as $index => $namaTahapan) : ?>
                    <div class="progress-item
                        <?= $index < $progressAktif ? 'selesai' : '' ?>
                        <?= $index === $progressAktif ? 'aktif' : '' ?>">

                        <div class="progress-lingkaran">
                            <?php if ($index < $progressAktif): ?>
                                <i data-lucide="check"></i>
                            <?php elseif ($index === $progressAktif): ?>
                                <span></span>
                            <?php else: ?>
                                <span></span>
                            <?php endif; ?>
                        </div>

                        <span>
                            <?= htmlspecialchars($namaTahapan) ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if (!$bolehLanjut) : ?>
            <button
                type="button"
                class="btn-lanjut-proses btn-disabled"
                onclick="document.getElementById('modalPembayaranBelumLunas').classList.add('aktif')"
            >
                Lanjut Proses →
            </button>

            <?php else : ?>
            <form method="POST">
                 <input type="hidden" name="from" value="<?= htmlspecialchars($halamanKembali) ?>">
                <button
                    type="submit"
                    name="lanjut_proses"
                    class="btn-lanjut-proses"
                >
                    Lanjut Proses →
                </button>
            </form>
            <?php endif; ?>

            <?php if ($status === 'Selesai') : ?>
                <a href="<?= htmlspecialchars($linkWA) ?>"
                target="_blank"
                rel="noopener noreferrer"
                class="btn-kirim-wa">
                    <i data-lucide="message-circle"></i>
                    Kirim Notifikasi WhatsApp
                </a>
            <?php endif; ?>

        </section>

        <!-- Pembayaran -->
        <section class="kartu-detail">
            <div class="judul-kartu">
                <h3>Pembayaran</h3>

                <span class="<?= strtolower($pembayaran['status_pembayaran'] ?? 'belum lunas') === 'lunas' ? 'status-lunas' : 'status-belum-lunas' ?>">
                    <?= htmlspecialchars($pembayaran['status_pembayaran'] ?? 'Belum Lunas') ?>
                </span>
            </div>

            <div class="baris-info">
                <span>Total</span>
                <strong>
                    Rp<?= number_format((float)($pembayaran['total_harga'] ?? 0), 0, ',', '.') ?>
                </strong>
            </div>

            <div class="baris-info">
                <span>Tanggal Bayar</span>
                <strong><?= !empty($pembayaran['tanggal_bayar'])
                            ? date('Y-m-d H.i', strtotime($pembayaran['tanggal_bayar'])) : '-'?>
                </strong>
            </div>

            <div class="baris-info">
                <span>Metode Pembayaran</span>
                <strong><?= ($pembayaran['status_pembayaran'] ?? '') === 'Lunas'
                            ? htmlspecialchars($pembayaran['metode_pembayaran'] ?? '-')
                            : '-' ?>
                </strong>
            </div>

            <?php if (!$sudahLunas): ?>
                <button type="button" class="btn-kelola-pembayaran" id="bukaModalPembayaran">
                    Kelola Pembayaran
                </button>
            <?php else: ?>
                <button type="button" class="btn-kelola-pembayaran" disabled>
                    Pembayaran Sudah Lunas
                </button>
            <?php endif; ?>
        </section>

        <!-- Rincian layanan -->
        <section class="kartu-detail">
            <h3>Rincian Layanan</h3>

            <?php foreach ($detailLayanan as $layanan): ?>
                <div class="item-layanan">
                    <div class="info-layanan">
                        <strong>
                            <?= htmlspecialchars($layanan['jenis_layanan']) ?>
                        </strong>

                        <span>
                            <?= $layanan['satuan'] === 'pcs'
                                ? number_format((float) $layanan['jumlah'], 0, '.', '')
                                : number_format((float) $layanan['jumlah'], 2, '.', '') ?>
                            <?= htmlspecialchars($layanan['satuan']) ?> x Rp
                            <?= number_format((float)$layanan['harga_per_layanan'], 0, ',', '.') ?>
                        </span>
                    </div>

                    <strong>
                        Rp<?= number_format((float)($layanan['subtotal'] ?? 0), 0, ',', '.') ?>
                    </strong>
                </div>

            <?php endforeach; ?>

            <div class="total-bayar">
                <strong>Total Bayar</strong>
                <strong>
                    Rp<?= number_format((float)($pesanan['total_harga'] ?? 0), 0, ',', '.') ?>
                </strong>
            </div>

            <?php if ($pesananSudahLunas) : ?>
                <button type="button" id="btnKelolaPesanan" class="btn-kelola-pembayaran">
                    Kelola Rincian Pesanan
                </button>
            <?php else : ?>
                <a href="edit-pesanan.php?id_pesanan=<?= $id_pesanan ?>"
                class="btn-kelola-pembayaran">
                    Kelola Rincian Pesanan
                </a>
            <?php endif; ?>
        </section>

        <!-- Informasi berdasarkan jenis pesanan -->
        <section class="kartu-detail kartu-info-pesanan">

            <?php if ($pesanan['jenis_pesanan'] === 'Antar-Jemput') : ?>

                <h3>Informasi Pengantaran</h3>

                <div class="baris-info">
                    <span>Alamat</span>
                    <strong><?= htmlspecialchars($pesanan['alamat_antar_jemput']) ?></strong>
                </div>

                <div class="baris-info">
                    <span>Jadwal Jemput</span>
                    <strong>
                        <?= !empty($pesanan['tgl_penjemputan'])
                            ? date('Y-m-d H.i', strtotime($pesanan['tgl_penjemputan']))
                            : '-' ?>
                    </strong>
                </div>

                <div class="baris-info">
                    <span>Estimasi Antar</span>
                    <strong><?= htmlspecialchars($pesanan['estimasi_selesai'] ?? '-') ?></strong>
                </div>

            <?php else : ?>

                <h3>Informasi Pesanan</h3>

                <div class="baris-info">
                    <span>Tanggal Masuk</span>
                    <strong><?= !empty($pesanan['tgl_masuk'])
                                ? date('Y-m-d H.i', strtotime($pesanan['tgl_masuk'])) : '-'  ?></strong>
                </div>

                <div class="baris-info">
                    <span>Estimasi Selesai</span>
                    <strong><?= htmlspecialchars($pesanan['estimasi_selesai']??'-') ?></strong>
                </div>

            <?php endif; ?>
        </section>

    </div>
    
    <!-- MODAL PESANAN SUDAH LUNAS -->
    <?php if ($pesananSudahLunas) : ?>
        <div class="modal-overlay" id="modalPembayaranLunas">
            <div class="modal-konfirmasi">
                <div class="ikon-peringatan">
                    <i data-lucide="alert-circle"></i>
                </div>

                <h3>Pesanan Sudah Lunas</h3>

                <p>
                    Pesanan tidak dapat diedit karena pembayaran sudah lunas.
                    Jika ingin menambahkan pesanan silakan membuat pesanan baru
                </p>

                <button type="button" class="btn-modal-mengerti" id="btnMengertiLunas">
                    Mengerti
                </button>
            
            </div>
        </div>
    <?php endif; ?>

     <!-- MODAL ALERT PEMBAYARAN HRS LUNAS -->
    <div class="modal-overlay" id="modalPembayaranBelumLunas">
        <div class="modal-konfirmasi">
            <div class="ikon-peringatan">
                <i data-lucide="alert-circle"></i>
            </div>

            <h3>Pembayaran Belum Lunas</h3>

            <p>
                Pesanan belum dapat dilanjutkan karena pembayaran belum lunas.<br>
                Silakan kirimkan pesan konfirmasi pembayaran ke pelanggan terlebih dahulu.
            </p>

            <button
                type="button"
                class="btn-modal-mengerti"
                onclick="document.getElementById('modalPembayaranBelumLunas').classList.remove('aktif')"
            >
                Mengerti
            </button>
        </div>
    </div>

    <!-- MODAL KELOLA PEMBAYARAN -->
    <div class="modal-overlay"
        id="modalPembayaran"
        data-total="<?= (int) $pesanan['total_harga'] ?>">

        <div class="modal-pembayaran">

            <!-- Judul modal -->
            <div class="modal-header">
                <h2>Kelola Pembayaran</h2>
            </div>

            <form id="formPembayaran" method="POST">

                <!-- Ringkasan pesanan -->
                <div class="ringkasan-pembayaran">
                    <h4>Rincian Pesanan</h4>

                    <div class="ringkasan-grid">
                        <div>
                            <span>Kode Pesanan</span>
                            <strong>
                                #<?= htmlspecialchars($pesanan['id_pesanan']) ?>
                            </strong>
                        </div>

                        <div>
                            <span>Nama Pelanggan</span>
                            <strong>
                                <?= htmlspecialchars($pesanan['nama_user']) ?>
                            </strong>
                        </div>

                        <div>
                            <span>Total Tagihan</span>
                            <strong>
                                Rp<?= number_format((float)($pesanan['total_harga'] ?? 0), 0, ',', '.') ?>
                            </strong>
                        </div>

                    </div>
                </div>

                <!-- Metode pembayaran -->
                <div class="form-modal">
                    <label class="label-modal">Metode Pembayaran</label>

                    <div class="pilihan-metode">

                        <label>
                            <input type="radio" name="metode_pembayaran"
                                value="Cash" checked>
                            <span>Cash</span>
                        </label>

                        <label>
                            <input type="radio" name="metode_pembayaran"
                                value="Transfer Bank">
                            <span>Transfer Bank</span>
                        </label>

                    </div>
                </div>

                <!-- Jumlah pembayaran -->
                <div class="form-modal">
                    <label for="jumlahDibayar" class="label-modal">
                        Jumlah Dibayar
                    </label>

                    <div class="input-rupiah">
                        <span>Rp</span>

                        <input
                            type="number"
                            id="jumlahDibayar"
                            name="jml_dibayar"
                            min="1"
                            max="<?= (int) $pesanan['total_harga'] ?>"
                            value="<?= (int) $pesanan['total_harga'] ?>"
                            required
                        >
                    </div>

                    <small id="pesanPembayaran" class="pesan-pembayaran"></small>
                </div>

                <!-- Tombol modal -->
                <div class="modal-actions">

                    <button type="button" class="btn-modal-batal"
                            id="tutupModalPembayaran">
                        Batal
                    </button>

                    <button type="submit" class="btn-modal-simpan">
                        Simpan Pembayaran
                    </button>

                </div>

            </form>

        </div>
    </div>
</main>

<script src="assets/js/detail-pesanan.js"></script>

</body>
</html>