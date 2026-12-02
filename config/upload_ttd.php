<?php
/**
 * Helper upload tanda tangan (TTD) pegawai.
 * Folder tujuan: ASSET/TTD/ (eksekusi skrip diblokir lewat ASSET/TTD/.htaccess).
 */

const TTD_MAX_BYTES = 2 * 1024 * 1024; // 2 MB

function ttd_dir(): string
{
    return dirname(__DIR__) . '/ASSET/TTD/';
}

/** Nama file aman (tanpa path / traversal). Kembalikan null bila tidak valid. */
function ttd_safe_name($name): ?string
{
    $name = (string)$name;
    if ($name === '' || strpos($name, '..') !== false) {
        return null;
    }
    return preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,150}$/', $name) ? $name : null;
}

/** Hapus file TTD (hanya di dalam folder TTD). */
function ttd_delete($name): void
{
    $safe = ttd_safe_name($name);
    if ($safe !== null && is_file(ttd_dir() . $safe)) {
        @unlink(ttd_dir() . $safe);
    }
}

/**
 * Proses upload field TTD.
 * @return array [string|null $namaFileBaru, string $pesanError]
 *   - tidak ada file diunggah  => [null, '']
 *   - sukses                   => ['ttd_xxx.png', '']
 *   - gagal validasi           => [null, 'pesan']
 */
function ttd_handle_upload(string $field = 'TTD_file'): array
{
    if (!isset($_FILES[$field]) || !is_array($_FILES[$field])) {
        return [null, ''];
    }
    $f   = $_FILES[$field];
    $err = $f['error'] ?? UPLOAD_ERR_NO_FILE;

    if ($err === UPLOAD_ERR_NO_FILE) {
        return [null, ''];
    }
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
        return [null, 'Ukuran file TTD melebihi batas maksimal 2 MB.'];
    }
    if ($err !== UPLOAD_ERR_OK) {
        return [null, 'Upload file TTD gagal. Silakan coba lagi.'];
    }

    $tmp = (string)($f['tmp_name'] ?? '');
    if (!is_uploaded_file($tmp)) {
        return [null, 'Upload file TTD tidak valid.'];
    }
    if ((int)($f['size'] ?? 0) > TTD_MAX_BYTES || (int)@filesize($tmp) > TTD_MAX_BYTES) {
        return [null, 'Ukuran file TTD melebihi batas maksimal 2 MB.'];
    }

    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png'];

    // 1) MIME asli via finfo_file()
    $mime = '';
    if (function_exists('finfo_open')) {
        $fi = finfo_open(FILEINFO_MIME_TYPE);
        if ($fi) {
            $mime = (string)finfo_file($fi, $tmp);
            finfo_close($fi);
        }
    }
    // 2) Validasi struktur gambar via getimagesize()
    $info = @getimagesize($tmp);
    if ($info === false || empty($info['mime'])) {
        return [null, 'File TTD bukan gambar yang valid.'];
    }
    if ($mime === '') {
        $mime = $info['mime']; // fallback jika ekstensi fileinfo tidak tersedia
    }
    if (!isset($allowed[$mime]) || $info['mime'] !== $mime) {
        return [null, 'Format TTD tidak diizinkan. Hanya JPG atau PNG.'];
    }

    $dir = ttd_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        error_log('[TokoAdiMotor] Folder TTD tidak dapat dibuat: ' . $dir);
        return [null, 'Folder penyimpanan TTD tidak tersedia.'];
    }

    // Nama acak + ekstensi asli (dari MIME, bukan dari nama file pengguna)
    $nama = 'ttd_' . bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($tmp, $dir . $nama)) {
        error_log('[TokoAdiMotor] move_uploaded_file gagal ke ' . $dir . $nama);
        return [null, 'Gagal menyimpan file TTD. Periksa izin folder ASSET/TTD.'];
    }
    @chmod($dir . $nama, 0644);
    return [$nama, ''];
}
