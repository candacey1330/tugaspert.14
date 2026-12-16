<?php
require 'koneksi.php';
wajib_role(['Kasir']);   // hanya Kasir yang memproses transaksi

$menus = [];
$data = mysqli_query($koneksi, "SELECT * FROM menus ORDER BY nama_menu");
while ($row = mysqli_fetch_assoc($data)) {
    $menus[] = $row;
}

// Isian lama dikembalikan jika penyimpanan sebelumnya gagal
$lama = isset($_SESSION['lama']) ? $_SESSION['lama'] : [];
unset($_SESSION['lama']);

require 'header.php';
?>
<h2>Form Transaksi Penjualan</h2>

<form action="transaksi_simpan.php" method="post">
    <p>Kasir: <b><?php echo e($_SESSION['user']['nama_lengkap']); ?></b></p>
    <p>No. Invoice: <input type="text" value="<?php echo nomor_invoice($koneksi); ?>" size="28" readonly></p>
    <p>Nama Pelanggan: <input type="text" name="nama_pelanggan" size="28" maxlength="100"
        value="<?php echo isset($lama['nama_pelanggan']) ? e($lama['nama_pelanggan']) : ''; ?>" required></p>

    <table border="1" cellpadding="10">
        <thead>
            <tr><th>Nama Produk</th><th>Harga Satuan</th><th>Jumlah</th><th>Subtotal</th><th>Aksi</th></tr>
        </thead>
        <tbody id="daftar-item"></tbody>
    </table>

    <p><button type="button" id="tambah-item">+ Tambah Produk</button></p>
    <p><b>Total Bayar:</b> <input type="text" id="total-bayar" value="0" size="28" readonly></p>
    <p><button type="submit">Simpan &amp; Cetak Transaksi</button></p>
</form>

<!-- Cetakan satu baris item, disalin oleh JavaScript -->
<template id="baris-item">
    <tr>
        <td>
            <select name="menu_id[]" class="menu" required>
                <option value="" data-harga="0">-- Pilih Produk --</option>
                <?php foreach ($menus as $m) { ?>
                    <option value="<?= $m['id'] ?>" data-harga="<?= $m['harga'] ?>" data-stok="<?= $m['stok'] ?>"
                        <?= $m['stok'] <= 0 ? 'disabled' : '' ?>>
                        <?= e($m['nama_menu']) ?> (Stok: <?= $m['stok'] ?>)
                    </option>
                <?php } ?>
            </select>
        </td>
        <td><input type="number" class="harga" value="0" readonly></td>
        <td><input type="number" name="jumlah[]" class="jumlah" min="1" value="1" style="width:80px" required></td>
        <td><input type="number" class="subtotal" value="0" readonly></td>
        <td><button type="button" class="hapus">X</button></td>
    </tr>
</template>

<script>
const daftar = document.getElementById('daftar-item');
const cetakan = document.getElementById('baris-item');

// Hitung ulang subtotal tiap baris dan total bayar
function hitung() {
    let total = 0;
    daftar.querySelectorAll('tr').forEach(function (baris) {
        const pilihan = baris.querySelector('.menu').selectedOptions[0];
        const harga = parseInt(pilihan.dataset.harga) || 0;
        const jumlah = parseInt(baris.querySelector('.jumlah').value) || 0;
        const subtotal = harga * jumlah;

        baris.querySelector('.harga').value = harga;
        baris.querySelector('.subtotal').value = subtotal;
        total += subtotal;
    });
    document.getElementById('total-bayar').value = total;
}

function tambahBaris(menuId, jumlah) {
    const baris = cetakan.content.firstElementChild.cloneNode(true);
    if (menuId) baris.querySelector('.menu').value = menuId;
    if (jumlah) baris.querySelector('.jumlah').value = jumlah;
    daftar.appendChild(baris);
    hitung();
}

document.getElementById('tambah-item').addEventListener('click', function () {
    tambahBaris();
});

daftar.addEventListener('input', hitung);
daftar.addEventListener('change', hitung);

daftar.addEventListener('click', function (event) {
    if (!event.target.classList.contains('hapus')) return;
    if (daftar.children.length == 1) {
        alert('Minimal harus ada 1 produk.');
        return;
    }
    event.target.closest('tr').remove();
    hitung();
});

// Tampilkan isian lama, atau satu baris kosong
const itemLama = <?= json_encode(isset($lama['item']) ? $lama['item'] : []) ?>;
if (itemLama.length > 0) {
    itemLama.forEach(function (item) { tambahBaris(item.menu_id, item.jumlah); });
} else {
    tambahBaris();
}
</script>
<?php require 'footer.php'; ?>
