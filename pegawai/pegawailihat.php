<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/koneksi.php';

$query = mysqli_query($conn, 'SELECT idpegawai, NamaPegawai, TTD_Digital_Pegawai FROM pegawai ORDER BY idpegawai ASC');
$rows  = $query ? mysqli_fetch_all($query, MYSQLI_ASSOC) : [];

include __DIR__ . '/../config/sidebar.php';
render_topbar('Manajemen Pegawai', ['Application', 'Data Pegawai']);
?>

<div class="page-body">
    <?php render_flash(); ?>

    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-user-tie" style="color: #f97316;"></i> Tabel Pegawai</span>
            <a href="pegawaitambah.php" class="btn btn-primary"><i class="fas fa-plus"></i> Tambah Pegawai</a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>ID Pegawai</th>
                            <th>Nama Pegawai</th>
                            <th style="text-align: center;">TTD Digital</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr>
                                <td colspan="5" class="text-empty">Belum ada data pegawai.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($rows as $index => $data): ?>
                                <tr>
                                    <td class="cell-num"><?php echo $index + 1; ?></td>
                                    <td><span class="badge-code"><?php echo e($data['idpegawai']); ?></span></td>
                                    <td class="cell-strong"><?php echo e($data['NamaPegawai']); ?></td>
                                    <td style="text-align: center;">
                                        <?php if (!empty($data['TTD_Digital_Pegawai'])): ?>
                                            <span class="badge-code badge-mono"><?php echo e($data['TTD_Digital_Pegawai']); ?></span>
                                        <?php else: ?>
                                            <span class="text-muted" style="font-size: 12px;">— belum ada —</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-group">
                                            <a class="btn btn-warning"
                                               href="pegawaiubah.php?idpegawai=<?php echo urlencode($data['idpegawai']); ?>">
                                                <i class="fas fa-pen"></i> Edit
                                            </a>
                                            <form action="pegawaihapus.php" method="post" class="inline-form"
                                                  onsubmit="return confirm('Yakin hapus data pegawai ini?')">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="idpegawai" value="<?php echo e($data['idpegawai']); ?>">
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
