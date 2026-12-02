<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Laporan Peminjaman</title>
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@400;500;600&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <style>
        :root { --bg-color: #f4f9f4; --primary: #81c784; --text-dark: #2f4f4f; --text-light: #6b8e8e; --white: #ffffff; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Lora', serif; background: var(--bg-color); color: var(--text-dark); display: flex; min-height: 100vh; }
        
        .sidebar { width: 260px; background: var(--white); border-right: 2px solid #e8f5e9; display: flex; flex-direction: column; position: fixed; height: 100vh; }
        .sidebar .brand { padding: 35px 20px; font-family: 'Playfair Display', serif; font-weight: 700; font-size: 24px; color: var(--primary); text-align: center; border-bottom: 1px solid #f1f8e9; }
        .sidebar .menu { flex: 1; padding: 20px 15px; display: flex; flex-direction: column; gap: 10px; }
        .sidebar .menu a { display: block; padding: 12px 20px; text-decoration: none; color: var(--text-light); font-size: 14px; border-radius: 10px; font-weight: 500; }
        .sidebar .menu a:hover, .sidebar .menu a.active { background: #f1f8e9; color: var(--text-dark); }
        .sidebar .menu a.active { background: var(--primary); color: white; }

        .main-content { margin-left: 260px; flex: 1; padding: 40px; width: calc(100% - 260px); }
        .page-title { font-family: 'Playfair Display', serif; font-weight: 700; margin-bottom: 25px; font-size: 28px; }
        .card { background: var(--white); border-radius: 16px; padding: 30px; box-shadow: 0 8px 30px rgba(0,0,0,0.04); border: 1px solid #e8f5e9; }
        
        .btn-cetak { background: #81c784; color: white; padding: 12px 20px; border: none; border-radius: 8px; font-family: 'Lora', serif; font-weight: 600; cursor: pointer; display: inline-block; text-decoration: none; margin-bottom: 20px; }
        .btn-cetak:hover { background: #66bb6a; }

        table { width: 100%; border-collapse: collapse; text-align: left; margin-top: 10px; }
        th { padding: 15px; background: #f1f8e9; color: #558b2f; font-size: 13px; text-transform: uppercase; }
        td { padding: 14px 15px; font-size: 14px; border-bottom: 1px solid #f1f8e9; }

        @media print {
            .sidebar, .btn-cetak { display: none; }
            .main-content { margin: 0; padding: 0; width: 100%; }
            .card { box-shadow: none; border: none; padding: 0; }
        }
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
    <div class="card">
        <h2 class="page-title">Laporan Peminjaman Alat Inventaris</h2>
        <button onclick="window.print()" class="btn-cetak">🖨️ Cetak / Print Laporan</button>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama Peminjam</th>
                    <th>Nama Alat</th>
                    <th>Jumlah</th>
                    <th>Status</th>
                    <th>Denda</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Mengambil data dari view v_laporan_peminjaman (atau dari tabel join standar)
                $query = "SELECT p.*, u.nama_lengkap, a.nama_alat FROM peminjaman p JOIN users u ON p.id_user = u.id_user JOIN alat a ON p.id_alat = a.id_alat";
                $result = mysqli_query($koneksi, $query);
                
                while($row = mysqli_fetch_assoc($result)){
                    echo "<tr>";
                    echo "<td>#" . $row['id_peminjaman'] . "</td>";
                    echo "<td>" . $row['nama_lengkap'] . "</td>";
                    echo "<td>" . $row['nama_alat'] . "</td>";
                    echo "<td>" . $row['jumlah'] . " Unit</td>";
                    echo "<td><b>" . ucfirst($row['status']) . "</b></td>";
                    echo "<td>" . (isset($row['denda']) && $row['denda'] > 0 ? "Rp " . number_format($row['denda'], 0, ',', '.') : "-") . "</td>";
                    echo "</tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>