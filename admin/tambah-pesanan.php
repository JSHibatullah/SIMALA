<?php

// Memulai session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Memeriksa login dan hak akses Admin
if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'Admin') {
    header('Location: ../login.php');
    exit;
}

// Koneksi dan fungsi simpan pelanggan
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/simpan-pelanggan.php';

// PROSES TAMBAH PELANGGAN MELALUI AJAX

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_pelanggan'])) {

    header('Content-Type: application/json; charset=utf-8');

    try {
        $hasil = tambahPelanggan($pdo, $_POST);

        echo json_encode([
            'success' => true,
            'message' => 'Pelanggan berhasil ditambahkan.',
            'linkWhatsApp' => $hasil['linkWhatsApp'],
            'pelanggan' => [
                'id_user' => $hasil['id_user'],
                'nama_user' => $hasil['nama_user'],
                'no_hp' => $hasil['no_hp'],
                'alamat' => $hasil['alamat']
            ]
        ]);

    } catch (InvalidArgumentException $e) {
        http_response_code(422);

        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);

    } catch (PDOException $e) {
        error_log($e->getMessage());
        http_response_code(500);

        echo json_encode([
            'success' => false,
            'message' => 'Terjadi kesalahan database saat menambahkan pelanggan.'
        ]);
    }

    exit;
}

// DATA PELANGGAN

$page_title = "Tambah Pesanan";
$active_page = "kelola-pesanan";

$queryPelanggan = "SELECT id_user, nama_user, no_hp, alamat
                   FROM users
                   WHERE LOWER(role) = 'pelanggan'
                   ORDER BY nama_user ASC";

$stmtPelanggan = $pdo->prepare($queryPelanggan);
$stmtPelanggan->execute();

$pelanggan = $stmtPelanggan->fetchAll(PDO::FETCH_ASSOC);

// DATA LAYANAN

$queryLayanan = "SELECT id_layanan, jenis_layanan, harga_per_layanan, satuan, estimasi_hari
                 FROM layanan
                 ORDER BY id_layanan ASC";

$stmtLayanan = $pdo->prepare($queryLayanan);
$stmtLayanan->execute();

$layanan = $stmtLayanan->fetchAll(PDO::FETCH_ASSOC);

$dataLayananJson = json_encode(
    $layanan,
    JSON_UNESCAPED_UNICODE |
    JSON_HEX_TAG |
    JSON_HEX_APOS |
    JSON_HEX_QUOT |
    JSON_HEX_AMP
);

// Memanggil header dan sidebar
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';

?>



<main class="main-content halaman-tambah">
    <section class="judul-halaman">
        <div>
            <div class="judul-dengan-panah">
                <a href="kelola-pesanan.php" class="btn-kembali">
                    <span class="panah-kembali">&lsaquo;</span>
                </a>
                <h1>Tambah Pesanan</h1>
            </div>
            <p>Lengkapi data pelanggan dan data pesanan</p>
        </div>
    </section>

        <section class="form-pesanan-card">
            <form id="formTambahPesanan" method="POST" action="simpan-pesanan.php">
                <input type="hidden" name="jenis_pesanan" id="jenisPesanan" value="Walk-in">
                <input type="hidden" name="layanan_json" id="layananJson">

                
                
                <div class="bagian-form">
                    <h2>Data Pelanggan</h2>

                    <div class="pelanggan-baris">
                        <div class="form-group">
                            <label for="pelanggan">Nama Pelanggan</label>

                            <select id="pelanggan" name="pelanggan" required>
                                <option value="">Pilih pelanggan</option>

                                <?php foreach ($pelanggan as $p): ?>
                                    <option
                                        value="<?= htmlspecialchars((string) $p['id_user']) ?>"
                                        data-hp="<?= htmlspecialchars($p['no_hp'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                        data-alamat="<?= htmlspecialchars($p['alamat'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($p['nama_user'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <a href="data-pelanggan.php" class="btn-tambah-pelanggan">
                            <span>+</span>
                            Tambah Pelanggan
                        </a>
                    </div>

                    <div class="pelanggan-detail">
                        <div class="form-group">
                            <label for="noHp">No HP</label>
                            <input type="text" id="noHp" name="no_hp"
                                placeholder="Nomor HP" readonly>
                        </div>

                        <div class="form-group">
                            <label for="alamat">Alamat</label>
                            <input type="text" id="alamat" name="alamat"
                                placeholder="Alamat pelanggan" readonly>
                        </div>
                    </div>
                </div>



                <hr class="garis-form">

                <div class="bagian-form">
                    <h2>Tambah Layanan</h2>
                    <div class="tabel-layanan-wrapper">
                        <table class="tabel-layanan">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Jenis Layanan</th>
                                    <th>Berat/Satuan</th>
                                    <th>Harga/Satuan</th>
                                    <th>Subtotal</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="daftarLayanan"></tbody>
                        </table>
                    </div>
                    <button type="button" id="btnTambahLayanan" class="edit-add">
                        <span>+</span>
                        Tambah Layanan
                    </button>
                </div>

                <hr class="garis-form">

                <div class="bagian-form">
                    <h2>Pembayaran</h2>
                    <div class="total-tagihan">
                        <span>Total Tagihan:</span>
                        <strong id="totalTagihan">Rp0</strong>
                    </div>

                    <div class="pilihan-pembayaran">

                        <label class="opsi-pembayaran">
                            <input type="radio" name="waktu_bayar" value="sekarang" checked>Bayar Sekarang
                        </label>

                        <label class="opsi-pembayaran">
                            <input type="radio" name="waktu_bayar" value="nanti">Bayar Nanti
                        </label>
                    </div>

                    <div class="metode-pembayaran" id="metodePembayaran">
                        <p>Metode Pembayaran</p>
                        <label>
                            <input type="radio" name="metode_bayar" value="Cash" checked>Cash
                        </label>

                        <label>
                            <input type="radio" name="metode_bayar" value="Transfer Bank">Transfer Bank
                        </label>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="kelola-pesanan.php" class="btn-batal">Batal</a>
                    <button type="submit" class="btn-simpan">Simpan Pesanan</button>
                </div>
            </form>
        </section>
    </main>

<!-- DATA LAYANAN -->
<script>
    const dataLayanan = <?= $dataLayananJson ?: '[]' ?>;
</script>

<!-- JAVASCRIPT TAMBAH PESANAN -->
<script src="assets/js/tambah-pesanan.js"></script>
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/js/tom-select.complete.min.js"></script>

</body>
</html>