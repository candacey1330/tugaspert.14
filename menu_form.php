<?php
require 'koneksi.php';
wajib_role(['Admin']);   // hanya Admin yang boleh tambah/ubah menu, harga, stok

// Satu file untuk Tambah (tanpa id) dan Edit (pakai id)
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$daftar_kategori = ['Kopi', 'Non-Kopi', 'Makanan'];
$menu = ['nama_menu' => '', 'kategori' => '', 'harga' => '', 'stok' => 0, 'gambar' => null];
$error = '';

if ($id > 0) {
    $stmt = mysqli_prepare($koneksi, "SELECT * FROM menus WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $menu = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$menu) {
        $_SESSION['error'] = "Menu tidak ditemukan.";
        header("Location: index.php");
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama     = trim($_POST['nama_menu'] ?? '');
    $kategori = $_POST['kategori'] ?? '';
    $harga    = (int) ($_POST['harga'] ?? 0);
    $stok     = (int) ($_POST['stok'] ?? 0);

    $folder     = __DIR__ . '/gambar/';
    $gambarLama = $menu['gambar'];   // default: tetap pakai gambar lama
    $gambarBaru = null;              // terisi kalau ada upload baru

    if ($nama == '' || !in_array($kategori, $daftar_kategori) || $harga <= 0 || $stok < 0) {
        $error = "Data tidak valid. Nama wajib diisi, harga > 0, dan stok tidak boleh minus.";
    }

    // ---------- Proses upload gambar (opsional) ----------
    if ($error == '' && isset($_FILES['filegambar']) && $_FILES['filegambar']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['filegambar'];
        $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error = "Upload gambar bermasalah (kode error: " . $file['error'] . ").";
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $error = "Ukuran gambar maksimal 2 MB.";
        } elseif (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif']) || getimagesize($file['tmp_name']) === false) {
            $error = "File harus gambar JPG, JPEG, PNG, atau GIF.";
        } else {
            if (!is_dir($folder)) {
                mkdir($folder, 0755, true);
            }
            $gambarBaru = 'menu_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (!move_uploaded_file($file['tmp_name'], $folder . $gambarBaru)) {
                $error = "Gagal menyimpan file ke folder gambar.";
                $gambarBaru = null;
            }
        }
    }

    if ($error != '') {
        $menu = ['nama_menu' => $nama, 'kategori' => $kategori, 'harga' => $harga, 'stok' => $stok, 'gambar' => $gambarLama];
    } else {
        $gambar = $gambarBaru ?? $gambarLama;

        if ($id > 0) {
            $stmt = mysqli_prepare($koneksi, "UPDATE menus SET nama_menu=?, kategori=?, harga=?, stok=?, gambar=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, "ssiisi", $nama, $kategori, $harga, $stok, $gambar, $id);
            $_SESSION['sukses'] = "Menu berhasil diubah.";
        } else {
            $stmt = mysqli_prepare($koneksi, "INSERT INTO menus (nama_menu, kategori, harga, stok, gambar) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "ssiis", $nama, $kategori, $harga, $stok, $gambar);
            $_SESSION['sukses'] = "Menu berhasil ditambahkan.";
        }
        mysqli_stmt_execute($stmt);

        // Gambar diganti -> hapus file lama
        if ($gambarBaru && $gambarLama && file_exists($folder . basename($gambarLama))) {
            unlink($folder . basename($gambarLama));
        }

        header("Location: index.php");
        exit;
    }
}

require 'header.php';
?>
<?php if ($error != '') { ?>
    <div class="pesan error"><?php echo e($error); ?></div>
<?php } ?>

<?php if ($id == 0) { ?>

<!-- ========== FORM INPUT (seperti pert.10inputdatabrg) ========== -->
<form method="post" enctype="multipart/form-data">
<table width="400" border="1" bgcolor="silver" align="center">
<tr>
<td colspan="2" align="center">INPUT DATA MENU</td>
</tr>
<tr>
<td width="175">NAMA MENU</td>
<td><input name="nama_menu" type="text" size="25" maxlength="100" value="<?php echo e($menu['nama_menu']); ?>" required /></td>
</tr>
<tr>
<td>KATEGORI</td>
<td>
<select name="kategori" required>
<option value="">-- Pilih Kategori --</option>
<?php foreach ($daftar_kategori as $k) { ?>
<option value="<?php echo $k; ?>" <?php if ($menu['kategori'] == $k) echo 'selected'; ?>><?php echo $k; ?></option>
<?php } ?>
</select>
</td>
</tr>
<tr>
<td>HARGA</td>
<td><input name="harga" type="number" min="1" value="<?php echo e($menu['harga']); ?>" required /></td>
</tr>
<tr>
<td>JUMLAH STOK</td>
<td><input name="stok" type="number" min="0" value="<?php echo e($menu['stok']); ?>" required /></td>
</tr>
<tr>
<td>GAMBAR</td>
<td><input name="filegambar" type="file" accept="image/jpeg,image/png,image/gif" /></td>
</tr>
<tr>
<td colspan="2" align="center">
<input type="submit" value="SIMPAN" />
<input type="reset" value="BATAL" />
</td>
</tr>
</table>
</form>

<?php } else { ?>

<!-- ========== FORM EDIT (seperti pert.10ubahdatabrg) ========== -->
<h2>DATA MENU</h2>
<br/>
<a href="index.php">KEMBALI</a>
<br/>
<br/>
<h3>EDIT DATA MENU</h3>
<form method="post" enctype="multipart/form-data">
<table cellpadding="5">
<tr>
    <td>Nama Menu</td>
    <td><input type="text" name="nama_menu" maxlength="100" value="<?php echo e($menu['nama_menu']); ?>" required></td>
</tr>
<tr>
    <td>Kategori</td>
    <td>
        <select name="kategori">
        <?php foreach ($daftar_kategori as $k) { ?>
            <option value="<?php echo $k; ?>" <?php if ($menu['kategori'] == $k) echo 'selected'; ?>><?php echo $k; ?></option>
        <?php } ?>
        </select>
    </td>
</tr>
<tr>
    <td>Harga</td>
    <td><input type="number" name="harga" min="1" value="<?php echo e($menu['harga']); ?>" required></td>
</tr>
<tr>
    <td>Jumlah Stok</td>
    <td><input type="number" name="stok" min="0" value="<?php echo e($menu['stok']); ?>" required></td>
</tr>
<tr>
    <td>Gambar Saat Ini</td>
    <td>
        <?php if (!empty($menu['gambar'])) { ?>
            <img src="gambar/<?php echo e($menu['gambar']); ?>" width="100" height="100">
        <?php } else { ?>
            <i>Belum ada gambar</i>
        <?php } ?>
    </td>
</tr>
<tr>
    <td>Ganti Gambar</td>
    <td>
        <input type="file" name="filegambar" accept="image/jpeg,image/png,image/gif">
        <br><small>Kosongkan jika tidak ingin mengganti gambar.</small>
    </td>
</tr>
<tr>
    <td></td>
    <td>
        <input type="submit" value="SIMPAN">
        <input type="reset" value="BATAL">
    </td>
</tr>
</table>
</form>

<?php } ?>
<?php require 'footer.php'; ?>
