<aside class="sidebar">
    <nav class="sidebar-menu">
        <a href="dashboard.php" class="sidebar-link <?= $active_page === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
        <a href="pesanan.php" class="sidebar-link <?= $active_page === 'pesanan' ? 'active' : '' ?>">Pesanan Saya</a>
        <a href="katalog.php" class="sidebar-link <?= $active_page === 'katalog' ? 'active' : '' ?>">Katalog Layanan</a>
        <a href="antar_jemput.php" class="sidebar-link <?= $active_page === 'antar_jemput' ? 'active' : '' ?>">Pesan Antar-Jemput</a>

        <div class="sidebar-logout">
            <form action="../logout.php" method="POST">
                <button type="submit" class="btn-logout">
                    <i data-lucide="log-out"></i>
                    <span>Logout</span>
                </button>
            </form>
        </div>
    </nav>
</aside>
<div class="sidebar-overlay" id="sidebarOverlay"></div>