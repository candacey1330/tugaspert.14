<?php
require 'koneksi.php';

$_SESSION = [];
session_destroy();

// Mulai sesi baru hanya untuk membawa pesan
session_start();
$_SESSION['sukses'] = "Anda sudah logout.";
header("Location: login.php");
exit;
