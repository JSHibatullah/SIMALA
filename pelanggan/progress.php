<?php
require_once __DIR__ . '/cek-ganti-password.php';
date_default_timezone_set('Asia/Jakarta');

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'Pelanggan') {
    header('Location: ../login.php');
    exit;
}

require_once '../includes/koneksi.php';

$id_user = $_SESSION['id_user'];
$id_pesanan = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id_pesanan) {
    header('Location: pesanan.php');
    exit;
}

// Ambil data pesanan milik pelanggan yang sedang login
$query = "SELECT
            id_pesanan,
            id_user,
            jenis_pesanan,
            tgl_masuk,
            tgl_penjemputan,
            estimasi_selesai,
            alamat_antar_jemput,
            status_pesanan,
            waktu_update_status,
            total_harga,
            review,
            catatan_review
          FROM pesanan
          WHERE id_pesanan = :id_pesanan
          AND id_user = :id_user";

$stmt = $pdo->prepare($query);
$stmt->execute([
    'id_pesanan' => $id_pesanan,
    'id_user' => $id_user
]);

$pesanan = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$pesanan) {
    die("Pesanan tidak ditemukan.");
}

// PROSES SIMPAN REVIEW
$review_berhasil = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_review'])) {

    $review = $_POST['review'] ?? '';
    $catatan_review = trim($_POST['catatan_review'] ?? '');

    if (!in_array($review, ['Sesuai', 'Tidak Sesuai'], true)) {
        die('Pilihan review tidak valid.');
    }

    if (!in_array(strtolower($pesanan['status_pesanan']), ['diantar', 'diambil'], true)) {
        die('Pesanan belum selesai.');
    }

    $queryReview = "UPDATE pesanan
                    SET review = :review,
                        catatan_review = :catatan_review
                    WHERE id_pesanan = :id_pesanan
                    AND id_user = :id_user
                    AND review IS NULL";

    $stmtReview = $pdo->prepare($queryReview);

    $stmtReview->execute([
        'review' => $review,
        'catatan_review' => $catatan_review !== '' ? $catatan_review : null,
        'id_pesanan' => $id_pesanan,
        'id_user' => $id_user
    ]);

    if ($stmtReview->rowCount() > 0) {
        $review_berhasil = true;

        // Perbarui data pesanan agar review langsung tampil
        $pesanan['review'] = $review;
        $pesanan['catatan_review'] = $catatan_review;
    } else {
        die('Review gagal disimpan atau pesanan sudah memiliki review.');
    }
}

$waktu_status = !empty($pesanan['waktu_update_status']) ? date('d M Y, H.i', strtotime($pesanan['waktu_update_status'])) : '-';

// Ambil detail pesanan
$queryDetail = "SELECT
                    l.jenis_layanan,
                    l.harga_per_layanan,
                    l.satuan,
                    dp.jumlah,
                    dp.subtotal
                FROM detail_pesanan dp
                JOIN layanan l
                    ON dp.id_layanan = l.id_layanan
                WHERE dp.id_pesanan = :id_pesanan";

$stmtDetail = $pdo->prepare($queryDetail);
$stmtDetail->execute(['id_pesanan' => $id_pesanan]);
$detail_layanan = $stmtDetail->fetchAll(PDO::FETCH_ASSOC);

// Format tanggal
$formatTanggal = function ($tanggal) {
    if (empty($tanggal)) {
        return '-';
    }

    $waktu = new DateTime($tanggal);
    $waktu->setTimezone(new DateTimeZone('Asia/Jakarta'));

    return $waktu->format('d M Y, H.i');
};

// Format rupiah
$formatRupiah = function ($angka) {
    return 'Rp' . number_format((float)$angka, 0, ',', '.');
};

// Status pesanan
$status = strtolower($pesanan['status_pesanan']);

$status_label = [
    'menunggu' => 'Menunggu',
    'dijemput' => 'Dijemput',
    'diproses' => 'Diproses',
    'selesai' => 'Selesai',
    'diantar' => 'Diantar',
    'diambil' => 'Diambil'
];

$status_text = $status_label[$status] ?? ucfirst($status);

// Menentukan posisi prjenisogress
$jenis_pesanan = strtolower(trim($pesanan['jenis_pesanan']));

$is_antar_jemput = ($jenis_pesanan === 'antar-jemput');

if ($is_antar_jemput) {

    //antar jemput
    $steps = [
        'Menunggu',
        'Dijemput',
        'Diproses',
        'Selesai',
        'Diantar'
    ];

    $progress_status = [
        'menunggu' => 0,
        'dijemput' => 1,
        'diproses' => 2,
        'selesai' => 3,
        'diantar' => 4
    ];

} else {

    // walk in
    $steps = [
        'Menunggu',
        'Diproses',
        'Selesai',
        'Diambil'
    ];

    $progress_status = [
        'menunggu' => 0,
        'diproses' => 1,
        'selesai' => 2,
        'diambil' => 3
    ];
}

$active_step = $progress_status[$status] ?? 0;

$page_title = "Progress Pesanan";
$active_page = "pesanan";

$halamanKembali = $_GET['from'] ?? 'pesanan';
$linkKembali = ($halamanKembali === 'dashboard') ? 'dashboard.php' : 'pesanan.php';

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<main class="main-content page-content pickup-page">

    <div class="pickup-page-header">
        <a href="<?= $linkKembali ?>" class="pickup-back">
            <i data-lucide="chevron-left"></i>
        </a>

        <div class="pickup-title">
            <h1>Progress Pesanan</h1>
            <p>Pantau pesanan dan aktivitas laundry kamu</p>
        </div>
    </div>

    <div class="detail-container">

        <!-- PROGRESS PESANAN -->
        <section class="detail-card">

            <h2>Kode Pesanan: #LD-<?= str_pad($pesanan['id_pesanan'], 3, '0', STR_PAD_LEFT) ?></h2>

            <div class="progress-timeline">

                <?php foreach ($steps as $index => $step): ?>

                    <?php
                    $step_class = '';

                    if ($index < $active_step) {
                        $step_class = 'completed';
                    } elseif ($index === $active_step) {
                        $step_class = 'current';
                    }
                    ?>

                    <div class="progress-step <?= $step_class ?>">

                        <div class="progress-circle">
                            <?php if ($index < $active_step): ?>
                                <i data-lucide="check"></i>
                            <?php else: ?>
                                <span></span>
                            <?php endif; ?>
                        </div>

                        <h3><?= htmlspecialchars($step) ?></h3>

                        <?php if ($index === $active_step): ?>
                            <small><?= htmlspecialchars($waktu_status) ?></small>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

            </div>

            <div class="detail-current-status">
                Status pesanan:
                <strong><?= htmlspecialchars($status_text) ?></strong>
            </div>
        </section>

             <!-- TOMBOL REVIEW -->
        <?php if (in_array($status, ['diantar', 'diambil'], true)): ?>
            <?php if (empty($pesanan['review'])): ?>
                <button type="button" id="btnReview" class="btn-review">
                    <i data-lucide="message-square-text"></i>
                    Berikan Review
                </button>

            <?php else: ?>
                <button type="button" id="btnLihatReview" class="btn-review">
                    <i data-lucide="eye"></i>
                    Lihat Review
                </button>
            <?php endif; ?>
        <?php endif; ?>
       


        <!-- RINCIAN LAYANAN -->
        <section class="detail-card">

            <div class="detail-card-heading">
                <h2>Rincian Layanan</h2>
            </div>

            <div class="detail-service-list">

                <?php if (count($detail_layanan) > 0): ?>
                    <?php foreach ($detail_layanan as $item): ?>
                        <div class="detail-service-item">
                            <div class="detail-service-info">
                                <h3><?= htmlspecialchars($item['jenis_layanan']) ?></h3>
                                <p>
                                    <?= rtrim(rtrim(number_format((float)$item['jumlah'], 2, '.', ''), '0'), '.') ?>
                                    <?= htmlspecialchars($item['satuan']) ?>
                                    x
                                    <?= $formatRupiah($item['harga_per_layanan']) ?>
                                </p>
                            </div>
                            <strong><?= $formatRupiah($item['subtotal']) ?></strong>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>Belum ada rincian layanan.</p>
                <?php endif; ?>
            </div>

            <div class="detail-total">
                <h3>Total Bayar</h3>
                <strong>
                    <?= $formatRupiah($pesanan['total_harga']) ?>
                </strong>
            </div>
        </section>

        <!-- INFORMASI PENGANTARAN -->
        <section class="detail-card">

            <h2>Informasi Pengantaran</h2>

            <div class="detail-info-list">

                <div class="detail-info-item">
                    <span>Alamat</span>

                    <strong>
                        <?= htmlspecialchars($pesanan['alamat_antar_jemput'] ?: '-') ?>
                    </strong>
                </div>

                <div class="detail-info-item">
                    <span>Jadwal Jemput</span>

                    <strong>
                        <?= $formatTanggal($pesanan['tgl_penjemputan']) ?>
                    </strong>
                </div>

                <div class="detail-info-item">
                    <span>Estimasi Selesai</span>

                    <strong>
                        <?= $formatTanggal($pesanan['estimasi_selesai']) ?>
                    </strong>
                </div>

            </div>

        </section>

    </div>
</main>

<!-- ===================================== -->
<!-- MODAL BERIKAN REVIEW -->
<!-- ===================================== -->

<div id="modalReview" class="modal-review">

    <div class="modal-review-content">

        <h3>Review Pesanan</h3>

        <p>Apakah hasil laundry sudah sesuai dengan harapan kamu?</p>

        <form method="POST">

            <label>
                <input
                    type="radio"
                    name="review"
                    value="Sesuai"
                    required
                >
                Sesuai
            </label>

            <label>
                <input
                    type="radio"
                    name="review"
                    value="Tidak Sesuai"
                    required
                >
                Tidak sesuai
            </label>

            <label for="catatanReview">
                Catatan (opsional)
            </label>

            <textarea
                name="catatan_review"
                id="catatanReview"
                placeholder="Tuliskan pengalaman/keluhan kamu..."
            ></textarea>

            <div class="modal-review-actions">

                <button type="button" id="tutupReview">
                    Batal
                </button>

                <button type="submit" name="kirim_review">
                    Kirim Review
                </button>

            </div>

        </form>

    </div>

</div>

<!-- ===================================== -->
<!-- MODAL LIHAT REVIEW -->
<!-- ===================================== -->

<div id="modalLihatReview" class="modal-review">

    <div class="modal-lihat-review">

        <div class="review-header">
            <div class="review-icon">
                <i data-lucide="message-square-text"></i>
            </div>

            <h3>Review Pesanan</h3>
            <p>Terima kasih sudah memberikan penilaian!</p>
        </div>

        <div class="review-body">

            <span class="review-label">Penilaian kamu</span>

            <div class="review-result <?= $pesanan['review'] === 'Sesuai' ? 'review-sesuai' : 'review-tidak-sesuai' ?>">
                <i data-lucide="<?= $pesanan['review'] === 'Sesuai' ? 'check-circle' : 'alert-circle' ?>"></i>

                <?= $pesanan['review'] === 'Sesuai' ? 'Sudah sesuai' : 'Belum sesuai' ?>
            </div>

            <span class="review-label">Catatan</span>

            <div class="review-note">
                <?= !empty($pesanan['catatan_review'])
                    ? nl2br(htmlspecialchars($pesanan['catatan_review']))
                    : 'Tidak ada catatan tambahan.' ?>
            </div>

        </div>

        <div class="review-footer">
            <button type="button" id="tutupLihatReview">
                Tutup
            </button>
        </div>

    </div>

</div>

<script src="assets/js/pelanggan.js?v=<?= filemtime(__DIR__ . '/assets/js/pelanggan.js') ?>"></script>

<script>
    lucide.createIcons();
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    // Modal Berikan Review
    const btnReview = document.getElementById('btnReview');
    const modalReview = document.getElementById('modalReview');
    const tutupReview = document.getElementById('tutupReview');

    if (btnReview && modalReview) {
        btnReview.addEventListener('click', function () {
            modalReview.style.display = 'flex';
        });
    }

    if (tutupReview && modalReview) {
        tutupReview.addEventListener('click', function () {
            modalReview.style.display = 'none';
        });
    }

    // Tutup modal jika klik area luar
    if (modalReview) {
        modalReview.addEventListener('click', function (e) {
            if (e.target === modalReview) {
                modalReview.style.display = 'none';
            }
        });
    }

});

// MODAL LIHAT REVIEW
const btnLihatReview = document.getElementById('btnLihatReview');
const modalLihatReview = document.getElementById('modalLihatReview');
const tutupLihatReview = document.getElementById('tutupLihatReview');

if (btnLihatReview && modalLihatReview) {
    btnLihatReview.addEventListener('click', function () {
        modalLihatReview.style.display = 'flex';
    });
}

if (tutupLihatReview && modalLihatReview) {
    tutupLihatReview.addEventListener('click', function () {
        modalLihatReview.style.display = 'none';
    });
}

if (modalLihatReview) {
    modalLihatReview.addEventListener('click', function (e) {
        if (e.target === modalLihatReview) {
            modalLihatReview.style.display = 'none';
        }
    });
}
</script>



</body>
</html>
