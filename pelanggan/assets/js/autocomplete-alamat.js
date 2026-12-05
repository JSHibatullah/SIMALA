document.addEventListener("DOMContentLoaded", function () {

    const inputAlamat = document.getElementById("alamat");
    const hasilAlamat = document.getElementById("hasil_alamat");

    // Pastikan elemen tersedia
    if (!inputAlamat || !hasilAlamat) {
        return;
    }

    let timeoutPencarian;
    let controllerPencarian;

    // Titik referensi sekitar Kota Malang
    const lokasiMalang = {
        lat: -7.9666,
        lon: 112.6326
    };

    // Menampilkan pesan pada dropdown
    function tampilkanPesan(pesan) {
        hasilAlamat.innerHTML = `
            <div class="pesan-alamat">${pesan}</div>
        `;

        hasilAlamat.style.display = "block";
    }

    // Menggabungkan informasi alamat dari Photon
    function formatAlamat(properties) {

        const bagianAlamat = [
            properties.name,
            properties.street,
            properties.housenumber,
            properties.suburb,
            properties.district,
            properties.city,
            properties.county,
            properties.state
        ];

        // Menghilangkan nilai kosong dan duplikat
        const hasil = [];

        bagianAlamat.forEach(function (bagian) {
            if (
                bagian &&
                !hasil.some(
                    item => item.toLowerCase() === bagian.toLowerCase()
                )
            ) {
                hasil.push(bagian);
            }
        });

        return hasil.join(", ");
    }

    // Mengambil nama utama lokasi
    function ambilNama(properties) {
        return properties.name ||
               properties.street ||
               properties.suburb ||
               properties.city ||
               "Lokasi";
    }

    // Menampilkan daftar hasil pencarian
    function tampilkanHasil(data) {

        hasilAlamat.innerHTML = "";

        if (!data.features || data.features.length === 0) {
            tampilkanPesan("Alamat tidak ditemukan.");
            return;
        }

        data.features.forEach(function (fitur) {

            const properties = fitur.properties;
            const alamatLengkap = formatAlamat(properties);

            if (!alamatLengkap) {
                return;
            }

            const item = document.createElement("div");
            item.className = "item-alamat";

            const ikon = document.createElement("span");
            ikon.className = "ikon-lokasi";
            ikon.textContent = "📍";

            const informasi = document.createElement("div");
            informasi.className = "info-alamat";

            const nama = document.createElement("span");
            nama.className = "nama-alamat";
            nama.textContent = ambilNama(properties);

            const detail = document.createElement("span");
            detail.className = "detail-alamat-saran";
            detail.textContent = alamatLengkap;

            informasi.appendChild(nama);
            informasi.appendChild(detail);

            item.appendChild(ikon);
            item.appendChild(informasi);

            // Ketika alamat dipilih
            item.addEventListener("click", function () {

                inputAlamat.value = alamatLengkap;

                hasilAlamat.innerHTML = "";
                hasilAlamat.style.display = "none";
            });

            hasilAlamat.appendChild(item);
        });

        if (hasilAlamat.children.length === 0) {
            tampilkanPesan("Alamat tidak ditemukan.");
            return;
        }

        hasilAlamat.style.display = "block";
    }

    // Mencari alamat melalui Photon API
    async function cariAlamat(keyword) {

        // Batalkan pencarian sebelumnya
        if (controllerPencarian) {
            controllerPencarian.abort();
        }

        controllerPencarian = new AbortController();

        const parameter = new URLSearchParams({
            q: keyword,
            lat: lokasiMalang.lat,
            lon: lokasiMalang.lon,
            limit: 8,
            countrycode: "ID"
        });

        const url = `https://photon.komoot.io/api/?${parameter.toString()}`;

        try {

            tampilkanPesan("Mencari alamat...");

            const response = await fetch(url, {
                signal: controllerPencarian.signal
            });

            if (!response.ok) {
                throw new Error("Gagal mengambil data alamat.");
            }

            const data = await response.json();

            tampilkanHasil(data);

        } catch (error) {

            if (error.name === "AbortError") {
                return;
            }

            tampilkanPesan(
                "Tidak dapat memuat saran alamat. Silakan masukkan alamat secara manual."
            );

            console.error("Autocomplete alamat:", error);
        }
    }

    // Ketika pengguna mengetik alamat
    inputAlamat.addEventListener("input", function () {

        const keyword = inputAlamat.value.trim();

        clearTimeout(timeoutPencarian);

        if (controllerPencarian) {
            controllerPencarian.abort();
        }

        if (keyword.length < 3) {
            hasilAlamat.innerHTML = "";
            hasilAlamat.style.display = "none";
            return;
        }

        timeoutPencarian = setTimeout(function () {
            cariAlamat(keyword);
        }, 450);
    });

    // Menutup dropdown ketika klik di luar area autocomplete
    document.addEventListener("click", function (event) {

        if (!event.target.closest(".autocomplete-wrapper")) {
            hasilAlamat.style.display = "none";
        }
    });

    // Menampilkan kembali dropdown saat input diklik jika ada hasil
    inputAlamat.addEventListener("focus", function () {

        if (hasilAlamat.children.length > 0) {
            hasilAlamat.style.display = "block";
        }
    });

});