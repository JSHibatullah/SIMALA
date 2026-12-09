<?php require_once __DIR__ . '/includes/assets.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="<?= simala_asset('img/favicon-64.png') ?>">
    <title>SI-MALA - LOGIN</title>
    <link rel="preload" href="<?= simala_asset('fonts/inter-latin-variable.woff2') ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= simala_asset('dist/app.css') ?>">
    <link rel="stylesheet" href="<?= simala_asset('dist/auth.css') ?>">
</head>
<body>
    <main class="login-page flex min-h-screen flex-col lg:flex-row">
    <!-- left side -->
    <section class="login-left lg:w-1/2 relative">
        <div class="brand flex items-center gap-3">
            <span>Si-Mala</span>
        </div>

        <div class="welcoming-text">
            <h1>Laundry kamu, <br>kami bantu urus 🧺</h1>
            <p>Mulai dari penjemputan hingga<br>laundry siap kembali.</p>   
        </div>
    </section>

    <!-- right side -->
    <section class="login-right w-full lg:w-1/2 min-h-screen flex items-center justify-center" >
        <div class="login-form-container w-full">
            <div class="form-header text-center">
                <h2>Selamat Datang!</h2>
                <p>Masuk kembali ke akunmu</p>
            </div>

            <?php if (isset($_GET['pesan'])): ?>
                <p style="color: <?= ($_GET['status'] ?? '') === 'berhasil' ? 'green' : 'red' ?>; text-align:center; margin-bottom:15px;">
                    <?= htmlspecialchars($_GET['pesan'], ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <form action="proses/login_process.php" method="POST">
                <!-- email -->
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="Masukkan email kamu" required>
                </div>

                <!-- password -->
                <div class="form-group">
                    <label for="password">Kata Sandi</label>
                        <div class ="password-container">
                            <input type="password" id="password" name="password" placeholder="Masukkan kata sandi kamu" required>
                        <button type="button" id="togglePassword">
                            <i data-lucide="eye" id="iconPassword"></i>
                        </button>
                        </div>
                </div>

                <!-- option -->
                <div class="form-option">
                    <a href="lupa-password.php">Lupa Kata Sandi?</a>
                </div>

                <!-- button -->
                <button type="submit" class="login-button w-full">Masuk</button>
            </form>
            <p class="signup-text text-center">Belum punya akun?<a href="signup.php"> Daftar Sekarang</a></p>
        </div>
    </section>
</main>
<script defer src="<?= simala_asset('dist/icons.js') ?>"></script>
<script defer src="assets/js/login-signup.js"></script>
</body>
</html>