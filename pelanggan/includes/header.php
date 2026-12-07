<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/pelanggan/assets/img/favicon-simala.png?v=3">
    <title>Si-Mala</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="stylesheet" href="assets/css/pelanggan.css">
    <script src="https://unpkg.com/lucide@latest"></script>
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