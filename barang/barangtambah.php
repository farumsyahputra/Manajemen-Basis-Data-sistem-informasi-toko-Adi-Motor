<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/koneksi.php';

$error = '';
$id    = '';
$nama  = '';
$harga = '';

if (isset($_POST['proses'])) {
    csrf_require();

    $id       = post_str('KodeBarang');
    $nama     = post_str('NamaBarang');
    $hargaRaw = post_str('HargaSatuan');
    $harga    = is_numeric($hargaRaw) ? (int)$hargaRaw : -1;

    if ($id === '' || $nama === '') {
        $error = 'Kode barang dan nama barang wajib diisi.';
    } elseif (strlen($id) > 10) {
        $error = 'Kode barang maksimal 10 karakter.';
    } elseif (strlen($nama) > 100) {
        $error = 'Nama barang maksimal 100 karakter.';
    } elseif (!is_numeric($hargaRaw) || $harga < 0) {
        $error = 'Harga satuan harus berupa angka 0 atau lebih.';
    } else {
        $stmt = mysqli_prepare($conn, 'INSERT INTO barang (KodeBarang, NamaBarang, HargaSatuan) VALUES (?, ?, ?)');
        mysqli_stmt_bind_param($stmt, 'ssi', $id, $nama, $harga);
        $ok    = mysqli_stmt_execute($stmt);
        $errno = mysqli_stmt_errno($stmt);
        if (!$ok) {
            error_log('[TokoAdiMotor] Simpan barang gagal: ' . mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);

        if ($ok) {
            flash_set('success', 'Data barang berhasil ditambahkan.');
            redirect('baranglihat.php');
        }
        $error = ($errno === 1062)
            ? 'Kode barang "' . $id . '" sudah terdaftar. Gunakan kode lain.'
            : 'Gagal menyimpan data barang. Silakan coba lagi.';
        $harga = $hargaRaw;
    }
}

include __DIR__ . '/../config/sidebar.php';
render_topbar('Form Tambah Barang', ['Barang', 'Tambah Barang']);
?>

<div class="page-body">
    <div class="card form-card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-box" style="color: #3b82f6;"></i> Data Barang Baru</span>
        </div>
        <div class="card-body-padded">
            <?php render_error_alert($error); ?>

            <form action="" method="post">
                <?php echo csrf_field(); ?>
                <div class="form-group">
                    <label class="form-label" for="KodeBarang">Kode Barang</label>
                    <input type="text" id="KodeBarang" name="KodeBarang" class="form-control"
                           maxlength="10" value="<?php echo e($id); ?>" placeholder="Contoh: BRG01" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="NamaBarang">Nama Barang</label>
                    <input type="text" id="NamaBarang" name="NamaBarang" class="form-control"
                           maxlength="100" value="<?php echo e($nama); ?>" placeholder="Nama barang / sparepart" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="HargaSatuan">Harga Satuan (Rp)</label>
                    <input type="number" id="HargaSatuan" name="HargaSatuan" class="form-control"
                           min="0" value="<?php echo e($harga); ?>" placeholder="0" required>
                </div>
                <div class="form-actions">
                    <button type="submit" name="proses" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan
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
