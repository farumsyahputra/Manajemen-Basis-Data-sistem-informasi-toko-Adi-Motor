<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/koneksi.php';

$query = mysqli_query($conn, 'SELECT idpelanggan, namapelanggan FROM pelanggan ORDER BY idpelanggan ASC');
$rows  = $query ? mysqli_fetch_all($query, MYSQLI_ASSOC) : [];

include __DIR__ . '/../config/sidebar.php';
render_topbar('Manajemen Pelanggan', ['Application', 'Data Pelanggan']);
?>

<div class="page-body">
    <?php render_flash(); ?>

    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-users" style="color: #22c55e;"></i> Tabel Pelanggan</span>
            <a href="pelanggantambah.php" class="btn btn-primary"><i class="fas fa-plus"></i> Tambah Pelanggan</a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>ID Pelanggan</th>
                            <th>Nama Pelanggan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr>
                                <td colspan="4" class="text-empty">Belum ada data pelanggan.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($rows as $index => $data): ?>
                                <tr>
                                    <td class="cell-num"><?php echo $index + 1; ?></td>
                                    <td><span class="badge-code"><?php echo e($data['idpelanggan']); ?></span></td>
                                    <td class="cell-strong"><?php echo e($data['namapelanggan']); ?></td>
                                    <td>
                                        <div class="action-group">
                                            <a class="btn btn-warning"
                                               href="pelangganubah.php?idpelanggan=<?php echo urlencode($data['idpelanggan']); ?>">
                                                <i class="fas fa-pen"></i> Edit
                                            </a>
                                            <form action="pelangganhapus.php" method="post" class="inline-form"
                                                  onsubmit="return confirm('Yakin hapus data pelanggan ini?')">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="idpelanggan" value="<?php echo e($data['idpelanggan']); ?>">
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
