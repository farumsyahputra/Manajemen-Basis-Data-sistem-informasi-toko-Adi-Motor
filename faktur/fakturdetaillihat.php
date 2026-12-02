<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/koneksi.php';

$NoFaktur = get_str('NoFaktur');
if ($NoFaktur === '') {
    redirect('fakturlihat.php');
}

// Ambil data header faktur sebelum output HTML agar bisa redirect bila tidak ditemukan
$stmt_f = mysqli_prepare(
    $conn,
    'SELECT faktur.NoFaktur, faktur.Tanggal, faktur.Total,
            faktur.IDPELANGGAN, faktur.IDPEGAWAI,
            pelanggan.namapelanggan AS NamaPelanggan,
            pegawai.NamaPegawai     AS NamaPegawai
     FROM faktur
     LEFT JOIN pelanggan ON faktur.IDPELANGGAN = pelanggan.idpelanggan
     LEFT JOIN pegawai   ON faktur.IDPEGAWAI   = pegawai.idpegawai
     WHERE faktur.NoFaktur = ?'
);
mysqli_stmt_bind_param($stmt_f, 's', $NoFaktur);
mysqli_stmt_execute($stmt_f);
$header = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_f));
mysqli_stmt_close($stmt_f);

if (!$header) {
    flash_set('error', 'Data faktur tidak ditemukan.');
    redirect('fakturlihat.php');
}

$isTambahMode = faktur_is_draft_mode($NoFaktur);
$modeQuery    = $isTambahMode ? '&amp;mode=tambah' : '';

if ($isTambahMode && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (isset($_POST['simpan_faktur'])) {
        csrf_require();

        $stmt_cnt = mysqli_prepare($conn, 'SELECT COUNT(*) AS jml FROM detail_faktur WHERE NoFaktur = ?');
        mysqli_stmt_bind_param($stmt_cnt, 's', $NoFaktur);
        mysqli_stmt_execute($stmt_cnt);
        $cntRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_cnt));
        mysqli_stmt_close($stmt_cnt);

        if ((int)($cntRow['jml'] ?? 0) < 1) {
            flash_set('error', 'Anda belum menambahkan Item');
            redirect(faktur_detail_url($NoFaktur, true));
        }

        unset($_SESSION['faktur_drafts'][$NoFaktur]);
        flash_set('success', 'Faktur "' . $NoFaktur . '" berhasil disimpan.');
        redirect('fakturlihat.php');
    }

    if (isset($_POST['batal_faktur'])) {
        csrf_require();
        try {
            faktur_delete($conn, $NoFaktur);
            unset($_SESSION['faktur_drafts'][$NoFaktur]);
            flash_set('success', 'Pembuatan faktur "' . $NoFaktur . '" dibatalkan.');
            redirect('fakturlihat.php');
        } catch (Throwable $e) {
            error_log('[TokoAdiMotor] Batal tambah faktur gagal: ' . $e->getMessage());
            flash_set('error', 'Gagal membatalkan faktur.');
            redirect(faktur_detail_url($NoFaktur, true));
        }
    }
}

$stmt_d = mysqli_prepare(
    $conn,
    'SELECT detail_faktur.KodeBarang, detail_faktur.JumlahBarang, detail_faktur.HargaJumlah,
            barang.NamaBarang, barang.HargaSatuan
     FROM detail_faktur
     JOIN barang ON detail_faktur.KodeBarang = barang.KodeBarang
     WHERE detail_faktur.NoFaktur = ?
     ORDER BY barang.NamaBarang ASC'
);
mysqli_stmt_bind_param($stmt_d, 's', $NoFaktur);
mysqli_stmt_execute($stmt_d);
$resDetail  = mysqli_stmt_get_result($stmt_d);
$detailRows = $resDetail ? mysqli_fetch_all($resDetail, MYSQLI_ASSOC) : [];
mysqli_stmt_close($stmt_d);

$pelangganNama = $header['NamaPelanggan'] ?: 'Pelanggan Umum';
$pegawaiNama   = $header['NamaPegawai'] ?: ($header['IDPEGAWAI'] ?: '-');

include __DIR__ . '/../config/sidebar.php';
render_topbar('Detail Faktur: ' . $NoFaktur, ['Application', 'Data Faktur', 'Detail Faktur']);
?>

<div class="page-body">
    <?php render_flash(); ?>

    <?php if ($isTambahMode): ?>
        <div class="action-group" style="margin-bottom: 16px; gap: 10px;">
            <form action="" method="post" class="inline-form">
                <?php echo csrf_field(); ?>
                <button type="submit" name="simpan_faktur" class="btn btn-save">
                    <i class="fas fa-check"></i> Simpan
                </button>
            </form>
            <form action="" method="post" class="inline-form"
                  onsubmit="return confirm('Batalkan pembuatan faktur ini? Data faktur beserta item barangnya akan dihapus.')">
                <?php echo csrf_field(); ?>
                <button type="submit" name="batal_faktur" class="btn btn-cancel">
                    <i class="fas fa-times"></i> Batal
                </button>
            </form>
        </div>
    <?php else: ?>
        <div style="margin-bottom: 16px;">
            <a href="fakturlihat.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali ke Daftar Faktur
            </a>
        </div>
    <?php endif; ?>

    <div class="card" style="margin-bottom: 24px;">
        <div class="card-body-padded">
            <div class="detail-info-grid">
                <div class="detail-info-row">
                    <span class="detail-info-label">No Faktur</span>
                    <div class="detail-info-value badge-mono"><?php echo e($header['NoFaktur']); ?></div>
                </div>
                <div class="detail-info-row">
                    <span class="detail-info-label">Tanggal</span>
                    <div class="detail-info-value"><?php echo e(format_tanggal_short($header['Tanggal'])); ?></div>
                </div>
                <div class="detail-info-row">
                    <span class="detail-info-label">Pelanggan</span>
                    <div class="detail-info-value"><?php echo e($pelangganNama); ?></div>
                </div>
                <div class="detail-info-row">
                    <span class="detail-info-label">Kasir / Pegawai</span>
                    <div class="detail-info-value"><?php echo e($pegawaiNama); ?></div>
                </div>
            </div>
        </div>
    </div>

    <h4 class="detail-section-title">Tabel Detail Faktur</h4>

    <div class="card">
        <div class="card-header">
            <div class="action-group">
                <?php if ($isTambahMode): ?>
                    <a href="fakturdetailtambah.php?NoFaktur=<?php echo urlencode($NoFaktur); ?>&amp;mode=tambah" class="btn btn-success">
                        <i class="fas fa-plus"></i> Tambah Barang
                    </a>
                <?php endif; ?>
                <button type="button" class="btn btn-warning"
                        onclick='cetakFaktur(<?php echo json_encode($NoFaktur, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>)'>
                    <i class="fas fa-print"></i> Cetak
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="detail-table">
                    <thead>
                        <tr>
                            <th style="width: 60px;">No</th>
                            <th>Banyaknya</th>
                            <th>Nama Barang</th>
                            <th>Harga Satuan</th>
                            <th>Jumlah</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($detailRows)): ?>
                            <tr>
                                <td colspan="6" class="text-empty">Data detail barang belum tersedia.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($detailRows as $index => $row): ?>
                                <tr>
                                    <td class="cell-num"><?php echo $index + 1; ?></td>
                                    <td class="cell-strong"><?php echo (int)$row['JumlahBarang']; ?></td>
                                    <td class="cell-strong"><?php echo e($row['NamaBarang']); ?></td>
                                    <td><?php echo e(format_rupiah($row['HargaSatuan'])); ?></td>
                                    <td class="cell-price"><?php echo e(format_rupiah($row['HargaJumlah'])); ?></td>
                                    <td>
                                        <div class="action-group" style="justify-content: center;">
                                            <a href="fakturdetailubah.php?NoFaktur=<?php echo urlencode($NoFaktur); ?>&amp;KodeBarang=<?php echo urlencode($row['KodeBarang']); ?><?php echo $modeQuery; ?>"
                                               style="color: #eab308; padding: 4px 6px;" title="Edit Jumlah">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form action="fakturdetailhapus.php" method="post" class="inline-form"
                                                  onsubmit="return confirm('Hapus barang ini dari faktur?')">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="NoFaktur" value="<?php echo e($NoFaktur); ?>">
                                                <input type="hidden" name="KodeBarang" value="<?php echo e($row['KodeBarang']); ?>">
                                                <?php if ($isTambahMode): ?>
                                                    <input type="hidden" name="mode" value="tambah">
                                                <?php endif; ?>
                                                <button type="submit" title="Hapus Barang" class="btn-icon">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="4" style="text-align: right;">TOTAL HARGA</th>
                            <th><?php echo e(format_rupiah($header['Total'])); ?></th>
                            <th></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
// Cetak via hidden iframe (tanpa membuka tab baru)
function cetakFaktur(noFaktur) {
    const old = document.getElementById('cetak-iframe');
    if (old) old.remove();

    const url = 'fakturcetak.php?NoFaktur=' + encodeURIComponent(noFaktur);
    const iframe = document.createElement('iframe');
    iframe.id = 'cetak-iframe';
    iframe.src = url;
    iframe.style.cssText = 'position:fixed;top:-9999px;left:-9999px;width:0;height:0;border:none;';
    document.body.appendChild(iframe);

    iframe.onload = function () {
        try {
            iframe.contentWindow.focus();
            iframe.contentWindow.print();
        } catch (err) {
            window.open(url, '_blank');
        }
    };
}
</script>

<?php include __DIR__ . '/../config/footer.php'; ?>
