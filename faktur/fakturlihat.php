<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/koneksi.php';

$sql = "SELECT faktur.NoFaktur, faktur.Tanggal, faktur.Total,
               faktur.IDPELANGGAN, faktur.IDPEGAWAI,
               pelanggan.namapelanggan AS NamaPelanggan,
               pegawai.NamaPegawai     AS NamaPegawai
        FROM faktur
        LEFT JOIN pelanggan ON faktur.IDPELANGGAN = pelanggan.idpelanggan
        LEFT JOIN pegawai   ON faktur.IDPEGAWAI   = pegawai.idpegawai
        ORDER BY faktur.Tanggal ASC, faktur.NoFaktur ASC";

$query = mysqli_query($conn, $sql);
$rows  = $query ? mysqli_fetch_all($query, MYSQLI_ASSOC) : [];

include __DIR__ . '/../config/sidebar.php';
render_topbar('Manajemen Faktur', ['Application', 'Data Faktur']);
?>

<div class="page-body">
    <?php render_flash(); ?>

    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-file-invoice" style="color: #3b82f6;"></i> Tabel Faktur</span>
            <a href="fakturtambah.php" class="btn btn-primary"><i class="fas fa-plus"></i> Tambah Faktur</a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>No Faktur</th>
                            <th>Tanggal</th>
                            <th>Pelanggan</th>
                            <th>Kasir</th>
                            <th>Jumlah Rp</th>
                            <th>Aksi</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr>
                                <td colspan="8" class="text-empty">Belum ada data faktur.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($rows as $index => $data): ?>
                                <?php
                                $noFakturUrl = urlencode($data['NoFaktur']);
                                $pelanggan   = $data['NamaPelanggan'] ?: ($data['IDPELANGGAN'] ?: '-');
                                $pegawai     = $data['NamaPegawai'] ?: ($data['IDPEGAWAI'] ?: '-');
                                ?>
                                <tr>
                                    <td class="cell-num"><?php echo $index + 1; ?></td>
                                    <td><span class="badge-code"><?php echo e($data['NoFaktur']); ?></span></td>
                                    <td class="cell-strong"><?php echo e(format_tanggal_short($data['Tanggal'])); ?></td>
                                    <td class="cell-strong"><?php echo e($pelanggan); ?></td>
                                    <td class="cell-strong"><?php echo e($pegawai); ?></td>
                                    <td class="cell-price"><?php echo e(format_rupiah($data['Total'])); ?></td>
                                    <td>
                                        <div class="action-group">
                                            <a class="btn btn-warning" href="fakturubah.php?NoFaktur=<?php echo $noFakturUrl; ?>">
                                                <i class="fas fa-pen"></i> Edit
                                            </a>
                                            <form action="fakturhapus.php" method="post" class="inline-form"
                                                  onsubmit="return confirm('Yakin hapus faktur ini?')">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="NoFaktur" value="<?php echo e($data['NoFaktur']); ?>">
                                                <button type="submit" class="btn btn-danger">
                                                    <i class="fas fa-trash"></i> Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="action-group">
                                            <a class="btn btn-secondary" href="fakturdetaillihat.php?NoFaktur=<?php echo $noFakturUrl; ?>">
                                                <i class="fas fa-eye"></i> Detail
                                            </a>
                                            <a class="btn btn-info" href="fakturcetak.php?NoFaktur=<?php echo $noFakturUrl; ?>">
                                                <i class="fas fa-print"></i> Cetak
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../config/footer.php'; ?>
