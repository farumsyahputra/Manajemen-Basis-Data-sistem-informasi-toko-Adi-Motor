<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/upload_ttd.php';

$error = '';
$id    = '';
$nama  = '';

if (isset($_POST['proses'])) {
    csrf_require();

    $id   = post_str('idpegawai');
    $nama = post_str('NamaPegawai');

    if ($id === '' || $nama === '') {
        $error = 'ID pegawai dan nama pegawai wajib diisi.';
    } elseif (strlen($id) > 10) {
        $error = 'ID pegawai maksimal 10 karakter.';
    } elseif (strlen($nama) > 100) {
        $error = 'Nama pegawai maksimal 100 karakter.';
    } else {
        [$ttdBaru, $error] = ttd_handle_upload('TTD_file');
        $ttd = $ttdBaru ?? '';

        if ($error === '') {
            $stmt = mysqli_prepare($conn, 'INSERT INTO pegawai (idpegawai, NamaPegawai, TTD_Digital_Pegawai) VALUES (?, ?, ?)');
            mysqli_stmt_bind_param($stmt, 'sss', $id, $nama, $ttd);
            $ok    = mysqli_stmt_execute($stmt);
            $errno = mysqli_stmt_errno($stmt);
            if (!$ok) {
                error_log('[TokoAdiMotor] Simpan pegawai gagal: ' . mysqli_stmt_error($stmt));
                if ($ttdBaru !== null) {
                    ttd_delete($ttdBaru); // jangan tinggalkan file yatim
                }
            }
            mysqli_stmt_close($stmt);

            if ($ok) {
                flash_set('success', 'Data pegawai berhasil ditambahkan.');
                redirect('pegawailihat.php');
            }
            $error = ($errno === 1062)
                ? 'ID pegawai "' . $id . '" sudah terdaftar. Gunakan ID lain.'
                : 'Gagal menyimpan data pegawai. Silakan coba lagi.';
        }
    }
}

include __DIR__ . '/../config/sidebar.php';
render_topbar('Form Tambah Pegawai', ['Pegawai', 'Tambah Pegawai']);
?>

<div class="page-body">
    <div class="card form-card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-user-plus" style="color: #f97316;"></i> Data Pegawai Baru</span>
        </div>
        <div class="card-body-padded">
            <?php render_error_alert($error); ?>

            <form action="" method="post" enctype="multipart/form-data">
                <?php echo csrf_field(); ?>
                <div class="form-group">
                    <label class="form-label" for="idpegawai">ID Pegawai</label>
                    <input type="text" id="idpegawai" name="idpegawai" class="form-control"
                           maxlength="10" value="<?php echo e($id); ?>" placeholder="Contoh: E001" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="NamaPegawai">Nama Pegawai</label>
                    <input type="text" id="NamaPegawai" name="NamaPegawai" class="form-control"
                           maxlength="100" value="<?php echo e($nama); ?>" placeholder="Nama lengkap pegawai" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="TTD_file">
                        TTD Digital
                        <span class="form-hint">(JPG/PNG, maks 2 MB — nama file dibuat acak otomatis)</span>
                    </label>
                    <input type="file" name="TTD_file" id="TTD_file" class="form-control form-control-file"
                           accept=".jpg,.jpeg,.png" onchange="tampilkanNamaFile(this)">
                    <div id="info-namafile" class="ttd-preview-box">
                        <span class="form-hint">File dipilih: </span>
                        <span id="label-namafile" class="ttd-preview-badge"></span>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" name="proses" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan
                    </button>
                    <a href="pegawailihat.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function tampilkanNamaFile(input) {
    const infoDiv = document.getElementById('info-namafile');
    const label = document.getElementById('label-namafile');
    if (input.files && input.files[0]) {
        const file = input.files[0];
        const sizeKb = Math.max(1, Math.round(file.size / 1024));
        label.textContent = file.name + ' (' + sizeKb + ' KB)';
        infoDiv.style.display = 'block';
    } else {
        infoDiv.style.display = 'none';
    }
}
</script>

<?php include __DIR__ . '/../config/footer.php'; ?>
