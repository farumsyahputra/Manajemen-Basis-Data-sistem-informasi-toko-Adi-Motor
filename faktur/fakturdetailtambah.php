<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/koneksi.php';

$NoFaktur = get_str('NoFaktur');
if (!faktur_exists($conn, $NoFaktur)) {
    flash_set('error', 'Data faktur tidak ditemukan.');
    redirect('fakturlihat.php');
}

$isTambahMode = faktur_is_draft_mode($NoFaktur);
$backUrl      = faktur_detail_url($NoFaktur, $isTambahMode);

$error        = '';
$kodeBarang   = '';
$jumlahBarang = '';

if (isset($_POST['proses'])) {
    csrf_require();

    $kodeBarang   = post_str('KodeBarang');
    $jumlahRaw    = post_str('JumlahBarang');
    $jumlahBarang = is_numeric($jumlahRaw) ? (int)$jumlahRaw : 0;

    if ($kodeBarang === '') {
        $error = 'Barang wajib dipilih.';
    } elseif ($jumlahBarang < 1) {
        $error = 'Jumlah barang minimal 1.';
    } else {
        $stmt = mysqli_prepare($conn, 'SELECT HargaSatuan FROM barang WHERE KodeBarang = ?');
        mysqli_stmt_bind_param($stmt, 's', $kodeBarang);
        mysqli_stmt_execute($stmt);
        $bData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$bData) {
            $error = 'Data barang yang dipilih tidak ditemukan.';
        } else {
            $hargaSatuan = (int)$bData['HargaSatuan'];
            $hargaJumlah = $hargaSatuan * $jumlahBarang;

            try {
                db_transaction($conn, static function (mysqli $conn) use ($NoFaktur, $kodeBarang, $jumlahBarang, $hargaJumlah): void {
                    $stmt = mysqli_prepare($conn, 'SELECT JumlahBarang, HargaJumlah FROM detail_faktur WHERE NoFaktur = ? AND KodeBarang = ?');
                    mysqli_stmt_bind_param($stmt, 'ss', $NoFaktur, $kodeBarang);
                    mysqli_stmt_execute($stmt);
                    $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                    mysqli_stmt_close($stmt);

                    if ($existing) {
                        $newJml = (int)$existing['JumlahBarang'] + $jumlahBarang;
                        $newHrg = (int)$existing['HargaJumlah'] + $hargaJumlah;
                        $stmt = mysqli_prepare($conn, 'UPDATE detail_faktur SET JumlahBarang = ?, HargaJumlah = ? WHERE NoFaktur = ? AND KodeBarang = ?');
                        mysqli_stmt_bind_param($stmt, 'iiss', $newJml, $newHrg, $NoFaktur, $kodeBarang);
                    } else {
                        $stmt = mysqli_prepare($conn, 'INSERT INTO detail_faktur (NoFaktur, KodeBarang, JumlahBarang, HargaJumlah) VALUES (?, ?, ?, ?)');
                        mysqli_stmt_bind_param($stmt, 'ssii', $NoFaktur, $kodeBarang, $jumlahBarang, $hargaJumlah);
                    }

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

                flash_set('success', 'Item barang berhasil ditambahkan ke faktur.');
                redirect($backUrl);
            } catch (Throwable $e) {
                error_log('[TokoAdiMotor] Simpan detail faktur gagal: ' . $e->getMessage());
                $error = 'Gagal menambahkan barang ke faktur. Silakan coba lagi.';
            }
        }
    }

    $jumlahBarang = $jumlahRaw;
}

$qBrg       = mysqli_query($conn, 'SELECT KodeBarang, NamaBarang, HargaSatuan FROM barang ORDER BY NamaBarang ASC');
$barangList = $qBrg ? mysqli_fetch_all($qBrg, MYSQLI_ASSOC) : [];

include __DIR__ . '/../config/sidebar.php';
render_topbar('Tambah Barang', ['Faktur', 'Detail Faktur', 'Tambah Barang']);
?>

<div class="page-body">
    <div class="card form-card">
        <div class="card-header">
            <span class="card-title">
                <i class="fas fa-cart-plus" style="color: #22c55e;"></i>
                Tambah Item ke Nota: <?php echo e($NoFaktur); ?>
            </span>
        </div>
        <div class="card-body-padded">
            <?php render_error_alert($error); ?>

            <form action="" method="post">
                <?php echo csrf_field(); ?>
                <div class="form-group">
                    <label class="form-label" for="KodeBarang">Pilih Barang</label>
                    <select id="KodeBarang" name="KodeBarang" class="form-control" required>
                        <option value="">-- Pilih Barang --</option>
                        <?php foreach ($barangList as $b): ?>
                            <option value="<?php echo e($b['KodeBarang']); ?>"
                                    <?php echo ($b['KodeBarang'] === $kodeBarang) ? 'selected' : ''; ?>>
                                <?php echo e($b['KodeBarang'] . ' - ' . $b['NamaBarang'] . ' (' . format_rupiah($b['HargaSatuan']) . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="JumlahBarang">Banyaknya (Jumlah)</label>
                    <input type="number" id="JumlahBarang" name="JumlahBarang" class="form-control"
                           min="1" value="<?php echo e($jumlahBarang); ?>" placeholder="Tentukan Jumlah" required>
                </div>
                <div class="form-actions">
                    <button type="submit" name="proses" class="btn btn-success">
                        <i class="fas fa-plus"></i> Tambah ke Nota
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
