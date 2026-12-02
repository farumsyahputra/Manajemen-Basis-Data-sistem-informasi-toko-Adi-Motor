<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/koneksi.php';

$NoFaktur   = get_str('NoFaktur');
$KodeBarang = get_str('KodeBarang');

if ($NoFaktur === '' || $KodeBarang === '') {
    redirect('fakturlihat.php');
}

$isTambahMode = faktur_is_draft_mode($NoFaktur);
$backUrl      = faktur_detail_url($NoFaktur, $isTambahMode);

$stmt = mysqli_prepare(
    $conn,
    'SELECT detail_faktur.NoFaktur, detail_faktur.KodeBarang, detail_faktur.JumlahBarang, detail_faktur.HargaJumlah,
            barang.NamaBarang, barang.HargaSatuan
     FROM detail_faktur
     JOIN barang ON detail_faktur.KodeBarang = barang.KodeBarang
     WHERE detail_faktur.NoFaktur = ? AND detail_faktur.KodeBarang = ?'
);
mysqli_stmt_bind_param($stmt, 'ss', $NoFaktur, $KodeBarang);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$data) {
    flash_set('error', 'Data detail barang tidak ditemukan.');
    redirect($backUrl);
}

$error = '';

if (isset($_POST['proses'])) {
    csrf_require();

    $jumlahRaw        = post_str('JumlahBarang');
    $jumlahBarangBaru = is_numeric($jumlahRaw) ? (int)$jumlahRaw : 0;

    if ($jumlahBarangBaru < 1) {
        $error = 'Jumlah barang minimal 1.';
        $data['JumlahBarang'] = $jumlahRaw;
    } else {
        $hargaSatuan     = (int)$data['HargaSatuan'];
        $hargaJumlahBaru = $hargaSatuan * $jumlahBarangBaru;

        try {
            db_transaction($conn, static function (mysqli $conn) use ($NoFaktur, $KodeBarang, $jumlahBarangBaru, $hargaJumlahBaru): void {
                $stmt = mysqli_prepare(
                    $conn,
                    'UPDATE detail_faktur SET JumlahBarang = ?, HargaJumlah = ? WHERE NoFaktur = ? AND KodeBarang = ?'
                );
                mysqli_stmt_bind_param($stmt, 'iiss', $jumlahBarangBaru, $hargaJumlahBaru, $NoFaktur, $KodeBarang);
                if (!mysqli_stmt_execute($stmt)) {
                    $err = mysqli_stmt_error($stmt);
                    mysqli_stmt_close($stmt);
                    throw new RuntimeException($err);
                }
                mysqli_stmt_close($stmt);

                if (!faktur_recalculate_total($conn, $NoFaktur)) {
                    throw new RuntimeException('Gagal memperbarui total faktur.');
                }
            });

            flash_set('success', 'Jumlah barang pada faktur berhasil diperbarui.');
            redirect($backUrl);
        } catch (Throwable $e) {
            error_log('[TokoAdiMotor] Ubah detail faktur gagal: ' . $e->getMessage());
            $error = 'Gagal memperbarui jumlah barang. Silakan coba lagi.';
            $data['JumlahBarang'] = $jumlahRaw;
        }
    }
}

include __DIR__ . '/../config/sidebar.php';
render_topbar('Edit Item Faktur', ['Faktur', 'Detail Faktur', 'Edit Barang']);
?>

<div class="page-body">
    <div class="card form-card">
        <div class="card-header">
            <span class="card-title">
                <i class="fas fa-edit" style="color: #eab308;"></i>
                Ubah Jumlah Barang: <?php echo e($NoFaktur); ?>
            </span>
        </div>
        <div class="card-body-padded">
            <?php render_error_alert($error); ?>

            <form action="" method="post">
                <?php echo csrf_field(); ?>
                <div class="form-group">
                    <label class="form-label" for="NamaBarangView">Nama Barang</label>
                    <input type="text" id="NamaBarangView" class="form-control"
                           value="<?php echo e($data['KodeBarang'] . ' - ' . $data['NamaBarang']); ?>" readonly>
                </div>
                <div class="form-group">
                    <label class="form-label" for="HargaSatuanView">Harga Satuan</label>
                    <input type="text" id="HargaSatuanView" class="form-control"
                           value="<?php echo e(format_rupiah($data['HargaSatuan'])); ?>" readonly>
                </div>
                <div class="form-group">
                    <label class="form-label" for="JumlahBarang">Banyaknya (Jumlah)</label>
                    <input type="number" id="JumlahBarang" name="JumlahBarang" class="form-control"
                           value="<?php echo e($data['JumlahBarang']); ?>" min="1" required>
                </div>
                <div class="form-actions">
                    <button type="submit" name="proses" class="btn btn-warning"
                            style="background: #eab308; color: #fff;">
                        <i class="fas fa-save"></i> Simpan Perubahan
                    </button>
                    <a href="<?php echo e($backUrl); ?>" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../config/footer.php'; ?>
