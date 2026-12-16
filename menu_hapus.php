<?php
require 'koneksi.php';
wajib_role(['Admin']);   // hanya Admin yang boleh hapus menu

if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    try {
        $stmt = mysqli_prepare($koneksi, "SELECT gambar FROM menus WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $menu = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        $stmt = mysqli_prepare($koneksi, "DELETE FROM menus WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);

        if (!empty($menu['gambar']) && file_exists(__DIR__ . '/gambar/' . basename($menu['gambar']))) {
            unlink(__DIR__ . '/gambar/' . basename($menu['gambar']));
        }
        $_SESSION['sukses'] = "Menu berhasil dihapus.";
    } catch (mysqli_sql_exception $ex) {
        // Ditolak oleh ON DELETE RESTRICT jika menu sudah pernah dijual
        $_SESSION['error'] = "Menu tidak bisa dihapus karena sudah ada di riwayat transaksi.";
    }
}

header("Location: index.php");
exit;
