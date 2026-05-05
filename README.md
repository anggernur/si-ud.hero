# SI-UDHERO - Sistem Informasi Penjualan dan Pembelian

Aplikasi web untuk mengelola data barang, transaksi pembelian, transaksi penjualan, dan laporan operasional toko UD HERO.

## 📋 Daftar Isi

- [Deskripsi Singkat](#deskripsi-singkat)
- [Fitur Utama](#fitur-utama)
- [Persyaratan](#persyaratan)
- [Instalasi](#instalasi)
- [Struktur Folder](#struktur-folder)
- [Cara Menggunakan](#cara-menggunakan)
- [Akun Default](#akun-default)
- [Dokumentasi Lanjutan](#dokumentasi-lanjutan)

## 🎯 Deskripsi Singkat

SI-UDHERO adalah sistem informasi berbasis web yang dirancang untuk memudahkan pencatatan dan pengelolaan:
- **Master Data Barang**: Kode, nama, harga beli, harga jual, dan stok
- **Transaksi Pembelian**: Input barang masuk dengan otomatis menambah stok
- **Transaksi Penjualan**: Input barang keluar dengan validasi stok dan otomatis mengurangi stok
- **Laporan Transaksi**: Filter berdasarkan jenis laporan dan rentang tanggal

Stack teknologi: **PHP Native**, **MySQL**, **Bootstrap 5**, **Font Awesome**

## ✨ Fitur Utama

1. **Autentikasi & Session Management**
   - Login dengan username dan password
   - Password di-hash dengan bcrypt
   - Session timeout otomatis

2. **Dashboard**
   - Ringkasan total barang, stok, pembelian, dan penjualan
   - Informasi waktu sistem terkini

3. **Manajemen Data Barang**
   - CRUD lengkap (Create, Read, Update, Delete)
   - Visualisasi stok dengan badge warna
   - Modal form untuk input dan edit

4. **Transaksi Pembelian**
   - Pencatatan pembelian barang dari supplier
   - Otomatis tambah stok barang
   - Riwayat pembelian dengan kalkulasi harga

5. **Transaksi Penjualan**
   - Pencatatan penjualan barang ke pelanggan
   - Validasi stok: tidak bisa jual jika stok kurang
   - Otomatis kurangi stok barang
   - Riwayat penjualan dengan kalkulasi harga

6. **Laporan Transaksi**
   - Filter laporan pembelian atau penjualan
   - Filter berdasarkan rentang tanggal
   - Kalkulasi grand total otomatis
   - Fitur cetak untuk dokumentasi

## 🔧 Persyaratan

- **Server**: Apache (XAMPP atau sejenisnya)
- **PHP**: 7.4 atau lebih tinggi
- **Database**: MySQL 5.7 atau lebih tinggi
- **Browser**: Modern (Chrome, Firefox, Safari, Edge)

## 📦 Instalasi

### 1. Download dan Letakkan File

```bash
# Letakkan folder si-udhero di:
C:\xampp\htdocs\si-udhero
```

### 2. Jalankan Apache dan MySQL

Buka XAMPP Control Panel:
- Klik **Start** pada modul Apache
- Klik **Start** pada modul MySQL

### 3. Buat Database

Buka browser dan akses phpMyAdmin:

```
http://localhost/phpmyadmin
```

Langkah-langkahnya:
1. Klik tab **Databases**
2. Masukkan nama `si_udhero` di kolom "Database name"
3. Klik **Create**
4. Pilih database `si_udhero` dari panel kiri
5. Klik tab **Import**
6. Klik **Choose File** dan pilih file `database.sql` dari folder proyek
7. Klik **Import**

### 4. Akses Aplikasi

Buka browser dan ketikkan:

```
http://localhost/si-udhero/login.php
```

## 📁 Struktur Folder

```
si-udhero/
├── includes/
│   ├── bootstrap.php          # Inisialisasi bootstrap aplikasi
│   ├── config.php             # Konfigurasi database dan helper functions
│   ├── header.php             # Wrapper untuk header
│   ├── footer.php             # Wrapper untuk footer
│   ├── layout/
│   │   ├── header.php         # Template header utama
│   │   └── footer.php         # Template footer utama
│   └── partials/
│       ├── sidebar.php        # Menu navigasi sidebar
│       └── topbar.php         # Top navigation bar
├── assets/
│   ├── css/
│   │   └── style.css          # CSS custom aplikasi
│   └── js/
│       └── app.js             # JavaScript umum
├── modules/
│   ├── auth/
│   │   ├── login.php          # Halaman dan logika login
│   │   └── logout.php         # Proses logout
│   ├── dashboard/
│   │   └── index.php          # Halaman dashboard
│   ├── items/
│   │   └── index.php          # Manajemen data barang
│   ├── purchases/
│   │   └── index.php          # Transaksi pembelian
│   ├── sales/
│   │   └── index.php          # Transaksi penjualan
│   └── reports/
│       └── index.php          # Laporan transaksi
├── login.php                  # Wrapper ke modules/auth/login.php
├── logout.php                 # Wrapper ke modules/auth/logout.php
├── dashboard.php              # Wrapper ke modules/dashboard/index.php
├── items.php                  # Wrapper ke modules/items/index.php
├── purchases.php              # Wrapper ke modules/purchases/index.php
├── sales.php                  # Wrapper ke modules/sales/index.php
├── reports.php                # Wrapper ke modules/reports/index.php
├── database.sql               # Skema database dan data awal
├── prd.md                     # Product Requirements Document
├── README.md                  # Dokumentasi ini
└── .gitignore                 # File yang diabaikan git (opsional)
```

### Penjelasan Struktur

| Folder/File | Tujuan |
|-------------|--------|
| `includes/` | Konfigurasi, bootstrap, dan template layout |
| `assets/` | CSS dan JavaScript bersama |
| `modules/` | Kode utama per fitur/modul |
| `*.php` di root | Wrapper agar URL lama tetap kompatibel |
| `database.sql` | DDL dan DML database |

## 🚀 Cara Menggunakan

### 1. Login

```
URL: http://localhost/si-udhero/login.php
Username: admin
Password: password
```

### 2. Dashboard

Setelah login, Anda akan melihat:
- Total barang
- Total stok keseluruhan
- Jumlah pembelian
- Jumlah penjualan

### 3. Manajemen Barang

Menu: **Data Barang**

Anda dapat:
- **Tambah barang**: Klik tombol "Tambah Barang" untuk membuka form
- **Edit barang**: Klik tombol edit pada baris barang
- **Hapus barang**: Klik tombol hapus dan konfirmasi
- **Lihat stok**: Stok ditampilkan dengan badge (merah jika ≤ 5, hijau jika > 5)

### 4. Input Pembelian

Menu: **Pembelian**

Langkah-langkahnya:
1. Isi tanggal pembelian
2. Masukkan nama supplier (opsional)
3. Pilih barang dari dropdown
4. Masukkan jumlah dan harga beli
5. Sistem otomatis hitung subtotal
6. Klik tombol **Simpan Transaksi**
7. Stok barang akan bertambah otomatis

### 5. Input Penjualan

Menu: **Penjualan**

Langkah-langkahnya:
1. Isi tanggal penjualan
2. Masukkan nama pelanggan (opsional)
3. Pilih barang dari dropdown (hanya barang dengan stok > 0)
4. Masukkan jumlah dan harga jual
5. Sistem otomatis hitung subtotal
6. Klik tombol **Simpan Transaksi**
7. Stok barang akan berkurang otomatis
8. Jika stok tidak cukup, sistem akan menampilkan pesan error

### 6. Laporan

Menu: **Laporan**

Fitur laporan:
- **Jenis Laporan**: Pilih antara "Laporan Penjualan" atau "Laporan Pembelian"
- **Dari Tanggal**: Tanggal awal periode
- **Sampai Tanggal**: Tanggal akhir periode
- **Filter**: Klik tombol Filter untuk refresh data
- **Cetak**: Klik tombol Cetak untuk print laporan

## 👤 Akun Default

| Field | Nilai |
|-------|-------|
| Username | admin |
| Password | password |
| Role | admin |

> ⚠️ **Keamanan**: Pastikan untuk mengubah password default setelah instalasi pertama kali.

## 📖 Dokumentasi Lanjutan

Untuk informasi lebih detail tentang fitur, tujuan produk, dan rencana pengembangan, lihat:

- **[prd.md](prd.md)** - Product Requirements Document dengan spesifikasi lengkap

## 🔐 Catatan Keamanan

1. **Password Hash**: Semua password disimpan dalam bentuk hash bcrypt
2. **Prepared Statement**: Query database menggunakan prepared statement untuk cegah SQL Injection
3. **Session Check**: Akses halaman utama dibatasi hanya untuk pengguna yang sudah login
4. **CSRF Protection**: Gunakan session token untuk transaksi penting (rencana pengembangan)

## 🐛 Troubleshooting

### Error: "Connection failed"
- Pastikan MySQL sudah dijalankan di XAMPP Control Panel
- Periksa setting database di `includes/config.php` (host, user, password, database name)

### Error: "Access denied"
- Pastikan table `users` sudah ada di database
- Cek apakah user `admin` sudah ada dengan password yang di-hash

### Page tidak bisa diakses
- Pastikan Apache sudah running
- Periksa URL benar: `http://localhost/si-udhero/`
- Pastikan folder `si-udhero` ada di `C:\xampp\htdocs\`

## 📝 Lisensi

Aplikasi ini dibuat untuk tujuan pembelajaran dan internal UD HERO.

## 👨‍💻 Kontribusi

Untuk saran atau perbaikan, hubungi tim IT UD HERO.

---

**Terakhir diperbarui**: 5 Mei 2026
