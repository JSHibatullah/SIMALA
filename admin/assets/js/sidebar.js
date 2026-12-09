document.addEventListener('DOMContentLoaded', function () {
    // Menampilkan icon Lucide
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

    // Mengambil elemen hamburger dan sidebar
    const hamburger = document.getElementById('hamburger');
    const sidebar = document.querySelector('.sidebar');

    if (!hamburger || !sidebar) return;

    // Membuka dan menutup sidebar
    hamburger.addEventListener('click', function () {
        const terbuka = sidebar.classList.toggle('menu-terbuka');
        hamburger.classList.toggle('aktif', terbuka);
        hamburger.setAttribute('aria-expanded', terbuka);
        hamburger.setAttribute('aria-label', terbuka ? 'Tutup menu' : 'Buka menu');
    });

    // Menutup sidebar setelah menu dipilih pada tampilan mobile
    sidebar.querySelectorAll('.sidebar-link').forEach(function (link) {
        link.addEventListener('click', function () {
            if (window.innerWidth <= 768) {
                sidebar.classList.remove('menu-terbuka');
                hamburger.classList.remove('aktif');
                hamburger.setAttribute('aria-expanded', 'false');
            }
        });
    });
});