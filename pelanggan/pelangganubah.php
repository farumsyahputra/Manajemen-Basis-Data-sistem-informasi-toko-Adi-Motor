<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/koneksi.php';

$error = '';
$id    = get_str('idpelanggan');

if ($id === '' && isset($_POST['idpelanggan'])) {
    $id = post_str('idpelanggan');
}
if ($id === '') {
    redirect('pelangganlihat.php');
}

$stmt = mysqli_prepare($conn, 'SELECT idpelanggan, namapelanggan FROM pelanggan WHERE idpelanggan = ?');
mysqli_stmt_bind_param($stmt, 's', $id);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$data) {
    flash_set('error', 'Data pelanggan tidak ditemukan.');
    redirect('pelangganlihat.php');
}

if (isset($_POST['proses'])) {
    csrf_require();

    $nama = post_str('namapelanggan');

    if ($nama === '') {
        $error = 'Nama pelanggan wajib diisi.';
    } elseif (strlen($nama) > 100) {
        $error = 'Nama pelanggan maksimal 100 karakter.';
    } else {
        $stmt = mysqli_prepare($conn, 'UPDATE pelanggan SET namapelanggan = ? WHERE idpelanggan = ?');
        mysqli_stmt_bind_param($stmt, 'ss', $nama, $id);
        $ok = mysqli_stmt_execute($stmt);
        if (!$ok) {
            error_log('[TokoAdiMotor] Ubah pelanggan gagal: ' . mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);

        if ($ok) {
            flash_set('success', 'Data pelanggan berhasil diperbarui.');
            redirect('pelangganlihat.php');
        }
        $error = 'Gagal memperbarui data pelanggan. Silakan coba lagi.';
    }

    $data['namapelanggan'] = $nama;
}

include __DIR__ . '/../config/sidebar.php';
render_topbar('Form Edit Pelanggan', ['Pelanggan', 'Edit Pelanggan']);
?>

<div class="page-body">
    <div class="card form-card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-user-pen" style="color: #22c55e;"></i> Edit Data Pelanggan</span>
        </div>
        <div class="card-body-padded">
            <?php render_error_alert($error); ?>

            <form action="" method="post">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="idpelanggan" value="<?php echo e($data['idpelanggan']); ?>">
                <div class="form-group">
                    <label class="form-label" for="idpelangganView">ID Pelanggan</label>
                    <input type="text" id="idpelangganView" class="form-control"
                           value="<?php echo e($data['idpelanggan']); ?>" readonly>
                </div>
                <div class="form-group">
                    <label class="form-label" for="namapelanggan">Nama Pelanggan</label>
                    <input type="text" id="namapelanggan" name="namapelanggan" class="form-control"
                           maxlength="100" value="<?php echo e($data['namapelanggan']); ?>" required>
                </div>
                <div class="form-actions">
                    <button type="submit" name="proses" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan Perubahan
                    </button>
                    <a href="pelangganlihat.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../config/footer.php'; ?>
