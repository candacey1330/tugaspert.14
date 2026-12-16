<?php
require 'koneksi.php';
wajib_role(['Owner']);   // omzet hanya boleh dilihat Owner

$tahun = isset($_GET['tahun']) ? (int) $_GET['tahun'] : (int) date('Y');

$nama_bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
               'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

// Pilihan tahun: tahun ini + tahun yang ada transaksinya
$daftar_tahun = [(int) date('Y')];
$q = mysqli_query($koneksi, "SELECT DISTINCT YEAR(tanggal_transaksi) AS thn FROM transaksi");
while ($r = mysqli_fetch_assoc($q)) {
    $daftar_tahun[] = (int) $r['thn'];
}
$daftar_tahun = array_unique($daftar_tahun);
rsort($daftar_tahun);

// Item dijumlahkan dulu per transaksi, supaya total_bayar tidak terhitung dobel
$stmt = mysqli_prepare($koneksi,
    "SELECT MONTH(t.tanggal_transaksi) AS bulan,
            COUNT(*) AS jumlah_transaksi,
            COALESCE(SUM(d.item), 0) AS total_item,
            SUM(t.total_bayar) AS pendapatan
     FROM transaksi t
     LEFT JOIN (SELECT transaksi_id, SUM(jumlah) AS item
                FROM detail_transaksi GROUP BY transaksi_id) d ON d.transaksi_id = t.id
     WHERE YEAR(t.tanggal_transaksi) = ?
     GROUP BY MONTH(t.tanggal_transaksi)
     ORDER BY bulan");
mysqli_stmt_bind_param($stmt, "i", $tahun);
mysqli_stmt_execute($stmt);
$data = mysqli_stmt_get_result($stmt);

require 'header.php';
?>
<style>
    .laporan { font-family: Arial, sans-serif; max-width: 800px; padding: 0 10px; }
    .filter { display: inline-block; background: #f4f4f4; padding: 12px; border-radius: 5px; margin-bottom: 20px; }
    .filter select, .filter button { padding: 8px 12px; }
    .laporan table { width: 100%; border-collapse: collapse; }
    .laporan th, .laporan td { border: 1px solid #ddd; padding: 12px 10px; }
    .laporan th { background: #2c3e50; color: #fff; }
    .laporan .total td { background: #ecf0f1; font-weight: bold; }
    .tengah { text-align: center; }
    .kanan { text-align: right; }
    @media print { * { -webkit-print-color-adjust: exact; print-color-adjust: exact; } }
</style>

<div class="laporan">
    <h2>Laporan Rekap Penjualan Bulanan (Tahun <?php echo $tahun; ?>)</h2>

    <form method="get" class="filter no-print">
        Pilih Tahun:
        <select name="tahun">
            <?php foreach ($daftar_tahun as $t) { ?>
                <option value="<?php echo $t; ?>" <?php if ($t == $tahun) echo 'selected'; ?>><?php echo $t; ?></option>
            <?php } ?>
        </select>
        <button type="submit">Tampilkan</button>
        <button type="button" onclick="window.print()">Cetak Laporan</button>
    </form>

    <table>
        <tr>
            <th align="left">No</th>
            <th align="left">Bulan</th>
            <th>Jumlah Transaksi</th>
            <th>Total Item Terjual</th>
            <th class="kanan">Total Pendapatan</th>
        </tr>
        <?php
        $no = 1;
        $total_trx = 0;
        $total_item = 0;
        $total_uang = 0;
        while ($d = mysqli_fetch_assoc($data)) {
            $total_trx  += $d['jumlah_transaksi'];
            $total_item += $d['total_item'];
            $total_uang += $d['pendapatan'];
        ?>
        <tr>
            <td><?php echo $no++; ?></td>
            <td><?php echo $nama_bulan[(int) $d['bulan']]; ?></td>
            <td class="tengah"><?php echo $d['jumlah_transaksi']; ?></td>
            <td class="tengah"><?php echo $d['total_item']; ?> pcs</td>
            <td class="kanan"><?php echo rupiah($d['pendapatan']); ?></td>
        </tr>
        <?php } ?>

        <?php if ($no == 1) { ?>
        <tr><td colspan="5" class="tengah">Belum ada transaksi pada tahun ini.</td></tr>
        <?php } ?>

        <tr class="total">
            <td colspan="2" class="kanan">TOTAL KESELURUHAN</td>
            <td class="tengah"><?php echo $total_trx; ?></td>
            <td class="tengah"><?php echo $total_item; ?> pcs</td>
            <td class="kanan"><?php echo rupiah($total_uang); ?></td>
        </tr>
    </table>
</div>
<?php require 'footer.php'; ?>
