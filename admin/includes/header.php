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
    <?php if (basename($_SERVER['SCRIPT_NAME']) === 'tambah-pesanan.php'): ?>
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/css/tom-select.css" rel="stylesheet">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= simala_asset('dist/admin.css') ?>">
    <script src="<?= simala_asset('dist/icons.js') ?>"></script>
    <script src="assets/js/all.js"></script>
</head>
<body>
    <header class="topbar">
        <button type="button" class="hamburger" id="hamburger">
            <i data-lucide="menu"></i>
        </button>
        <div class="logo">Si-Mala</div>
    </header>
    <script src="assets/js/sidebar.js"></script>
</body>
</html>