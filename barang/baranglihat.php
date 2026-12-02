<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/koneksi.php';

$query = mysqli_query($conn, 'SELECT KodeBarang, NamaBarang, HargaSatuan FROM barang ORDER BY KodeBarang ASC');
$rows  = $query ? mysqli_fetch_all($query, MYSQLI_ASSOC) : [];

include __DIR__ . '/../config/sidebar.php';
render_topbar('Manajemen Barang / Stok', ['Application', 'Data Barang']);
?>

<div class="page-body">
    <?php render_flash(); ?>

    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-box" style="color: #3b82f6;"></i> Tabel Barang</span>
            <a href="barangtambah.php" class="btn btn-primary"><i class="fas fa-plus"></i> Tambah Barang</a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Kode Barang</th>
                            <th>Nama Barang</th>
                            <th>Harga Satuan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr>
                                <td colspan="5" class="text-empty">Belum ada data barang.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($rows as $index => $data): ?>
                                <tr>
                                    <td class="cell-num"><?php echo $index + 1; ?></td>
                                    <td><span class="badge-code"><?php echo e($data['KodeBarang']); ?></span></td>
                                    <td class="cell-strong"><?php echo e($data['NamaBarang']); ?></td>
                                    <td class="cell-price"><?php echo e(format_rupiah($data['HargaSatuan'])); ?></td>
                                    <td>
                                        <div class="action-group">
                                            <a class="btn btn-warning"
                                               href="barangubah.php?KodeBarang=<?php echo urlencode($data['KodeBarang']); ?>">
                                                <i class="fas fa-pen"></i> Edit
                                            </a>
                                            <form action="baranghapus.php" method="post" class="inline-form"
                                                  onsubmit="return confirm('Yakin hapus data barang ini?')">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="KodeBarang" value="<?php echo e($data['KodeBarang']); ?>">
                                                <button type="submit" class="btn btn-danger">
                                                    <i class="fas fa-trash"></i> Hapus
                                                </button>
                                            </form>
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
