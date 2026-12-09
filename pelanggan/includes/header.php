<?php require_once __DIR__ . '/../../includes/assets.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="<?= simala_asset('img/favicon-64.png') ?>">
    <title>Si-Mala</title>
    <link rel="preload" href="<?= simala_asset('fonts/inter-latin-variable.woff2') ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= simala_asset('dist/app.css') ?>">

    <link rel="stylesheet" href="<?= simala_asset('dist/pelanggan.css') ?>">
    <script src="<?= simala_asset('dist/icons.js') ?>"></script>
</head>
<body>
    <header class="topbar">
        <button type="button" class="hamburger" id="hamburger">
            <i data-lucide="menu"></i>
        </button>

        <div class="logo">Si-Mala</div>

        <a href="profile.php" class="profile">
            <div class="profile-icon">
                <i data-lucide="user"></i>
            </div>

            <div class="profile-details">
                <span class="profile-name">
                    <?= htmlspecialchars($_SESSION['nama'] ?? 'Pelanggan', ENT_QUOTES, 'UTF-8') ?>
                </span>
                <span class="profile-role">Customer</span>
            </div>
        </a>
    </header>