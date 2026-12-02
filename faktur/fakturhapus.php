<?php
require_once __DIR__ . '/../config/auth.php';
require_post_csrf();
require_once __DIR__ . '/../config/koneksi.php';

$no = post_str('NoFaktur');
if ($no !== '') {
    try {
        faktur_delete($conn, $no);
        unset($_SESSION['faktur_drafts'][$no]);
        flash_set('success', 'Data faktur berhasil dihapus.');
    } catch (Throwable $e) {
        error_log('[TokoAdiMotor] Hapus faktur gagal: ' . $e->getMessage());
        flash_set('error', 'Gagal menghapus data faktur.');
    }
}

redirect('fakturlihat.php');
