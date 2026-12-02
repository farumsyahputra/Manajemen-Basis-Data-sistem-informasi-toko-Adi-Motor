<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/koneksi.php';

$error = '';
$no    = get_str('NoFaktur');

if ($no === '' && isset($_POST['NoFaktur'])) {
    $no = post_str('NoFaktur');
}
if ($no === '') {
    redirect('fakturlihat.php');
}

$stmt = mysqli_prepare($conn, 'SELECT NoFaktur, Tanggal, Total, IDPELANGGAN, IDPEGAWAI FROM faktur WHERE NoFaktur = ?');
mysqli_stmt_bind_param($stmt, 's', $no);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$data) {
    flash_set('error', 'Data faktur tidak ditemukan.');
    redirect('fakturlihat.php');
}

if (isset($_POST['proses'])) {
    csrf_require();

    $tgl = post_str('Tanggal');
    $pel = post_str('IDPELANGGAN');
    $peg = post_str('IDPEGAWAI');

    if ($tgl === '' || $pel === '' || $peg === '') {
        $error = 'Tanggal, pelanggan, dan pegawai wajib diisi.';
    } elseif (!is_valid_date($tgl)) {
        $error = 'Format tanggal tidak valid.';
    } else {
        $stmt = mysqli_prepare($conn, 'UPDATE faktur SET Tanggal = ?, IDPELANGGAN = ?, IDPEGAWAI = ? WHERE NoFaktur = ?');
        mysqli_stmt_bind_param($stmt, 'ssss', $tgl, $pel, $peg, $no);
        $ok = mysqli_stmt_execute($stmt);
        if (!$ok) {
            error_log('[TokoAdiMotor] Ubah faktur gagal: ' . mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);

        if ($ok) {
            flash_set('success', 'Data faktur berhasil diperbarui.');
            redirect('fakturlihat.php');
        }
        $error = 'Gagal memperbarui data faktur. Pastikan pelanggan dan pegawai valid.';
    }

    $data['Tanggal']     = $tgl;
    $data['IDPELANGGAN'] = $pel;
    $data['IDPEGAWAI']   = $peg;
}

$qPelanggan = mysqli_query($conn, 'SELECT idpelanggan, namapelanggan FROM pelanggan ORDER BY namapelanggan ASC');
$pelangganList = $qPelanggan ? mysqli_fetch_all($qPelanggan, MYSQLI_ASSOC) : [];

$qPegawai = mysqli_query($conn, 'SELECT idpegawai, NamaPegawai FROM pegawai ORDER BY NamaPegawai ASC');
$pegawaiList = $qPegawai ? mysqli_fetch_all($qPegawai, MYSQLI_ASSOC) : [];

include __DIR__ . '/../config/sidebar.php';
render_topbar('Form Edit Faktur', ['Faktur', 'Edit Faktur']);
?>

<div class="page-body">
    <div class="card form-card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-file-pen" style="color: #a855f7;"></i> Edit Data Faktur</span>
        </div>
        <div class="card-body-padded">
            <?php render_error_alert($error); ?>

            <form action="" method="post">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="NoFaktur" value="<?php echo e($data['NoFaktur']); ?>">
                <div class="form-group">
                    <label class="form-label" for="NoFakturView">No Faktur</label>
                    <input type="text" id="NoFakturView" class="form-control"
                           value="<?php echo e($data['NoFaktur']); ?>" readonly>
                </div>
                <div class="form-group">
                    <label class="form-label" for="Tanggal">Tanggal</label>
                    <input type="date" id="Tanggal" name="Tanggal" class="form-control"
                           value="<?php echo e($data['Tanggal']); ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="TotalView">Total (Rp)</label>
                    <input type="number" id="TotalView" class="form-control"
                           value="<?php echo e($data['Total']); ?>" readonly>
                </div>
                <div class="form-group">
                    <label class="form-label" for="IDPELANGGAN">Pilih Pelanggan</label>
                    <select id="IDPELANGGAN" name="IDPELANGGAN" class="form-control" required>
                        <option value="">-- Pilih Pelanggan --</option>
                        <?php foreach ($pelangganList as $p): ?>
                            <option value="<?php echo e($p['idpelanggan']); ?>"
                                    <?php echo ($p['idpelanggan'] === $data['IDPELANGGAN']) ? 'selected' : ''; ?>>
                                <?php echo e($p['idpelanggan'] . ' - ' . $p['namapelanggan']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="IDPEGAWAI">Pilih Pegawai</label>
                    <select id="IDPEGAWAI" name="IDPEGAWAI" class="form-control" required>
                        <option value="">-- Pilih Pegawai --</option>
                        <?php foreach ($pegawaiList as $pg): ?>
                            <option value="<?php echo e($pg['idpegawai']); ?>"
                                    <?php echo ($pg['idpegawai'] === $data['IDPEGAWAI']) ? 'selected' : ''; ?>>
                                <?php echo e($pg['idpegawai'] . ' - ' . $pg['NamaPegawai']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-actions">
                    <button type="submit" name="proses" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan Perubahan
                    </button>
                    <a href="fakturlihat.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../config/footer.php'; ?>
