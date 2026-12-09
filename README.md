# SIMALA 
Sistem Manajemen Laundry Klin Klin 

Aset CSS dan ikon produksi tersedia di `assets/dist` dan ikut disimpan di Git.
Setelah mengubah class Tailwind, CSS, atau ikon, jalankan `npm ci` lalu
`npm run build` dan commit hasil build. Server PHP tidak memerlukan Node.js.
Font dan ikon dimuat lokal; aset statis memakai cache selama tujuh hari
dengan versi URL yang berubah saat file diperbarui.

Dashboard admin memperbarui statistik dan daftar setiap 15 detik saat tab
aktif, serta saat kembali ke tab. Perhitungan tanggal menggunakan Asia/Jakarta.
Koneksi PostgreSQL dapat digunakan ulang per worker PHP; set `DB_PERSISTENT=0`
untuk menonaktifkannya pada hosting yang membatasi koneksi persisten.

screnshot halaman UI:

login: 
![login](/assets/img/login.png)

signup: 
![signup](/assets/img/signup.png)
