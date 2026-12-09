<?php
session_start();

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'Admin') {
    header('Location: ../login.php');
    exit;
}

session_write_close();
$refresh = ($_GET['refresh'] ?? '') === '1';
header('Cache-Control: private, no-store');
require_once '../includes/koneksi.php';
$nama = $_SESSION['nama_user'] ?? 'Admin';
$page_title = "Dashboard";
$active_page = "dashboard";

// Membaca status operasional laundry dari JSON
$fileStatus = __DIR__ . '/../includes/status_buka.json';
$statusLaundry = 'buka';

if (file_exists($fileStatus)) {
    $dataStatus = json_decode(file_get_contents($fileStatus), true);

    if (isset($dataStatus['status']) &&
        in_array($dataStatus['status'], ['buka', 'tutup'])) {
        $statusLaundry = $dataStatus['status'];
    }
}

$isLaundryBuka = ($statusLaundry === 'buka');


// CTE untuk menghitung jumlah pesanan berdasarkan status pesanannya
$sqlDashboard = "WITH dashboard AS (
    SELECT COUNT(p.id_pesanan) AS total_pesanan, 
        COUNT(p.id_pesanan) FILTER (
            WHERE p.status_pesanan ILIKE '%menunggu%') AS perlu_konfirmasi,
        COUNT(p.id_pesanan) FILTER (
            WHERE p.status_pesanan ILIKE '%diproses%'
            OR p.status_pesanan ILIKE '%dijemput%') AS sedang_dikerjakan,
        COUNT(p.id_pesanan) FILTER (
            WHERE p.status_pesanan ILIKE '%selesai%'
            OR p.status_pesanan ILIKE '%diambil'
            OR p.status_pesanan ILIKE '%diantar%') AS siap_diambil,
        COUNT(p.id_pesanan) FILTER (
            WHERE p.tgl_masuk::date = CURRENT_DATE) AS pesanan_hari_ini,
        COALESCE(SUM(p.total_harga) FILTER (
            WHERE p.tgl_masuk::date = CURRENT_DATE), 0) AS total_hari_ini
    FROM pesanan p)
    SELECT * FROM dashboard";

$stmtDashboard = $pdo->query($sqlDashboard);
$statistik = $stmtDashboard->fetch(PDO::FETCH_ASSOC);

// CTE untuk menampilkan data pesanan 
$sqlPesanan = "WITH pilihan AS (
    (SELECT id_pesanan FROM pesanan
     WHERE status_pesanan ILIKE '%menunggu%'
     ORDER BY id_pesanan ASC LIMIT 5)
    UNION
    (SELECT id_pesanan FROM pesanan
     WHERE status_pesanan ILIKE '%proses%'
     ORDER BY id_pesanan ASC LIMIT 5)
    UNION
    (SELECT id_pesanan FROM pesanan
     WHERE LOWER(TRIM(jenis_pesanan)) = 'antar-jemput'
       AND status_pesanan NOT ILIKE '%selesai%'
       AND status_pesanan NOT ILIKE '%diantar%'
       AND status_pesanan NOT ILIKE '%diambil%'
     ORDER BY id_pesanan ASC LIMIT 5)
)
SELECT p.id_pesanan, u.nama_user, p.status_pesanan AS status, p.jenis_pesanan, p.tgl_masuk,
       STRING_AGG(DISTINCT l.jenis_layanan, ', ') AS layanan,
       p.alamat_antar_jemput AS alamat_jemput
FROM pilihan
JOIN pesanan p ON p.id_pesanan = pilihan.id_pesanan
JOIN users u ON u.id_user = p.id_user
LEFT JOIN detail_pesanan dp ON dp.id_pesanan = p.id_pesanan
LEFT JOIN layanan l ON l.id_layanan = dp.id_layanan
GROUP BY p.id_pesanan, u.nama_user, p.status_pesanan, p.jenis_pesanan, p.tgl_masuk
ORDER BY p.id_pesanan ASC";

$stmtPesanan = $pdo->query($sqlPesanan);
$pesanan = $stmtPesanan->fetchAll(PDO::FETCH_ASSOC);

// FUNGSI BANTU
function kodePesanan($id) {
    return 'LD-' . str_pad($id, 3, '0', STR_PAD_LEFT);
}

function cekStatus($status, $kata) {
    return stripos((string) $status, $kata) !== false;
}

function rupiah($angka) {
    return 'Rp' . number_format((float) $angka, 0, ',', '.');
}

function formatTanggal($tanggal) {
    if (empty($tanggal)) {
        return '-';
    }
    return date('d M Y, H.i', strtotime($tanggal));
}

function warnaStatus($status) {
    if (cekStatus($status, 'menunggu')) {
        return 'status-menunggu';
    }

    if (cekStatus($status, 'dijemput')) {
        return 'status-dijemput';
    }

    if (cekStatus($status, 'diproses')) {
        return 'status-diproses';
    }

    if (cekStatus($status, 'diantar')) {
        return 'status-diantar';
    }

    if (cekStatus($status, 'diambil')) {
        return 'status-diambil';
    }

    if (cekStatus($status, 'selesai')) {
        return 'status-selesai';
    }
    return 'status-default';
}


// MENGELOMPOKKAN PESANAN
$menunggu = [];
$diproses = [];
$siap = [];
$selesai = [];
$antarJemput = [];
$pesananHariIni = [];

foreach ($pesanan as $p) {
    $status = $p['status'] ?? '';
    $jenis = $p['jenis_pesanan'] ?? '';

    // Pesanan perlu konfirmasi
    if (in_array($status, [
        cekStatus($status, 'menunggu')
    ])) {
        $menunggu[] = $p;
    }

    // Pesanan sedang dikerjakan
    elseif (in_array($status, [
        cekStatus($status, 'diproses') ||
        cekStatus($status, 'proses') 
    ])) {
        $diproses[] = $p;
    }

    // Pesanan siap diambil atau diantar
    if (in_array($status, [
        cekStatus($status, 'siap') ||
        cekStatus($status, 'diantar')
    ])) {
        $siap[] = $p;
    }

    // Pesanan selesai
    if (in_array($status, [
        cekStatus($status, 'selesai') ||
        cekStatus($status, 'diambil')
    ])) {
        $selesai[] = $p;
    }

    // Pesanan antar-jemput yang masih aktif
    if (
        strcasecmp(trim($jenis), 'Antar-Jemput') === 0 &&
        !cekStatus($status, 'selesai') &&
        !cekStatus($status, 'diantar') &&
        !cekStatus($status, 'diambil')
    ) {
        $antarJemput[] = $p;
    }
}

// DATA YANG DITAMPILKAN
$daftarMenunggu = array_slice($menunggu, 0, 5);
$daftarDiproses = array_slice($diproses, 0, 5);
$daftarAntarJemput = array_slice($antarJemput, 0, 5);
$pesananTerbaru = array_slice($pesanan, 0, 5);
if (!$refresh) {
    include 'includes/header.php';
    include 'includes/sidebar.php';
?>

<main class="main-content dashboard-admin">
    <!-- WELCOME -->
    <section class="dashboard-welcome">
        <div>
            <span class="tanggal-dashboard">
                <?= date('d F Y') ?> | 
            </span>

             <span class="jam-dashboard" id="jam-dashboard">
                <?= date('H:i:s') ?> WIB
            </span>

            <h1>Dashboard Admin</h1>
            <p>Pantau pesanan dan aktivitas laundry hari ini</p>
        </div>
    </section>

    <!-- STATUS BUKA-TUTUP LAUNDRY -->
    <section class="status-operasional <?= $isLaundryBuka ? 'buka' : 'tutup' ?>">
        <div class="status-info">
            <div class="status-icon">
                <i data-lucide="store"></i>
            </div>

            <div>
                <h3>Status Operasional Laundry</h3>
                <p>Atur apakah laundry sedang menerima pesanan.</p>
            </div>
        </div>

        <div class="status-control">
            <span class="status-badge <?= $isLaundryBuka ? 'buka' : 'tutup' ?>">
                <span class="status-dot"></span><?= $isLaundryBuka ? 'Laundry Sedang Buka' : 'Laundry Sedang Tutup' ?>
            </span>

            <form action="update-status.php" method="POST">
                <label class="switch">
                    <input type="checkbox" name="status" value="buka" <?= $isLaundryBuka ? 'checked' : '' ?> onchange="this.form.submit()">
                    <span class="slider-switch"></span>
                </label>
            </form>
        </div>
    </section>

    <?php } ob_start(); ?>
    <!-- STATISTIK -->
    <section class="dashboard-statistik" id="dashboard-statistik">
        <div class="statistik-card">
            <div class="statistik-icon kuning">
                <i data-lucide="clock"></i>
            </div>
            <div>
                <h3><?= $statistik['perlu_konfirmasi'] ?></h3>
                <p>Perlu Konfirmasi</p>
            </div>
        </div>

        <div class="statistik-card">
            <div class="statistik-icon ungu">
                <i data-lucide="washing-machine"></i>
            </div>
            <div>
                <h3><?= $statistik['sedang_dikerjakan'] ?></h3>
                <p>Sedang Dikerjakan</p>
            </div>
        </div>

        <div class="statistik-card">
            <div class="statistik-icon hijau">
                <i data-lucide="package-check"></i>
            </div>
            <div>
                <h3><?= $statistik['siap_diambil'] ?></h3>
                <p>Siap Diambil/Diantar</p>
            </div>
        </div>

        <div class="statistik-card">
            <div class="statistik-icon biru">
                <i data-lucide="shopping-bag"></i>
            </div>
            <div>
                <h3><?= rupiah($statistik['total_hari_ini']) ?></h3>
                <p>Total Pendapatan</p>
            </div>
        </div>
    </section>

    <?php
    $statistikHtml = ob_get_clean();
    if (!$refresh) echo $statistikHtml;
    ob_start();
    ?>
    <!-- AKSES CEPAT DAN KONFIRMASI -->
    <section class="dashboard-grid" id="dashboard-daftar">

        <!-- AKSES CEPAT -->
        <div class="dashboard-card akses-card">
            <div class="card-heading">
                <div>
                    <h3>Akses Cepat</h3>
                    <p>Pintasan fitur</p>
                </div>
            </div>

            <div class="akses-grid">
                <a href="tambah-pesanan.php" class="akses-item">
                    <i data-lucide="plus-circle"></i>
                    <span>Tambah Pesanan</span>
                </a>

                <a href="data-pelanggan.php" class="akses-item">
                    <i data-lucide="users"></i>
                    <span>Data Pelanggan</span>
                </a>

                <a href="kelola-layanan.php" class="akses-item">
                    <i data-lucide="shirt"></i>
                    <span>Kelola Layanan</span>
                </a>

                <a href="laporan-pesanan.php" class="akses-item">
                    <i data-lucide="file-chart-column"></i>
                    <span>Laporan Pesanan</span>
                </a>
            </div>
        </div>

        <!-- PERLU KONFIRMASI -->
        <div class="dashboard-card daftar-card">
            <div class="card-heading">
                <div>
                    <h3>Pesanan Perlu Dikerjakan</h3>
                    <p>Pesanan yang harus dikerjakan</p>
                </div>

                <a href="kelola-pesanan.php?status=Menunggu">
                    Lihat Semua →
                </a>
            </div>

            <?php if (count($daftarMenunggu) > 0): ?>
                <div class="daftar-pesanan">
                    <?php foreach ($daftarMenunggu as $p): ?>
                        <div class="daftar-item">
                            <div class="daftar-info">
                                <strong>
                                    #<?= htmlspecialchars(kodePesanan($p['id_pesanan'])) ?>
                                    - <?= htmlspecialchars($p['nama_user']) ?>
                                </strong>

                                <span>
                                    <?= htmlspecialchars($p['jenis_pesanan']) ?>
                                     ·
                                    <?= !empty($p['tgl_masuk']) 
                                        ? date('d M Y', strtotime($p['tgl_masuk'])) 
                                        : '-' ?>
                                </span>
                            </div>

                            <span class="label-status-dashboard <?= warnaStatus($p['status']) ?>">
                                <?= htmlspecialchars($p['status']) ?>
                            </span>

                            <a href="detail-pesanan.php?id_pesanan=<?= urlencode($p['id_pesanan']) ?>&from=dashboard.php" class="btn-lihat-dashboard">Detail</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="dashboard-kosong">
                    <i data-lucide="check-circle"></i>
                    <p>Tidak ada pesanan yang perlu dikonfirmasi.</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- PESANAN DIKERJAKAN DAN ANTAR JEMPUT -->
    <section class="dashboard-grid">

        <!-- SEDANG DIKERJAKAN -->
        <div class="dashboard-card daftar-card">
            <div class="card-heading">
                <div>
                    <h3>Pesanan Sedang Dikerjakan</h3>
                    <p>Pesanan yang sedang diproses</p>
                </div>
                <a href="kelola-pesanan.php?status=Diproses">Lihat Semua →</a>
            </div>

            <?php if (count($daftarDiproses) > 0): ?>
                <div class="daftar-pesanan">
                    <?php foreach ($daftarDiproses as $p): ?>
                        <div class="daftar-item">
                            <div class="daftar-info">
                                <strong>
                                    #<?= htmlspecialchars(kodePesanan($p['id_pesanan'])) ?>
                                    - <?= htmlspecialchars($p['nama_user']) ?>
                                </strong>
                                <span><?= htmlspecialchars($p['jenis_pesanan']) ?></span>
                            </div>
                            <span class="label-status-dashboard <?= warnaStatus($p['status']) ?>"><?= htmlspecialchars($p['status']) ?></span>
                            <a href="detail-pesanan.php?id_pesanan=<?= urlencode($p['id_pesanan']) ?>&from=dashboard.php" class="btn-lihat-dashboard">Detail</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="dashboard-kosong">
                    <i data-lucide="inbox"></i>
                    <p>Belum ada pesanan yang sedang dikerjakan.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- PERMINTAAN ANTAR JEMPUT -->
        <div class="dashboard-card daftar-card">
            <div class="card-heading">
                <div>
                    <h3>Permintaan Antar Jemput</h3>
                    <p>Pesanan yang harus segera dijemput</p>
                </div>

                <a href="kelola-pesanan.php?jenis=Antar-Jemput">Lihat Semua →</a>
            </div>

            <?php if (count($daftarAntarJemput) > 0): ?>
                <div class="daftar-pesanan">
                    <?php foreach ($daftarAntarJemput as $p): ?>
                        <div class="daftar-item">
                            <div class="daftar-info">
                                <strong>
                                    #<?= htmlspecialchars(kodePesanan($p['id_pesanan'])) ?>
                                    - <?= htmlspecialchars($p['nama_user']) ?>
                                </strong>

                                <span>
                                    <?= htmlspecialchars($p['jenis_pesanan']) ?>
                                     ·
                                    <?= htmlspecialchars($p['alamat_jemput']) ?>
                                </span>
                            </div>

                            <span class="label-status-dashboard <?= warnaStatus($p['status']) ?>">
                                <?= htmlspecialchars($p['status']) ?>
                            </span>
                            <a href="detail-pesanan.php?id_pesanan=<?= urlencode($p['id_pesanan']) ?>" class="btn-lihat-dashboard">Detail</a>
                        </div>
                    <?php endforeach; ?>
                </div>

            <?php else: ?>
                <div class="dashboard-kosong">
                    <i data-lucide="truck"></i>
                    <p>Tidak ada permintaan antar jemput aktif.</p>
                </div>
            <?php endif; ?>
        </div>
    </section>
<?php
$daftarHtml = ob_get_clean();
if ($refresh) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['statistik' => $statistikHtml, 'daftar' => $daftarHtml,
        'pesanan_hari_ini' => (int) $statistik['pesanan_hari_ini']], JSON_THROW_ON_ERROR);
    exit;
}
echo $daftarHtml;
?>
</main>
<script defer src="<?= simala_asset('js/dashboard-live.js') ?>"></script>
<script>
    lucide.createIcons();
    function updateJam() {
        const sekarang = new Date();
        const jam = sekarang.toLocaleTimeString('id-ID', {
            timeZone: 'Asia/Jakarta',
            hour: '2-digit',
            minute: '2-digit',
            hour12: false
        });
        document.getElementById('jam-dashboard').textContent = jam + ' WIB';
    }
    updateJam();
    setInterval(updateJam, 1000);
</script>
</body>
</html>