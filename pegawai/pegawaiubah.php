<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/upload_ttd.php';

$error = '';
$id    = get_str('idpegawai');

if ($id === '' && isset($_POST['idpegawai'])) {
    $id = post_str('idpegawai');
}
if ($id === '') {
    redirect('pegawailihat.php');
}

$stmt = mysqli_prepare($conn, 'SELECT idpegawai, NamaPegawai, TTD_Digital_Pegawai FROM pegawai WHERE idpegawai = ?');
mysqli_stmt_bind_param($stmt, 's', $id);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$data) {
    flash_set('error', 'Data pegawai tidak ditemukan.');
    redirect('pegawailihat.php');
}

if (isset($_POST['proses'])) {
    csrf_require();

    $nama    = post_str('NamaPegawai');
    $ttdLama = (string)($data['TTD_Digital_Pegawai'] ?? '');
    $ttd     = $ttdLama;

    if ($nama === '') {
        $error = 'Nama pegawai wajib diisi.';
    } elseif (strlen($nama) > 100) {
        $error = 'Nama pegawai maksimal 100 karakter.';
    } else {
        [$ttdBaru, $error] = ttd_handle_upload('TTD_file');

        if ($error === '') {
            if ($ttdBaru !== null) {
                $ttd = $ttdBaru;
            }
            $stmt = mysqli_prepare($conn, 'UPDATE pegawai SET NamaPegawai = ?, TTD_Digital_Pegawai = ? WHERE idpegawai = ?');
            mysqli_stmt_bind_param($stmt, 'sss', $nama, $ttd, $id);
            $ok = mysqli_stmt_execute($stmt);
            if (!$ok) {
                error_log('[TokoAdiMotor] Ubah pegawai gagal: ' . mysqli_stmt_error($stmt));
            }
            mysqli_stmt_close($stmt);

            if ($ttdBaru !== null) {
                if ($ok) {
                    if ($ttdLama !== '' && $ttdLama !== $ttdBaru) {
                        ttd_delete($ttdLama);
                    }
                } else {
                    ttd_delete($ttdBaru);
                }
            }

            if ($ok) {
                flash_set('success', 'Data pegawai berhasil diperbarui.');
                redirect('pegawailihat.php');
            }
            $error = 'Gagal memperbarui data pegawai. Silakan coba lagi.';
        }
    }

    $data['NamaPegawai'] = $nama;
}

include __DIR__ . '/../config/sidebar.php';
render_topbar('Form Edit Pegawai', ['Pegawai', 'Edit Pegawai']);
?>

<div class="page-body">
    <div class="card form-card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-user-pen" style="color: #f97316;"></i> Edit Data Pegawai</span>
        </div>
        <div class="card-body-padded">
            <?php render_error_alert($error); ?>

            <form action="" method="post" enctype="multipart/form-data">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="idpegawai" value="<?php echo e($data['idpegawai']); ?>">
                <div class="form-group">
                    <label class="form-label" for="idpegawaiView">ID Pegawai</label>
                    <input type="text" id="idpegawaiView" class="form-control"
                           value="<?php echo e($data['idpegawai']); ?>" readonly>
                </div>
                <div class="form-group">
                    <label class="form-label" for="NamaPegawai">Nama Pegawai</label>
                    <input type="text" id="NamaPegawai" name="NamaPegawai" class="form-control"
                           maxlength="100" value="<?php echo e($data['NamaPegawai']); ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="TTD_file">
                        TTD Digital
                        <span class="form-hint">(Kosongkan jika tidak ingin mengganti)</span>
                    </label>

                    <?php if (!empty($data['TTD_Digital_Pegawai'])): ?>
                        <div class="ttd-current-box">
                            <span class="form-hint">File TTD saat ini: </span>
                            <span class="badge-code badge-mono"><?php echo e($data['TTD_Digital_Pegawai']); ?></span>
                        </div>
                    <?php endif; ?>

                    <input type="file" name="TTD_file" id="TTD_file" class="form-control form-control-file"
                           accept=".jpg,.jpeg,.png" onchange="tampilkanNamaFile(this)">
                    <div id="info-namafile" class="ttd-preview-box">
                        <span class="form-hint">File baru dipilih: </span>
                        <span id="label-namafile" class="ttd-preview-badge"></span>
                        <span class="form-hint" style="display: block; margin-top: 3px;">
                            * File TTD lama akan dihapus otomatis setelah disimpan
                        </span>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" name="proses" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan Perubahan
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
