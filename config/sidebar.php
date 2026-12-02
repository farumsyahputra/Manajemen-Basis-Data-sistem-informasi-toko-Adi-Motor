<?php
/**
 * Layout header, sidebar navigasi, stylesheet terpusat, dan helper UI.
 */

require_once __DIR__ . '/auth.php';

$__base      = app_base();
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
$currentDir  = basename(dirname($_SERVER['PHP_SELF'] ?? ''));

function isActive(string $dir, string $currentDir, string $currentPage): string
{
    if ($dir === 'dashboard' && $currentPage === 'dashboard.php') {
        return 'active';
    }
    return $dir === $currentDir ? 'active' : '';
}

/** Render bagian topbar (breadcrumb, judul halaman, dan jam live). */
function render_topbar(string $title, array $breadcrumbs): void
{
    echo '<div class="topbar">';
    echo '<div>';
    echo '<div class="topbar-breadcrumb">';
    $lastIndex = count($breadcrumbs) - 1;
    foreach ($breadcrumbs as $idx => $label) {
        if ($idx > 0) {
            echo '<span class="bc-sep"><i class="fas fa-chevron-right"></i></span>';
        }
        $cls = ($idx === $lastIndex) ? 'bc-current' : 'bc-app';
        echo '<span class="' . $cls . '">' . e($label) . '</span>';
    }
    echo '</div>';
    echo '<h1 class="topbar-title">' . e($title) . '</h1>';
    echo '</div>';
    echo '<div class="topbar-clock"><i class="fas fa-clock"></i><span id="live-clock">00:00:00</span></div>';
    echo '</div>';
}

/** Render notifikasi flash dari sesi bila ada. */
function render_flash(): void
{
    $flash = flash_get();
    if ($flash === null) {
        return;
    }
    $type = $flash['type'] === 'success' ? 'alert-success' : 'alert-error';
    $icon = $flash['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
    echo '<div class="alert ' . $type . '">';
    echo '<i class="fas ' . $icon . '"></i>';
    echo '<span>' . e($flash['message']) . '</span>';
    echo '</div>';
}

/** Render pesan error inline pada form. */
function render_error_alert(?string $message): void
{
    if ($message === null || $message === '') {
        return;
    }
    echo '<div class="alert alert-error">';
    echo '<i class="fas fa-exclamation-circle"></i>';
    echo '<span>' . e($message) . '</span>';
    echo '</div>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TOKO ADI MOTOR - Sistem Manajemen</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: #f0f2f5;
            display: flex;
            min-height: 100vh;
            color: #333;
        }

        /* ─── SIDEBAR ─── */
        .sidebar {
            width: 220px;
            min-width: 220px;
            background: #0f172a;
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0; left: 0; bottom: 0;
            z-index: 100;
        }
        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 20px 18px 16px;
            border-bottom: 1px solid #1e293b;
        }
        .sidebar-brand .brand-icon {
            width: 38px; height: 38px;
            background: linear-gradient(135deg, #f97316, #ea580c);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-size: 18px;
        }
        .sidebar-brand .brand-text { display: flex; flex-direction: column; }
        .sidebar-brand .brand-name { color: #fff; font-weight: 700; font-size: 14px; letter-spacing: 0.5px; }
        .sidebar-brand .brand-name span { color: #f97316; }
        .sidebar-brand .brand-sub  { color: #64748b; font-size: 9px; letter-spacing: 1.5px; text-transform: uppercase; }

        .sidebar-nav { padding: 16px 12px; flex: 1; }
        .nav-label {
            font-size: 9px; font-weight: 600; letter-spacing: 1.5px;
            color: #475569; text-transform: uppercase;
            padding: 0 8px 8px;
        }
        .nav-item {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 12px; border-radius: 8px;
            color: #94a3b8; text-decoration: none;
            font-size: 13px; font-weight: 500;
            margin-bottom: 2px;
            transition: all 0.2s;
        }
        .nav-item i { width: 16px; text-align: center; font-size: 14px; }
        .nav-item:hover { background: #1e293b; color: #fff; }
        .nav-item.active { background: #f97316; color: #fff; }
        .nav-separator { margin: 12px 0 8px; }

        .sidebar-footer {
            padding: 14px 18px;
            border-top: 1px solid #1e293b;
            display: flex; align-items: center; gap: 10px;
        }
        .sidebar-footer .avatar {
            width: 32px; height: 32px;
            background: linear-gradient(135deg, #f97316, #ea580c);
            border-radius: 8px;
            color: #fff; font-weight: 700; font-size: 12px;
            display: flex; align-items: center; justify-content: center;
        }
        .sidebar-footer .user-info { flex: 1; min-width: 0; }
        .sidebar-footer .user-name { color: #e2e8f0; font-size: 12px; font-weight: 600; }
        .sidebar-footer .user-role { color: #64748b; font-size: 10px; overflow: hidden; text-overflow: ellipsis; }
        .sidebar-footer .logout-btn {
            color: #64748b; font-size: 14px; cursor: pointer;
            text-decoration: none; transition: color 0.2s;
        }
        .sidebar-footer .logout-btn:hover { color: #f97316; }

        /* ─── MAIN CONTENT ─── */
        .main-content {
            margin-left: 220px;
            flex: 1;
            min-width: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ─── TOPBAR ─── */
        .topbar {
            background: #fff;
            padding: 14px 28px;
            display: flex; align-items: center; justify-content: space-between;
            border-bottom: 1px solid #e2e8f0;
            position: sticky; top: 0; z-index: 50;
            gap: 12px;
        }
        .topbar-breadcrumb { display: flex; align-items: center; gap: 6px; }
        .topbar-breadcrumb .bc-app { color: #94a3b8; font-size: 12px; }
        .topbar-breadcrumb .bc-sep { color: #cbd5e1; font-size: 9px; display: inline-flex; align-items: center; }
        .topbar-breadcrumb .bc-current { color: #f97316; font-size: 12px; font-weight: 500; }
        .topbar-title { font-size: 22px; font-weight: 700; color: #0f172a; margin-top: 2px; }
        .topbar-clock {
            background: #0f172a; color: #fff;
            padding: 8px 16px; border-radius: 20px;
            font-size: 13px; font-weight: 600; font-family: monospace;
            display: flex; align-items: center; gap: 8px;
            white-space: nowrap;
        }
        .topbar-clock i { color: #f97316; font-size: 12px; }

        .page-body { padding: 28px; flex: 1; }

        /* ─── ALERTS ─── */
        .alert {
            display: flex; align-items: center; gap: 10px;
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 18px;
        }
        .alert-error { background: #fee2e2; color: #dc2626; border: 1px solid #fecaca; }
        .alert-success { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }

        /* ─── CARDS & TABLES ─── */
        .card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, .06);
            overflow: hidden;
        }
        .form-card { max-width: 520px; }
        .card-header {
            padding: 18px 24px;
            border-bottom: 1px solid #f1f5f9;
            display: flex; align-items: center; justify-content: space-between;
            gap: 12px; flex-wrap: wrap;
        }
        .card-title { font-size: 15px; font-weight: 600; color: #0f172a; display: inline-flex; align-items: center; gap: 8px; }
        .card-body { padding: 0; }
        .card-body-padded { padding: 24px; }
        .table-responsive { width: 100%; overflow-x: auto; }

        .btn {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 9px 16px; border-radius: 8px;
            font-size: 13px; font-weight: 500;
            text-decoration: none; border: none; cursor: pointer;
            transition: all 0.2s;
            font-family: inherit; line-height: inherit;
        }
        .btn-primary { background: #f97316; color: #fff; }
        .btn-primary:hover { background: #ea580c; }
        .btn-success { background: #22c55e; color: #fff; }
        .btn-success:hover { background: #16a34a; }
        .btn-info { background: #0ea5e9; color: #fff; }
        .btn-info:hover { background: #0284c7; }
        .btn-secondary { background: #e2e8f0; color: #475569; }
        .btn-secondary:hover { background: #cbd5e1; }
        .btn-danger { background: #fee2e2; color: #dc2626; }
        .btn-danger:hover { background: #fecaca; }
        .btn-warning { background: #fef3c7; color: #d97706; }
        .btn-warning:hover { background: #fde68a; }
        .btn-save {
            background: linear-gradient(135deg, #f97316, #ea580c);
            color: #fff;
            border: 1px solid #ea580c;
            font-weight: 600;
            padding: 9px 18px;
            box-shadow: 0 2px 6px rgba(249, 115, 22, 0.25);
        }
        .btn-save:hover {
            background: linear-gradient(135deg, #ea580c, #c2410c);
            box-shadow: 0 4px 10px rgba(249, 115, 22, 0.32);
            transform: translateY(-1px);
        }
        .btn-cancel {
            background: #fff;
            color: #475569;
            border: 1px solid #cbd5e1;
            font-weight: 600;
            padding: 9px 18px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);
        }
        .btn-cancel:hover {
            background: #fef2f2;
            color: #dc2626;
            border-color: #fca5a5;
            transform: translateY(-1px);
        }
        .btn-icon {
            background: none; border: none; padding: 4px 6px;
            cursor: pointer; font: inherit; color: #ef4444;
        }
        .btn-icon:hover { color: #b91c1c; }

        .badge-code {
            background: #f1f5f9; color: #475569;
            padding: 3px 8px; border-radius: 5px;
            font-size: 12px; font-weight: 600;
            display: inline-block;
        }
        .badge-mono { font-family: monospace; }
        .text-muted { color: #94a3b8; }
        .text-empty { color: #94a3b8; text-align: center; padding: 24px 16px; }
        .cell-num { color: #94a3b8; font-weight: 500; }
        .cell-strong { font-weight: 500; }
        .cell-price { font-weight: 600; color: #0f172a; white-space: nowrap; }
        .inline-form { display: inline; }
        .action-group { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }

        table { width: 100%; border-collapse: collapse; }
        table thead th {
            background: #f8fafc; color: #64748b;
            font-size: 11px; font-weight: 600;
            text-transform: uppercase; letter-spacing: 0.5px;
            padding: 12px 16px; text-align: left;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }
        table tbody td {
            padding: 13px 16px; font-size: 13px;
            border-bottom: 1px solid #f1f5f9; color: #374151;
        }
        table tbody tr:last-child td { border-bottom: none; }
        table tbody tr:hover { background: #f8fafc; }

        /* ─── FORM STYLES ─── */
        .form-group { margin-bottom: 18px; }
        .form-label {
            display: block; font-size: 12px; font-weight: 600;
            color: #374151; margin-bottom: 6px;
            text-transform: uppercase; letter-spacing: 0.5px;
        }
        .form-hint {
            font-size: 11px; color: #94a3b8; font-weight: 400;
            text-transform: none; letter-spacing: 0;
        }
        .form-control {
            width: 100%; padding: 10px 14px;
            border: 1.5px solid #e2e8f0; border-radius: 8px;
            font-size: 13px; color: #0f172a; font-family: 'Inter', sans-serif;
            transition: border-color 0.2s, box-shadow 0.2s;
            background: #fff;
        }
        .form-control:focus {
            outline: none;
            border-color: #f97316;
            box-shadow: 0 0 0 3px rgba(249, 115, 22, .12);
        }
        .form-control[readonly] { background: #f8fafc; color: #94a3b8; }
        .form-control-file { padding: 6px 10px; }
        .form-actions { display: flex; gap: 10px; margin-top: 24px; }

        /* ─── DASHBOARD ─── */
        .stat-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }
        .stat-card {
            background: #fff; border-radius: 12px;
            padding: 20px; box-shadow: 0 1px 3px rgba(0, 0, 0, .06);
        }
        .stat-head {
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 14px;
        }
        .stat-label {
            font-size: 12px; font-weight: 600; color: #64748b;
            text-transform: uppercase; letter-spacing: .5px;
        }
        .stat-icon {
            width: 36px; height: 36px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 15px;
        }
        .stat-value { font-size: 32px; font-weight: 700; color: #0f172a; }
        .stat-sub { font-size: 11px; color: #94a3b8; margin-top: 4px; }

        .welcome-card {
            background: #fff; border-radius: 12px;
            padding: 48px 32px; text-align: center;
            box-shadow: 0 1px 3px rgba(0, 0, 0, .06);
            margin-bottom: 24px;
        }
        .welcome-title { font-size: 24px; font-weight: 700; color: #0f172a; margin-bottom: 10px; }
        .welcome-title span { color: #f97316; }
        .welcome-desc { color: #64748b; font-size: 14px; max-width: 420px; margin: 0 auto 28px; }
        .quick-actions { display: flex; gap: 16px; justify-content: center; flex-wrap: wrap; }
        .quick-link {
            display: flex; flex-direction: column; align-items: center; gap: 8px;
            padding: 20px 28px; border-radius: 12px;
            text-decoration: none; min-width: 145px;
            transition: transform .2s;
        }
        .quick-link:hover { transform: translateY(-2px); }
        .quick-link i { font-size: 22px; }
        .quick-link-title { font-size: 13px; font-weight: 600; }
        .quick-link-sub { font-size: 10px; }

        /* ─── FAKTUR DETAIL ─── */
        .detail-info-grid { display: flex; flex-direction: column; gap: 12px; }
        .detail-info-row { display: flex; align-items: center; gap: 12px; }
        .detail-info-label {
            width: 170px; flex-shrink: 0;
            color: #94a3b8; font-size: 12px;
            text-transform: uppercase; font-weight: 600;
        }
        .detail-info-value {
            flex: 1; background: #f1f5f9; border: 1px solid #e2e8f0;
            padding: 10px 14px; border-radius: 6px;
            color: #475569; font-size: 14px;
        }
        .detail-section-title {
            text-align: center; color: #94a3b8;
            margin-bottom: 16px; font-weight: 600;
            text-transform: uppercase; font-size: 13px; letter-spacing: 0.5px;
        }
        .detail-table th, .detail-table td { text-align: center; }
        .detail-table tfoot th {
            background: #f8fafc; color: #334155;
            padding: 12px 16px; font-weight: 700;
            border-top: 2px solid #e2e8f0;
        }

        /* ─── UPLOAD PREVIEW ─── */
        .ttd-current-box {
            margin-bottom: 10px; padding: 8px 12px;
            background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px;
        }
        .ttd-preview-box { margin-top: 8px; display: none; }
        .ttd-preview-badge {
            font-size: 12px; font-weight: 700; color: #f97316;
            font-family: monospace; background: #fff7ed;
            padding: 2px 8px; border-radius: 4px; border: 1px solid #fed7aa;
        }

        @media (max-width: 1024px) {
            .stat-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 768px) {
            .sidebar { width: 100%; height: auto; position: static; }
            body { flex-direction: column; }
            .main-content { margin-left: 0; }
            .stat-grid { grid-template-columns: 1fr; }
            .detail-info-row { flex-direction: column; align-items: stretch; gap: 4px; }
            .detail-info-label { width: auto; }
        }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon"><i class="fas fa-cog"></i></div>
        <div class="brand-text">
            <span class="brand-name">TOKO <span>ADI MOTOR</span></span>
            <span class="brand-sub">Sistem Manajemen</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-label">Main Menu</div>
        <a href="<?php echo e($__base); ?>dashboard.php"
           class="nav-item <?php echo isActive('dashboard', $currentDir, $currentPage); ?>">
            <i class="fas fa-th-large"></i> Dashboard
        </a>

        <div class="nav-separator">
            <div class="nav-label">Management</div>
        </div>
        <a href="<?php echo e($__base); ?>pegawai/pegawailihat.php"
           class="nav-item <?php echo isActive('pegawai', $currentDir, $currentPage); ?>">
            <i class="fas fa-user-tie"></i> Pegawai
        </a>
        <a href="<?php echo e($__base); ?>pelanggan/pelangganlihat.php"
           class="nav-item <?php echo isActive('pelanggan', $currentDir, $currentPage); ?>">
            <i class="fas fa-users"></i> Pelanggan
        </a>
        <a href="<?php echo e($__base); ?>barang/baranglihat.php"
           class="nav-item <?php echo isActive('barang', $currentDir, $currentPage); ?>">
            <i class="fas fa-box"></i> Barang / Stok
        </a>
        <a href="<?php echo e($__base); ?>faktur/fakturlihat.php"
           class="nav-item <?php echo isActive('faktur', $currentDir, $currentPage); ?>">
            <i class="fas fa-file-invoice"></i> Faktur
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="avatar">AA</div>
        <div class="user-info">
            <div class="user-name">Administrator</div>
            <div class="user-role">admin@otomotif.com</div>
        </div>
        <a href="<?php echo e($__base); ?>logout.php" class="logout-btn" title="Logout">
            <i class="fas fa-sign-out-alt"></i>
        </a>
    </div>
</aside>

<div class="main-content">
<script>
function updateClock() {
    const el = document.getElementById('live-clock');
    if (!el) return;
    const now = new Date();
    el.textContent = [now.getHours(), now.getMinutes(), now.getSeconds()]
        .map(v => String(v).padStart(2, '0'))
        .join(':');
}
setInterval(updateClock, 1000);
document.addEventListener('DOMContentLoaded', updateClock);
</script>
