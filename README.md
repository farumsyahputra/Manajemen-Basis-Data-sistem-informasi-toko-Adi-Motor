# 🏍️ Sistem Informasi Toko Adi Motor

Aplikasi web manajemen toko sparepart dan bengkel motor berbasis **PHP Native** dan **MySQL**. Proyek ini dibuat untuk pengelolaan data pegawai, pelanggan, barang, serta transaksi faktur penjualan secara terpusat.

---

## 📋 Fitur Utama

- 🔐 **Autentikasi & Keamanan Sesi** — Login/logout admin dengan hash BCRYPT (`config/credentials.php`), proteksi CSRF, pembatasan percobaan login gagal (*rate limiting*), serta *auto-logout* saat sesi idle 15 menit
- 📊 **Dashboard Ringkasan** — Menampilkan jumlah data pegawai, pelanggan, barang, faktur, dan pintasan aksi cepat
- 📦 **Manajemen Barang** — CRUD data sparepart (tambah, lihat, ubah, hapus)
- 👥 **Manajemen Pelanggan** — CRUD data pelanggan toko
- 👷 **Manajemen Pegawai** — CRUD data pegawai beserta upload tanda tangan digital (`JPG`/`PNG`, maks. 2 MB)
- 🧾 **Transaksi & Faktur** — Pembuatan faktur penjualan beserta detail item dengan kalkulasi total otomatis berbasis transaksi database
- 🖨️ **Cetak Faktur** — Fitur cetak faktur transaksi langsung dari browser

---

## 🛠️ Teknologi yang Digunakan

| Teknologi | Keterangan |
|-----------|------------|
| PHP Native | Backend PHP 7.4+ / 8.x dengan `mysqli` prepared statements |
| MySQL / MariaDB | Database relasional (`toko_adi_motor`) |
| XAMPP / Apache | Web server lokal + proteksi `.htaccess` |
| HTML & CSS | Antarmuka responsif (Google Fonts *Inter* & *Font Awesome*) |

---

## 🗂️ Struktur Folder

```
TokoAdiMotor/
├── ASSET/
│   └── TTD/                        # Penyimpanan gambar TTD pegawai (+ .htaccess)
├── barang/                         # Halaman CRUD data barang
│   ├── baranglihat.php
│   ├── barangtambah.php
│   ├── barangubah.php
│   └── baranghapus.php
├── config/                         # Konfigurasi, autentikasi & helper aplikasi
│   ├── .htaccess                   # Memblokir akses URL langsung ke folder config
│   ├── auth.php                    # Manajemen sesi, login guard, & token CSRF
│   ├── credentials.example.php     # Template akun admin (salin ke credentials.php)
│   ├── database.example.php        # Template koneksi DB (salin ke database.php)
│   ├── footer.php                  # Penutup layout aplikasi
│   ├── helpers.php                 # Helper transaksi DB, format tanggal & Rupiah
│   ├── koneksi.php                 # Inisialisasi koneksi MySQL dari database.php
│   ├── sidebar.php                 # Layout header, sidebar navigasi & CSS terpusat
│   └── upload_ttd.php              # Validasi & upload gambar TTD pegawai
├── faktur/                         # Halaman transaksi & faktur
│   ├── fakturlihat.php
│   ├── fakturtambah.php
│   ├── fakturubah.php
│   ├── fakturhapus.php
│   ├── fakturdetaillihat.php
│   ├── fakturdetailtambah.php
│   ├── fakturdetailubah.php
│   ├── fakturdetailhapus.php
│   └── fakturcetak.php
├── pegawai/                        # Halaman CRUD data pegawai
├── pelanggan/                      # Halaman CRUD data pelanggan
├── .htaccess                       # Proteksi file sensitif & security headers
├── .gitignore
├── dashboard.php                   # Halaman utama dashboard
├── index.php                       # Halaman awal / landing page
├── login.php                       # Halaman login
├── logout.php                      # Proses logout
├── README.md
└── toko_adi_motor.sql              # File dump struktur & data awal database
```

> **Catatan:** File `config/database.php`, `config/credentials.php`, dan `config/login_attempts.json` sengaja diabaikan oleh Git (`.gitignore`) agar kredensial lokal/hosting tidak ikut ter-commit ke repositori.

---

## ⚙️ Cara Instalasi

### Prasyarat
- [XAMPP](https://www.apachefriends.org/) (PHP 7.4+ / 8.x & MySQL/MariaDB)
- Browser modern (Chrome, Firefox, Edge)

### Langkah-langkah

**1. Clone repositori ke direktori `htdocs` XAMPP**
```bash
git clone https://github.com/farumsyahputra/Manajemen-Basis-Data-sistem-informasi-toko-Adi-Motor.git TokoAdiMotor
```
Letakkan di dalam folder `htdocs` XAMPP, misalnya:
```
C:\xampp\htdocs\TokoAdiMotor\
```

**2. Import database**
- Buka **phpMyAdmin** di browser: `http://localhost/phpmyadmin`
- Buat database baru bernama `toko_adi_motor`
- Pilih database tersebut, klik tab **Import**
- Pilih file `toko_adi_motor.sql` dari folder proyek ini, lalu klik **Go**

**3. Konfigurasi koneksi database**
- Salin `config/database.example.php` menjadi `config/database.php`
- Sesuaikan parameter koneksi MySQL (contoh default XAMPP lokal):

```php
<?php
return [
    'host'     => 'localhost',
    'username' => 'root',
    'password' => '',
    'dbname'   => 'toko_adi_motor',
    'port'     => 3306,
    'ssl'      => false,
];
```

**4. Konfigurasi akun login admin**
- Salin `config/credentials.example.php` menjadi `config/credentials.php`
- Buat hash password BCRYPT melalui terminal:
```bash
php -r "echo password_hash('PASSWORD_BARU_ANDA', PASSWORD_BCRYPT, ['cost'=>12]);"
```
- Tempel hasilnya ke `'password_hash'` di `config/credentials.php`:
```php
<?php
return [
    'username'      => 'admin',
    'password_hash' => '$2y$12$...',
];
```

**5. Jalankan aplikasi**
- Pastikan **Apache** dan **MySQL** sudah berjalan di XAMPP Control Panel
- Buka browser dan akses:
```
http://localhost/TokoAdiMotor/
```

---

## 📄 Lisensi

Proyek ini dibuat untuk keperluan edukasi dan latihan mata kuliah **Manajemen Basis Data**.

---

## 👨‍💻 Developer

**Farum Syah Putra**  
Sistem Informasi Toko Adi Motor
