
function formatRupiah(angka) {
    return 'Rp' + angka.toLocaleString('id-ID');
}

function hitungSemua() {
    let totalSemua = 0;

    document.querySelectorAll('.edit-item-layanan').forEach(detail => {
        const inputBerat = detail.querySelector('.berat');
        const inputHarga = detail.querySelector('.harga');

        if (!inputBerat || !inputHarga) {
            return;
        }

        const berat = parseFloat(inputBerat.value) || 0;
        const harga = parseFloat(inputHarga.dataset.harga) || 0;
        const subtotal = berat * harga;

        inputHarga.value = formatRupiah(subtotal);
        totalSemua += subtotal;
    });

    document.getElementById('totalKeseluruhan').textContent =
        formatRupiah(totalSemua);
}

// Event untuk semua input berat,
// termasuk section yang ditambahkan setelah halaman dibuka
document.addEventListener('input', function(event) {
    if (event.target.classList.contains('berat')) {
        hitungSemua();
    }
});

// Hitung pertama kali halaman dibuka
hitungSemua();
