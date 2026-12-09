lucide.createIcons();

// Tampilkan atau sembunyikan password
const password = document.getElementById('password');
const togglePassword = document.getElementById('togglePassword');
let iconPassword = document.getElementById('iconPassword');

if (password && togglePassword && iconPassword) {
    togglePassword.addEventListener('click', function () {
        iconPassword = document.getElementById('iconPassword');
        if (password.type === 'password') {
            password.type = 'text';
            iconPassword.setAttribute('data-lucide', 'eye-off');
        } else {
            password.type = 'password';
            iconPassword.setAttribute('data-lucide', 'eye');
        }

        lucide.createIcons();
    });
}

// Tampilkan atau sembunyikan konfirmasi password
const konfirmasiPassword = document.getElementById('konfirmasi_password');
const toggleKonfirmasiPassword = document.getElementById('toggleKonfirmasiPassword');
let iconKonfirmasiPassword = document.getElementById('iconKonfirmasiPassword');

if (konfirmasiPassword && toggleKonfirmasiPassword && iconKonfirmasiPassword) {
    toggleKonfirmasiPassword.addEventListener('click', function () {
        iconKonfirmasiPassword = document.getElementById('iconKonfirmasiPassword');
        if (konfirmasiPassword.type === 'password') {
            konfirmasiPassword.type = 'text';
            iconKonfirmasiPassword.setAttribute('data-lucide', 'eye-off');
        } else {
            konfirmasiPassword.type = 'password';
            iconKonfirmasiPassword.setAttribute('data-lucide', 'eye');
        }

        lucide.createIcons();
    });
}
