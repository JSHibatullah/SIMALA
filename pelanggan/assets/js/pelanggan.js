document.addEventListener("DOMContentLoaded", function () {
    const addServiceButton = document.getElementById("addServiceButton");
    const servicePicker = document.getElementById("servicePicker");
    const serviceSelect = document.getElementById("serviceSelect");
    const confirmServiceButton = document.getElementById("confirmServiceButton");
    const selectedServices = document.getElementById("selectedServices");
    const pickupForm = document.getElementById("pickupForm");

    // ==================================================
    // TAMBAH LAYANAN
    // ==================================================

    if (
        addServiceButton &&
        servicePicker &&
        serviceSelect &&
        confirmServiceButton &&
        selectedServices
    ) {

        // Klik tombol "Tambah Layanan"
        addServiceButton.addEventListener(
            "click",
            function () {
                servicePicker.classList.toggle("hidden");
            }
        );

        // Klik tombol "Tambahkan"
        confirmServiceButton.addEventListener(
            "click",
            function () {
                const selectedOption = serviceSelect.options[
                    serviceSelect.selectedIndex
                ];

                // ------------------------------------------
                // CEK APAKAH SUDAH MEMILIH LAYANAN
                // ------------------------------------------

                if (!serviceSelect.value) {
                    alert("Silakan pilih layanan terlebih dahulu.");
                    return;
                }

                // ------------------------------------------
                // CEK LAYANAN DUPLIKAT
                // ------------------------------------------

                const existingServices = selectedServices.querySelectorAll('input[name="layanan[]"]');
                for (const input of existingServices) {
                    if (
                        input.value ===
                        serviceSelect.value
                    ) {
                        alert("Layanan tersebut sudah dipilih.");
                        return;
                    }
                }

                // ------------------------------------------
                // HAPUS TULISAN
                // "Silakan pilih layanan."
                // ------------------------------------------

                const emptyService = selectedServices.querySelector(".empty-service");
                if (emptyService) {
                    emptyService.remove();
                }

                // ------------------------------------------
                // BUAT BARIS LAYANAN
                // ------------------------------------------

                const serviceRow = document.createElement("div");
                serviceRow.className = "selected-service";

                // ------------------------------------------
                // HIDDEN INPUT
                // ------------------------------------------

                const hiddenInput = document.createElement("input");
                hiddenInput.type = "hidden";
                hiddenInput.name = "layanan[]";
                hiddenInput.value = selectedOption.value;

                // ------------------------------------------
                // NOMOR LAYANAN
                // ------------------------------------------

                const number = selectedServices.querySelectorAll(".selected-service").length + 1;

                // ------------------------------------------
                // ISI BARIS LAYANAN
                // ------------------------------------------

                serviceRow.innerHTML = `

                    <span class="service-number">
                        ${number}
                    </span>

                    <span class="selected-service-name">
                        ${selectedOption.dataset.name}
                    </span>

                    <span class="selected-service-price">
                        Rp${Number(
                            selectedOption.dataset.price
                        ).toLocaleString("id-ID")}
                        /${selectedOption.dataset.satuan}
                    </span>

                    <button
                        type="button"
                        class="remove-service-button"
                        title="Hapus layanan"
                    >
                        <i data-lucide="trash-2"></i>
                    </button>
                `;

                // ------------------------------------------
                // MASUKKAN HIDDEN INPUT
                // ------------------------------------------

                serviceRow.prepend(hiddenInput);

                // ------------------------------------------
                // MASUKKAN BARIS KE DAFTAR
                // ------------------------------------------

                selectedServices.appendChild(serviceRow);

                // ------------------------------------------
                // AKTIFKAN ICON LUCIDE
                // ------------------------------------------

                if (typeof lucide !== "undefined") {
                    lucide.createIcons();
                }

                // ------------------------------------------
                // RESET SELECT
                // ------------------------------------------

                serviceSelect.value = "";

                // ------------------------------------------
                // TUTUP SERVICE PICKER
                // ------------------------------------------

                servicePicker.classList.add("hidden");
            }
        );
    }

    // ==================================================
    // HAPUS LAYANAN
    // ==================================================

    document.addEventListener("click",
        function (event) {
            const removeButton = event.target.closest(".remove-service-button");

            // Kalau yang diklik bukan tombol hapus
            if (!removeButton) {
                return;
            }

            // Cari baris layanan
            const serviceRow = removeButton.closest(".selected-service");
            if (serviceRow) {
                // Hapus baris layanan
                serviceRow.remove();

                // Update nomor layanan
                updateServiceNumbers();
            }
        }
    );

    // ==================================================
    // UPDATE NOMOR LAYANAN
    // ==================================================

    function updateServiceNumbers() {
        if (!selectedServices) {
            return;
        }


        const serviceRows = selectedServices.querySelectorAll(".selected-service");

        // ------------------------------------------
        // UPDATE NOMOR
        // ------------------------------------------

        serviceRows.forEach(function (row, index) {
                const number = row.querySelector(".service-number");
                if (number) {
                    number.textContent = index + 1;
                }
            }
        );

        // ------------------------------------------
        // KALAU SEMUA LAYANAN DIHAPUS
        // TAMPILKAN LAGI PESAN
        // ------------------------------------------

        if (serviceRows.length === 0) {
            const existingEmpty = selectedServices.querySelector(".empty-service");

            // Cegah tulisan dibuat dua kali
            if (!existingEmpty) {
                const emptyService = document.createElement("p");
                emptyService.className = "empty-service";
                emptyService.textContent = "Silakan pilih layanan.";

                selectedServices.appendChild(emptyService);
            }
        }
    }

    // ==================================================
    // VALIDASI FORM
    // ==================================================

    if (pickupForm) {
        pickupForm.addEventListener("submit",
            function (event) {
                const alamat = document.getElementById("alamat");
                const tanggal = document.getElementById("tanggal");

                // ------------------------------------------
                // VALIDASI ALAMAT
                // ------------------------------------------

                if (
                    !alamat ||
                    alamat.value.trim() === ""
                ) {
                    event.preventDefault();
                    alert("Alamat wajib diisi.");
                    return;
                }

                // ------------------------------------------
                // VALIDASI TANGGAL
                // ------------------------------------------

                if (
                    !tanggal ||
                    tanggal.value === ""
                ) {
                    event.preventDefault();
                    alert("Tanggal penjemputan wajib dipilih.");
                    return;
                }

                // ------------------------------------------
                // VALIDASI LAYANAN
                // ------------------------------------------

                const layanan = selectedServices ? selectedServices.querySelectorAll('input[name="layanan[]"]') : [];

                if (layanan.length === 0) {
                    event.preventDefault();
                    alert("Silakan pilih minimal satu layanan.");
                    return;
                }

                // ------------------------------------------
                // SEMUA VALID
                // FORM AKAN LANJUT SUBMIT
                // ------------------------------------------
            }
        );
    }
});

document.addEventListener('DOMContentLoaded', function () {
    const hamburger = document.getElementById('hamburger');
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.getElementById('sidebarOverlay');

    if (hamburger && sidebar && overlay) {
        hamburger.addEventListener('click', function () {
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        });

        overlay.addEventListener('click', function () {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
        });
    } else {
        console.error('Elemen hamburger, sidebar, atau overlay tidak ditemukan!');
    }
});

document.addEventListener('click', function (event) {
    const button = event.target.closest('.toggle-password');

    if (!button) return;

    const target = button.getAttribute('data-target');
    const input = document.getElementById(target);

    if (!input) return;

    if (input.type === 'password') {
        input.type = 'text';
        button.innerHTML = '<i data-lucide="eye-off"></i>';
        button.setAttribute('aria-label', 'Sembunyikan password');
    } else {
        input.type = 'password';
        button.innerHTML = '<i data-lucide="eye"></i>';
        button.setAttribute('aria-label', 'Tampilkan password');
    }

    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }
});

// ===================================
// MODAL REVIEW PESANAN
// ===================================

document.addEventListener('DOMContentLoaded', function () {

    const modalReview = document.getElementById('modalReview');
    const btnReview = document.getElementById('btnReview');
    const tutupReview = document.getElementById('tutupReview');

    const modalLihatReview = document.getElementById('modalLihatReview');
    const btnLihatReview = document.getElementById('btnLihatReview');
    const tutupLihatReview = document.getElementById('tutupLihatReview');

    // Buka modal review
    btnReview?.addEventListener('click', function () {
        if (modalReview) {
            modalReview.style.display = 'flex';
        }
    });

    // Tutup modal review
    tutupReview?.addEventListener('click', function () {
        if (modalReview) {
            modalReview.style.display = 'none';
        }
    });

    // Buka modal lihat review
    btnLihatReview?.addEventListener('click', function () {
        if (modalLihatReview) {
            modalLihatReview.style.display = 'flex';
        }
    });

    // Tutup modal lihat review
    tutupLihatReview?.addEventListener('click', function () {
        if (modalLihatReview) {
            modalLihatReview.style.display = 'none';
        }
    });

    // Tutup modal jika klik area luar
    [modalReview, modalLihatReview].forEach(function (modal) {

        modal?.addEventListener('click', function (e) {

            if (e.target === modal) {
                modal.style.display = 'none';
            }

        });

    });

});
