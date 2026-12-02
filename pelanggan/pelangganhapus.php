<?php
require_once __DIR__ . '/../config/auth.php';
require_post_csrf();
require_once __DIR__ . '/../config/koneksi.php';

$id = post_str('idpelanggan');
if ($id !== '') {
    try {
        db_transaction($conn, static function (mysqli $conn) use ($id): void {
            $queries = [
                'DELETE FROM detail_faktur WHERE NoFaktur IN (SELECT NoFaktur FROM faktur WHERE IDPELANGGAN = ?)',
                'DELETE FROM faktur WHERE IDPELANGGAN = ?',
                'DELETE FROM pelanggan WHERE idpelanggan = ?',
            ];
            foreach ($queries as $sql) {
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, 's', $id);
                if (!mysqli_stmt_execute($stmt)) {
                    $err = mysqli_stmt_error($stmt);
                    mysqli_stmt_close($stmt);
                    throw new RuntimeException($err);
                }
                mysqli_stmt_close($stmt);
            }
        });
        flash_set('success', 'Data pelanggan berhasil dihapus.');
    } catch (Throwable $e) {
        error_log('[TokoAdiMotor] Hapus pelanggan gagal: ' . $e->getMessage());
        flash_set('error', 'Gagal menghapus data pelanggan.');
    }
}

redirect('pelangganlihat.php');
