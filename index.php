<?php
require 'koneksi.php';
wajib_role(['Owner', 'Admin', 'Kasir']);   // semua peran boleh melihat; ubah data hanya Admin
$data = mysqli_query($koneksi, "SELECT * FROM menus ORDER BY kategori, nama_menu");
require 'header.php';
?>
<!-- Identitas di kanan atas -->
<div style="text-align:left;">
<h4>Nama: Dinda Putri Jelita</h4>
<h4>NPM: 2024804064</h4>
</div>

<!-- Judul, tombol tambah, dan tabel di tengah -->
<div style="text-align:center;">
<h2>Daftar Menu Kafe Sunshine</h2>
<br/>
<?php if (role_sekarang() == 'Admin') { ?>
<a href="menu_form.php"> + TAMBAH MENU</a>
<?php } ?>
<br/>
<br/>
<table border="1" cellpadding="10" style="margin:0 auto;">
    <tr>
        <th>No</th>
        <th>Gambar</th>
        <th>Nama Menu</th>
        <th>Kategori</th>
        <th>Harga</th>
        <th>Sisa Stok</th>
        <?php if (role_sekarang() == 'Admin') { ?><th>Aksi</th><?php } ?>
    </tr>
    <?php
    $no = 1;
    while ($d = mysqli_fetch_array($data)) {
    ?>
    <tr>
        <td><?php echo $no++; ?></td>
        <td>
            <?php if (!empty($d['gambar'])) { ?>
                <img src="gambar/<?php echo e($d['gambar']); ?>" width="80" height="80">
            <?php } else { ?>
                <i>Tidak ada gambar</i>
            <?php } ?>
        </td>
        <td><?php echo e($d['nama_menu']); ?></td>
        <td><?php echo e($d['kategori']); ?></td>
        <td><?php echo number_format($d['harga'], 0, ',', '.'); ?></td>
        <td><?php echo $d['stok']; ?></td>
        <?php if (role_sekarang() == 'Admin') { ?>
        <td>
            <a href="menu_form.php?id=<?php echo $d['id']; ?>">EDIT</a> |
            <a href="menu_hapus.php?id=<?php echo $d['id']; ?>"
               onclick="return confirm('Yakin hapus data ini?')">HAPUS</a>
        </td>
        <?php } ?>
    </tr>
    <?php
    }
    ?>
</table>
</div>
<?php require 'footer.php'; ?>