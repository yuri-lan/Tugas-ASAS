<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

// Ambil ID dari URL
$id_unit = $_GET['id'];

// Ambil data unit berdasarkan ID
$query = "SELECT u.*, a.nama_alat FROM unit_alat u JOIN alat a ON u.id_alat = a.id_alat WHERE u.id_unit = $id_unit";
$result = mysqli_query($koneksi, $query);
$data = mysqli_fetch_assoc($result);

// Proses update data kalau tombol simpan ditekan
if (isset($_POST['update'])) {
    $status = $_POST['status'];
    $kondisi = $_POST['kondisi'];

    $update = "UPDATE unit_alat SET status='$status', kondisi='$kondisi' WHERE id_unit=$id_unit";
    if (mysqli_query($koneksi, $update)) {
        header("Location: alat.php?msg=edit_sukses");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Unit Fisik - Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@400;500;600&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <style>
        :root { --bg-color: #f4f9f4; --primary: #81c784; --text-dark: #2f4f4f; --text-light: #6b8e8e; --white: #ffffff; --sidebar-bg: #ffffff; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Lora', serif; background: var(--bg-color); color: var(--text-dark); display: flex; min-height: 100vh; }
        
        /* SIDEBAR */
        .sidebar { width: 260px; background: var(--sidebar-bg); border-right: 2px solid #e8f5e9; display: flex; flex-direction: column; position: fixed; height: 100vh; box-shadow: 4px 0 20px rgba(0,0,0,0.02); z-index: 100; }
        .sidebar .brand { padding: 35px 20px; font-family: 'Playfair Display', serif; font-weight: 700; font-size: 24px; color: var(--primary); text-align: center; border-bottom: 1px solid #f1f8e9; line-height: 1.3; }
        .sidebar .menu { flex: 1; padding: 20px 15px; display: flex; flex-direction: column; gap: 10px; }
        .sidebar .menu a { display: block; padding: 12px 20px; text-decoration: none; color: var(--text-light); font-size: 14px; font-weight: 500; border-radius: 10px; transition: all 0.3s ease; white-space: nowrap; font-family: 'Lora', serif; }
        .sidebar .menu a:hover { background: #f1f8e9; color: var(--text-dark); }
        .sidebar .menu a.active { background: var(--primary); color: white; box-shadow: 0 4px 10px rgba(129, 199, 132, 0.3); }
        .sidebar .user-panel { padding: 25px; border-top: 1px solid #f1f8e9; display: flex; flex-direction: column; gap: 15px; }
        .sidebar .user-panel .user-name { font-size: 13px; color: var(--text-light); }
        .sidebar .user-panel .user-name b { color: var(--text-dark); display: block; font-size: 16px; font-weight: 600; }
        .sidebar .user-panel a.logout { color: #ef9a9a; text-decoration: none; font-weight: 600; font-size: 14px; padding: 10px; text-align: center; border-radius: 8px; border: 1px solid transparent; background: #fff5f5; }
        .sidebar .user-panel a.logout:hover { background: #ffebee; border-color: #ffcdd2; color: #d32f2f; }

        /* MAIN CONTENT */
        .main-content { margin-left: 260px; flex: 1; padding: 40px; width: calc(100% - 260px); }
        .page-title { font-family: 'Playfair Display', serif; font-weight: 700; margin-bottom: 25px; color: var(--text-dark); font-size: 28px; }
        
        .card { background: var(--white); border-radius: 16px; box-shadow: 0 8px 30px rgba(0,0,0,0.04); border: 1px solid #e8f5e9; padding: 30px; max-width: 600px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-size: 14px; font-weight: 600; color: var(--text-dark); }
        .form-group input, .form-group select { width: 100%; padding: 12px 15px; border: 1px solid #c8e6c9; border-radius: 8px; font-family: 'Lora', serif; font-size: 14px; outline: none; font-weight: 500;}
        .form-group input:focus, .form-group select:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(129, 199, 132, 0.2); }
        
        .btn { padding: 12px 24px; border: none; border-radius: 8px; font-family: 'Lora', serif; font-weight: 600; cursor: pointer; transition: 0.3s; font-size: 14px; }
        .btn-simpan { background: var(--primary); color: white; }
        .btn-simpan:hover { background: #66bb6a; transform: translateY(-2px); box-shadow: 0 4px 10px rgba(102, 187, 106, 0.3); }
        .btn-batal { background: #ffebee; color: #d32f2f; text-decoration: none; display: inline-block; margin-left: 10px; }
        .btn-batal:hover { background: #ffcdd2; }
        
        .info-box { background: #f1f8e9; padding: 15px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; border-left: 4px solid var(--primary); }
        .info-box b { color: var(--primary); }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="brand">Sistem<br>Peminjaman</div>
    <div class="menu">
        <a href="dashboard.php" class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">Daftar Peminjaman</a>
        <a href="alat.php" class="<?= basename($_SERVER['PHP_SELF']) == 'alat.php' ? 'active' : '' ?>">Data Alat</a>
        <a href="user.php" class="<?= basename($_SERVER['PHP_SELF']) == 'user.php' ? 'active' : '' ?>">Data User</a>
        <a href="peminjaman.php" class="<?= basename($_SERVER['PHP_SELF']) == 'peminjaman.php' ? 'active' : '' ?>">Pinjam Alat (Scan)</a>
        <a href="pengembalian.php" class="<?= basename($_SERVER['PHP_SELF']) == 'pengembalian.php' ? 'active' : '' ?>">Pengembalian & Denda</a>
        <a href="laporan.php" class="<?= basename($_SERVER['PHP_SELF']) == 'laporan.php' ? 'active' : '' ?>">Cetak Laporan</a>
        <a href="backup.php" class="<?= basename($_SERVER['PHP_SELF']) == 'backup.php' ? 'active' : '' ?>">Backup Database</a>
        <a href="tambah_alat.php" class="<?= basename($_SERVER['PHP_SELF']) == 'tambah_alat.php' ? 'active' : '' ?>">Tambah Alat</a>
        <a href="tambah_user.php" class="<?= basename($_SERVER['PHP_SELF']) == 'tambah_user.php' ? 'active' : '' ?>">Tambah User</a>
        <a href="cetak_barcode.php" class="<?= basename($_SERVER['PHP_SELF']) == 'cetak_barcode.php' ? 'active' : '' ?>">Cetak Barcode</a>
        <a href="restore.php" class="<?= basename($_SERVER['PHP_SELF']) == 'restore.php' ? 'active' : '' ?>">Restore Database</a>
    </div>
    <div class="user-panel">
        <div class="user-name">Login sebagai,<br><b><?= $_SESSION['admin']; ?></b></div>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</div>

<div class="main-content">
    <h2 class="page-title">Edit Kondisi Unit Fisik</h2>
    
    <div class="card">
        <?php if($data): ?>
        <div class="info-box">
            <b>Barcode:</b> <?= $data['barcode'] ?><br>
            <b>Nama Alat:</b> <?= $data['nama_alat'] ?>
        </div>

        <form method="POST">
            <div class="form-group">
                <label>Status Unit</label>
                <select name="status" required>
                    <option value="tersedia" <?= $data['status'] == 'tersedia' ? 'selected' : '' ?>>Tersedia (Bisa Dipinjam)</option>
                    <option value="dipinjam" <?= $data['status'] == 'dipinjam' ? 'selected' : '' ?>>Sedang Dipinjam</option>
                    <option value="rusak" <?= $data['status'] == 'rusak' ? 'selected' : '' ?>>Rusak / Tidak Bisa Dipinjam</option>
                </select>
            </div>
            <div class="form-group">
                <label>Kondisi Fisik</label>
                <select name="kondisi" required>
                    <option value="baik" <?= $data['kondisi'] == 'baik' ? 'selected' : '' ?>>Baik</option>
                    <option value="rusak ringan" <?= $data['kondisi'] == 'rusak ringan' ? 'selected' : '' ?>>Rusak Ringan</option>
                    <option value="rusak berat" <?= $data['kondisi'] == 'rusak berat' ? 'selected' : '' ?>>Rusak Berat</option>
                </select>
            </div>
            <button type="submit" name="update" class="btn btn-simpan">Simpan Perubahan</button>
            <a href="alat.php" class="btn btn-batal">Batal</a>
        </form>
        <?php else: ?>
            <p style="text-align:center; color:red;">Data unit tidak ditemukan. Pastikan ID Unit valid.</p>
            <a href="alat.php" class="btn btn-simpan" style="display:block; text-align:center; margin-top:20px; text-decoration:none;">Kembali ke Data Alat</a>
        <?php endif; ?>
    </div>
</div>

</body>
</html>