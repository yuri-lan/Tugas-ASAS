<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

// Proses Tambah Unit
if (isset($_POST['tambah_unit'])) {
    $id_alat = $_POST['id_alat'];
    $kode_unit = $_POST['kode_unit'];
    $barcode = $_POST['barcode']; // Boleh sama dengan kode_unit

    $query = "INSERT INTO unit_alat (id_alat, kode_unit, barcode, status) VALUES ('$id_alat', '$kode_unit', '$barcode', 'tersedia')";
    if (mysqli_query($koneksi, $query)) {
        header("Location: unit_alat.php?msg=sukses");
        exit;
    } else {
        $error = mysqli_error($koneksi);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Unit Alat - Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@400;500;600&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <style>
        /* (Gunakan CSS yang sama persis kayak file lain, aku singkat di sini biar fokus ke fungsinya) */
        :root { --bg-color: #f4f9f4; --primary: #81c784; --text-dark: #2f4f4f; --text-light: #6b8e8e; --white: #ffffff; --sidebar-bg: #ffffff; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Lora', serif; background: var(--bg-color); color: var(--text-dark); display: flex; min-height: 100vh; }
        
        .sidebar { width: 260px; background: var(--sidebar-bg); border-right: 2px solid #e8f5e9; display: flex; flex-direction: column; position: fixed; height: 100vh; box-shadow: 4px 0 20px rgba(0,0,0,0.02); z-index: 100; }
        .sidebar .brand { padding: 35px 20px; font-family: 'Playfair Display', serif; font-weight: 700; font-size: 24px; color: var(--primary); text-align: center; border-bottom: 1px solid #f1f8e9; line-height: 1.3; }
        .sidebar .menu { flex: 1; padding: 20px 15px; display: flex; flex-direction: column; gap: 10px; }
        .sidebar .menu a { display: block; padding: 12px 20px; text-decoration: none; color: var(--text-light); font-size: 14px; font-weight: 500; border-radius: 10px; transition: all 0.3s ease; white-space: nowrap; }
        .sidebar .menu a:hover { background: #f1f8e9; color: var(--text-dark); }
        .sidebar .menu a.active { background: var(--primary); color: white; box-shadow: 0 4px 10px rgba(129, 199, 132, 0.3); }
        .sidebar .user-panel { padding: 25px; border-top: 1px solid #f1f8e9; display: flex; flex-direction: column; gap: 15px; }
        .sidebar .user-panel .user-name { font-size: 13px; color: var(--text-light); }
        .sidebar .user-panel .user-name b { color: var(--text-dark); display: block; font-size: 16px; font-weight: 600; }
        .sidebar .user-panel a.logout { color: #ef9a9a; text-decoration: none; font-weight: 600; font-size: 14px; padding: 10px; text-align: center; border-radius: 8px; border: 1px solid transparent; background: #fff5f5; }
        .sidebar .user-panel a.logout:hover { background: #ffebee; border-color: #ffcdd2; color: #d32f2f; }

        .main-content { margin-left: 260px; flex: 1; padding: 40px; width: calc(100% - 260px); }
        .page-title { font-family: 'Playfair Display', serif; font-weight: 700; margin-bottom: 25px; color: var(--text-dark); font-size: 28px; }
        
        .grid-2 { display: grid; grid-template-columns: 1fr 2fr; gap: 20px; }
        .card { background: var(--white); border-radius: 16px; box-shadow: 0 8px 30px rgba(0,0,0,0.04); border: 1px solid #e8f5e9; padding: 25px; }
        
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 8px; font-size: 14px; font-weight: 600; color: var(--text-dark); }
        .form-group input, .form-group select { width: 100%; padding: 12px 15px; border: 1px solid #c8e6c9; border-radius: 8px; font-family: 'Lora', serif; font-size: 14px; outline: none; font-weight: 500;}
        .btn-simpan { background: var(--primary); color: white; padding: 12px; border: none; border-radius: 8px; font-family: 'Lora', serif; font-weight: 600; cursor: pointer; width: 100%; transition: 0.3s; }
        .btn-simpan:hover { background: #66bb6a; transform: translateY(-2px); }

        .table-container { background: var(--white); border-radius: 16px; box-shadow: 0 8px 30px rgba(0,0,0,0.04); border: 1px solid #e8f5e9; overflow: hidden; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { padding: 15px; font-weight: 600; font-size: 13px; color: #558b2f; background: #f1f8e9; text-transform: uppercase; }
        td { padding: 15px; font-size: 14px; border-bottom: 1px solid #f1f8e9; color: #455a64; }
        
        .badge { padding: 5px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .badge-tersedia { background: #e8f5e9; color: #388e3c; }
        .badge-dipinjam { background: #fff3e0; color: #f57c00; }
        .badge-rusak { background: #ffebee; color: #d32f2f; }
        
        .alert-success { background: #e8f5e9; color: #388e3c; padding: 15px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; font-weight: 600; }
        .alert-error { background: #ffebee; color: #d32f2f; padding: 15px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; font-weight: 500;}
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
    <h2 class="page-title">Data Unit Fisik Alat</h2>
    
    <?php if (isset($_GET['msg']) && $_GET['msg'] == 'sukses'): ?>
        <div class="alert-success">Unit fisik berhasil didaftarkan!</div>
    <?php endif; ?>
    <?php if (isset($error)) echo "<div class='alert-error'>Gagal: $error</div>"; ?>

    <div class="grid-2">
        <!-- FORM TAMBAH UNIT -->
        <div class="card">
            <h3 style="margin-bottom: 20px; font-size: 18px;">Daftarkan Unit Baru</h3>
            <form method="POST">
                <div class="form-group">
                    <label>Jenis Alat</label>
                    <select name="id_alat" required>
                        <option value="">-- Pilih Jenis Alat --</option>
                        <?php
                        $alat = mysqli_query($koneksi, "SELECT * FROM alat ORDER BY nama_alat");
                        while($a = mysqli_fetch_assoc($alat)){
                            echo "<option value='".$a['id_alat']."'>".$a['nama_alat']."</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Kode Unit (Unik)</label>
                    <input type="text" name="kode_unit" placeholder="Contoh: LAP-01" required>
                </div>
                <div class="form-group">
                    <label>Barcode Unit</label>
                    <input type="text" name="barcode" placeholder="Contoh: LAP-01" required>
                </div>
                <button type="submit" name="tambah_unit" class="btn-simpan">Simpan Unit</button>
            </form>
        </div>

        <!-- TABEL DAFTAR UNIT -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Barcode</th>
                        <th>Jenis Alat</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $query = "SELECT u.*, a.nama_alat 
                              FROM unit_alat u 
                              JOIN alat a ON u.id_alat = a.id_alat 
                              ORDER BY u.id_unit DESC";
                    $result = mysqli_query($koneksi, $query);
                    
                    while ($row = mysqli_fetch_assoc($result)) {
                        $status = strtolower($row['status']);
                        echo "<tr>";
                        echo "<td><b>" . $row['barcode'] . "</b></td>";
                        echo "<td>" . $row['nama_alat'] . "</td>";
                        echo "<td><span class='badge badge-{$status}'>" . ucfirst($status) . "</span></td>";
                        echo "</tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>