<?php
require_once __DIR__ . '/../config/auth.php';
require_post_csrf();
require_once __DIR__ . '/../config/koneksi.php';

$NoFaktur   = post_str('NoFaktur');
$KodeBarang = post_str('KodeBarang');
$isTambahMode = faktur_is_draft_mode($NoFaktur, post_str('mode'));

if ($NoFaktur === '' || $KodeBarang === '') {
    redirect('fakturlihat.php');
}

try {
    db_transaction($conn, static function (mysqli $conn) use ($NoFaktur, $KodeBarang): void {
        $stmt = mysqli_prepare($conn, 'DELETE FROM detail_faktur WHERE NoFaktur = ? AND KodeBarang = ?');
        mysqli_stmt_bind_param($stmt, 'ss', $NoFaktur, $KodeBarang);
        if (!mysqli_stmt_execute($stmt)) {
            $err = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            throw new RuntimeException($err);
        }
        mysqli_stmt_close($stmt);

        if (!faktur_recalculate_total($conn, $NoFaktur)) {
            throw new RuntimeException('Gagal memperbarui total faktur.');
        }
    });
    flash_set('success', 'Item barang berhasil dihapus dari faktur.');
} catch (Throwable $e) {
    error_log('[TokoAdiMotor] Hapus detail faktur gagal: ' . $e->getMessage());
    flash_set('error', 'Gagal menghapus item barang dari faktur.');
}

redirect(faktur_detail_url($NoFaktur, $isTambahMode));
