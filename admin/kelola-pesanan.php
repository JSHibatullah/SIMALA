<?php
$page_title = "Kelola Pesanan";
$active_page = "kelola-pesanan";

// Menghubungkan ke database 
require_once __DIR__ . '/../includes/koneksi.php';

// Daftar status pesanan
$statusList = ['Semua', 'Menunggu', 'Dijemput', 'Diproses', 'Selesai', 'Diantar', 'Diambil'];

// Mengambil filter dari URL
$filter = $_GET['status'] ?? 'Semua';
$cari = trim($_GET['cari'] ?? '');
$jenis = $_GET['jenis'] ?? '';

if (!in_array($filter, $statusList, true)) {
    $filter = 'Semua';
}

// Filter and paginate in PostgreSQL instead of transferring every order to PHP.
$kondisi = [];
$params = [];
if ($filter !== 'Semua') {
    $kondisi[] = 'status_pesanan = :status';
    $params[':status'] = $filter;
}
if ($jenis !== '') {
    $kondisi[] = 'LOWER(TRIM(jenis_pesanan)) = LOWER(TRIM(:jenis))';
    $params[':jenis'] = $jenis;
}
if ($cari !== '') {
    $kondisi[] = "(STRPOS(LOWER('LD-' || CASE
        WHEN LENGTH(kode_pesanan::text) < 3 THEN LPAD(kode_pesanan::text, 3, '0')
        ELSE kode_pesanan::text END), LOWER(:cari)) > 0
        OR STRPOS(LOWER(COALESCE(nama_pelanggan, '')), LOWER(:cari)) > 0
        OR STRPOS(LOWER(COALESCE(jenis_layanan, '')), LOWER(:cari)) > 0
        OR STRPOS(LOWER(COALESCE(jenis_pesanan, '')), LOWER(:cari)) > 0)";
    $params[':cari'] = $cari;
}
$where = $kondisi ? implode(' AND ', $kondisi) : 'TRUE';
$stmtJumlah = $pdo->prepare("SELECT status_pesanan, COUNT(*) AS jumlah,
    COUNT(*) FILTER (WHERE $where) AS cocok
    FROM v_kelola_pesanan WHERE kode_pesanan IS NOT NULL
    GROUP BY status_pesanan");
$stmtJumlah->execute($params);
$jumlah = array_fill_keys($statusList, 0);
$totalData = 0;
foreach ($stmtJumlah->fetchAll(PDO::FETCH_ASSOC) as $ringkasan) {
    $jumlah['Semua'] += (int) $ringkasan['jumlah'];
    $jumlah[$ringkasan['status_pesanan'] ?? ''] = (int) $ringkasan['jumlah'];
    $totalData += (int) $ringkasan['cocok'];
}
$batas = 10;
$totalHalaman = (int) ceil($totalData / $batas);
$halaman = max(1, min((int) ($_GET['halaman'] ?? 1), max(1, $totalHalaman)));
$offset = ($halaman - 1) * $batas;
$stmt = $pdo->prepare("SELECT * FROM v_kelola_pesanan
    WHERE kode_pesanan IS NOT NULL AND ($where)
    ORDER BY kode_pesanan DESC LIMIT :batas OFFSET :offset");
foreach ($params as $namaParam => $nilai) {
    $stmt->bindValue($namaParam, $nilai, PDO::PARAM_STR);
}
$stmt->bindValue(':batas', $batas, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$hasil = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Memanggil header dan sidebar
include 'includes/header.php';
include 'includes/sidebar.php';
?>

<main class="main-content">

    <!-- JUDUL HALAMAN -->
    <section class="judul-halaman">
        <div>
            <h1>Kelola Pesanan</h1>
            <p>Pantau pesanan dan aktivitas laundry hari ini</p>
        </div>
        <a href="tambah-pesanan.php" class="btn-tambah"><i data-lucide="plus" width="16"></i>Tambah Pesanan</a>
    </section>

    <!-- DAFTAR PESANAN -->
    <section class="kartu-pesanan">
        <div class="toolbar-pesanan">

            <!-- FILTER STATUS -->
            <div class="filter-status">
                <?php foreach ($statusList as $status): ?>
                    <a href="?status=<?= urlencode($status) ?>&cari=<?= urlencode($cari) ?>" class="<?= $filter === $status ? 'active' : '' ?>"><?= htmlspecialchars($status) ?>(<?= $jumlah[$status] ?>)</a>
                <?php endforeach; ?>
            </div>
            
            <!-- PENCARIAN PESANAN -->
            <form method="GET" class="form-cari">
                <input type="hidden" name="status" value="<?= htmlspecialchars($filter) ?>">
                <input type="text" name="cari" placeholder="Cari pesanan/pelanggan..." value="<?= htmlspecialchars($cari) ?>">
                <button type="submit">Cari</button>
            </form>
        </div>

        <!-- TABEL PESANAN -->
        <table class="tabel-pesanan">
            <thead>
                <tr>
                    <th>Kode Pesanan</th>
                    <th>Nama Pelanggan</th>
                    <th>Tanggal Masuk</th>
                    <th>Jenis Pesanan</th>
                    <th>Jenis Layanan</th>
                    <th>Status Pesanan</th>
                    <th>Detail</th>
                </tr>
            </thead>

            <tbody>
                <?php if (count($hasil) > 0): ?>
                    <?php foreach ($hasil as $p): ?>
                        <?php
                        // Membuat kode pesanan
                        $kode = 'LD-' . str_pad($p['kode_pesanan'], 3, '0', STR_PAD_LEFT);

                        // Membuat class status
                        $classStatus = 'status-' . strtolower(str_replace(' ', '-', $p['status_pesanan']));

                        // Format tanggal
                        $tanggal = date('d M Y, H.i', strtotime($p['tanggal_masuk']));
                        ?>

                        <tr>
                            <td class="kode-pesanan"> #<?= htmlspecialchars($kode) ?></td>
                            <td><?= htmlspecialchars($p['nama_pelanggan']) ?></td>
                            <td><?= htmlspecialchars($tanggal) ?></td>
                            <td><?= htmlspecialchars($p['jenis_pesanan']) ?></td>
                            <td><?= htmlspecialchars($p['jenis_layanan'] ?? '-') ?></td>
                            <td>
                                <span class="label-status <?= htmlspecialchars($classStatus) ?>"><?= htmlspecialchars($p['status_pesanan']) ?></span>
                            </td>

                            <td style="text-align: center;">
                                <a href="detail-pesanan.php?id_pesanan=<?= urlencode($p['kode_pesanan']) ?>" class="btn-detail">Lihat Detail &gt;</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="data-kosong">Pesanan tidak ditemukan.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
            </table>

            <!-- PAGINATION -->
            <?php if ($totalHalaman > 1): ?>
                <div class="pagination">

                    <?php if ($halaman > 1): ?>
                        <a href="?<?= http_build_query(['status' => $filter, 'cari' => $cari, 'halaman' => $halaman - 1]) ?>" class="page-link">&laquo; Sebelumnya</a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $totalHalaman; $i++): ?>
                        <a href="?<?= http_build_query(['status' => $filter, 'cari' => $cari, 'halaman' => $i]) ?>"class="page-link <?= ($i == $halaman) ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>

                    <?php if ($halaman < $totalHalaman): ?>
                        <a href="?<?= http_build_query(['status' => $filter, 'cari' => $cari, 'halaman' => $halaman + 1]) ?>" class="page-link">Selanjutnya &raquo;</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>
    <script>
        lucide.createIcons();
    </script>
</body>
</html>