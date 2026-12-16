<?php
require 'koneksi.php';

// Sudah login -> langsung ke halaman sesuai peran
if (sudah_login()) {
    header("Location: " . halaman_awal(role_sekarang()));
    exit;
}

$error    = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = mysqli_prepare($koneksi, "SELECT id, username, password, nama_lengkap, role FROM users WHERE username = ?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    // Pesan error sengaja sama, supaya tidak membocorkan username mana yang ada
    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'           => (int) $user['id'],
            'username'     => $user['username'],
            'nama_lengkap' => $user['nama_lengkap'],
            'role'         => $user['role'],
        ];
        header("Location: " . halaman_awal($user['role']));
        exit;
    }
    $error = "Username atau password salah.";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Kasir Kedai Kopi</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<!-- Kiri: info akun | Kanan: form login -->
<table align="center" cellpadding="10">
<tr>
<td valign="top">
    <table border="1" bgcolor="silver" cellpadding="5">
    <tr>
        <th>Username</th>
        <th>Password</th>
        <th>Role</th>
    </tr>
    <tr><td>owner</td><td>owner123</td><td>Owner</td></tr>
    <tr><td>admin</td><td>admin123</td><td>Admin</td></tr>
    <tr><td>kasir</td><td>kasir123</td><td>Kasir</td></tr>
    </table>
</td>
<td valign="top">
<form method="post">
<table width="400" border="1" bgcolor="silver" align="center" cellpadding="5">
<tr>
    <td colspan="2" align="center"><b>LOGIN KASIR KEDAI KOPI</b></td>
</tr>
<?php if ($error != '') { ?>
<tr>
    <td colspan="2" align="center"><span class="pesan error"><?php echo e($error); ?></span></td>
</tr>
<?php } ?>
<?php if (isset($_SESSION['sukses'])) { ?>
<tr>
    <td colspan="2" align="center"><span class="pesan sukses"><?php echo e($_SESSION['sukses']); unset($_SESSION['sukses']); ?></span></td>
</tr>
<?php } ?>
<tr>
    <td width="130">USERNAME</td>
    <td><input name="username" type="text" size="25" maxlength="50" value="<?php echo e($username); ?>" required autofocus /></td>
</tr>
<tr>
    <td>PASSWORD</td>
    <td><input name="password" type="password" size="25" required /></td>
</tr>
<tr>
    <td colspan="2" align="center"><input type="submit" value="LOGIN" /></td>
</tr>
</table>
</form>
</td>
</tr>
</table>
</body>
</html>