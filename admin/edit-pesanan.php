<?php
session_start();

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'Admin') {
    header('Location: ../login.php');
    exit;
}

$page_title = "Edit Pesanan";
$active_page = "kelola-pesanan";

require_once __DIR__ . '/../includes/koneksi.php';

$id_pesanan = filter_var($_GET['id_pesanan'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id_pesanan === false) {
    http_response_code(400);
    die("ID pesanan tidak ditemukan");
}

$stmtLayanan = $pdo->query("SELECT id_layanan, jenis_layanan, harga_per_layanan, satuan
    FROM layanan
    ORDER BY jenis_layanan
");

$daftarLayanan = $stmtLayanan->fetchAll(PDO::FETCH_ASSOC);

$sql = "WITH edit_pesanan AS (
	SELECT u.nama_user, p.id_pesanan, dp.id_detail_pesanan,
        l.jenis_layanan, dp.jumlah AS berat, l.satuan, l.harga_per_layanan,
		(dp.jumlah * l.harga_per_layanan) AS subtotal
	FROM users u
	JOIN pesanan p ON p.id_user = u.id_user
	JOIN detail_pesanan dp ON dp.id_pesanan = p.id_pesanan
	JOIN layanan l ON l.id_layanan = dp.id_layanan
    WHERE p.id_pesanan = :id
    )
    SELECT * FROM edit_pesanan";

$stmt = $pdo->prepare($sql);
$stmt->execute(['id' => $id_pesanan]);
$pesanan = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$pesanan) {
    die("Pesanan tidak ditemukan");
}

$stmtCekBayar = $pdo->prepare("SELECT status_pembayaran FROM pembayaran WHERE id_pesanan = :id_pesanan");
$stmtCekBayar->execute(['id_pesanan' => $id_pesanan]);
$statusPembayaran = $stmtCekBayar->fetchColumn();

$nama_user = $pesanan[0]['nama_user'];
$total_pesanan = 0;
$satuanPerDetail = [];
foreach ($pesanan as $item) {
    $total_pesanan += (float) $item['subtotal'];
    $satuanPerDetail[(int) $item['id_detail_pesanan']] = $item['satuan'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($statusPembayaran === 'Lunas') {
            throw new Exception("Pesanan yang sudah lunas tidak dapat diubah");
        }

        $pdo->beginTransaction();
        $stmtCekBayar = $pdo->prepare("SELECT status_pembayaran FROM pembayaran WHERE id_pesanan = :id_pesanan FOR UPDATE");
        $stmtCekBayar->execute(['id_pesanan' => $id_pesanan]);
        if ($stmtCekBayar->fetchColumn() === 'Lunas') {
            throw new Exception("Pesanan yang sudah lunas tidak dapat diubah");
        }

        $id_detail = $_POST['id_detail_pesanan'] ?? [];
        $berat = $_POST['jumlah'] ?? [];

        if (!is_array($id_detail) || !is_array($berat) || count($id_detail) !== count($berat)) {
            throw new Exception("Rincian pesanan tidak valid");
        }

        $idDetailDikirim = [];
        foreach ($id_detail as $id) {
            $idValid = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($idValid === false || !array_key_exists($idValid, $satuanPerDetail) || isset($idDetailDikirim[$idValid])) {
                throw new Exception("Rincian pesanan tidak valid");
            }
            $idDetailDikirim[$idValid] = true;
        }

        if (count($idDetailDikirim) !== count($satuanPerDetail)) {
            throw new Exception("Semua rincian pesanan harus disertakan");
        }

        $stmtUpdate = $pdo->prepare(
            "UPDATE detail_pesanan dp
            SET jumlah = ?,
                subtotal = ? * (
                    SELECT harga_per_layanan FROM layanan l
                    WHERE l.id_layanan = dp.id_layanan)
            WHERE id_detail_pesanan = ? AND id_pesanan = ?"
        );

        foreach ($id_detail as $i => $id) {
            $jumlahInput = $berat[$i] ?? null;
            if (!is_scalar($jumlahInput) || !is_numeric($jumlahInput)) {
                throw new Exception("Berat/jumlah harus berupa angka");
            }

            $jumlah = (float) $jumlahInput;
            if (!is_finite($jumlah) || $jumlah <= 0) {
                throw new Exception("Berat/jumlah harus lebih dari 0");
            }

            $idValid = (int) $id;
            if (strcasecmp(trim($satuanPerDetail[$idValid]), 'pcs') === 0 && floor($jumlah) !== $jumlah) {
                throw new Exception("Jumlah layanan pcs harus berupa bilangan bulat");
            }

            $stmtUpdate->execute([$jumlah, $jumlah, $idValid, $id_pesanan]);
            if ($stmtUpdate->rowCount() !== 1) {
                throw new Exception("Rincian pesanan tidak ditemukan");
            }
        }

        $idLayananBaru = $_POST['id_layanan_baru'] ?? [];
        $jumlahBaru = $_POST['jumlah_baru'] ?? [];

        if (!is_array($idLayananBaru) || !is_array($jumlahBaru) || count($idLayananBaru) !== count($jumlahBaru)) {
            throw new Exception("Rincian layanan baru tidak valid");
        }

        $satuanLayanan = [];
        foreach ($daftarLayanan as $layanan) {
            $satuanLayanan[(int) $layanan['id_layanan']] = $layanan['satuan'];
        }

        $stmtInsert = $pdo->prepare(
            "INSERT INTO detail_pesanan (id_pesanan, id_layanan, jumlah, subtotal)
            SELECT ?, id_layanan, ?, ? * harga_per_layanan
            FROM layanan WHERE id_layanan = ?"
        );

        foreach ($idLayananBaru as $i => $id_layanan) {
            if (empty($id_layanan)) {
                continue;
            }

            $idLayananValid = filter_var($id_layanan, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($idLayananValid === false || !array_key_exists($idLayananValid, $satuanLayanan)) {
                throw new Exception("Layanan tidak ditemukan");
            }

            $jumlahInput = $jumlahBaru[$i] ?? null;
            if (!is_scalar($jumlahInput) || !is_numeric($jumlahInput)) {
                throw new Exception("Berat/jumlah harus berupa angka");
            }

            $jumlah = (float) $jumlahInput;
            if (!is_finite($jumlah) || $jumlah <= 0) {
                throw new Exception("Berat/jumlah harus lebih dari 0");
            }

            if (strcasecmp(trim($satuanLayanan[$idLayananValid]), 'pcs') === 0 && floor($jumlah) !== $jumlah) {
                throw new Exception("Jumlah layanan pcs harus berupa bilangan bulat");
            }

            $stmtInsert->execute([$id_pesanan, $jumlah, $jumlah, $idLayananValid]);
            if ($stmtInsert->rowCount() === 0) {
                throw new Exception("Layanan tidak ditemukan");
            }
        }

        // Perbarui total harga pesanan
        $stmtTotal = $pdo->prepare(
            "UPDATE pesanan
            SET total_harga = (
                SELECT COALESCE(SUM(subtotal), 0)
                FROM detail_pesanan
                WHERE id_pesanan = ?
            )
            WHERE id_pesanan = ?");

        $stmtTotal->execute([$id_pesanan, $id_pesanan]);

        // untuk refres mv laporan
        $pdo->exec("REFRESH MATERIALIZED VIEW mv_laporan_bulanan");
        $pdo->exec("REFRESH MATERIALIZED VIEW mv_laporan_tahunan");
        $pdo->commit();

        header('Location: detail-pesanan.php?id_pesanan=' . urlencode($id_pesanan));
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollback();
        }
        die("Gagal menyimpan perubahan: " . $e->getMessage());
    }
} 

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<main class="main-content halaman-edit-pesanan">
    <section class="judul-halaman">
    <div>
        <div class="judul-dengan-panah">
            <a href="detail-pesanan.php?id_pesanan=<?= urlencode($id_pesanan) ?>"
               class="btn-kembali">
                <span class="panah-kembali">&lsaquo;</span>
            </a>
            <h1>Edit Pesanan</h1>
        </div>
        <p>Perbarui informasi dan rincian pesanan pelanggan</p>
    </div>
</section>

<?php if ($statusPembayaran === 'Lunas'): ?>
    <section class="kartu-detail">
        <h3>Pesanan Sudah Lunas</h3>
        <p>Rincian pesanan tidak dapat diubah setelah pembayaran lunas.</p>
        <a href="detail-pesanan.php?id_pesanan=<?= urlencode($id_pesanan) ?>" class="edit-btn edit-cancel">Kembali ke Detail Pesanan</a>
    </section>
<?php else: ?>
    <form method="POST" onsubmit="return confirm('Apakah data sudah benar?')">
        <input type="hidden" name="id_pesanan" value="<?= htmlspecialchars($id_pesanan) ?>">
        <!-- informasi pesanan -->
        <section class="kartu-detail">
            <h3>Informasi Pesanan</h3>
            <div class="edit-info-grid">
                <div class="edit-group">
                    <label>ID Pesanan</label>
                    <input type="text" class="edit-input" value="<?= htmlspecialchars($id_pesanan) ?>" readonly>
                </div>

                <div class="edit-group">
                    <label>Nama Pelanggan</label>
                    <input type="text" class="edit-input" value="<?= htmlspecialchars($nama_user) ?>" readonly>
                </div>
            </div>
        </section>

        <!-- Detail pesanan -->
        <section class="kartu-detail">
            <h3>Detail Pesanan</h3>
            <?php foreach ($pesanan as $index => $item): ?>
                <div class="edit-item-layanan">
                    <h4>Pesanan <?= $index + 1 ?></h4>
                    <input type="hidden" name="id_detail_pesanan[]"
                        value="<?= htmlspecialchars($item['id_detail_pesanan']) ?>">

                    <div class="edit-detail-grid">
                        <div class="edit-group">
                            <label>Jenis Layanan</label>
                            <input type="text" class="edit-input" value="<?= htmlspecialchars($item['jenis_layanan']) ?>" readonly></div>

                        <div class="edit-group">
                            <label>Berat/Satuan</label>
                            <input type="number" name="jumlah[]" class="edit-input berat" value="<?= htmlspecialchars($item['satuan'] === 'pcs' ? number_format((float)$item['berat'], 0, '.', '') : number_format((float)$item['berat'], 2, '.', '')) ?>" placeholder="Masukkan berat/satuan" min="<?= $item['satuan'] === 'pcs' ? '1' : '0.01' ?>" step="<?= $item['satuan'] === 'pcs' ? '1' : '0.01' ?>" required>
                        </div>

                        <div class="edit-group">
                            <label>Satuan</label>
                            <input type="text" class="edit-input satuan" value="<?= htmlspecialchars($item['satuan']) ?>" readonly>
                        </div>

                        <div class="edit-group">
                            <label>Harga per Layanan</label>
                            <input type="text" class="edit-input" value="Rp<?= number_format((float)$item['harga_per_layanan'], 0, ',', '.') ?>" readonly>
                        </div>

                        <div class="edit-group">
                            <label>Subtotal</label>
                            <input type="text" class="edit-input harga" data-harga="<?= htmlspecialchars($item['harga_per_layanan']) ?>" value="Rp<?= number_format((float)$item['subtotal'], 0, ',', '.') ?>" readonly>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <!-- Tambah pesanan -->
            <div id="containerPesananBaru"></div>

            <button type="button" class="edit-add" id="tambahPesanan">
                <span>+</span>
                Tambah Pesanan
            </button>
        </section>

        <!-- Total keseluruhan -->
        <section class="kartu-detail">
            <div class="edit-total">
                <span>Total Keseluruhan</span>

                <strong id="totalKeseluruhan">
                    Rp<?= number_format($total_pesanan, 0, ',', '.') ?>
                </strong>
            </div>
        </section>

        <!-- Tombol aksi -->
        <section class="edit-buttons">
            <a href="detail-pesanan.php?id_pesanan=<?= urlencode($id_pesanan) ?>&from=<?= urlencode($_GET['from'] ?? 'kelola-pesanan.php') ?>" class="edit-btn edit-cancel">Batal</a>
            <button type="submit" class="edit-btn edit-save">Simpan Perubahan</button>
        </section>
    </form>
<?php endif; ?>
</main>

<?php if (isset($_GET['wajib_isi_berat']) && $_GET['wajib_isi_berat'] == '1' && $statusPembayaran !== 'Lunas') : ?>
<div class="modal-overlay aktif" id="modalWajibIsiBerat">
    <div class="modal-konfirmasi">

        <h3>Isi Berat Aktual Laundry</h3>
        <p>
            Pesanan telah masuk ke tahap Diproses.<br>
            Silakan masukkan berat aktual laundry sebelum menyimpan perubahan.
        </p>

        <button type="button" class="btn-modal-mengerti" onclick="document.getElementById('modalWajibIsiBerat').remove()">Mengerti</button>
    </div>
</div>

<?php endif; ?>

<?php if ($statusPembayaran !== 'Lunas'): ?>
<script>
//modal alert wajib isi berat sebelum diproses
const tombolTambah = document.getElementById('tambahPesanan');
const containerPesananBaru = document.getElementById('containerPesananBaru');

tombolTambah.addEventListener('click', function () {
    const jumlahPesanan = document.querySelectorAll('.edit-item-layanan').length;
    const nomorPesanan = jumlahPesanan + 1;

    const section = document.createElement('div');
    section.className = 'edit-item-layanan';

    section.innerHTML = `
        <h4>Pesanan ${nomorPesanan}</h4>

        <div class="edit-detail-grid">

            <div class="edit-group">
                <label>Jenis Layanan</label>
                <select name="id_layanan_baru[]" class="edit-input pilih-layanan" required>
                    <option value="">-- Pilih Layanan --</option>

                    <?php foreach ($daftarLayanan as $layanan): ?>
                        <option
                            value="<?= $layanan['id_layanan'] ?>"
                            data-harga="<?= $layanan['harga_per_layanan'] ?>"
                            data-satuan="<?= htmlspecialchars($layanan['satuan']) ?>"
                        >
                            <?= htmlspecialchars($layanan['jenis_layanan']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="edit-group">
                <label>Berat/Jumlah</label>
                <input type="number"
                        name="jumlah_baru[]"
                       class="edit-input berat"
                       placeholder="Masukkan berat"
                       min="0.01"
                       step="0.01" 
                       value="0.00"
                       required>
            </div>

            <div class="edit-group">
                <label>Satuan</label>
                <input type="text"
                       class="edit-input satuan-layanan"
                       placeholder="-"
                       readonly>
            </div>

            <div class="edit-group">
                <label>Harga per Layanan</label>
                <input type="text"
                       class="edit-input harga-layanan"
                       placeholder="-"
                       readonly>
            </div>

            <div class="edit-group">
                <label>Subtotal</label>
                <input type="text"
                       class="edit-input harga"
                       data-harga="0"
                       value="Rp0"
                       readonly>
            </div>

        </div>
    `;

    containerPesananBaru.appendChild(section);
});

// Saat layanan dipilih, isi harga dan satuan
document.addEventListener('change', function (event) {
    if (!event.target.classList.contains('pilih-layanan')) return;

    const select = event.target;
    const section = select.closest('.edit-item-layanan');
    const option = select.selectedOptions[0];

    const harga = parseFloat(option.dataset.harga) || 0;
    const satuan = option.dataset.satuan || '';
    const inputJumlah = section.querySelector('[name="jumlah_baru[]"]');

    if (satuan.toLowerCase() === 'pcs') {
        inputJumlah.min = '1';
        inputJumlah.step = '1';
        inputJumlah.value = '0';
        inputJumlah.placeholder = 'Masukkan jumlah pcs';
    } else {
        inputJumlah.min = '0.01';
        inputJumlah.step = '0.01';
        inputJumlah.value = '0.00';
        inputJumlah.placeholder = 'Masukkan berat';
    }

    section.querySelector('.satuan-layanan').value = satuan;

    section.querySelector('.harga-layanan').value =
        'Rp' + harga.toLocaleString('id-ID');

    section.querySelector('.harga').dataset.harga = harga;

    hitungSemua();
});

// Supaya jumlah pada section baru ikut menghitung subtotal
document.addEventListener('input', function (event) {
    if (event.target.classList.contains('berat')) {
        hitungSemua();
    }
});
</script>

<script src="assets/js/edit-pesanan.js"></script>
<?php endif; ?>