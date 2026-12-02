<?php
/**
 * TEMPLATE konfigurasi database.
 *
 * Cara pakai:
 *   1. Salin file ini menjadi  config/database.php
 *   2. Isi nilai sesuai akun hosting Anda (lihat panel hosting -> MySQL Databases)
 *   3. JANGAN commit config/database.php ke Git (sudah ada di .gitignore)
 *
 * Contoh shared hosting (Byet.host / InfinityFree):
 *   host     => 'sqlXXX.byethost.com' / 'sqlXXX.infinityfree.com'  (BUKAN 'localhost')
 *   username => 'b12_12345678' / 'if0_12345678'
 *   dbname   => 'b12_12345678_toko_adi_motor' / 'if0_12345678_toko_adi_motor'
 */
return [
    'host'     => 'localhost',
    'username' => 'USERNAME_DATABASE',
    'password' => 'PASSWORD_DATABASE',
    'dbname'   => 'NAMA_DATABASE',
    'port'     => 3306,
    // Aktifkan (true) hanya jika database remote mewajibkan SSL/TLS (mis. TiDB Cloud).
    'ssl'      => false,
];
