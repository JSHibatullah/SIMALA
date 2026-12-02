<?php
$page_title = "Tambah Pesanan";
$active_page = "kelola-pesanan";

require_once __DIR__ . '/../includes/koneksi.php';

$queryPelanggan = "SELECT id_user, nama_user, no_hp, alamat
                FROM users
                WHERE LOWER(role) = 'pelanggan'
                ORDER BY nama_user ASC";

$stmtPelanggan = $pdo->prepare($queryPelanggan);
$stmtPelanggan->execute();
$pelanggan = $stmtPelanggan->fetchAll(PDO::FETCH_ASSOC);

$queryLayanan = "SELECT id_layanan, jenis_layanan, harga_per_layanan, satuan, estimasi_hari
                FROM layanan
                ORDER BY id_layanan ASC";

$stmtLayanan = $pdo->prepare($queryLayanan);
$stmtLayanan->execute();
$layanan = $stmtLayanan->fetchAll(PDO::FETCH_ASSOC);

$dataLayananJson = json_encode($layanan, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

foreach ($layanan as $data) {
    $dataLayanan[$data['id_layanan']] = [
        'nama' => $data['jenis_layanan'],
        'harga' => $data['harga_per_layanan'],
        'satuan' => $data['satuan'],
        'estimasi_hari' => $data['estimasi_hari']
    ];
}

include 'includes/header.php';
include 'includes/sidebar.php';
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
                                        <?= htmlspecialchars($p['nama_user']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="button" class="btn-tambah-pelanggan" id="btnTambahPelanggan">+ Tambah Pelanggan</button>
                    </div>

                    <div class="pelanggan-detail">
                        <div class="form-group">
                            <label for="noHp">No HP</label>
                            <input type="text" id="noHp" name="no_hp" placeholder="Nomor HP" readonly>
                        </div>

                        <div class="form-group">
                            <label for="alamat">Alamat</label>
                            <input type="text" id="alamat" name="alamat" placeholder="Alamat pelanggan" readonly>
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
                    <button type="button" id="btnTambahLayanan" class="btn-tambah-layanan">+ Tambah Layanan</button>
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
                            <input type="radio" name="metode_bayar" value="Tunai" checked>Tunai
                        </label>

                        <label>
                            <input type="radio" name="metode_bayar" value="QRIS">QRIS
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

    <script>
        const dataLayanan = <?= $dataLayananJson ?: '[]' ?>;
    </script>
    <script src="assets/js/tambah-pesanan.js"></script>
</body>
</html>