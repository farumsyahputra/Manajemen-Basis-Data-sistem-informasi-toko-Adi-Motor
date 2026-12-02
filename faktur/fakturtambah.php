<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/koneksi.php';

$error = '';
$no    = '';
$tgl   = date('Y-m-d');
$pel   = '';
$peg   = '';

if (isset($_POST['proses'])) {
    csrf_require();

    $no    = post_str('NoFaktur');
    $tgl   = post_str('Tanggal');
    $pel   = post_str('IDPELANGGAN');
    $peg   = post_str('IDPEGAWAI');
    $total = 0;

    if ($no === '' || $tgl === '' || $pel === '' || $peg === '') {
        $error = 'Seluruh kolom faktur wajib diisi.';
    } elseif (strlen($no) > 15) {
        $error = 'Nomor faktur maksimal 15 karakter.';
    } elseif (!is_valid_date($tgl)) {
        $error = 'Format tanggal tidak valid.';
    } else {
        $stmt = mysqli_prepare(
            $conn,
            'INSERT INTO faktur (NoFaktur, Tanggal, Total, IDPELANGGAN, IDPEGAWAI) VALUES (?, ?, ?, ?, ?)'
        );
        mysqli_stmt_bind_param($stmt, 'ssiss', $no, $tgl, $total, $pel, $peg);
        $ok    = mysqli_stmt_execute($stmt);
        $errno = mysqli_stmt_errno($stmt);
        if (!$ok) {
            error_log('[TokoAdiMotor] Simpan faktur gagal: ' . mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);

        if ($ok) {
            $_SESSION['faktur_drafts'][$no] = true;
            flash_set('success', 'Faktur baru berhasil dibuat. Silakan tambahkan item barang.');
            redirect(faktur_detail_url($no, true));
        }
        $error = ($errno === 1062)
            ? 'Nomor faktur "' . $no . '" sudah terdaftar. Gunakan nomor lain.'
            : 'Gagal menyimpan data faktur. Pastikan pelanggan dan pegawai valid.';
    }
}

$qPelanggan = mysqli_query($conn, 'SELECT idpelanggan, namapelanggan FROM pelanggan ORDER BY namapelanggan ASC');
$pelangganList = $qPelanggan ? mysqli_fetch_all($qPelanggan, MYSQLI_ASSOC) : [];

$qPegawai = mysqli_query($conn, 'SELECT idpegawai, NamaPegawai FROM pegawai ORDER BY NamaPegawai ASC');
$pegawaiList = $qPegawai ? mysqli_fetch_all($qPegawai, MYSQLI_ASSOC) : [];

include __DIR__ . '/../config/sidebar.php';
render_topbar('Form Tambah Faktur', ['Faktur', 'Tambah Faktur']);
?>

<div class="page-body">
    <div class="card form-card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-file-invoice" style="color: #a855f7;"></i> Data Faktur Baru</span>
        </div>
        <div class="card-body-padded">
            <?php render_error_alert($error); ?>

            <form action="" method="post">
                <?php echo csrf_field(); ?>
                <div class="form-group">
                    <label class="form-label" for="NoFaktur">No Faktur</label>
                    <input type="text" id="NoFaktur" name="NoFaktur" class="form-control"
                           maxlength="15" value="<?php echo e($no); ?>" placeholder="Contoh: FAC-002" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="Tanggal">Tanggal</label>
                    <input type="date" id="Tanggal" name="Tanggal" class="form-control"
                           value="<?php echo e($tgl); ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="IDPELANGGAN">Pilih Pelanggan</label>
                    <select id="IDPELANGGAN" name="IDPELANGGAN" class="form-control" required>
                        <option value="">-- Pilih Pelanggan --</option>
                        <?php foreach ($pelangganList as $p): ?>
                            <option value="<?php echo e($p['idpelanggan']); ?>"
                                    <?php echo ($p['idpelanggan'] === $pel) ? 'selected' : ''; ?>>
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
                                    <?php echo ($pg['idpegawai'] === $peg) ? 'selected' : ''; ?>>
                                <?php echo e($pg['idpegawai'] . ' - ' . $pg['NamaPegawai']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-actions">
                    <button type="submit" name="proses" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan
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
