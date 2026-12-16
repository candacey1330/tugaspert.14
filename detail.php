<?php
require 'koneksi.php';
wajib_role(['Owner', 'Kasir']);   // Admin tidak boleh melihat data penjualan

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$baru = isset($_GET['cetak']);   // true kalau baru saja disimpan

$stmt = mysqli_prepare($koneksi, "SELECT t.*, u.nama_lengkap AS nama_kasir
                                  FROM transaksi t LEFT JOIN users u ON u.id = t.user_id
                                  WHERE t.id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$trx = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// Kasir hanya boleh membuka nota miliknya sendiri
if ($trx && role_sekarang() == 'Kasir' && (int) $trx['user_id'] !== user_id_sekarang()) {
    $trx = null;
}

if (!$trx) {
    $_SESSION['error'] = "Transaksi tidak ditemukan.";
    header("Location: riwayat.php");
    exit;
}

$stmt = mysqli_prepare($koneksi, "SELECT d.*, m.nama_menu
                                  FROM detail_transaksi d
                                  JOIN menus m ON m.id = d.menu_id
                                  WHERE d.transaksi_id = ?
                                  ORDER BY d.id");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$items = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Nota - <?php echo e($trx['kode_transaksi']); ?></title>
    <style>
        body { font-family: 'Courier New', Courier, monospace; font-size: 14px; }
        .nota { width: 300px; margin: 10px auto; }
        .tengah { text-align: center; }
        .garis { border-top: 1px dashed #000; margin: 8px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 3px 0; vertical-align: top; }
        .kanan { text-align: right; }
        .tombol {
            display: block; width: 100%; box-sizing: border-box; margin-top: 10px; padding: 12px;
            background: #007bff; color: #fff; text-align: center; text-decoration: none;
            border: 0; border-radius: 5px; font-family: inherit; font-size: 14px; cursor: pointer;
        }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
<div class="nota">
    <div class="tengah">
        <b>TOKO KITA SAJA</b><br>
        Jl. Untung Terus No. 45, Tangerang<br>
        Telp: 0812-3456-7890
    </div>
    <div class="garis"></div>
    <table>
        <tr><td width="90">No. Nota</td><td>: <?php echo e($trx['kode_transaksi']); ?></td></tr>
        <tr><td>Tanggal</td><td>: <?php echo date('d-m-Y H:i', strtotime($trx['tanggal_transaksi'])); ?></td></tr>
        <tr><td>Pelanggan</td><td>: <?php echo e($trx['nama_pelanggan']); ?></td></tr>
        <tr><td>Kasir</td><td>: <?php echo $trx['nama_kasir'] !== null ? e($trx['nama_kasir']) : '-'; ?></td></tr>
    </table>
    <div class="garis"></div>
    <table>
        <?php while ($d = mysqli_fetch_assoc($items)) { ?>
        <tr><td colspan="2"><?php echo e($d['nama_menu']); ?></td></tr>
        <tr>
            <td><?php echo $d['jumlah']; ?> x <?php echo rupiah($d['harga_satuan']); ?></td>
            <td class="kanan"><?php echo rupiah($d['subtotal']); ?></td>
        </tr>
        <?php } ?>
    </table>
    <div class="garis"></div>
    <table>
        <tr><td><b>TOTAL BELANJA</b></td><td class="kanan"><b><?php echo rupiah($trx['total_bayar']); ?></b></td></tr>
    </table>
    <div class="garis"></div>
    <p class="tengah">
        Maju Bersama UMKM<br>
        -- Terima Kasih --<br>
        Barang yang sudah dibeli tidak<br>dapat ditukar/dikembalikan.
    </p>

    <div class="no-print">
        <?php if ($baru && role_sekarang() == 'Kasir') { ?>
            <a href="transaksi.php" class="tombol">Kembali ke Transaksi</a>
        <?php } else { ?>
            <button type="button" class="tombol" onclick="window.print()">Cetak Struk</button>
            <a href="riwayat.php" class="tombol">Kembali ke Riwayat</a>
        <?php } ?>
    </div>
</div>
<?php if ($baru) { ?>
<script>window.onload = function () { window.print(); };</script>
<?php } ?>
</body>
</html>
