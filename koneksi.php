<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

// Sesuaikan jika di-hosting (misalnya InfinityFree)
$host = "localhost";
$user = "root";
$pass = "";
$db   = "kopi";

// Error database dijadikan exception supaya bisa ditangkap try-catch
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $koneksi = mysqli_connect($host, $user, $pass, $db);
} catch (mysqli_sql_exception $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

// Mengamankan teks sebelum ditampilkan di HTML
function e($teks) {
    return htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
}

function rupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}
// Nomor invoice berikutnya, contoh: INV-20261207-0001
function nomor_invoice($koneksi) {
    $awalan = "INV-" . date('Ymd') . "-";
    $q = mysqli_query($koneksi, "SELECT MAX(kode_transaksi) AS terakhir FROM transaksi
                                 WHERE kode_transaksi LIKE '$awalan%'");
    $terakhir = mysqli_fetch_assoc($q)['terakhir'];
    $urut = $terakhir ? (int) substr($terakhir, -4) + 1 : 1;
    return $awalan . str_pad($urut, 4, "0", STR_PAD_LEFT);
}

// ===================== LOGIN & HAK AKSES (ROLE) =====================
function sudah_login() {
    return isset($_SESSION['user']);
}
function role_sekarang() {
    return isset($_SESSION['user']) ? $_SESSION['user']['role'] : '';
}
function user_id_sekarang() {
    return isset($_SESSION['user']) ? (int) $_SESSION['user']['id'] : 0;
}
// Halaman pertama setelah login, sesuai peran
function halaman_awal($role) {
    if ($role == 'Owner') return 'laporan.php';
    if ($role == 'Admin') return 'index.php';
    return 'transaksi.php';
}
// Wajib sudah login
function wajib_login() {
    if (!sudah_login()) {
        header("Location: login.php");
        exit;
    }
}
// Wajib login DAN perannya termasuk daftar $boleh, contoh: wajib_role(['Owner', 'Admin'])
function wajib_role($boleh) {
    wajib_login();
    if (!in_array(role_sekarang(), $boleh, true)) {
        $_SESSION['error'] = "Anda tidak memiliki hak akses ke halaman tersebut.";
        header("Location: " . halaman_awal(role_sekarang()));
        exit;
    }
}
?>
