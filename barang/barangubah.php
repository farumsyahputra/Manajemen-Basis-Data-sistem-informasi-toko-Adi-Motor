<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/koneksi.php';

$error = '';
$id    = get_str('KodeBarang');

if ($id === '' && isset($_POST['KodeBarang'])) {
    $id = post_str('KodeBarang');
}
if ($id === '') {
    redirect('baranglihat.php');
}

$stmt = mysqli_prepare($conn, 'SELECT KodeBarang, NamaBarang, HargaSatuan FROM barang WHERE KodeBarang = ?');
mysqli_stmt_bind_param($stmt, 's', $id);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$data) {
    flash_set('error', 'Data barang tidak ditemukan.');
    redirect('baranglihat.php');
}

if (isset($_POST['proses'])) {
    csrf_require();

    $nama     = post_str('NamaBarang');
    $hargaRaw = post_str('HargaSatuan');
    $harga    = is_numeric($hargaRaw) ? (int)$hargaRaw : -1;

    if ($nama === '') {
        $error = 'Nama barang wajib diisi.';
    } elseif (strlen($nama) > 100) {
        $error = 'Nama barang maksimal 100 karakter.';
    } elseif (!is_numeric($hargaRaw) || $harga < 0) {
        $error = 'Harga satuan harus berupa angka 0 atau lebih.';
    } else {
        $stmt = mysqli_prepare($conn, 'UPDATE barang SET NamaBarang = ?, HargaSatuan = ? WHERE KodeBarang = ?');
        mysqli_stmt_bind_param($stmt, 'sis', $nama, $harga, $id);
        $ok = mysqli_stmt_execute($stmt);
        if (!$ok) {
            error_log('[TokoAdiMotor] Ubah barang gagal: ' . mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);

        if ($ok) {
            flash_set('success', 'Data barang berhasil diperbarui.');
            redirect('baranglihat.php');
        }
        $error = 'Gagal memperbarui data barang. Silakan coba lagi.';
    }

    $data['NamaBarang']  = $nama;
    $data['HargaSatuan'] = $hargaRaw;
}

include __DIR__ . '/../config/sidebar.php';
render_topbar('Form Edit Barang', ['Barang', 'Edit Barang']);
?>

<div class="page-body">
    <div class="card form-card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-box-open" style="color: #3b82f6;"></i> Edit Data Barang</span>
        </div>
        <div class="card-body-padded">
            <?php render_error_alert($error); ?>

            <form action="" method="post">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="KodeBarang" value="<?php echo e($data['KodeBarang']); ?>">
                <div class="form-group">
                    <label class="form-label" for="KodeBarangView">Kode Barang</label>
                    <input type="text" id="KodeBarangView" class="form-control"
                           value="<?php echo e($data['KodeBarang']); ?>" readonly>
                </div>
                <div class="form-group">
                    <label class="form-label" for="NamaBarang">Nama Barang</label>
                    <input type="text" id="NamaBarang" name="NamaBarang" class="form-control"
                           maxlength="100" value="<?php echo e($data['NamaBarang']); ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="HargaSatuan">Harga Satuan (Rp)</label>
                    <input type="number" id="HargaSatuan" name="HargaSatuan" class="form-control"
                           min="0" value="<?php echo e($data['HargaSatuan']); ?>" required>
                </div>
                <div class="form-actions">
                    <button type="submit" name="proses" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan Perubahan
                    </button>
                    <a href="baranglihat.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../config/footer.php'; ?>
