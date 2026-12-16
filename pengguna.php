<?php
require 'koneksi.php';
wajib_role(['Owner']);   // hanya Owner yang mengelola akun pengguna

$daftar_role = ['Owner', 'Admin', 'Kasir'];
$id    = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$form  = ['username' => '', 'nama_lengkap' => '', 'role' => 'Kasir'];
$error = '';

// ---------- Hapus pengguna (POST) ----------
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['hapus'])) {
    $hapus_id = (int) $_POST['hapus'];
    if ($hapus_id == user_id_sekarang()) {
        $_SESSION['error'] = "Akun yang sedang dipakai tidak bisa dihapus.";
    } else {
        try {
            $stmt = mysqli_prepare($koneksi, "DELETE FROM users WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $hapus_id);
            mysqli_stmt_execute($stmt);
            $_SESSION['sukses'] = "Pengguna berhasil dihapus.";
        } catch (mysqli_sql_exception $ex) {
            // Ditolak ON DELETE RESTRICT jika kasir ini sudah punya transaksi
            $_SESSION['error'] = "Pengguna tidak bisa dihapus karena sudah tercatat di transaksi.";
        }
    }
    header("Location: pengguna.php");
    exit;
}

// ---------- Ambil data untuk mode edit ----------
if ($id > 0) {
    $stmt = mysqli_prepare($koneksi, "SELECT id, username, nama_lengkap, role FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $form = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$form) {
        $_SESSION['error'] = "Pengguna tidak ditemukan.";
        header("Location: pengguna.php");
        exit;
    }
}

// ---------- Simpan (tambah / edit) ----------
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !isset($_POST['hapus'])) {
    $username = trim($_POST['username'] ?? '');
    $nama     = trim($_POST['nama_lengkap'] ?? '');
    $role     = $_POST['role'] ?? '';
    $password = $_POST['password'] ?? '';
    $form     = ['username' => $username, 'nama_lengkap' => $nama, 'role' => $role];

    if ($username == '' || $nama == '' || !in_array($role, $daftar_role, true)) {
        $error = "Username, nama lengkap, dan role wajib diisi dengan benar.";
    } elseif ($id == 0 && strlen($password) < 6) {
        $error = "Password minimal 6 karakter.";
    } elseif ($id > 0 && $password != '' && strlen($password) < 6) {
        $error = "Password baru minimal 6 karakter.";
    } elseif ($id > 0 && $id == user_id_sekarang() && $role != role_sekarang()) {
        $error = "Role akun yang sedang dipakai tidak boleh diubah.";
    }

    if ($error == '') {
        try {
            if ($id > 0) {
                if ($password != '') {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = mysqli_prepare($koneksi, "UPDATE users SET username=?, nama_lengkap=?, role=?, password=? WHERE id=?");
                    mysqli_stmt_bind_param($stmt, "ssssi", $username, $nama, $role, $hash, $id);
                } else {
                    $stmt = mysqli_prepare($koneksi, "UPDATE users SET username=?, nama_lengkap=?, role=? WHERE id=?");
                    mysqli_stmt_bind_param($stmt, "sssi", $username, $nama, $role, $id);
                }
                $_SESSION['sukses'] = "Pengguna berhasil diubah.";
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare($koneksi, "INSERT INTO users (username, password, nama_lengkap, role) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "ssss", $username, $hash, $nama, $role);
                $_SESSION['sukses'] = "Pengguna berhasil ditambahkan.";
            }
            mysqli_stmt_execute($stmt);

            // Jika yang diubah akun sendiri, perbarui info di sesi
            if ($id > 0 && $id == user_id_sekarang()) {
                $_SESSION['user']['username']     = $username;
                $_SESSION['user']['nama_lengkap'] = $nama;
            }
            header("Location: pengguna.php");
            exit;
        } catch (mysqli_sql_exception $ex) {
            unset($_SESSION['sukses']);
            $error = ($ex->getCode() == 1062) ? "Username sudah dipakai." : "Gagal menyimpan data pengguna.";
        }
    }
}

$data = mysqli_query($koneksi, "SELECT * FROM users ORDER BY FIELD(role, 'Owner', 'Admin', 'Kasir'), nama_lengkap");
require 'header.php';
?>
<h2>KELOLA PENGGUNA</h2>

<table border="1" cellpadding="10">
    <tr><th>No</th><th>Username</th><th>Nama Lengkap</th><th>Role</th><th>Aksi</th></tr>
    <?php $no = 1; while ($u = mysqli_fetch_assoc($data)) { ?>
    <tr>
        <td><?php echo $no++; ?></td>
        <td><?php echo e($u['username']); ?></td>
        <td><?php echo e($u['nama_lengkap']); ?></td>
        <td><?php echo e($u['role']); ?></td>
        <td>
            <a href="pengguna.php?id=<?php echo $u['id']; ?>">EDIT</a>
            <?php if ((int) $u['id'] !== user_id_sekarang()) { ?>
            |
            <form method="post" style="display:inline" onsubmit="return confirm('Yakin hapus pengguna ini?')">
                <input type="hidden" name="hapus" value="<?php echo $u['id']; ?>">
                <button type="submit">HAPUS</button>
            </form>
            <?php } ?>
        </td>
    </tr>
    <?php } ?>
</table>
<br/>

<?php if ($error != '') { ?>
    <div class="pesan error"><?php echo e($error); ?></div>
<?php } ?>

<form method="post" action="pengguna.php<?php echo $id > 0 ? '?id=' . $id : ''; ?>">
<table width="400" border="1" bgcolor="silver" cellpadding="5">
<tr>
    <td colspan="2" align="center"><?php echo $id > 0 ? 'EDIT PENGGUNA' : 'TAMBAH PENGGUNA'; ?></td>
</tr>
<tr>
    <td width="150">USERNAME</td>
    <td><input name="username" type="text" maxlength="50" value="<?php echo e($form['username']); ?>" required /></td>
</tr>
<tr>
    <td>NAMA LENGKAP</td>
    <td><input name="nama_lengkap" type="text" maxlength="100" value="<?php echo e($form['nama_lengkap']); ?>" required /></td>
</tr>
<tr>
    <td>ROLE</td>
    <td>
        <select name="role">
        <?php foreach ($daftar_role as $r) { ?>
            <option value="<?php echo $r; ?>" <?php if ($form['role'] == $r) echo 'selected'; ?>><?php echo $r; ?></option>
        <?php } ?>
        </select>
    </td>
</tr>
<tr>
    <td>PASSWORD</td>
    <td>
        <input name="password" type="password" <?php echo $id == 0 ? 'required' : ''; ?> />
        <?php if ($id > 0) { ?><br><small>Kosongkan jika tidak ingin mengganti password.</small><?php } ?>
    </td>
</tr>
<tr>
    <td colspan="2" align="center">
        <input type="submit" value="SIMPAN" />
        <?php if ($id > 0) { ?><a href="pengguna.php">BATAL</a><?php } ?>
    </td>
</tr>
</table>
</form>
<?php require 'footer.php'; ?>
