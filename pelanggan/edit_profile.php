<?php
require_once __DIR__ . '/cek-ganti-password.php';

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'Pelanggan') {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../includes/koneksi.php';

$id_user = $_SESSION['id_user'];
$error = '';

$query = 'SELECT nama_user, email, no_hp, alamat
          FROM users
          WHERE id_user = :id_user';
$stmt = $pdo->prepare($query);
$stmt->execute(['id_user' => $id_user]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    http_response_code(404);
    exit('Data pengguna tidak ditemukan.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');

    $user['nama_user'] = $nama;
    $user['no_hp'] = $no_hp;
    $user['alamat'] = $alamat;

    if ($nama === '') {
        $error = 'Nama wajib diisi.';
    } else {
        $update = 'UPDATE users
                   SET nama_user = :nama,
                       no_hp = :no_hp,
                       alamat = :alamat
                   WHERE id_user = :id_user';

        try {
            $stmtUpdate = $pdo->prepare($update);
            $stmtUpdate->execute([
                'nama' => $nama,
                'no_hp' => $no_hp,
                'alamat' => $alamat,
                'id_user' => $id_user,
            ]);

            $_SESSION['nama'] = $nama;

            header('Location: profile.php');
            exit;
        } catch (PDOException $exception) {
            error_log('Profile update failed: ' . $exception->getMessage());
            $error = 'Profil gagal diperbarui. Silakan coba lagi.';
        }
    }
}

$page_title = 'Edit Profil';
$active_page = 'profile';

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/sidebar.php';
?>

<main class="main-content">
    <div class="hero-content">
        <h1>Edit Profil</h1>
        <p>Perbarui informasi profil kamu</p>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <section class="edit-profile-page">
        <div class="edit-profile-header">
            <div class="edit-profile-avatar"><i data-lucide="user"></i></div>
            <div>
                <h2><?= htmlspecialchars($user['nama_user'], ENT_QUOTES, 'UTF-8') ?></h2>
                <p><?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </div>

        <form method="post" class="edit-profile-form">
            <div class="edit-form-group">
                <label for="nama">Nama Lengkap</label>
                <input type="text" id="nama" name="nama" value="<?= htmlspecialchars($user['nama_user'], ENT_QUOTES, 'UTF-8') ?>" required>
            </div>

            <div class="edit-form-group">
                <label for="email">Email</label>
                <input type="email" id="email" value="<?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?>" disabled>
                <small>Email tidak dapat diubah.</small>
            </div>

            <div class="edit-form-group">
                <label for="no_hp">Nomor HP</label>
                <input type="text" id="no_hp" name="no_hp" value="<?= htmlspecialchars($user['no_hp'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Masukkan nomor HP">
            </div>

            <div class="edit-form-group">
                <label for="alamat">Alamat</label>
                <textarea id="alamat" name="alamat" rows="4" placeholder="Masukkan alamat lengkap"><?= htmlspecialchars($user['alamat'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>

            <div class="edit-profile-actions">
                <a href="profile.php" class="secondary-button">Batal</a>
                <button type="submit" class="primary-button">Simpan Perubahan</button>
            </div>
        </form>
    </section>
</main>

<script src="assets/js/pelanggan.js"></script>
<script>
    lucide.createIcons();
</script>
</body>
</html>