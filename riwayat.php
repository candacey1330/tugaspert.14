<?php
require 'koneksi.php';
wajib_role(['Owner', 'Kasir']);   // Admin tidak boleh melihat data penjualan

// Owner melihat semua transaksi; Kasir hanya transaksi miliknya sendiri
$sql = "SELECT t.*, u.nama_lengkap AS nama_kasir
        FROM transaksi t LEFT JOIN users u ON u.id = t.user_id";
if (role_sekarang() == 'Kasir') {
    $sql .= " WHERE t.user_id = " . user_id_sekarang();
}
$sql .= " ORDER BY t.tanggal_transaksi DESC, t.id DESC";
$data = mysqli_query($koneksi, $sql);
require 'header.php';
?>
<h2>Riwayat Transaksi</h2>

<table border="1" cellpadding="10">
    <tr>
        <th>No</th><th>Kode Transaksi</th><th>Nama Pelanggan</th><th>Kasir</th><th>Total Bayar</th><th>Tanggal</th><th>Aksi</th>
    </tr>
    <?php $no = 1; while ($row = mysqli_fetch_assoc($data)) { ?>
    <tr>
        <td><?= $no++ ?></td>
        <td><?= e($row['kode_transaksi']) ?></td>
        <td><?= e($row['nama_pelanggan']) ?></td>
        <td><?= $row['nama_kasir'] !== null ? e($row['nama_kasir']) : '-' ?></td>
        <td><?= rupiah($row['total_bayar']) ?></td>
        <td><?= date('d-m-Y H:i', strtotime($row['tanggal_transaksi'])) ?></td>
        <td><a href="detail.php?id=<?= $row['id'] ?>" class="tombol">Lihat Detail</a></td>
    </tr>
    <?php } ?>
    <?php if ($no == 1) { ?>
    <tr><td colspan="7">Belum ada transaksi.</td></tr>
    <?php } ?>
</table>
<?php require 'footer.php'; ?>
