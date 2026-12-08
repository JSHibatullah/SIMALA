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

// Koneksi database
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/simpan-pelanggan.php';

// ===== PROSES TAMBAH PELANGGAN =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_pelanggan'])) {

    try {
        $hasil = tambahPelanggan($pdo, $_POST);

        $_SESSION['linkWhatsApp'] = $hasil['linkWhatsApp'];
        $_SESSION['suksesPelanggan'] = 'Pelanggan berhasil ditambahkan.';

        header('Location: data-pelanggan.php?berhasil=tambah');
        exit;

    } catch (InvalidArgumentException $e) {
        $_SESSION['errorPelanggan'] = $e->getMessage();

        header('Location: data-pelanggan.php');
        exit;

    } catch (PDOException $e) {
        error_log($e->getMessage());

        $_SESSION['errorPelanggan'] = 'Terjadi kesalahan database saat menambahkan pelanggan.';

        header('Location: data-pelanggan.php');
        exit;
    }
}

// ==========================================
// TAMPIL DATA PELANGGAN
// ==========================================

$nama = $_SESSION['nama_user'] ?? 'Admin';
$page_title = "Data Pelanggan";
$active_page = "data-pelanggan";

// Jumlah pelanggan per halaman
$batas = 10;

// Mengambil kata kunci pencarian
$cari = trim($_GET['cari'] ?? '');

// Mengambil nomor halaman
$halaman = isset($_GET['halaman']) ? (int) $_GET['halaman'] : 1;

if ($halaman < 1) {
    $halaman = 1;
}

// ==========================================
// KONDISI PENCARIAN
// ==========================================

$where = "WHERE u.role = 'Pelanggan'
            AND EXISTS (
                SELECT 1 
                FROM pesanan p 
                WHERE p.id_user = u.id_user 
        )";
$params = [];

if ($cari !== '') {
    $where .= " AND (
        u.id_user::text ILIKE :id_user
        OR u.nama_user ILIKE :nama_user
        OR u.no_hp ILIKE :no_hp
        OR u.email ILIKE :email
    )";

    $keyword = "%{$cari}%";

    $params[':id_user'] = $keyword;
    $params[':nama_user'] = $keyword;
    $params[':no_hp'] = $keyword;
    $params[':email'] = $keyword;
}

// ==========================================
// MENGHITUNG HASIL PENCARIAN
// ==========================================

$sqlCount = "SELECT COUNT(*)
             FROM users u
             $where";

$stmtCount = $pdo->prepare($sqlCount);
$stmtCount->execute($params);

$totalData = (int) $stmtCount->fetchColumn();

// Menghitung jumlah halaman
$totalHalaman = (int) ceil($totalData / $batas);

if ($totalHalaman > 0 && $halaman > $totalHalaman) {
    $halaman = $totalHalaman;
}

// Menghitung posisi awal data
$offset = ($halaman - 1) * $batas;

// Mengambil data pelanggan yang pernah memaesan menggunakan subquery
$sql = "SELECT u.id_user, u.nama_user, u.no_hp, u.email, u.alamat
        FROM users u
        $where
        ORDER BY u.id_user ASC
        LIMIT :batas OFFSET :offset";

$stmt = $pdo->prepare($sql);

foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value, PDO::PARAM_STR);
}

$stmt->bindValue(':batas', $batas, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();

$pelanggan = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Memanggil header dan sidebar
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<main class="main-content halaman-pelanggan">

    <!-- Judul halaman -->
    <section class="judul-halaman">
        <div>
            <h1>Data Pelanggan</h1>
            <p>Pantau data pelanggan laundry</p>
        </div>

        <button type="button" class="btn-tambah-pelanggan" id="bukaModalPelanggan">
            <span>+</span>
            Tambah Pelanggan
        </button>
    </section>

    <!-- Tabel pelanggan -->
    <section class="kartu-tabel-pelanggan">

        <!-- Pencarian -->
        <div class="pencarian-pelanggan">
            <form method="GET" action="">
                <input
                    type="text"
                    name="cari"
                    id="cariPelanggan"
                    placeholder="Cari pelanggan..."
                    value="<?= htmlspecialchars($cari) ?>"
                >
            </form>
        </div>

        <div class="tabel-responsive">
            <table class="tabel-pelanggan" id="tabelPelanggan">
                <thead>
                    <tr>
                        <th>ID Pelanggan</th>
                        <th>Nama Pelanggan</th>
                        <th>No HP</th>
                        <th>Email</th>
                        <th>Alamat</th>
                        <th>Edit</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($pelanggan as $data) : ?>
                        <tr>
                            <td><?= 'P' . str_pad($data['id_user'], 3, '0', STR_PAD_LEFT) ?></td>
                            <td><?= htmlspecialchars($data['nama_user'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($data['no_hp'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($data['email'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($data['alamat'] ?? '-') ?></td>
                            <td>
                                <button
                                type="button"
                                class="btn-edit-pelanggan"
                                data-id="<?= htmlspecialchars($data['id_user']) ?>"
                                data-nama="<?= htmlspecialchars($data['nama_user'] ?? '', ENT_QUOTES) ?>"
                                data-nohp="<?= htmlspecialchars($data['no_hp'] ?? '', ENT_QUOTES) ?>"
                                data-email="<?= htmlspecialchars($data['email'] ?? '', ENT_QUOTES) ?>"
                                data-alamat="<?= htmlspecialchars($data['alamat'] ?? '', ENT_QUOTES) ?>">
                                Edit &gt;
                            </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (count($pelanggan) === 0): ?>
                        <tr>
                            <td colspan="6" class="data-kosong">Belum ada data pelanggan.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        <p id="pesanKosong" class="pesan-kosong" style="display: none;">
            Data pelanggan tidak ditemukan.
        </p>
        </div>

        <!-- PAGINATION -->
        <?php if ($totalHalaman > 1): ?>
            <div class="pagination">
                <?php if ($halaman > 1): ?>
                    <a href="?halaman=<?= $halaman - 1 ?>&cari=<?= urlencode($cari) ?>" class="page-link">
                        &laquo; Sebelumnya
                    </a>
                <?php endif; ?>
                <?php for ($i = 1; $i <= $totalHalaman; $i++): ?>
                    <a href="?halaman=<?= $i ?>&cari=<?= urlencode($cari) ?>"
                    class="page-link <?= ($i == $halaman) ? 'active' : '' ?>">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>
                <?php if ($halaman < $totalHalaman): ?>
                    <a href="?halaman=<?= $halaman + 1 ?>&cari=<?= urlencode($cari) ?>" class="page-link">
                        Selanjutnya &raquo;
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- MODAL TAMBAH PELANGGAN -->
    <div class="modal-overlay" id="modalPelanggan">
        <div class="modal-pelanggan">
            <div class="modal-header-pelanggan">
                <h2>Tambah Pelanggan Baru</h2>
            </div>

            <form method="POST" id="formTambahPelanggan">

                <!-- Nama Pelanggan -->
                <div class="form-pelanggan">
                    <label for="namaPelanggan">Nama Pelanggan <span>*</span></label>
                    <input type="text" id="namaPelanggan" name="nama" placeholder="Masukkan nama pelanggan baru..." required>
                </div>

                <!-- Nomor WhatsApp -->
                <div class="form-pelanggan">
                    <label for="noWhatsapp">No WhatsApp <span>*</span></label>
                    <input type="tel" id="noWhatsapp" name="no_hp" placeholder="Masukkan no WhatsApp pelanggan..." required>
                </div>

                <!-- Alamat -->
                <div class="form-pelanggan">
                    <label for="alamatPelanggan">Alamat</label>
                    <input type="text" id="alamatPelanggan" name="alamat" placeholder="Masukkan alamat pelanggan...">
                </div>

                <!-- Email -->
                <div class="form-pelanggan">
                    <label for="emailPelanggan">Email <span>*</span></label>
                    <input type="email" id="emailPelanggan" name="email" placeholder="Masukkan email pelanggan..." required>
                </div>

                <!-- Tombol -->
                <div class="aksi-modal-pelanggan">
                    <button type="button" class="btn-batal-pelanggan" id="tutupModalPelanggan">Batal</button>
                    <button type="submit" name="tambah_pelanggan" value="1" class="btn-simpan-pelanggan">Simpan dan Kirim WhatsApp</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDIT PELANGGAN -->
    <div class="modal-overlay" id="modalEditPelanggan">
        <div class="modal-pelanggan">
            <div class="modal-header-pelanggan">
                <h2>Edit Data Pelanggan</h2>
            </div>

            <form id="formEditPelanggan">

                <!-- ID Pelanggan -->
                <div class="form-pelanggan">
                    <label for="editId">ID Pelanggan</label>
                    <input type="text" id="editId" name="id" readonly>
                </div>

                <!-- Nama -->
                <div class="form-pelanggan">
                    <label for="editNama">Nama Pelanggan <span>*</span></label>
                    <input type="text" id="editNama" name="nama" required>
                </div>

                <!-- No HP -->
                <div class="form-pelanggan">
                    <label for="editNoHp">No WhatsApp <span>*</span></label>
                    <input type="tel" id="editNoHp" name="no_hp" required>
                </div>

                <!-- Email -->
                <div class="form-pelanggan">
                    <label for="editEmail">Email </label>
                    <input type="email" id="editEmail" name="email" readonly>
                </div>

                <!-- Alamat -->
                <div class="form-pelanggan">
                    <label for="editAlamat">Alamat</label>
                    <input type="text" id="editAlamat" name="alamat">
                </div>

                <!-- Tombol -->
                <div class="aksi-modal-pelanggan">
                    <button type="button" class="btn-batal-pelanggan" id="tutupModalEdit">Batal</button>
                    <button type="submit" class="btn-simpan-pelanggan">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</main>

<script src="assets/js/data-pelanggan.js"></script>
<script>
    lucide.createIcons();
</script>

<?php if (isset($_SESSION['linkWhatsApp'])) : ?>
<div class="modal-overlay" id="modalBerhasilPelanggan">
    <div class="modal-berhasil-pelanggan">

        <div class="ikon-berhasil-pelanggan">
            <i data-lucide="check-circle"></i>
        </div>

        <h2>Pelanggan Berhasil Ditambahkan!</h2>

        <p>
            Akun pelanggan berhasil dibuat.
            Silakan kirim informasi email dan password sementara
            kepada pelanggan melalui WhatsApp.
        </p>

        <div class="aksi-berhasil-pelanggan">

            <a
                href="<?= htmlspecialchars($_SESSION['linkWhatsApp'], ENT_QUOTES, 'UTF-8') ?>"
                target="_blank"
                rel="noopener noreferrer"
                class="btn-wa-pelanggan"
            >
                <i data-lucide="message-circle"></i>
                Kirim WhatsApp
            </a>

            <button
                type="button"
                class="btn-tutup-berhasil"
                onclick="document.getElementById('modalBerhasilPelanggan').remove()"
            >
                Tutup
            </button>

        </div>
    </div>
</div>

<?php
unset($_SESSION['linkWhatsApp']);
endif;
?>

</body>
</html>