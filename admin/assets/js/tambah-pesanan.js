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
                <input type="number" class="jumlah-layanan" min="0.01" step="0.01" value="0.00" required>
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
    const inputJumlah = baris.querySelector('.jumlah-layanan');

    if (idLayanan) {
        selectLayanan.value = String(idLayanan);
    }

    function aturSatuan() {
        const info = dataLayanan.find(function (layanan) {
            return String(layanan.id_layanan) === String(selectLayanan.value);
        });

        if (info) {
            if (info.satuan.toLowerCase() === 'pcs') {
                inputJumlah.min = '1';
                inputJumlah.step = '1';
                inputJumlah.value = '0';
            } else {
                inputJumlah.min = '0.01';
                inputJumlah.step = '0.01';
                inputJumlah.value = '0.00';
            }
        } else {
            inputJumlah.value = '0.00';
            inputJumlah.min = '0.01';
            inputJumlah.step = '0.01';
        }

        hitungTotal();
    }
    
    selectLayanan.addEventListener('change', aturSatuan);
    inputJumlah.addEventListener('input', hitungTotal);
    baris.querySelector('.btn-hapus-layanan').addEventListener('click', function () {
            if (daftarLayanan.rows.length === 1) {
                alert('Minimal harus ada satu layanan.');
                return;
            }
            baris.remove();
            hitungTotal();
        });
    hitungTotal();
    aturSatuan();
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

const pilihanWaktuBayar = document.querySelectorAll('input[name="waktu_bayar"]');
const pilihanMetodeBayar = document.querySelectorAll('input[name="metode_bayar"]');
function aturMetodePembayaran() {
    const waktuBayar = document.querySelector(
        'input[name="waktu_bayar"]:checked'
    )?.value;

    const metode = document.getElementById('metodePembayaran');
    const bayarNanti = waktuBayar === 'nanti';
    metode.classList.toggle('metode-nonaktif', bayarNanti);

    pilihanMetodeBayar.forEach(function (radio) {
        radio.disabled = bayarNanti;
    });

    if (bayarNanti) {
        pilihanMetodeBayar.forEach(function (radio) {
            radio.checked = false;
        });
    } else {
        const metodeTerpilih = document.querySelector(
            'input[name="metode_bayar"]:checked'
        );

        if (!metodeTerpilih) {
            document.querySelector('input[name="metode_bayar"][value="Cash"]').checked = true;
        }
    }
}

pilihanWaktuBayar.forEach(function (radio) {
    radio.addEventListener('change', aturMetodePembayaran);
});

// jalankan saat pertama kali dibuka
aturMetodePembayaran();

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

        if (!waktuBayar) {
            alert('Silakan pilih waktu pembayaran.');
            return;
        }

        if (waktuBayar.value === 'sekarang' && !metodeBayar) {
            alert('Silakan pilih metode pembayaran.');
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


document.addEventListener('DOMContentLoaded', function () {
    const inputCari = document.getElementById('cariPelanggan');
    const inputId = document.getElementById('pelanggan');
    const hasilPelanggan = document.getElementById('hasilPelanggan');
    const noHp = document.getElementById('noHp');
    const alamat = document.getElementById('alamat');

    const semuaPelanggan = hasilPelanggan.querySelectorAll('.item-pelanggan');

    inputCari.addEventListener('input', function () {
        const kataKunci = this.value.toLowerCase().trim();

        inputId.value = '';
        noHp.value = '';
        alamat.value = '';

        let ditemukan = false;

        semuaPelanggan.forEach(function (item) {
            const nama = item.textContent.trim().toLowerCase();

            if (kataKunci !== '' && nama.includes(kataKunci)) {
                item.style.display = 'block';
                ditemukan = true;
            } else {
                item.style.display = 'none';
            }
        });

        hasilPelanggan.style.display = ditemukan ? 'block' : 'none';
    });

    semuaPelanggan.forEach(function (item) {
        item.addEventListener('click', function () {
            inputCari.value = this.textContent.trim();
            inputId.value = this.dataset.id;
            noHp.value = this.dataset.hp;
            alamat.value = this.dataset.alamat;

            hasilPelanggan.style.display = 'none';
        });
    });

    document.addEventListener('click', function (event) {
        if (
            !inputCari.contains(event.target) &&
            !hasilPelanggan.contains(event.target)
        ) {
            hasilPelanggan.style.display = 'none';
        }
    });
});


document.addEventListener('DOMContentLoaded', function () {
    const pelangganSelect = document.getElementById('pelanggan');
    const noHp = document.getElementById('noHp');
    const alamat = document.getElementById('alamat');

    const dropdownPelanggan = new TomSelect('#pelanggan', {
        create: false,
        maxOptions: 100,
        placeholder: 'Ketik atau pilih nama pelanggan...',
        searchField: ['text'],
        onChange: function (value) {
            const pilihan = pelangganSelect.querySelector(
                `option[value="${CSS.escape(value)}"]`
            );

            if (pilihan) {
                noHp.value = pilihan.dataset.hp || '';
                alamat.value = pilihan.dataset.alamat || '';
            } else {
                noHp.value = '';
                alamat.value = '';
            }
        }
    });
});

