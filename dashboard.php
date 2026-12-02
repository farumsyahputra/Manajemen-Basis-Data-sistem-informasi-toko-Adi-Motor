<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/koneksi.php';

function count_rows(mysqli $conn, string $table): int
{
    $allowed = ['pegawai', 'pelanggan', 'barang', 'faktur'];
    if (!in_array($table, $allowed, true)) {
        return 0;
    }
    $res = mysqli_query($conn, "SELECT COUNT(*) FROM `{$table}`");
    if (!$res) {
        return 0;
    }
    $row = mysqli_fetch_row($res);
    return (int)($row[0] ?? 0);
}

$stats = [
    [
        'label' => 'Pegawai',
        'value' => count_rows($conn, 'pegawai'),
        'sub'   => 'Total data pegawai',
        'icon'  => 'fa-user-tie',
        'color' => '#f97316',
        'bg'    => '#fff7ed',
    ],
    [
        'label' => 'Pelanggan',
        'value' => count_rows($conn, 'pelanggan'),
        'sub'   => 'Total data pelanggan',
        'icon'  => 'fa-users',
        'color' => '#22c55e',
        'bg'    => '#f0fdf4',
    ],
    [
        'label' => 'Barang',
        'value' => count_rows($conn, 'barang'),
        'sub'   => 'Total data barang',
        'icon'  => 'fa-box',
        'color' => '#3b82f6',
        'bg'    => '#eff6ff',
    ],
    [
        'label' => 'Faktur',
        'value' => count_rows($conn, 'faktur'),
        'sub'   => 'Total transaksi faktur',
        'icon'  => 'fa-file-invoice',
        'color' => '#a855f7',
        'bg'    => '#fdf4ff',
    ],
];

include __DIR__ . '/config/sidebar.php';
render_topbar('Selamat Datang!', ['Application', 'Dashboard Overview']);
?>

<div class="page-body">
    <div class="stat-grid">
        <?php foreach ($stats as $item): ?>
            <div class="stat-card">
                <div class="stat-head">
                    <span class="stat-label"><?php echo e($item['label']); ?></span>
                    <div class="stat-icon" style="background: <?php echo e($item['bg']); ?>;">
                        <i class="fas <?php echo e($item['icon']); ?>" style="color: <?php echo e($item['color']); ?>;"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo $item['value']; ?></div>
                <div class="stat-sub"><?php echo e($item['sub']); ?></div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="welcome-card">
        <h2 class="welcome-title">
            Sistem Manajemen <span>Bengkel</span>
        </h2>
        <p class="welcome-desc">
            Selamat datang kembali, Admin. Mulai kelola data bengkel Kamu hari ini dengan lebih mudah dan efisien.
        </p>
        <div class="quick-actions">
            <a href="faktur/fakturlihat.php" class="quick-link" style="background: #eff6ff;">
                <i class="fas fa-file-invoice-dollar" style="color: #3b82f6;"></i>
                <span class="quick-link-title" style="color: #1d4ed8;">Buat Transaksi</span>
                <span class="quick-link-sub" style="color: #60a5fa;">Catat penjualan baru</span>
            </a>
            <a href="barang/baranglihat.php" class="quick-link" style="background: #fff7ed;">
                <i class="fas fa-boxes-stacked" style="color: #f97316;"></i>
                <span class="quick-link-title" style="color: #c2410c;">Data Barang</span>
                <span class="quick-link-sub" style="color: #fb923c;">Kelola stok sparepart</span>
            </a>
            <a href="pelanggan/pelangganlihat.php" class="quick-link" style="background: #f0fdf4;">
                <i class="fas fa-user-group" style="color: #22c55e;"></i>
                <span class="quick-link-title" style="color: #15803d;">Pelanggan</span>
                <span class="quick-link-sub" style="color: #4ade80;">Kelola data pelanggan</span>
            </a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/config/footer.php'; ?>
