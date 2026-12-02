<?php
/**
 * Helper database, transaksi, dan pemformatan domain Toko Adi Motor.
 */

/**
 * Jalankan callback di dalam transaksi database secara aman.
 * Melempar kembali exception setelah rollback bila terjadi kegagalan.
 */
function db_transaction(mysqli $conn, callable $fn)
{
    mysqli_begin_transaction($conn);
    try {
        $result = $fn($conn);
        mysqli_commit($conn);
        return $result;
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        throw $e;
    }
}

/**
 * Hitung ulang dan perbarui kolom Total pada tabel faktur berdasarkan detail_faktur.
 */
function faktur_recalculate_total(mysqli $conn, string $noFaktur): bool
{
    $stmt = mysqli_prepare(
        $conn,
        'UPDATE faktur
         SET Total = (SELECT COALESCE(SUM(HargaJumlah), 0) FROM detail_faktur WHERE NoFaktur = ?)
         WHERE NoFaktur = ?'
    );
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'ss', $noFaktur, $noFaktur);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
}

/** Periksa apakah faktur sedang berada dalam mode draft pembuatan baru. */
function faktur_is_draft_mode(string $noFaktur, ?string $mode = null): bool
{
    $modeValue = $mode ?? get_str('mode');
    return $noFaktur !== '' && $modeValue === 'tambah' && !empty($_SESSION['faktur_drafts'][$noFaktur]);
}

/** Bentuk URL halaman detail faktur sesuai mode tampilan atau mode tambah. */
function faktur_detail_url(string $noFaktur, bool $tambahMode = false): string
{
    return 'fakturdetaillihat.php?NoFaktur=' . urlencode($noFaktur) . ($tambahMode ? '&mode=tambah' : '');
}

/** Hapus faktur beserta seluruh item detailnya di dalam transaksi database. */
function faktur_delete(mysqli $conn, string $noFaktur): void
{
    db_transaction($conn, static function (mysqli $conn) use ($noFaktur): void {
        $queries = [
            'DELETE FROM detail_faktur WHERE NoFaktur = ?',
            'DELETE FROM faktur WHERE NoFaktur = ?',
        ];
        foreach ($queries as $sql) {
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, 's', $noFaktur);
            if (!mysqli_stmt_execute($stmt)) {
                $err = mysqli_stmt_error($stmt);
                mysqli_stmt_close($stmt);
                throw new RuntimeException($err);
            }
            mysqli_stmt_close($stmt);
        }
    });
}

/** Periksa apakah faktur dengan NoFaktur tertentu ada di database. */
function faktur_exists(mysqli $conn, string $noFaktur): bool
{
    if ($noFaktur === '') {
        return false;
    }
    $stmt = mysqli_prepare($conn, 'SELECT 1 FROM faktur WHERE NoFaktur = ? LIMIT 1');
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 's', $noFaktur);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $exists = $res !== false && mysqli_num_rows($res) > 0;
    mysqli_stmt_close($stmt);
    return $exists;
}

/** Format angka ke Rupiah Indonesia (contoh: Rp 85.000). */
function format_rupiah($amount): string
{
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

/** Format tanggal YYYY-MM-DD ke dd/mm/YYYY, atau '-' bila tidak valid. */
function format_tanggal_short(?string $date): string
{
    if ($date === null || $date === '') {
        return '-';
    }
    $ts = strtotime($date);
    return $ts !== false ? date('d/m/Y', $ts) : '-';
}

/** Format tanggal YYYY-MM-DD ke format panjang Indonesia (contoh: 20 Mei 2024). */
function format_tanggal_id(?string $date): string
{
    if ($date === null || $date === '') {
        return '-';
    }
    $ts = strtotime($date);
    if ($ts === false) {
        return '-';
    }
    $bulan = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    return date('j', $ts) . ' ' . $bulan[(int)date('n', $ts) - 1] . ' ' . date('Y', $ts);
}
