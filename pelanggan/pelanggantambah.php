<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/koneksi.php';

$error = '';
$id    = '';
$nama  = '';

if (isset($_POST['proses'])) {
    csrf_require();

    $id   = post_str('idpelanggan');
    $nama = post_str('namapelanggan');

    if ($id === '' || $nama === '') {
        $error = 'ID pelanggan dan nama pelanggan wajib diisi.';
    } elseif (strlen($id) > 10) {
        $error = 'ID pelanggan maksimal 10 karakter.';
    } elseif (strlen($nama) > 100) {
        $error = 'Nama pelanggan maksimal 100 karakter.';
    } else {
        $stmt = mysqli_prepare($conn, 'INSERT INTO pelanggan (idpelanggan, namapelanggan) VALUES (?, ?)');
        mysqli_stmt_bind_param($stmt, 'ss', $id, $nama);
        $ok    = mysqli_stmt_execute($stmt);
        $errno = mysqli_stmt_errno($stmt);
        if (!$ok) {
            error_log('[TokoAdiMotor] Simpan pelanggan gagal: ' . mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);

        if ($ok) {
            flash_set('success', 'Data pelanggan berhasil ditambahkan.');
            redirect('pelangganlihat.php');
        }
        $error = ($errno === 1062)
            ? 'ID pelanggan "' . $id . '" sudah terdaftar. Gunakan ID lain.'
            : 'Gagal menyimpan data pelanggan. Silakan coba lagi.';
    }
}

include __DIR__ . '/../config/sidebar.php';
render_topbar('Form Tambah Pelanggan', ['Pelanggan', 'Tambah Pelanggan']);
?>

<div class="page-body">
    <div class="card form-card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-user-plus" style="color: #22c55e;"></i> Data Pelanggan Baru</span>
        </div>
        <div class="card-body-padded">
            <?php render_error_alert($error); ?>

            <form action="" method="post">
                <?php echo csrf_field(); ?>
                <div class="form-group">
                    <label class="form-label" for="idpelanggan">ID Pelanggan</label>
                    <input type="text" id="idpelanggan" name="idpelanggan" class="form-control"
                           maxlength="10" value="<?php echo e($id); ?>" placeholder="Contoh: P001" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="namapelanggan">Nama Pelanggan</label>
                    <input type="text" id="namapelanggan" name="namapelanggan" class="form-control"
                           maxlength="100" value="<?php echo e($nama); ?>" placeholder="Nama lengkap pelanggan" required>
                </div>
                <div class="form-actions">
                    <button type="submit" name="proses" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan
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
