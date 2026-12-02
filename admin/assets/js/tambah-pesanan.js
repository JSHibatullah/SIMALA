const daftarLayanan = document.getElementById('daftarLayanan');
const pelangganSelect = document.getElementById('pelanggan');
const formPesanan = document.getElementById('formTambahPesanan');

function formatRupiah(angka) {
    return 'Rp' + Number(angka).toLocaleString('id-ID');
}

pelangganSelect.addEventListener('change', function () {
    const pilihan = this.options[this.selectedIndex];
    document.getElementById('noHp').value = pilihan.dataset.hp || '';
    document.getElementById('alamat').value = pilihan.dataset.alamat || '';
});

function tambahBarisLayanan(jumlah = 1, idLayanan = '') {
    const baris = document.createElement('tr');
    let pilihanLayanan = '<option value="">Pilih layanan</option>';
    dataLayanan.forEach(function (info) {
        pilihanLayanan += `
            <option value="${info.id_layanan}">
                ${info.jenis_layanan}
            </option>
        `;
    });

    baris.innerHTML = `
        <td class="nomor-baris"></td>
        <td>
            <select class="pilih-layanan" required>
                ${pilihanLayanan}
            </select>
        </td>

        <td>
            <div class="input-jumlah">
                <input type="number" class="jumlah-layanan" min="1" step="1" value="${jumlah}" required>
                <span class="satuan-layanan">-</span>
            </div>
        </td>

        <td class="harga-layanan">Rp0</td>
        <td class="subtotal-layanan">Rp0</td>

        <td>
            <button
                type="button"
                class="btn-hapus-layanan"
            >Hapus</button>
        </td>
    `;
    daftarLayanan.appendChild(baris);
    const selectLayanan = baris.querySelector('.pilih-layanan');

    if (idLayanan) {
        selectLayanan.value = String(idLayanan);
    }

    selectLayanan.addEventListener('change', hitungTotal);
    baris.querySelector('.jumlah-layanan').addEventListener('input', hitungTotal);
    baris.querySelector('.btn-hapus-layanan').addEventListener('click', function () {
            if (daftarLayanan.rows.length === 1) {
                alert('Minimal harus ada satu layanan.');
                return;
            }
            baris.remove();
            hitungTotal();
        });
    hitungTotal();
}

function hitungTotal() {
    let total = 0;
    Array.from(daftarLayanan.rows).forEach(function (baris, index) {
        baris.querySelector('.nomor-baris').textContent = index + 1;
        const idLayanan = baris.querySelector('.pilih-layanan').value;
        const jumlah = Number(baris.querySelector('.jumlah-layanan').value) || 0;
        const info = dataLayanan.find(function (layanan) {
            return String(layanan.id_layanan) === String(idLayanan);
        });

        const harga = info ? Number(info.harga_per_layanan) : 0;
        const subtotal = harga * jumlah;

        baris.querySelector('.satuan-layanan').textContent = info ? info.satuan : '-';
        baris.querySelector('.harga-layanan').textContent = formatRupiah(harga);
        baris.querySelector('.subtotal-layanan').textContent = formatRupiah(subtotal);
        total += subtotal;
    });
    document.getElementById('totalTagihan').textContent = formatRupiah(total);
}

document.getElementById('btnTambahLayanan')
    .addEventListener('click', function () {
        tambahBarisLayanan();
    });

document.querySelectorAll('input[name="waktu_bayar"]')
    .forEach(function (radio) {
        radio.addEventListener('change', function () {
            const metode = document.getElementById('metodePembayaran');
            metode.classList.toggle('metode-nonaktif', this.value === 'nanti');
        });
    });

document.getElementById('formTambahPesanan')
    .addEventListener('submit', function (event) {
        event.preventDefault();

        if (!pelangganSelect.value) {
            alert('Silakan pilih pelanggan terlebih dahulu.');
            pelangganSelect.focus();
            return;
        }

        const jenisPesanan = document.getElementById('jenisPesanan');

        if (!jenisPesanan.value) {
            alert('Silakan pilih jenis pesanan.');
            jenisPesanan.focus();
            return;
        }
        
        const layananDipilih = [];

        Array.from(daftarLayanan.rows).forEach(function (baris) {
            const idLayanan = baris.querySelector('.pilih-layanan').value;
            const jumlah = Number(
                baris.querySelector('.jumlah-layanan').value
            );

            if (idLayanan && jumlah > 0) {
                layananDipilih.push({
                    id_layanan: Number(idLayanan),
                    jumlah: jumlah
                });
            }
        });

        if (layananDipilih.length === 0) {
            alert('Silakan pilih minimal satu layanan.');
            return;
        }

        const waktuBayar = document.querySelector(
            'input[name="waktu_bayar"]:checked'
        );

        const metodeBayar = document.querySelector(
            'input[name="metode_bayar"]:checked'
        );

        if (!waktuBayar || !metodeBayar) {
            alert('Silakan lengkapi pilihan pembayaran.');
            return;
        }

        const yakin = confirm('Apakah data pesanan sudah benar?');

        if (yakin) {
            document.getElementById('layananJson').value =
                JSON.stringify(layananDipilih);

            formPesanan.submit();
        }
    });

const parameterURL = new URLSearchParams(window.location.search);
const idLayananTerpilih = parameterURL.get('layanan');

if (idLayananTerpilih) {
    tambahBarisLayanan(1, idLayananTerpilih);
} else {
    tambahBarisLayanan();
}

if (typeof lucide !== 'undefined') {
    lucide.createIcons();
}