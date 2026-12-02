<?php
require_once __DIR__ . '/../config/auth.php';
require_post_csrf();
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/upload_ttd.php';

$id = post_str('idpegawai');
if ($id !== '') {
    try {
        $ttdLama = db_transaction($conn, static function (mysqli $conn) use ($id): string {
            $stmt = mysqli_prepare($conn, 'SELECT TTD_Digital_Pegawai FROM pegawai WHERE idpegawai = ?');
            mysqli_stmt_bind_param($stmt, 's', $id);
            mysqli_stmt_execute($stmt);
            $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            $ttd = (string)($row['TTD_Digital_Pegawai'] ?? '');

            $queries = [
                'DELETE FROM detail_faktur WHERE NoFaktur IN (SELECT NoFaktur FROM faktur WHERE IDPEGAWAI = ?)',
                'DELETE FROM faktur WHERE IDPEGAWAI = ?',
                'DELETE FROM pegawai WHERE idpegawai = ?',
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

            return $ttd;
        });

        if ($ttdLama !== '') {
            ttd_delete($ttdLama);
        }
        flash_set('success', 'Data pegawai berhasil dihapus.');
    } catch (Throwable $e) {
        error_log('[TokoAdiMotor] Hapus pegawai gagal: ' . $e->getMessage());
        flash_set('error', 'Gagal menghapus data pegawai.');
    }
}

redirect('pegawailihat.php');
