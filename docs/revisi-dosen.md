# Revisi dosen: notifikasi, status akhir, dan ekspor

## Perubahan aplikasi

- Tombol Kirim Notifikasi WhatsApp tersedia sejak status Menunggu, termasuk saat Diproses. Isi pesan mengikuti status pesanan dan tidak menyatakan selesai ketika pesanan masih diproses. Nomor pelanggan yang belum tersedia membuat tombol nonaktif.
- Tombol Lanjut Proses nonaktif pada status Diantar atau Diambil. Permintaan POST langsung pada aksi yang sama juga tidak dapat melanjutkan kedua status akhir tersebut. Pembayaran tetap harus lunas sebelum tahap akhir.
- PDF dan CSV menangani nilai null tanpa menampilkan peringatan PHP. Nilai uang kosong ditampilkan sebagai Rp0, sedangkan teks kosong memakai tanda minus.
- Ekspor dengan hasil kosong menampilkan notifikasi pada halaman laporan. Kegagalan pembuatan file menampilkan pesan yang aman; detail teknis hanya dicatat di log server. Filter tetap dipertahankan.
- Penambahan link WhatsApp pada halaman login tidak termasuk perubahan ini, sesuai arahan pengguna.

## Bukti pengujian teknis

Pengujian berikut dilakukan pada server lokal dengan PostgreSQL dan **data sintetis**. Pengujian tidak mengirim pesan WhatsApp dan tidak mengubah data produksi.

Jalankan pemeriksaan fungsi dengan:

```sh
php tests/revisi-dosen.php
```

Hasil: **22 pemeriksaan fungsi lulus**. Pemeriksaan browser mencakup notifikasi awal/proses, kedua status akhir, POST langsung, proses sebelum pembayaran lunas, perpindahan status yang masih valid, ekspor PDF/CSV dengan null, hasil ekspor kosong, simulasi kegagalan ekspor, dan layar HP 375 px.

| Bukti | Isi |
| --- | --- |
| [Notifikasi saat Diproses](bukti-uji-teknis/01-notifikasi-proses.png) | Tombol notifikasi tampil sebelum pesanan selesai. |
| [Status akhir nonaktif](bukti-uji-teknis/02-status-akhir-nonaktif.png) | Lanjut Proses dinonaktifkan. |
| [Ekspor tanpa data](bukti-uji-teknis/03-notifikasi-ekspor-kosong.png) | Pesan untuk filter yang tidak memiliki hasil. |
| [Kegagalan ekspor](bukti-uji-teknis/04-notifikasi-ekspor-gagal.png) | Notifikasi setelah simulasi kegagalan lokal. |
| [Tampilan HP](bukti-uji-teknis/05-status-akhir-mobile.png) | Status akhir tetap nonaktif pada layar kecil. |

**Bukti di atas bukan bukti testing bersama mitra.** Pelaksanaan pengujian mitra dan penambahan slide kontribusi masih memerlukan bahan dari tim: file/link presentasi, nama serta kontribusi anggota, dan bukti pengujian mitra yang sebenarnya.

Gunakan [lembar uji mitra](testing-mitra.md) untuk mencatat hasil bersama mitra tanpa mengisi hasil sebelum pengujian dilakukan.
