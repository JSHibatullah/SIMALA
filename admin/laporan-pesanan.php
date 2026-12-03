<?php
use Dompdf\Dompdf;
use Dompdf\Options;

$page_title = "Laporan Pesanan";
$active_page = "laporan-pesanan";

require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../vendor/autoload.php';

// ==========================================
// 1. FILTER LAPORAN
// ==========================================

$tanggalHariIni = date('Y-m-d');
$tanggalMulai = $_GET['mulai'] ?? date('Y-m-01');
$tanggalSampai = $_GET['sampai'] ?? $tanggalHariIni;

$jenisPesanan = $_GET['jenis'] ?? 'Semua';
$status = $_GET['status'] ?? 'Semua';
$cari = trim($_GET['cari'] ?? '');

$statusList = [
    'Semua',
    'Menunggu',
    'Dijemput',
    'Diproses',
    'Siap Diambil',
    'Diantar',
    'Diambil',
    'Selesai'
];

$jenisList = [
    'Semua',
    'Walk-in',
    'Antar-Jemput'
];

// Validasi filter
if (!in_array($jenisPesanan, $jenisList, true)) {
    $jenisPesanan = 'Semua';
}

if (!in_array($status, $statusList, true)) {
    $status = 'Semua';
}

// Validasi tanggal
$formatTanggal = function ($tanggal) {
    $date = DateTime::createFromFormat('!Y-m-d', $tanggal);

    return $date && $date->format('Y-m-d') === $tanggal;
};

if (!$formatTanggal($tanggalMulai)) {
    $tanggalMulai = date('Y-m-01');
}

if (!$formatTanggal($tanggalSampai)) {
    $tanggalSampai = $tanggalHariIni;
}

if ($tanggalMulai > $tanggalSampai) {
    [$tanggalMulai, $tanggalSampai] = [$tanggalSampai, $tanggalMulai];
}


// ==========================================
// 2. MEMBUAT KONDISI FILTER SQL
// ==========================================

$where = [
    "tanggal_waktu::date BETWEEN :mulai AND :sampai"
];

$params = [
    ':mulai' => $tanggalMulai,
    ':sampai' => $tanggalSampai
];

if ($jenisPesanan !== 'Semua') {
    $where[] = "jenis_pesanan = :jenis";
    $params[':jenis'] = $jenisPesanan;
}

if ($status !== 'Semua') {
    $where[] = "status_pesanan = :status";
    $params[':status'] = $status;
}

if ($cari !== '') {
    $where[] = "(CAST(id_pesanan AS TEXT) ILIKE :cari
        OR nama_user ILIKE :cari)";

    $params[':cari'] = "%$cari%";
}

$whereSQL = implode(' AND ', $where);

// ==========================================
// 3. QUERY DATA PESANAN
// ==========================================

$sqlDasar = " 
    FROM v_laporan_pesanan 
    WHERE $whereSQL
";

$sqlData = "
    SELECT
        id_pesanan,
        jenis_pesanan,
        status_pesanan,
        total_harga,
        tanggal_waktu,
        nama_user,
        layanan,
        pendapatan,
        status_pembayaran
    $sqlDasar
    ORDER BY tanggal_waktu DESC, id_pesanan DESC
";

// ==========================================
// 4. EXPORT LAPORAN CSV
// ==========================================

if (isset($_GET['export']) && $_GET['export'] === 'csv') {

    $stmtExport = $pdo->prepare($sqlData);
    $stmtExport->execute($params);

    $dataExport = $stmtExport->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: text/csv; charset=UTF-8');

    header(
        'Content-Disposition: attachment; filename="laporan-pesanan-' .
        date('Y-m-d') . '.csv"'
    );

    // BOM agar karakter terbaca baik di Excel
    echo "\xEF\xBB\xBF";

    $output = fopen('php://output', 'w');

    fputcsv($output, [
        'ID Pesanan',
        'Tanggal Masuk',
        'Nama Pelanggan',
        'Jenis Pesanan',
        'Jenis Layanan',
        'Total Harga',
        'Status Pesanan',
        'Status Pembayaran'
    ], ';', '"', '');

    foreach ($dataExport as $row) {
        fputcsv($output, [
            $row['id_pesanan'],
            $row['tanggal_waktu'],
            $row['nama_user'],
            $row['jenis_pesanan'],
            $row['layanan'],
            'Rp' . number_format((float)$row['total_harga'], 0, ',', '.'),
            $row['status_pesanan'],
            $row['status_pembayaran']
        ], ';', '"', '');
    }

    fclose($output);
    exit;
}

// ==========================================
// export pdf
// ==========================================

if (isset($_GET['export']) && $_GET['export'] === 'pdf'){
    $options = new \Dompdf\Options();
    $options->set('isRemoteEnabled', true);

    $dompdf = new \Dompdf\Dompdf($options);

    // Ambil data transaksi sesuai filter
    $stmtExport = $pdo->prepare($sqlData);
    $stmtExport->execute($params);
    $dataExport = $stmtExport->fetchAll(PDO::FETCH_ASSOC);

    // HTML laporan PDF
    $html = '
    <html>
    <head>
        <style>
            body {
                font-family: Arial, sans-serif;
                font-size: 11px;
            }

            h2 {
                text-align: center;
                margin-bottom: 20px;
            }

            table {
                width: 100%;
                border-collapse: collapse;
            }

            th, td {
                border: 1px solid #999;
                padding: 7px;
                text-align: left;
            }

            th {
                background-color: #5687B5;
                color: white;
            }
        </style>
    </head>
    <body>
        <h2>LAPORAN PESANAN SI-MALA</h2>

        <table>
            <thead>
                <tr>
                    <th>ID Pesanan</th>
                    <th>Tanggal</th>
                    <th>Nama Pelanggan</th>
                    <th>Jenis Pesanan</th>
                    <th>Layanan</th>
                    <th>Total Harga</th>
                    <th>Status Pesanan</th>
                    <th>Status Pembayaran</th>
                </tr>
            </thead>
            <tbody>';

    // Data pesanan dimasukkan di sini
    foreach ($dataExport as $row) {
        $html .= '
            <tr>
                <td>' . htmlspecialchars($row['id_pesanan']) . '</td>
                <td>' . htmlspecialchars($row['tanggal_waktu']) . '</td>
                <td>' . htmlspecialchars($row['nama_user']) . '</td>
                <td>' . htmlspecialchars($row['jenis_pesanan']) . '</td>
                <td>' . htmlspecialchars($row['layanan']) . '</td>
                <td>Rp ' . number_format($row['total_harga'], 0, ',', '.') . '</td>
                <td>' . htmlspecialchars($row['status_pesanan']) . '</td>
                <td>' . htmlspecialchars($row['status_pembayaran']) . '</td>
            </tr>';
    }

    $html .= '
            </tbody>
        </table>
    </body>
    </html>';

    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'landscape');
    $dompdf->render();

    // Bersihkan output buffer sebelum mengirim PDF
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    $dompdf->stream(
        'laporan-pesanan-' . date('Y-m-d') . '.pdf',
        ['Attachment' => true]
    );

    exit;
}

// ==========================================
// 5. MENGAMBIL RINGKASAN STATISTIK
// ==========================================
$tglMulai = new DateTime($tanggalMulai);
$tglSampai = new DateTime($tanggalSampai);

$jumlahHari = $tglMulai->diff($tglSampai)->days + 1;
$jumlahBulan = (($tglSampai->format('Y') - $tglMulai->format('Y')) * 12) +
            ($tglSampai->format('n') - $tglMulai->format('n')) + 1;

if ($cari !== '') {
    $sumberRingkasan = 'view';
} elseif ($jumlahHari <= 7) {
    $sumberRingkasan = 'view';
} elseif ($jumlahBulan >= 12) {
    $sumberRingkasan = 'tahunan';
} else {
    $sumberRingkasan = 'bulanan';
}

if ($sumberRingkasan === 'view') {
    $sqlRingkasan = "
        SELECT COUNT(*) AS total_pesanan,

            COUNT(*) FILTER (
                WHERE LOWER(status_pesanan)
                IN ('selesai', 'diambil')
            ) AS pesanan_selesai,

            COUNT(*) FILTER (
                WHERE LOWER(status_pesanan)
                IN (
                    'dijemput',
                    'diproses',
                    'diantar',
                    'siap diambil',
                    'sedang diproses',
                    'siap diantar'
                )
            ) AS dalam_proses,

            COALESCE(SUM(pendapatan), 0) AS total_pendapatan
            $sqlDasar
        ";

    $paramsRingkasan = $params;
} else {
    // menentukan MV yg digugnakan
    $namaMV = ($sumberRingkasan === 'tahunan') ? 'mv_laporan_tahunan' : 'mv_laporan_bulanan';

    // filter tanggal
    $whereMV = [
        "tanggal BETWEEN :mulai AND :sampai"
    ];

    $paramsRingkasan = [
        ':mulai' => $tanggalMulai,
        ':sampai' => $tanggalSampai
    ];

    // Filter jenis pesanan
    if ($jenisPesanan !== 'Semua') {
        $whereMV[] = "jenis_pesanan = :jenis";
        $paramsRingkasan[':jenis'] = $jenisPesanan;
    }

    // Filter status pesanan
    if ($status !== 'Semua') {
        $whereMV[] = "status_pesanan = :status";
        $paramsRingkasan[':status'] = $status;
    }
    $whereMVSQL = implode(' AND ', $whereMV);

    $sqlRingkasan = "
        SELECT COALESCE(SUM(total_pesanan), 0) AS total_pesanan,

            COALESCE(SUM(total_pesanan) FILTER (
                WHERE LOWER(TRIM(status_pesanan)) IN ('selesai', 'diambil')
                ), 0) as pesanan_selesai,
            
            COALESCE(SUM(total_pesanan) FILTER (
                WHERE LOWER(TRIM(status_pesanan))
                IN (
                    'dijemput',
                    'diproses',
                    'diantar',
                    'siap diambil',
                    'sedang diproses',
                    'siap diantar'
                )
            ), 0) AS dalam_proses,

            COALESCE(SUM(total_pendapatan), 0) AS total_pendapatan
            FROM $namaMV
            WHERE $whereMVSQL
        ";
}

$stmtRingkasan = $pdo->prepare($sqlRingkasan);
$stmtRingkasan->execute($paramsRingkasan);
$ringkasan = $stmtRingkasan->fetch(PDO::FETCH_ASSOC);

// ==========================================
// 6. PAGINATION
// ==========================================

$perHalaman = 5;
$sqlCount = "
    SELECT COUNT(*)
    $sqlDasar
";

$stmtCount = $pdo->prepare($sqlCount);
$stmtCount->execute($params);
$totalData = (int) $stmtCount->fetchColumn();
$totalHalaman = max(
    1,
    (int) ceil($totalData / $perHalaman)
);

$halaman = max(1, (int) ($_GET['halaman'] ?? 1));
$halaman = min($halaman, $totalHalaman);
$offset = ($halaman - 1) * $perHalaman;

// ==========================================
// 7. MENGAMBIL DATA SESUAI HALAMAN
// ==========================================

$stmtData = $pdo->prepare(
    $sqlData . " LIMIT :limit OFFSET :offset"
);

foreach ($params as $key => $value) {
    $stmtData->bindValue($key, $value);
}

$stmtData->bindValue(':limit', $perHalaman, PDO::PARAM_INT);
$stmtData->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmtData->execute();
$pesanan = $stmtData->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// 8. FORMAT TANGGAL INDONESIA
// ==========================================

function tanggalIndonesia($tanggal, $denganJam = false)
{
    if (empty($tanggal)) {
        return '-';
    }

    $bulan = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember'
    ];

    $waktu = strtotime($tanggal);
    $hasil = date('d', $waktu) . ' ' .
        $bulan[(int) date('n', $waktu)] . ' ' .
        date('Y', $waktu);
    if ($denganJam) {
        $hasil .= ', ' . date('H.i', $waktu);
    }
    return $hasil;
}

include 'includes/header.php';
include 'includes/sidebar.php';

// ==========================================
// 9. URL PAGINATION
// ==========================================

function urlHalaman($nomor)
{
    $query = $_GET;
    $query['halaman'] = $nomor;

    return '?' . http_build_query($query);
}

// cek tombol Tampilkan Laporan sudah ditekan
$laporanDitampilkan = isset($_GET['tampilkan']);
?>

<main class="main-content halaman-laporan">
    <section class="judul-halaman">
        <div>
            <h1>Laporan Pesanan</h1>
            <p>
                Rekap dan pantau seluruh transaksi laundry
            </p>
        </div>
    </section>

    <!-- =====================================
         FILTER LAPORAN
    ====================================== -->
    <section class="filter-laporan">
        <div class="judul-filter">
            <i data-lucide="filter"></i>
            <h3>Filter Laporan</h3>
        </div>

        <form method="GET" class="form-filter-laporan">
            <div class="filter-group">
                <label for="mulai">Periode Laporan</label>
                <div class="input-filter">
                    <i data-lucide="calendar"></i>
                    <input
                        type="date"
                        name="mulai"
                        id="mulai"
                        value="<?= htmlspecialchars($tanggalMulai) ?>"
                        required
                    >
                </div>
            </div>

            <div class="filter-group">
                <label for="sampai">Sampai Tanggal</label>
                <div class="input-filter">
                    <i data-lucide="calendar"></i>
                    <input
                        type="date"
                        name="sampai"
                        id="sampai"
                        value="<?= htmlspecialchars($tanggalSampai) ?>"
                        required
                    >
                </div>
            </div>

            <div class="filter-group">
                <label for="jenis">Jenis Pesanan</label>
                <select name="jenis" id="jenis">
                    <?php foreach ($jenisList as $item): ?>
                        <option
                            value="<?= htmlspecialchars($item) ?>"
                            <?= $jenisPesanan === $item ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($item) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label for="status">Status</label>
                <select name="status" id="status">
                    <?php foreach ($statusList as $item): ?>
                        <option
                            value="<?= htmlspecialchars($item) ?>"
                            <?= $status === $item ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($item) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <input type="hidden" name="cari" value="<?= htmlspecialchars($cari) ?>">
            <input type="hidden" name="tampilkan" value="1">
            <button type="submit" class="btn-tampilkan">
                <i data-lucide="chart-no-axes-column"></i>
                Tampilkan Laporan
            </button>
        </form>
    </section>

    <!-- =====================================
         KARTU RINGKASAN
    ====================================== -->
    

    <?php if ($laporanDitampilkan): ?>

    <div class="periode-ringkasan">
        <i data-lucide="calendar-days"></i>

        <span>
            Periode Laporan:
            <strong>
                <?= tanggalIndonesia($tanggalMulai) ?>
                -
                <?= tanggalIndonesia($tanggalSampai) ?>
            </strong>
        </span>
    </div>

    <section class="laporan-statistik">
        <div class="statistik-card">
            <div class="statistik-icon icon-pesanan">
                <i data-lucide="shopping-bag"></i>
            </div>
            <div>
                <p>Total Pesanan</p>
                <h2>
                    <?= number_format($ringkasan['total_pesanan'], 0, ',', '.') ?>
                </h2>
            </div>
        </div>

        <div class="statistik-card">
            <div class="statistik-icon icon-selesai">
                <i data-lucide="check-circle"></i>
            </div>
            <div>
                <p>Pesanan Selesai</p>
                <h2>
                    <?= number_format($ringkasan['pesanan_selesai'], 0, ',', '.') ?>
                </h2>
            </div>
        </div>

        <div class="statistik-card">
            <div class="statistik-icon icon-proses">
                <i data-lucide="clock"></i>
            </div>
            <div>
                <p>Dalam Proses</p>
                <h2>
                    <?= number_format($ringkasan['dalam_proses'], 0, ',', '.') ?>
                </h2>
            </div>
        </div>


        <div class="statistik-card">
            <div class="statistik-icon icon-pendapatan">
                <i data-lucide="wallet"></i>
            </div>
            <div>
                <p>Total Pendapatan</p>
                <h2 class="angka-pendapatan">
                    Rp<?= number_format($ringkasan['total_pendapatan'], 0, ',', '.') ?>
                </h2>
            </div>
        </div>
    </section>

    
    <div class="tombol-export">

        <a href="?<?= http_build_query(array_merge($_GET, ['export' => 'pdf'])) ?>"
        class="btn-export btn-pdf">
            <i data-lucide="file-text"></i>
            Export PDF
        </a>

        <a href="?<?= http_build_query(array_merge($_GET, ['export' => 'csv'])) ?>"
        class="btn-export btn-csv">
            <i data-lucide="file-spreadsheet"></i>
            Export CSV
        </a>

    </div>

    

    <!-- =====================================
         RIWAYAT TRANSAKSI
    ====================================== -->
    <section class="riwayat-transaksi">
        <div class="judul-riwayat">
            <div class="judul-riwayat-text">
                <i data-lucide="list"></i>
                <h3>Riwayat Transaksi</h3>
            </div>

            <form method="GET" class="form-cari-riwayat">
                <input type="hidden" name="tampilkan" value="1">

                <input type="hidden" name="mulai"
                       value="<?= htmlspecialchars($tanggalMulai) ?>">
                <input type="hidden" name="sampai"
                       value="<?= htmlspecialchars($tanggalSampai) ?>">
                <input type="hidden" name="jenis"
                       value="<?= htmlspecialchars($jenisPesanan) ?>">
                <input type="hidden" name="status"
                       value="<?= htmlspecialchars($status) ?>">
                <i data-lucide="search"></i>
                
                <input type="text" name="cari" placeholder="Cari nama pelanggan atau kode pesanan..." value="<?= htmlspecialchars($cari) ?>">
                <button type="submit">Cari</button>
            </form>
        </div>

        <!-- TABEL TRANSAKSI -->
        <div class="table-responsive">
            <table class="tabel-riwayat">
                <thead>
                    <tr>
                        <!-- <th>Tanggal & Waktu</th> -->
                        <th>Kode Pesanan</th>
                        <th>Nama Pelanggan</th>
                        <th>Jenis Pesanan</th>
                        <th>Layanan</th>
                        <th>Total Harga</th>
                        <th>Status Pesanan</th>
                        <th>Status Pembayaran</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (count($pesanan) > 0): ?>
                        <?php
                        $tanggalTerakhir = '';
                        ?>
                        <?php foreach ($pesanan as $p): ?>
                            <?php
                            $tanggalGrup = date(
                                'Y-m-d',
                                strtotime($p['tanggal_waktu'])
                            );
                            $statusClass = strtolower(
                                preg_replace(
                                    '/[^a-z0-9]+/i',
                                    '-',
                                    $p['status_pesanan']
                                )
                            );
                            $bayarClass = strtolower(
                                preg_replace(
                                    '/[^a-z0-9]+/i',
                                    '-',
                                    $p['status_pembayaran']
                                )
                            );
                            ?>

                            <!-- PEMISAH TANGGAL -->
                            <?php if ($tanggalGrup !== $tanggalTerakhir): ?>
                                <tr class="baris-tanggal">
                                    <td colspan="9">
                                        <div class="tanggal-grup">
                                            <i data-lucide="calendar-days"></i>
                                            <span>
                                                <?= tanggalIndonesia($p['tanggal_waktu']) ?>
                                            </span>
                                        </div>
                                    </td>
                                </tr>

                                <?php
                                $tanggalTerakhir = $tanggalGrup;
                                ?>

                            <?php endif; ?>

                            <!-- DATA PESANAN -->
                            <tr>
                                <!-- <td>
                                    <?= tanggalIndonesia(
                                        $p['tanggal_waktu'],
                                        true
                                    ) ?>
                                </td> -->
                                <td class="kode-laporan">
                                    #LD-<?= htmlspecialchars($p['id_pesanan']) ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($p['nama_user']) ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars($p['jenis_pesanan']) ?>
                                </td>
                                <td class="kolom-layanan">
                                    <span title="<?= htmlspecialchars($p['layanan']) ?>">
                                        <?= htmlspecialchars($p['layanan']) ?>
                                    </span>
                                </td>
                                <td class="harga-laporan">
                                    Rp<?= number_format(
                                        $p['total_harga'],
                                        0,
                                        ',',
                                        '.'
                                    ) ?>
                                </td>
                                <td>
                                    <span class="badge-laporan status-<?= htmlspecialchars($statusClass) ?>">
                                        <?= htmlspecialchars($p['status_pesanan']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge-laporan bayar-<?= htmlspecialchars($bayarClass) ?>">
                                        <?= htmlspecialchars($p['status_pembayaran']) ?>
                                    </span>
                                </td>
                                <td>
                                    <a
                                        href="detail-pesanan.php?id_pesanan=<?= urlencode($p['id_pesanan']) ?>&from=laporan-pesanan.php"
                                        class="btn-detail-laporan"
                                    >
                                        
                                        Detail > 
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="laporan-kosong">
                                <i data-lucide="inbox"></i>
                                <p>Data transaksi tidak ditemukan.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- =====================================
             PAGINATION
        ====================================== -->
        <div class="pagination-laporan">
            <p>
                Menampilkan
                <?= $totalData > 0 ? $offset + 1 : 0 ?>
                -
                <?= min($offset + $perHalaman, $totalData) ?>
                dari
                <?= $totalData ?>
                data
            </p>

            <div class="pagination-tombol">
                <?php if ($halaman > 1): ?>
                    <a href="<?= htmlspecialchars(urlHalaman($halaman - 1)) ?>"
                       class="btn-page">
                        <i data-lucide="chevron-left"></i>
                    </a>
                <?php endif; ?>
                <?php
                $awal = max(1, $halaman - 2);
                $akhir = min($totalHalaman, $halaman + 2);
                ?>
                <?php if ($awal > 1): ?>
                    <a href="<?= htmlspecialchars(urlHalaman(1)) ?>"
                       class="btn-page">1</a>
                    <?php if ($awal > 2): ?>
                        <span>...</span>
                    <?php endif; ?>
                <?php endif; ?>
                <?php for ($i = $awal; $i <= $akhir; $i++): ?>
                    <a
                        href="<?= htmlspecialchars(urlHalaman($i)) ?>"
                        class="btn-page <?= $halaman === $i ? 'active' : '' ?>"
                    >
                        <?= $i ?>
                    </a>
                <?php endfor; ?>

                <?php if ($akhir < $totalHalaman): ?>
                    <?php if ($akhir < $totalHalaman - 1): ?>
                        <span>...</span>
                    <?php endif; ?>
                    <a href="<?= htmlspecialchars(urlHalaman($totalHalaman)) ?>"
                       class="btn-page">
                        <?= $totalHalaman ?>
                    </a>
                <?php endif; ?>
                <?php if ($halaman < $totalHalaman): ?>
                    <a href="<?= htmlspecialchars(urlHalaman($halaman + 1)) ?>"
                       class="btn-page">
                        <i data-lucide="chevron-right"></i>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <?php endif ?>
</main>
<script>
    lucide.createIcons();
</script>
</body>
</html>
