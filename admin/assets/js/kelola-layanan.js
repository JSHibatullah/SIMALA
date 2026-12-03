document.addEventListener('DOMContentLoaded', function () {

    const modalLayanan = document.getElementById('modalLayanan');

    const bukaModal = document.getElementById('bukaModalLayanan');
    const tutupModal = document.getElementById('tutupModalLayanan');
    const batalModal = document.getElementById('batalModalLayanan');

    // Pastikan semua elemen ditemukan
    console.log('Tombol buka:', bukaModal);
    console.log('Modal:', modalLayanan);

    if (!modalLayanan || !bukaModal) {
        console.error('Elemen modal atau tombol tidak ditemukan!');
        return;
    }

    // Buka modal
    bukaModal.addEventListener('click', function () {
        modalLayanan.classList.add('aktif');
    });

    // Tutup modal
    if (tutupModal) {
        tutupModal.addEventListener('click', function () {
            modalLayanan.classList.remove('aktif');
        });
    }

    if (batalModal) {
        batalModal.addEventListener('click', function () {
            modalLayanan.classList.remove('aktif');
        });
    }

    // Klik area luar modal
    modalLayanan.addEventListener('click', function (e) {
        if (e.target === modalLayanan) {
            modalLayanan.classList.remove('aktif');
        }
    });

    const modalEdit = document.getElementById('modalEditLayanan');
    const tombolEdit = document.querySelectorAll('.btn-edit-layanan');
    const tutupEdit = document.getElementById('tutupModalEdit');
    const batalEdit = document.getElementById('batalModalEdit');

    // Membuka modal dan mengisi data
    tombolEdit.forEach(function (tombol) {

        tombol.addEventListener('click', function () {

            // Mengambil data dari tombol yang diklik
            const id = this.dataset.id;
            const nama = this.dataset.nama;
            const harga = this.dataset.harga;
            const satuan = this.dataset.satuan;
            const estimasi = this.dataset.estimasi;

            // Mengisi form modal
            document.getElementById('edit_id_layanan').value = id;
            document.getElementById('edit_jenis_layanan').value = nama;
            document.getElementById('edit_harga').value = harga;
            document.getElementById('edit_satuan').value = satuan;
            document.getElementById('edit_estimasi').value = estimasi;

            // Menampilkan modal
            modalEdit.classList.add('aktif');

        });

    });

    // Menutup modal melalui tombol X
    if (tutupEdit) {
        tutupEdit.addEventListener('click', function () {
            modalEdit.classList.remove('aktif');
        });
    }

    // Menutup modal melalui tombol Batal
    if (batalEdit) {
        batalEdit.addEventListener('click', function () {
            modalEdit.classList.remove('aktif');
        });
    }

    // Menutup modal ketika klik area luar
    if (modalEdit) {
        modalEdit.addEventListener('click', function (e) {
            if (e.target === modalEdit) {
                modalEdit.classList.remove('aktif');
            }
        });
    }

});