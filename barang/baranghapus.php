<?php
require_once __DIR__ . '/../config/auth.php';
require_post_csrf();
require_once __DIR__ . '/../config/koneksi.php';

$id = post_str('KodeBarang');
if ($id !== '') {
    try {
        db_transaction($conn, static function (mysqli $conn) use ($id): void {
            // Catat faktur yang terdampak sebelum detail_faktur dihapus
            $stmt = mysqli_prepare($conn, 'SELECT DISTINCT NoFaktur FROM detail_faktur WHERE KodeBarang = ?');
            mysqli_stmt_bind_param($stmt, 's', $id);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $affectedInvoices = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare($conn, 'DELETE FROM detail_faktur WHERE KodeBarang = ?');
            mysqli_stmt_bind_param($stmt, 's', $id);
            if (!mysqli_stmt_execute($stmt)) {
                $err = mysqli_stmt_error($stmt);
                mysqli_stmt_close($stmt);
                throw new RuntimeException($err);
            }
            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare($conn, 'DELETE FROM barang WHERE KodeBarang = ?');
            mysqli_stmt_bind_param($stmt, 's', $id);
            if (!mysqli_stmt_execute($stmt)) {
                $err = mysqli_stmt_error($stmt);
                mysqli_stmt_close($stmt);
                throw new RuntimeException($err);
            }
            mysqli_stmt_close($stmt);

            // Hitung ulang total seluruh faktur yang terdampak agar tetap sinkron
            foreach ($affectedInvoices as $inv) {
                if (!faktur_recalculate_total($conn, (string)$inv['NoFaktur'])) {
                    throw new RuntimeException('Gagal memperbarui total faktur.');
                }
            }
        });
        flash_set('success', 'Data barang berhasil dihapus.');
    } catch (Throwable $e) {
        error_log('[TokoAdiMotor] Hapus barang gagal: ' . $e->getMessage());
        flash_set('error', 'Gagal menghapus data barang.');
    }
}

redirect('baranglihat.php');
