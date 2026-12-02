<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/upload_ttd.php';

$NoFaktur = get_str('NoFaktur');
if ($NoFaktur === '') {
    http_response_code(400);
    die('NoFaktur tidak ditemukan.');
}

// Query header faktur + pelanggan + pegawai (termasuk TTD Digital)
$stmt_f = mysqli_prepare(
    $conn,
    'SELECT faktur.NoFaktur, faktur.Tanggal, faktur.Total,
            faktur.IDPELANGGAN, faktur.IDPEGAWAI,
            pelanggan.namapelanggan AS NamaPelanggan,
            pegawai.NamaPegawai     AS NamaPegawai,
            pegawai.TTD_Digital_Pegawai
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
    http_response_code(404);
    die('Data faktur tidak ditemukan.');
}

// Query detail_faktur
$stmt_d = mysqli_prepare(
    $conn,
    'SELECT detail_faktur.JumlahBarang, detail_faktur.HargaJumlah,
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

$tanggalStr = format_tanggal_id($header['Tanggal']);
$pelanggan  = $header['NamaPelanggan'] ?: 'Pelanggan Umum';
$pegawai    = $header['NamaPegawai'] ?: '';
$ttdFile    = ttd_safe_name($header['TTD_Digital_Pegawai'] ?? '');
$hasTtdFile = ($ttdFile !== null && is_file(ttd_dir() . $ttdFile));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Faktur <?php echo e($NoFaktur); ?> – Toko Adi Motor</title>
    <style>
        /* ── Reset & base ── */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 12pt;
            background: #f0f0f0;
            color: #111;
        }

        /* ── Kertas ── */
        .page {
            width: 148mm;
            min-height: 210mm;
            margin: 20px auto;
            background: #fff;
            padding: 10mm 12mm 12mm 12mm;
            border: 1px solid #aaa;
            box-shadow: 0 4px 18px rgba(0, 0, 0, .15);
        }

        /* ── Header kiri (logo toko) ── */
        .header-wrap {
            display: flex;
            justify-content: space-between;
            margin-bottom: 6mm;
        }
        .toko-name { line-height: 1.2; }
        .toko-name .toko-label { font-size: 10pt; font-weight: normal; }
        .toko-name .toko-big {
            font-size: 20pt; font-weight: 900;
            letter-spacing: 2px; text-transform: uppercase;
        }

        /* ── Header kanan (tanggal / kepada) ── */
        .header-right { font-size: 10pt; line-height: 1.9; width: 58mm; }
        .header-right table { width: 100%; border-collapse: collapse; }
        .header-right td { vertical-align: top; }
        .header-right .label-col { white-space: nowrap; width: 48px; }
        .header-right .sep-col { width: 8px; text-align: center; }
        .dotline { border-bottom: 1px dotted #555; display: inline-block; min-width: 70px; }

        /* ── Deskripsi toko ── */
        .toko-desc {
            font-size: 8pt; color: #444; font-style: italic;
            margin: 3mm 0; line-height: 1.5;
        }

        /* ── No Faktur ── */
        .faktur-no {
            text-align: center; font-size: 11pt; font-weight: bold;
            margin: 2mm 0 3mm; letter-spacing: 0.5px;
        }

        /* ── Tabel Barang ── */
        .tbl-barang { width: 100%; border-collapse: collapse; margin-bottom: 4mm; }
        .tbl-barang th,
        .tbl-barang td {
            border: 1px solid #333;
            text-align: center;
            padding: 1.8mm 2mm;
            font-size: 9.5pt;
            line-height: 1.3;
        }
        .tbl-barang th { background: #f0f0f0; font-weight: bold; }
        .tbl-barang .col-banyak { width: 14%; }
        .tbl-barang .col-jenis { width: 42%; text-align: left; padding-left: 3mm; }
        .tbl-barang .col-harga { width: 22%; text-align: right; padding-right: 3mm; }
        .tbl-barang .col-jumlah { width: 22%; text-align: right; padding-right: 3mm; }

        /* ── Total ── */
        .tbl-total { width: 100%; border-collapse: collapse; margin-bottom: 5mm; }
        .tbl-total td { border: 1px solid #333; padding: 2mm 3mm; font-size: 10pt; }
        .tbl-total .note-cell {
            font-size: 7.5pt; font-style: italic; line-height: 1.5;
            width: 55%; vertical-align: top; border-right: none;
        }
        .tbl-total .total-label {
            width: 20%; font-weight: bold; text-align: right;
            border-left: none; border-right: 1px solid #333; vertical-align: middle;
        }
        .tbl-total .total-value {
            width: 25%; text-align: right; font-weight: bold;
            vertical-align: middle; padding-right: 4mm;
        }

        /* ── Tanda tangan ── */
        .ttd-wrap {
            display: flex; justify-content: space-between;
            margin-top: 4mm; font-size: 10pt;
        }
        .ttd-box { text-align: center; width: 42%; }
        .ttd-box .ttd-img-wrap {
            height: 18mm; display: flex; align-items: flex-end;
            justify-content: center; margin-bottom: 1mm;
        }
        .ttd-box .ttd-img-wrap img { max-height: 16mm; max-width: 90%; object-fit: contain; }
        .ttd-box .ttd-placeholder { height: 18mm; }
        .ttd-box .ttd-line { border-top: 1px solid #333; padding-top: 2mm; font-size: 10pt; }

        /* ── Print media ── */
        @media print {
            body { background: #fff; }
            .page {
                margin: 0; border: none; box-shadow: none;
                width: 148mm; padding: 8mm 10mm 10mm 10mm;
            }
        }
    </style>
</head>
<body>
    <div class="page">
        <!-- HEADER -->
        <div class="header-wrap">
            <div class="toko-name">
                <div class="toko-label">Toko</div>
                <div class="toko-big">ADI MOTOR</div>
            </div>

            <div class="header-right">
                <table>
                    <tr>
                        <td class="label-col">Palembang,</td>
                        <td colspan="2">
                            <span class="dotline">&nbsp;<?php echo e($tanggalStr); ?>&nbsp;</span>
                        </td>
                    </tr>
                    <tr>
                        <td class="label-col">Kepada Yth.</td>
                        <td class="sep-col">:</td>
                        <td><span class="dotline">&nbsp;<?php echo e($pelanggan); ?>&nbsp;</span></td>
                    </tr>
                    <tr>
                        <td class="label-col">Toko</td>
                        <td class="sep-col">:</td>
                        <td><span class="dotline">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span></td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- No Faktur -->
        <div class="faktur-no">Faktur No.&nbsp;&nbsp;<?php echo e($NoFaktur); ?></div>

        <!-- Deskripsi Toko -->
        <div class="toko-desc">
            Menyediakan:<br>
            Berbagai jenis sparepart mesin diesel/bensin, baut, mur,<br>
            kabel-kabel, ring, alat-alat mekanik
        </div>

        <!-- TABEL BARANG -->
        <table class="tbl-barang">
            <thead>
                <tr>
                    <th class="col-banyak">BANYAK</th>
                    <th class="col-jenis">JENIS BARANG</th>
                    <th class="col-harga">HARGA @</th>
                    <th class="col-jumlah">JUMLAH</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($detailRows)): ?>
                    <tr>
                        <td colspan="4">Belum ada item barang.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($detailRows as $row): ?>
                        <tr>
                            <td class="col-banyak"><?php echo (int)$row['JumlahBarang']; ?></td>
                            <td class="col-jenis"><?php echo e($row['NamaBarang']); ?></td>
                            <td class="col-harga"><?php echo e(format_rupiah($row['HargaSatuan'])); ?></td>
                            <td class="col-jumlah"><?php echo e(format_rupiah($row['HargaJumlah'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- TOTAL -->
        <table class="tbl-total">
            <tr>
                <td class="note-cell">
                    NB.: Barang yg sudah diterima / dibeli tidak<br>dapat dikembalikan
                </td>
                <td class="total-label">TOTAL &nbsp;Rp.</td>
                <td class="total-value">
                    <?php echo e(number_format((float)$header['Total'], 0, ',', '.')); ?>
                </td>
            </tr>
        </table>

        <!-- TANDA TANGAN -->
        <div class="ttd-wrap">
            <div class="ttd-box">
                Yang Menerima,
                <div class="ttd-placeholder"></div>
                <div class="ttd-line">
                    <?php echo e($header['NamaPelanggan'] ?? ''); ?>
                </div>
            </div>
            <div class="ttd-box">
                Hormat Kami,
                <?php if ($hasTtdFile): ?>
                    <div class="ttd-img-wrap">
                        <img src="../ASSET/TTD/<?php echo e($ttdFile); ?>"
                             alt="TTD <?php echo e($pegawai); ?>">
                    </div>
                <?php else: ?>
                    <div class="ttd-placeholder"></div>
                <?php endif; ?>
                <div class="ttd-line">
                    <?php echo e($pegawai); ?>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function () {
        var inIframe = (window.self !== window.top);
        if (!inIframe) {
            window.addEventListener('load', function () {
                window.print();
            });
            window.addEventListener('afterprint', function () {
                window.location.href = 'fakturlihat.php';
            });
        }
    })();
    </script>
</body>
</html>
