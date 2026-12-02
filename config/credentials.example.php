<?php
/**
 * TEMPLATE akun login admin.
 *
 * Cara pakai:
 *   1. Salin file ini menjadi  config/credentials.php
 *   2. Buat hash password baru (BCRYPT) lewat terminal:
 *        php -r "echo password_hash('PASSWORD_BARU_ANDA', PASSWORD_BCRYPT, ['cost'=>12]);"
 *      lalu tempel hasilnya (diawali $2y$) ke 'password_hash'.
 *      (Tanpa terminal: buat file sementara berisi
 *        <?php echo password_hash('PASSWORD_BARU_ANDA', PASSWORD_BCRYPT); 
 *       buka sekali di browser, salin hasilnya, lalu HAPUS file itu.)
 *   3. JANGAN commit config/credentials.php ke Git (sudah ada di .gitignore)
 */
return [
    'username'      => 'admin',
    'password_hash' => 'GANTI_DENGAN_HASH_BCRYPT',
];
