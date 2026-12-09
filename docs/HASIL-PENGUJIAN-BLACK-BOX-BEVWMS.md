# Hasil Pengujian Black-Box BevWMS

## Informasi Pengujian

- Tanggal: 3 Desember 2026
- Lingkungan: Laravel testing dengan SQLite in-memory
- Metode: Black-box testing melalui request/response HTTP
- Perintah:

```bash
php artisan test --compact tests/Feature
```

- Hasil: **74 pengujian lulus**
- Assertion: **445 assertion lulus**
- Durasi: **17,287 detik**
- Status akhir: **LOLOS**

## Matriks Pengujian

| ID | Modul | Skenario | Data/input uji | Hasil yang diharapkan | Hasil |
|---|---|---|---|---|---|
| BB-01 | Akses | Pengguna belum login membuka dashboard | GET `/` tanpa sesi | Dialihkan ke halaman login | Lulus |
| BB-02 | Login | Login dengan username admin yang valid | Username `admin` dan password benar | Login berhasil dan diarahkan ke dashboard | Lulus |
| BB-03 | Login | Login dengan kredensial tidak valid | Email valid tetapi password salah | Kembali ke login dan pengguna tetap guest | Lulus |
| BB-04 | Logout | Pengguna keluar dari sistem | POST `/logout` dengan sesi aktif | Sesi diakhiri dan diarahkan ke login | Lulus |
| BB-05 | Login | Halaman login menggunakan aset lokal | GET `/login` | Halaman tampil dan tidak memuat Tailwind CDN | Lulus |
| BB-06 | Reset Password | Membuka formulir lupa password | GET `/forgot-password` | Form berhasil ditampilkan | Lulus |
| BB-07 | Reset Password | Meminta reset untuk email terdaftar | Email pengguna yang tersedia | Token reset dibuat | Lulus |
| BB-08 | Reset Password | Meminta reset untuk email tidak terdaftar | Email tidak tersedia | Pesan kesalahan email ditampilkan | Lulus |
| BB-09 | Reset Password | Reset dengan token valid | Token valid dan password 12+ karakter | Password diperbarui dan diarahkan ke login | Lulus |
| BB-10 | Reset Password | Reset dengan token palsu | Token tidak valid | Reset ditolak dan token tidak digunakan | Lulus |
| BB-11 | Reset Password | Password baru terlalu pendek | Password kurang dari batas minimum | Validasi password gagal | Lulus |
| BB-12 | RBAC | Semua role membuka dashboard, stok, dan riwayat | Bartender, Head Bar, Manajer | Halaman yang diizinkan tampil | Lulus |
| BB-13 | RBAC | Bartender membuka fitur terlarang | `/kelola-barang`, `/laporan`, `/pengguna` | Akses ditolak | Lulus |
| BB-14 | RBAC | Bartender dan Head Bar membuka barang masuk/keluar | Pengguna dengan role terkait | Form transaksi dapat dibuka | Lulus |
| BB-15 | RBAC | Manajer membuka transaksi masuk/keluar | Role Manajer | Akses ditolak | Lulus |
| BB-16 | Master Barang | Menambah barang dengan data lengkap | Nama, kategori, SKU, stok, minimum, lokasi, dan ukuran | Barang tersimpan dan halaman dialihkan | Lulus |
| BB-17 | Master Barang | Menambah barang tanpa data wajib | Payload kosong | Pesan validasi tampil dan barang tidak tersimpan | Lulus |
| BB-18 | Master Barang | Menambah barang tanpa SKU | Kategori, nama, dan ukuran tersedia | SKU otomatis dibuat secara unik | Lulus |
| BB-19 | Master Barang | Kombinasi SKU sudah digunakan | Kode otomatis pertama sudah ada | Sistem memilih kombinasi kode berikutnya | Lulus |
| BB-20 | Master Barang | Semua kombinasi SKU otomatis habis | 676 kombinasi SKU telah terpakai | Pesan meminta kode manual ditampilkan | Lulus |
| BB-21 | Master Barang | Mencari dan memfilter barang | Kata kunci SKU dan kategori | Hanya barang yang cocok ditampilkan | Lulus |
| BB-22 | Master Barang | Memperbarui metadata barang | Nama, kategori, lokasi, ukuran, dan stok baru | Metadata diperbarui tetapi stok tetap mengikuti mutasi | Lulus |
| BB-23 | Master Barang | Menghapus barang belum dipakai | Stok nol dan tidak ada transaksi | Barang berhasil dihapus | Lulus |
| BB-24 | Master Barang | Menghapus barang masih memiliki stok | Stok lebih dari nol | Penghapusan ditolak | Lulus |
| BB-25 | Master Barang | Menghapus barang bersejarah transaksi | Stok nol tetapi memiliki transaksi | Penghapusan ditolak | Lulus |
| BB-26 | Barang Masuk | Mencatat barang masuk valid | Stok 10, jumlah masuk 5 | Stok menjadi 15 dan riwayat masuk dibuat | Lulus |
| BB-27 | Barang Masuk | Mengulang token transaksi yang sama | Payload barang masuk dikirim dua kali | Stok hanya bertambah satu kali | Lulus |
| BB-28 | Barang Keluar | Mencatat barang keluar valid | Stok 4, jumlah keluar 2 | Stok menjadi 2 dan transaksi tercatat | Lulus |
| BB-29 | Barang Keluar | Jumlah keluar melebihi stok | Stok 2, jumlah keluar 3 | Transaksi ditolak dan stok tidak berubah | Lulus |
| BB-30 | Barang Keluar | Mengulang transaksi yang sama | Token dan payload dikirim dua kali | Stok hanya berkurang satu kali | Lulus |
| BB-31 | Idempotensi | Token yang sama digunakan untuk data berbeda | UUID sama, jumlah berbeda | Permintaan ditolak | Lulus |
| BB-32 | Transaksi | Mengirim payload transaksi kosong | Tanpa barang, jumlah, tanggal, atau token | Validasi gagal dan tidak ada data tersimpan | Lulus |
| BB-33 | Dashboard | Barang masuk/keluar mengubah ringkasan | Masuk 5 dan keluar 3 | Total, bulan berjalan, grafik, dan stok tampil sinkron | Lulus |
| BB-34 | Dashboard | Menampilkan kondisi stok | Barang aman, menipis, dan kritis | Grafik kondisi dan peringatan tampil | Lulus |
| BB-35 | Laporan | Bartender membuka laporan | Role Bartender | Akses ditolak | Lulus |
| BB-36 | Laporan | Head Bar membuka laporan umum | Lima jenis laporan umum | Laporan dapat dibuka | Lulus |
| BB-37 | Laporan | Head Bar membuka selisih stok | Laporan `selisih-stok` | Laporan berhasil ditampilkan | Lulus |
| BB-38 | Laporan | Manajer membuka semua laporan | Enam jenis laporan | Seluruh laporan berhasil ditampilkan | Lulus |
| BB-38A | Laporan | Head Bar mencoba mengunduh atau melihat tombol ekspor | Parameter PDF/CSV | Ekspor ditolak dan tombol tidak ditampilkan | Lulus |
| BB-39 | Laporan | Mengakses jenis laporan tidak dikenal | `/laporan/foo` | Respons 404 | Lulus |
| BB-40 | Laporan | Menghitung stok awal dan akhir periode | Mutasi Februari dan Maret | Stok periodik dihitung sesuai tanggal | Lulus |
| BB-41 | Laporan | Membuat peringkat barang terbanyak keluar | Barang A keluar 1, barang B keluar 4 | B ditampilkan di peringkat pertama | Lulus |
| BB-42 | Ekspor | Mengekspor semua laporan CSV | Parameter `export=csv` | Berkas CSV dan tipe konten yang benar | Lulus |
| BB-43 | Ekspor | Mengekspor semua laporan PDF | Parameter `export=pdf` | Berkas PDF dan tipe konten yang benar | Lulus |
| BB-44 | Selisih Stok | Head Bar menginput stok fisik | Nilai stok fisik | Stok fisik berhasil diperbarui | Lulus |
| BB-45 | Selisih Stok | Manajer menginput stok fisik | Sistem 10, fisik 7 | Stok fisik tersimpan dan selisih -3 | Lulus |
| BB-46 | Pengguna | Manajer membuat dan memperbarui pengguna | Data pengguna dan role valid | Pengguna tersimpan dan role diperbarui | Lulus |
| BB-47 | Pengguna | Role pengguna tidak valid | Role di luar daftar sistem | Validasi ditolak | Lulus |
| BB-48 | Pengguna | Manajer mengubah role sendiri | Akun aktif diberi role berbeda | Perubahan role ditolak | Lulus |
| BB-49 | Pengguna | Menghapus akun aktif | Manajer menghapus akunnya sendiri | Penghapusan ditolak | Lulus |
| BB-50 | Pengguna | Menghapus akun dengan riwayat transaksi | Pengguna memiliki transaksi | Penghapusan ditolak untuk menjaga audit trail | Lulus |
| BB-51 | Pagination | Membuka daftar barang dengan banyak data | Lebih dari satu halaman | Data dipaginasi | Lulus |
| BB-52 | Keamanan | Memeriksa header keamanan respons | Request halaman aplikasi | Header keamanan tersedia | Lulus |
| BB-53 | Riwayat Transaksi | Manajer membuka dashboard | Sesi Manajer Operasional | Menu Riwayat Transaksi tersedia | Lulus |

## Modul yang Diuji

- Autentikasi dan reset password
- Otorisasi berdasarkan role
- Dashboard dan pemeriksaan stok
- Master barang
- Barang masuk dan barang keluar
- Idempotensi dan konsistensi stok
- Riwayat transaksi
- Laporan serta ekspor CSV/PDF
- Stok fisik dan laporan selisih
- Pengelolaan pengguna
- Pagination dan header keamanan

## Kesimpulan

Berdasarkan hasil suite black-box, seluruh fitur utama BevWMS berperilaku sesuai kontrak pengujian. Tidak ditemukan kegagalan pada 74 pengujian dengan 445 assertion. Pengujian ini menggunakan request HTTP dan memverifikasi respons, pesan validasi, redirect, status otorisasi, serta hasil akhir pada database tanpa pengujian UI browser nyata.

## Batasan

Pengujian ini belum mencakup interaksi browser end-to-end seperti klik JavaScript, pengujian tampilan responsif pada berbagai viewport, atau pengujian visual. Pengujian tersebut memerlukan alat browser terotomatisasi tambahan.
