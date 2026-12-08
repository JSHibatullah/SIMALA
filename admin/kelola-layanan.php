<?php
$page_title = "Kelola Layanan";
$active_page = "kelola-layanan";

require_once __DIR__ . '/../includes/koneksi.php';

if (isset($_POST['hapus_layanan'])) {
    $id = $_POST['id_layanan'];
    if (filter_var($id, FILTER_VALIDATE_INT) !== false) {
        // Cek apakah layanan sudah digunakan dalam pesanan
        $sqlCek = "SELECT COUNT(*)
                   FROM detail_pesanan
                   WHERE id_layanan = :id";
        $stmtCek = $pdo->prepare($sqlCek);
        $stmtCek->execute([':id' => $id]);
        $jumlahPesanan = $stmtCek->fetchColumn();
        if ($jumlahPesanan > 0) {
            header("Location: kelola-layanan.php?status=dipakai");
            exit;
        } else {
            // Hapus layanan jika belum pernah digunakan
            $sqlHapus = "DELETE FROM layanan
                         WHERE id_layanan = :id";
            $stmtHapus = $pdo->prepare($sqlHapus);
            $stmtHapus->execute([':id' => $id]);
            header("Location: kelola-layanan.php?status=berhasil");
            exit;
        }
    }
}

if (isset($_POST['update_layanan'])) {
    $id = $_POST['id_layanan'];
    $jenis = trim($_POST['jenis_layanan']);
    $harga = $_POST['harga_per_layanan'];
    $satuan = $_POST['satuan'];
    $estimasi = $_POST['estimasi_hari'];
    if (
        filter_var($id, FILTER_VALIDATE_INT) !== false &&
        $jenis !== '' &&
        is_numeric($harga) &&
        $harga > 0 &&
        in_array($satuan, ['kg', 'pcs'], true) &&
        is_numeric($estimasi) &&
        (float) $estimasi > 0 &&
        (float) $estimasi == (int) $estimasi
    ) {
        $sql = "UPDATE layanan
                SET jenis_layanan = :jenis,
                    harga_per_layanan = :harga,
                    satuan = :satuan,
                    estimasi_hari = :estimasi
                WHERE id_layanan = :id";
        $stmtUpdate = $pdo->prepare($sql);
        $stmtUpdate->execute([
            ':jenis' => $jenis,
            ':harga' => $harga,
            ':satuan' => $satuan,
            ':estimasi' => (int) $estimasi,
            ':id' => $id
        ]);
        header("Location: kelola-layanan.php");
        exit;
    }
}

if (isset($_POST['tambah_layanan'])) {
    $jenis = trim($_POST['jenis_layanan']);
    $harga = $_POST['harga_per_layanan'];
    $satuan = $_POST['satuan'];
    $estimasi = $_POST['estimasi_hari'];
    if (
        $jenis !== '' &&
        is_numeric($harga) &&
        $harga > 0 &&
        in_array($satuan, ['kg', 'pcs'], true) &&
        filter_var($estimasi, FILTER_VALIDATE_INT) !== false &&
        $estimasi > 0
    ) {
        $sql = "INSERT INTO layanan
                (jenis_layanan, harga_per_layanan, satuan, estimasi_hari)
                VALUES
                (:jenis, :harga, :satuan, :estimasi)";
        $stmtTambah = $pdo->prepare($sql);
        $stmtTambah->execute([
            ':jenis' => $jenis,
            ':harga' => $harga,
            ':satuan' => $satuan,
            ':estimasi' => $estimasi
        ]);
        header("Location: kelola-layanan.php");
        exit;
    }
}

// Mengambil data layanan dari database
$query = "SELECT * FROM layanan ORDER BY id_layanan ASC";
$stmt = $pdo->prepare($query);
$stmt->execute();
$layanan = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<main class="main-content halaman-katalog">
    <section class="judul-halaman">
        <div>
            <h1>Kelola Layanan</h1>
            <p>Kelola daftar layanan dan harga laundry Si-Mala</p>
        </div>
        <button
            type="button"
            class="btn-tambah-layanan"
            id="bukaModalLayanan">
            <span>+</span> Tambah Layanan
        </button>
    </section>

    <section class="grid-layanan">
        <?php if (count($layanan) > 0) : ?>
            <?php if (isset($_GET['status'])) : ?>
            <?php if ($_GET['status'] === 'berhasil') : ?>
                <script>
                    alert('Layanan berhasil dihapus!');
                </script>
            <?php elseif ($_GET['status'] === 'dipakai') : ?>
                <script>
                    alert('Layanan tidak dapat dihapus karena sudah digunakan dalam pesanan!');
                </script>
            <?php endif; ?>
        <?php endif; ?>
        
            <?php foreach ($layanan as $data) : ?>
                <div class="kartu-layanan">
                    <h3><?= htmlspecialchars($data['jenis_layanan']) ?></h3>

                    <p class="harga-layanan">
                        <small>Rp</small>
                        <strong><?= number_format($data['harga_per_layanan'], 0, ',', '.') ?></strong>
                        <small>/<?= htmlspecialchars($data['satuan']) ?></small>
                    </p>
                    <p class="estimasi-layanan">Estimasi Selesai:
                        <?php if ($data['jenis_layanan'] == 'Xpress 6 Jam' || $data['jenis_layanan'] == 'Xpress 12 Jam') {
                            echo htmlspecialchars($data['estimasi_hari']) . ' jam';
                        } else {
                            echo htmlspecialchars($data['estimasi_hari']) . ' hari';
                        } ?>
                        </p>
                    <button
                        type="button" class="btn-pesan-layanan btn-edit-layanan"
                        data-id="<?= htmlspecialchars((string) $data['id_layanan']) ?>"
                        data-nama="<?= htmlspecialchars($data['jenis_layanan'], ENT_QUOTES, 'UTF-8') ?>"
                        data-harga="<?= htmlspecialchars((string) $data['harga_per_layanan']) ?>"
                        data-satuan="<?= htmlspecialchars($data['satuan']) ?>"
                        data-estimasi="<?= htmlspecialchars((string) $data['estimasi_hari']) ?>"
                    >
                        Edit Layanan
                    </button>
                </div>
            <?php endforeach; ?>
        <?php else : ?>
            <p>Belum ada layanan yang tersedia.</p>
        <?php endif; ?>
    </section>
</main>

<div class="modal-overlay" id="modalLayanan">
    <div class="modal-layanan">
        <div class="modal-header">
            <div>
                <h2>Tambah Layanan</h2>
                <p>Masukkan informasi layanan laundry baru.</p>
            </div>
            <button type="button"
                class="btn-tutup-modal"
                id="tutupModalLayanan">
                &times;
            </button>
        </div>
        <form method="POST">
            <div class="form-group">
                <label>Nama Layanan</label>
                <input
                    type="text"
                    name="jenis_layanan"
                    placeholder="Contoh: Cuci Setrika"
                    required>
            </div>
            <div class="form-group">
                <label>Harga</label>
                <input
                    type="number"
                    name="harga_per_layanan"
                    placeholder="Contoh: 6000"
                    min="1"
                    required>
            </div>
            <div class="form-group">
                <label>Satuan</label>
                <select name="satuan" required>
                    <option value="">Pilih Satuan</option>
                    <option value="kg">kg</option>
                    <option value="pcs">pcs</option>
                    <option value="meter">meter</option>
                </select>
            </div>
            <div class="form-group">
                <label>Estimasi Hari</label>
                <input
                    type="number"
                    name="estimasi_hari"
                    placeholder="Contoh: 3"
                    min="1"
                    required>
            </div>
            <div class="modal-footer">
                <button type="button"
                    class="btn-batal"
                    id="batalModalLayanan">
                    Batal
                </button>
                <button type="submit"
                    name="tambah_layanan"
                    class="btn-simpan">
                    Simpan Layanan
                </button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="modalEditLayanan">
    <div class="modal-layanan">
        <div class="modal-header">
            <div>
                <h2>Edit Layanan</h2>
                <p>Ubah informasi layanan laundry.</p>
            </div>
            <button type="button"
                class="btn-tutup-modal"
                id="tutupModalEdit">
                &times;
            </button>
        </div>
        <form method="POST">
            <input type="hidden" name="id_layanan" id="edit_id_layanan">
            <div class="form-group">
                <label>Nama Layanan</label>
                <input
                    type="text"
                    name="jenis_layanan"
                    id="edit_jenis_layanan"
                    required>
            </div>
            <div class="form-group">
                <label>Harga</label>
                <input
                    type="number"
                    name="harga_per_layanan"
                    id="edit_harga"
                    min="1"
                    required>
            </div>
            <div class="form-group">
                <label>Satuan</label>
                <select name="satuan" id="edit_satuan" required>
                    <option value="kg">kg</option>
                    <option value="pcs">pcs</option>
                    <option value="meter">meter</option>
                </select>
            </div>
            <div class="form-group">
                <label>Estimasi Hari</label>
                <input
                    type="number"
                    name="estimasi_hari"
                    id="edit_estimasi"
                    min="1"
                    required>
            </div>
            <div class="modal-footer">
                <button type="submit"
                    name="hapus_layanan"
                    class="btn-hapus"
                    formnovalidate
                    onclick="return confirm('Yakin ingin menghapus layanan ini?')">
                    Hapus Layanan
                </button>
                <button type="button"
                    class="btn-batal"
                    id="batalModalEdit">
                    Batal
                </button>
                <button type="submit"
                    name="update_layanan"
                    class="btn-simpan">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script src="assets/js/kelola-layanan.js"></script>

<script>
    lucide.createIcons();
</script>

</body>
</html>