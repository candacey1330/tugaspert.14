<?php
require 'koneksi.php';
wajib_role(['Kasir']);   // hanya Kasir yang boleh menyimpan transaksi

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: transaksi.php");
    exit;
}

$nama      = isset($_POST['nama_pelanggan']) ? trim($_POST['nama_pelanggan']) : '';
$menu_ids  = isset($_POST['menu_id']) ? (array) $_POST['menu_id'] : [];
$jumlahnya = isset($_POST['jumlah']) ? (array) $_POST['jumlah'] : [];

$item_lama = [];   // untuk mengisi ulang form jika gagal
$pesanan   = [];   // [menu_id => total jumlah]
$valid     = ($nama != '' && count($menu_ids) > 0);

foreach ($menu_ids as $i => $menu_id) {
    $menu_id = (int) $menu_id;
    $jumlah  = isset($jumlahnya[$i]) ? (int) $jumlahnya[$i] : 0;
    $item_lama[] = ['menu_id' => $menu_id, 'jumlah' => $jumlah];

    if ($menu_id <= 0 || $jumlah <= 0) {
        $valid = false;
        continue;
    }

    // Menu yang sama di beberapa baris DIJUMLAHKAN, supaya cek stok tidak bisa lolos
    if (!isset($pesanan[$menu_id])) {
        $pesanan[$menu_id] = 0;
    }
    $pesanan[$menu_id] += $jumlah;
}

try {
    if (!$valid) {
        throw new Exception("Nama pelanggan, menu, dan jumlah wajib diisi dengan benar.");
    }

    mysqli_begin_transaction($koneksi);

    // ===== TAHAP 1: validasi stok SEMUA item =====
    $detail = [];
    $total  = 0;
    ksort($pesanan);

    // FOR UPDATE mengunci baris menu sampai transaksi selesai
    $cek = mysqli_prepare($koneksi, "SELECT nama_menu, harga, stok FROM menus WHERE id = ? FOR UPDATE");

    foreach ($pesanan as $menu_id => $jumlah) {
        mysqli_stmt_bind_param($cek, "i", $menu_id);
        mysqli_stmt_execute($cek);
        $menu = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));

        if (!$menu) {
            throw new Exception("Menu tidak ditemukan.");
        }
        if ($jumlah > $menu['stok']) {
            throw new Exception("Transaksi dibatalkan! Stok {$menu['nama_menu']} tidak cukup (diminta $jumlah, sisa {$menu['stok']}).");
        }

        // Harga diambil dari database, bukan dari browser
        $subtotal = $menu['harga'] * $jumlah;
        $total   += $subtotal;
        $detail[] = [$menu_id, $menu['harga'], $jumlah, $subtotal];
    }

    // ===== TAHAP 2: simpan header transaksi =====
    $kode    = nomor_invoice($koneksi);
    $tanggal = date('Y-m-d H:i:s');

    $stmt = mysqli_prepare($koneksi, "INSERT INTO transaksi (kode_transaksi, nama_pelanggan, total_bayar, tanggal_transaksi, user_id) VALUES (?, ?, ?, ?, ?)");
    $kasir_id = user_id_sekarang();   // kasir yang login = penanggung jawab transaksi
    mysqli_stmt_bind_param($stmt, "ssisi", $kode, $nama, $total, $tanggal, $kasir_id);
    mysqli_stmt_execute($stmt);
    $transaksi_id = mysqli_insert_id($koneksi);

    // ===== TAHAP 3: simpan detail dan kurangi stok =====
    $simpan = mysqli_prepare($koneksi, "INSERT INTO detail_transaksi (transaksi_id, menu_id, harga_satuan, jumlah, subtotal) VALUES (?, ?, ?, ?, ?)");
    $kurang = mysqli_prepare($koneksi, "UPDATE menus SET stok = stok - ? WHERE id = ?");

    foreach ($detail as $d) {
        list($menu_id, $harga, $jumlah, $subtotal) = $d;

        mysqli_stmt_bind_param($simpan, "iiiii", $transaksi_id, $menu_id, $harga, $jumlah, $subtotal);
        mysqli_stmt_execute($simpan);

        mysqli_stmt_bind_param($kurang, "ii", $jumlah, $menu_id);
        mysqli_stmt_execute($kurang);
    }

    mysqli_commit($koneksi);

    // cetak=1 -> struk langsung membuka dialog print
    header("Location: detail.php?id=" . $transaksi_id . "&cetak=1");
    exit;

} catch (Exception $ex) {
    // Semua perubahan dibatalkan
    mysqli_rollback($koneksi);

    $_SESSION['error'] = $ex->getMessage();
    $_SESSION['lama']  = ['nama_pelanggan' => $nama, 'item' => $item_lama];
    header("Location: transaksi.php");
    exit;
}
