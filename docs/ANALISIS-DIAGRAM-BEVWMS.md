# Analisis dan Diagram Sistem BevWMS

Dokumen ini menggambarkan rancangan BevWMS (Beverage Warehouse Management System) berdasarkan implementasi Laravel yang tersedia saat ini.

## 1. Aktor Sistem

| Aktor | Deskripsi | Hak akses utama |
|---|---|---|
| Bartender | Pengguna operasional bar | Login, dashboard, pemeriksaan stok, transaksi barang masuk/keluar, riwayat transaksi |
| Head Bar | Pengguna pengawas operasional bar | Semua akses Bartender, pengelolaan master barang, seluruh laporan, dan input stok fisik |
| Manajer Operasional | Pengguna pengelola gudang dan akun | Dashboard, pemeriksaan stok, riwayat transaksi, master barang, pengguna, seluruh laporan, dan input stok fisik |
| Sistem Email | Sistem pengiriman tautan pemulihan sandi | Mengirim email reset password |

## 2. Use Case Diagram

```mermaid
flowchart LR
    bartender["Bartender"]
    headbar["Head Bar"]
    manager["Manajer Operasional"]
    email["Sistem Email"]

    subgraph bevwms["Sistem BevWMS"]
        uc1(["UC-01 Login"])
        uc2(["UC-02 Logout"])
        uc3(["UC-03 Lupa Password"])
        uc4(["UC-04 Reset Password"])
        uc5(["UC-05 Melihat Dashboard"])
        uc6(["UC-06 Memeriksa Stok"])
        uc7(["UC-07 Melihat Riwayat Transaksi"])
        uc8(["UC-08 Mencatat Barang Masuk"])
        uc9(["UC-09 Mencatat Barang Keluar"])
        uc10(["UC-10 Mengelola Data Barang"])
        uc11(["UC-11 Mengelola Pengguna"])
        uc12(["UC-12 Melihat Laporan"])
        uc13(["UC-13 Mengekspor Laporan PDF/CSV"])
        uc14(["UC-14 Menginput Stok Fisik"])
        uc15(["UC-15 Melihat Laporan Selisih Stok"])
        uc16(["UC-16 Mencegah Duplikasi Transaksi"])
    end

    bartender --- uc1
    bartender --- uc2
    bartender --- uc3
    bartender --- uc5
    bartender --- uc6
    bartender --- uc7
    bartender --- uc8
    bartender --- uc9

    headbar --- uc1
    headbar --- uc2
    headbar --- uc5
    headbar --- uc6
    headbar --- uc7
    headbar --- uc8
    headbar --- uc9
    headbar --- uc10
    headbar --- uc12
    headbar --- uc14
    headbar --- uc15

    manager --- uc1
    manager --- uc2
    manager --- uc5
    manager --- uc6
    manager --- uc7
    manager --- uc10
    manager --- uc11
    manager --- uc12
    manager --- uc14
    manager --- uc15

    email --- uc3
    uc3 -.->|mencakup| uc4
    uc12 -.->|dapat dilanjutkan| uc13
    uc8 -.->|mencakup| uc16
    uc9 -.->|mencakup| uc16
    uc12 -.->|menampilkan| uc15
```

## 3. Daftar dan Deskripsi Use Case

| ID | Nama | Aktor | Deskripsi ringkas | Hasil |
|---|---|---|---|---|
| UC-01 | Login | Semua pengguna | Pengguna memasukkan email/username dan password | Sesi terautentikasi |
| UC-02 | Logout | Semua pengguna | Pengguna mengakhiri sesi | Sesi dan token sesi diperbarui |
| UC-03 | Lupa Password | Pengguna belum login | Meminta tautan pemulihan sandi melalui email | Tautan reset dikirim |
| UC-04 | Reset Password | Pengguna belum login | Memasukkan password baru menggunakan token | Password diperbarui |
| UC-05 | Melihat Dashboard | Semua pengguna | Melihat ringkasan stok, peringatan, volume, dan grafik mutasi | Ringkasan operasional ditampilkan |
| UC-06 | Memeriksa Stok | Semua pengguna | Mencari dan memfilter stok berdasarkan nama, kategori, lokasi, atau status | Daftar stok ditampilkan |
| UC-07 | Melihat Riwayat Transaksi | Semua pengguna | Melihat daftar transaksi masuk dan keluar | Riwayat ditampilkan |
| UC-08 | Mencatat Barang Masuk | Bartender, Head Bar | Memilih barang, jumlah, tanggal, referensi, dan keterangan | Stok bertambah dan transaksi tersimpan |
| UC-09 | Mencatat Barang Keluar | Bartender, Head Bar | Mencatat pengeluaran barang berdasarkan stok yang tersedia | Stok berkurang dan transaksi tersimpan |
| UC-10 | Mengelola Data Barang | Head Bar, Manajer | Menambah, mengubah, dan menghapus barang yang belum pernah digunakan | Master barang diperbarui |
| UC-11 | Mengelola Pengguna | Manajer | Menambah, mengubah, dan menghapus akun | Data pengguna diperbarui |
| UC-12 | Melihat Laporan | Head Bar, Manajer | Memilih laporan, periode, kategori, dan batas Top 10/20 | Data laporan ditampilkan |
| UC-13 | Mengekspor Laporan | Manajer Operasional | Mengunduh laporan dalam format PDF atau CSV | Berkas laporan dihasilkan |
| UC-14 | Menginput Stok Fisik | Head Bar, Manajer | Mengisi hasil penghitungan stok fisik per barang | Stok fisik dan waktu pengecekan disimpan |
| UC-15 | Melihat Selisih Stok | Head Bar, Manajer | Membandingkan stok sistem dengan stok fisik | Selisih per barang ditampilkan |
| UC-16 | Mencegah Duplikasi Transaksi | Sistem | Memeriksa UUID submission token dan hash permintaan | Transaksi tidak dicatat dua kali |

### 3.1 Aturan Bisnis Utama

1. Barang keluar tidak boleh melebihi stok yang tersedia.
2. Setiap mutasi stok dan pencatatan transaksi harus berhasil dalam satu transaksi database.
3. Pengiriman ulang form dengan token yang sama tidak menambah atau mengurangi stok kembali.
4. Token yang sama dengan isi permintaan berbeda harus ditolak.
5. Barang hanya dapat dihapus jika stoknya nol dan belum memiliki riwayat transaksi.
6. Pengguna tidak dapat menghapus akunnya sendiri.
7. Pengguna tidak dapat dihapus jika sudah memiliki transaksi atau kunci idempotensi.
8. Stok fisik hanya dapat diperbarui oleh Head Bar dan Manajer Operasional.
9. Barang memiliki status:
   - **Kritis**: stok kurang dari atau sama dengan 2;
   - **Hampir Habis**: stok lebih dari 2 tetapi kurang dari atau sama dengan stok minimum;
   - **Aman**: stok di atas stok minimum.
10. Manajer Operasional dan Head Bar dapat mengakses seluruh laporan, termasuk laporan selisih stok.

## 4. Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    USERS ||--o{ TRANSAKSI_STOKS : mencatat
    BARANGS ||--o{ TRANSAKSI_STOKS : dimutasi_oleh
    USERS ||--o{ INVENTORY_IDEMPOTENCY_KEYS : memiliki
    TRANSAKSI_STOKS o|--o| INVENTORY_IDEMPOTENCY_KEYS : terhubung
    USERS o|--o{ SESSIONS : memiliki

    USERS {
        bigint id PK
        varchar name
        varchar email UK
        varchar role
        timestamp email_verified_at
        varchar password
        varchar remember_token
        timestamp created_at
        timestamp updated_at
    }

    BARANGS {
        bigint id PK
        varchar kode_barang UK
        varchar nama_barang
        varchar kategori
        varchar satuan
        integer stok
        integer stok_minimum
        varchar lokasi
        text keterangan
        integer ukuran_ml
        decimal hpp
        integer stok_fisik
        timestamp stok_fisik_at
        timestamp created_at
        timestamp updated_at
    }

    TRANSAKSI_STOKS {
        bigint id PK
        bigint user_id FK
        bigint barang_id FK
        enum jenis
        integer jumlah
        date tanggal
        varchar referensi
        text keterangan
        timestamp created_at
        timestamp updated_at
    }

    INVENTORY_IDEMPOTENCY_KEYS {
        bigint id PK
        bigint user_id FK
        bigint transaksi_stok_id FK
        uuid key
        char request_hash
        timestamp created_at
        timestamp updated_at
    }

    SESSIONS {
        varchar id PK
        bigint user_id FK
        varchar ip_address
        text user_agent
        longtext payload
        integer last_activity
    }

    PASSWORD_RESET_TOKENS {
        varchar email PK
        varchar token
        timestamp created_at
    }
```

### 4.1 Keterangan Relasi

- Satu `users` dapat mencatat banyak `transaksi_stoks`.
- Satu `barangs` dapat memiliki banyak `transaksi_stoks`.
- Satu transaksi barang keluar/masuk dari form dapat memiliki satu `inventory_idempotency_keys`.
- Transaksi stok awal dari pembuatan barang tidak memiliki kunci idempotensi.
- `password_reset_tokens` menyimpan token pemulihan berdasarkan alamat email dan tidak memiliki foreign key langsung ke `users`.
- Modul lama seperti supplier, purchase order, resep, stock opname, point rule, dan warehouse setting tidak dimasukkan karena telah dihapus dari model aktif.

## 5. Activity Diagram — Pencatatan Barang Masuk/Keluar

```mermaid
flowchart TD
    A([Mulai]) --> B[Pengguna membuka form transaksi]
    B --> C[Sistem membuat submission token UUID]
    C --> D[Pengguna memilih barang dan mengisi data transaksi]
    D --> E[Pengguna menekan Simpan]
    E --> F{Hak akses sesuai?}
    F -- Tidak --> F1[Sistem menolak akses]
    F1 --> Z([Selesai])
    F -- Ya --> G{Data valid?}
    G -- Tidak --> G1[Tampilkan pesan validasi]
    G1 --> D
    G -- Ya --> H[Mulai transaksi database]
    H --> I[Simpan kunci idempotensi]
    I --> J{Token pengguna sudah ada?}
    J -- Ya --> K{Hash permintaan sama?}
    K -- Ya --> K1[Jangan ubah stok]
    K1 --> K2[Tampilkan informasi transaksi sudah diproses]
    K2 --> Y[Commit atau tutup transaksi]
    K -- Tidak --> K3[Tolak token untuk data berbeda]
    K3 --> Y1[Rollback]
    Y1 --> Z
    J -- Belum --> L[Kunci data barang dengan lockForUpdate]
    L --> M{Jenis transaksi = keluar?}
    M -- Tidak --> N[Tambah stok barang]
    M -- Ya --> O{Jumlah lebih kecil atau sama dengan stok?}
    O -- Tidak --> O1[Tampilkan stok tidak mencukupi]
    O1 --> Y1
    O -- Ya --> P[Kurangi stok barang]
    N --> Q[Simpan transaksi stok]
    P --> Q
    Q --> R[Hubungkan kunci idempotensi dengan transaksi]
    R --> Y
    Y --> Z
```

## 6. Activity Diagram — Pengelolaan Stok Fisik dan Selisih

```mermaid
flowchart TD
    A([Mulai]) --> B[Head Bar atau Manajer membuka laporan selisih stok]
    B --> C[Sistem memeriksa hak akses]
    C --> D{Memiliki hak akses?}
    D -- Tidak --> D1[Tampilkan akses ditolak]
    D1 --> Z([Selesai])
    D -- Ya --> E[Sistem mengambil stok sistem per barang]
    E -->     F[Head Bar atau Manajer memasukkan stok hasil penghitungan fisik]
    F --> G[Manajer menyimpan perubahan]
    G --> H{Semua nilai valid dan tidak negatif?}
    H -- Tidak --> H1[Tampilkan pesan validasi]
    H1 --> F
    H -- Ya --> I[Sistem memperbarui stok_fisik dan stok_fisik_at]
    I --> J[Sistem menghitung fisik - sistem]
    J --> K[Tampilkan status barang selisih dan total selisih]
    K --> Z
```

## 7. Sequence Diagram — Login

```mermaid
sequenceDiagram
    autonumber
    actor P as Pengguna
    participant V as Halaman Login
    participant AC as AuthController
    participant A as Auth Facade
    participant DB as Database

    P->>V: Isi email/username dan password
    P->>V: Kirim form login
    V->>AC: POST /login
    AC->>AC: Validasi input
    alt Input tidak valid
        AC-->>V: Kembalikan pesan validasi
        V-->>P: Tampilkan kesalahan
    else Input valid
        AC->>A: Auth::attempt(credentials)
        A->>DB: Cari pengguna berdasarkan email
        DB-->>A: Data pengguna
        A-->>AC: Berhasil / gagal
        alt Kredensial benar
            AC->>AC: Regenerasi session
            AC-->>V: Redirect ke dashboard
            V-->>P: Dashboard ditampilkan
        else Kredensial salah
            AC-->>V: Error email atau password salah
            V-->>P: Tampilkan kesalahan
        end
    end
```

## 8. Sequence Diagram — Barang Keluar

```mermaid
sequenceDiagram
    autonumber
    actor U as Bartender/Head Bar
    participant V as Form Barang Keluar
    participant C as TransaksiStokController
    participant G as Gate/Middleware
    participant DB as Database
    participant I as InventoryIdempotencyKey
    participant B as Barang
    participant T as TransaksiStok

    U->>V: Buka form barang keluar
    V->>C: GET /transaksi/keluar
    C->>V: Daftar barang + UUID submission token
    U->>V: Isi barang, jumlah, tanggal, referensi, dan keterangan
    U->>C: POST /transaksi/keluar
    C->>G: Periksa permission record-stock-out
    G-->>C: Diizinkan
    C->>C: Validasi request
    C->>DB: Begin transaction
    C->>I: Simpan user, UUID token, dan request hash

    alt Token sudah pernah digunakan dengan data sama
        I-->>C: Duplicate key
        C-->>V: Transaksi sudah diproses, stok tidak diubah
    else Token sudah digunakan dengan data berbeda
        I-->>C: Duplicate key + hash berbeda
        C->>DB: Rollback
        C-->>V: Pesan kunci transaksi tidak valid
    else Token baru
        C->>B: lockForUpdate() dan ambil stok
        alt Stok tidak mencukupi
            B-->>C: Stok < jumlah keluar
            C->>DB: Rollback
            C-->>V: Stok tidak mencukupi
        else Stok mencukupi
            C->>B: decrement stok
            C->>T: Simpan riwayat transaksi
            T-->>C: ID transaksi
            C->>I: Hubungkan transaksi_stok_id
            C->>DB: Commit
            C-->>V: Redirect + notifikasi berhasil
        end
    end
```

## 9. Sequence Diagram — Pembuatan Barang

```mermaid
sequenceDiagram
    autonumber
    actor U as Head Bar/Manajer
    participant V as Form Barang
    participant C as BarangController
    participant G as Gate/Middleware
    participant DB as Database
    participant B as Barang
    participant T as TransaksiStok

    U->>V: Isi data minuman dan stok awal
    U->>C: POST /barang
    C->>G: Periksa manage-master-data
    G-->>C: Diizinkan
    C->>C: Validasi field dan keunikan kode
    alt Kode barang kosong
        C->>C: Buat kode SKU otomatis
    end
    C->>DB: Begin transaction
    C->>B: Simpan master barang
    B-->>C: Barang tersimpan
    alt Stok awal lebih dari nol
        C->>T: Simpan transaksi masuk dengan referensi STOK-AWAL
    end
    C->>DB: Commit
    C-->>V: Redirect dan notifikasi berhasil
```

## 10. Sequence Diagram — Laporan dan Ekspor

```mermaid
sequenceDiagram
    autonumber
    actor U as Head Bar/Manajer
    participant V as Halaman Laporan
    participant C as LaporanController
    participant G as Gate
    participant LB as LaporanBuilder
    participant DB as Database
    participant PDF as DomPDF

    U->>V: Pilih jenis laporan dan filter
    V->>C: GET /laporan/{type}
    C->>G: Periksa view-laporan berdasarkan jenis dan role
    G-->>C: Diizinkan/ditolak
    alt Diizinkan
        C->>LB: Buat filter dan laporan
        LB->>DB: Query barang dan transaksi
        DB-->>LB: Data agregat
        LB-->>C: Kolom, baris, ringkasan, dan footer
        alt Tidak ada parameter export
            C-->>V: Render laporan HTML
        else Ekspor CSV
            C-->>U: Unduh file CSV
        else Ekspor PDF
            C->>PDF: Render view laporan ke A4 landscape
            PDF-->>U: Unduh file PDF
        end
    else Ditolak
        C-->>V: HTTP 403
    end
```

## 11. Hak Akses per Aktor

| Fungsi | Bartender | Head Bar | Manajer Operasional |
|---|:---:|:---:|:---:|
| Dashboard | Ya | Ya | Ya |
| Periksa stok | Ya | Ya | Ya |
| Riwayat transaksi | Ya | Ya | Ya |
| Barang masuk | Ya | Ya | Tidak |
| Barang keluar | Ya | Ya | Tidak |
| Kelola master barang | Tidak | Ya | Ya |
| Kelola pengguna | Tidak | Tidak | Ya |
| Laporan umum | Tidak | Ya | Ya |
| Laporan selisih stok | Tidak | Ya | Ya |
| Input stok fisik | Tidak | Ya | Ya |
| Ekspor laporan PDF/CSV | Tidak | Tidak | Ya |

## 12. Catatan Implementasi

- Aplikasi menggunakan Laravel, Eloquent, Blade, dan Tailwind CSS.
- Mutasi stok penting menggunakan database transaction dan row locking (`lockForUpdate`).
- Laporan dibangun dari `barangs` dan `transaksi_stoks`; sistem tidak menggunakan salinan data laporan tersendiri.
- Ekspor CSV menggunakan sanitasi untuk mencegah penyisipan formula.
- Model data aktif saat ini berfokus pada barang minuman, pengguna, transaksi stok, serta idempotensi transaksi.
- Diagram fisik ERD mengikuti migrasi aktif dan perubahan skema pada proyek, bukan modul legacy yang sudah dihapus.
