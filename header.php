<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kasir Kedai Kopi</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <div class="no-print">
        <?php
        // Menu yang tampil mengikuti peran pengguna yang sedang login
        $menu_nav = ['<a href="index.php">DATA MENU</a>'];
        if (role_sekarang() == 'Kasir') {
            $menu_nav[] = '<a href="transaksi.php">TRANSAKSI KASIR</a>';
        }
        if (in_array(role_sekarang(), ['Owner', 'Kasir'], true)) {
            $menu_nav[] = '<a href="riwayat.php">RIWAYAT TRANSAKSI</a>';
        }
        if (role_sekarang() == 'Owner') {
            $menu_nav[] = '<a href="laporan.php">LAPORAN</a>';
            $menu_nav[] = '<a href="pengguna.php">PENGGUNA</a>';
        }
        echo implode(' | ', $menu_nav);
        ?>
        <?php if (sudah_login()) { ?>
            | <a href="logout.php" onclick="return confirm('Yakin keluar?')">LOGOUT</a>
            <br><small>Login sebagai: <b><?= e($_SESSION['user']['nama_lengkap']) ?></b> (<?= e($_SESSION['user']['role']) ?>)</small>
        <?php } ?>
        <hr>
    </div>

    <?php if (isset($_SESSION['sukses'])) { ?>
        <div class="pesan sukses no-print"><?= e($_SESSION['sukses']) ?></div>
        <?php unset($_SESSION['sukses']); ?>
    <?php } ?>

    <?php if (isset($_SESSION['error'])) { ?>
        <div class="pesan error no-print"><?= e($_SESSION['error']) ?></div>
        <?php unset($_SESSION['error']); ?>
    <?php } ?>
