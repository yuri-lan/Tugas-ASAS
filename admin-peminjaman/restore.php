<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

$pesan = "";
$tipe_pesan = "";

// Proses Restore ketika form di-submit
if (isset($_POST['restore'])) {
    if (isset($_FILES['file_sql']) && $_FILES['file_sql']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['file_sql']['tmp_name'];
        $file_name = $_FILES['file_sql']['name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if ($file_ext == 'sql') {
            // Baca isi file sql
            $sql_content = file_get_contents($file_tmp);

            // Nonaktifkan foreign key checks sementara agar proses import tabel berelasi lancar
            mysqli_query($koneksi, "SET foreign_key_checks = 0");

            // Eksekusi multi query dari file sql
            if (mysqli_multi_query($koneksi, $sql_content)) {
                do {
                    // Kosongkan buffer hasil query agar tidak error out of sync
                    if ($result = mysqli_store_result($koneksi)) {
                        mysqli_free_result($result);
                    }
                } while (mysqli_more_results($koneksi) && mysqli_next_result($koneksi));

                mysqli_query($koneksi, "SET foreign_key_checks = 1");
                $pesan = "Database berhasil di-restore dari file <b>" . htmlspecialchars($file_name) . "</b>!";
                $tipe_pesan = "sukses";
            } else {
                mysqli_query($koneksi, "SET foreign_key_checks = 1");
                $pesan = "Gagal merestore database: " . mysqli_error($koneksi);
                $tipe_pesan = "error";
            }
        } else {
            $pesan = "Format file tidak valid! Harap unggah file dengan ekstensi <b>.sql</b>";
            $tipe_pesan = "error";
        }
    } else {
        $pesan = "Silakan pilih file backup .sql terlebih dahulu!";
        $tipe_pesan = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Restore Database - Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@400;500;600&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { --bg-color: #f4f9f4; --primary: #81c784; --text-dark: #2f4f4f; --text-light: #6b8e8e; --white: #ffffff; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Lora', serif; background: var(--bg-color); color: var(--text-dark); display: flex; min-height: 100vh; }
        
        .sidebar { width: 260px; background: var(--white); border-right: 2px solid #e8f5e9; display: flex; flex-direction: column; position: fixed; height: 100vh; box-shadow: 4px 0 20px rgba(0,0,0,0.02); z-index: 100; }
        .sidebar .brand { padding: 35px 20px; font-family: 'Playfair Display', serif; font-weight: 700; font-size: 24px; color: var(--primary); text-align: center; border-bottom: 1px solid #f1f8e9; line-height: 1.3; }
        .sidebar .menu { flex: 1; padding: 20px 15px; display: flex; flex-direction: column; gap: 10px; overflow-y: auto; }
        .sidebar .menu a { display: block; padding: 12px 20px; text-decoration: none; color: var(--text-light); font-size: 14px; font-weight: 500; border-radius: 10px; transition: all 0.3s ease; white-space: nowrap; }
        .sidebar .menu a:hover { background: #f1f8e9; color: var(--text-dark); }
        .sidebar .menu a.active { background: var(--primary); color: white; box-shadow: 0 4px 10px rgba(129, 199, 132, 0.3); }
        .sidebar .user-panel { padding: 20px; border-top: 1px solid #f1f8e9; }
        .sidebar .user-panel a.logout { color: #d32f2f; text-decoration: none; font-weight: 600; font-size: 14px; display: block; text-align: center; background: #ffebee; padding: 8px; border-radius: 6px; }

        .main-content { margin-left: 260px; flex: 1; padding: 40px; width: calc(100% - 260px); }
        .page-title { font-family: 'Playfair Display', serif; font-weight: 700; margin-bottom: 25px; font-size: 28px; }
        
        .card-container { background: var(--white); border-radius: 16px; box-shadow: 0 8px 30px rgba(0,0,0,0.04); padding: 30px; border: 1px solid #e8f5e9; max-width: 650px; }
        .card-desc { font-size: 14px; color: var(--text-light); margin-bottom: 25px; line-height: 1.6; }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 8px; font-size: 14px; }
        .form-control-file { width: 100%; padding: 12px; border: 2px dashed #c8e6c9; border-radius: 10px; background: #fafdfa; cursor: pointer; }
        
        .btn-restore { background: #d32f2f; color: white; border: none; padding: 12px 25px; border-radius: 8px; font-weight: 600; cursor: pointer; font-size: 14px; transition: 0.2s; }
        .btn-restore:hover { background: #c62828; }
        
        .alert-sukses { background: #e8f5e9; color: #388e3c; padding: 15px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; border: 1px solid #c8e6c9; }
        .alert-error { background: #ffebee; color: #d32f2f; padding: 15px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; border: 1px solid #ffcdd2; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="brand">Sistem<br>Peminjaman</div>
    <div class="menu">
        <a href="dashboard.php">Daftar Peminjaman</a>
        <a href="alat.php">Data Alat</a>
        <a href="user.php">Data User</a>
        <a href="peminjaman.php">Pinjam Alat (Scan)</a>
        <a href="pengembalian.php">Pengembalian & Denda</a>
        <a href="laporan.php">Cetak Laporan</a>
        <a href="backup.php">Backup Database</a>
        <a href="tambah_alat.php">Tambah Alat</a>
        <a href="tambah_user.php">Tambah User</a>
        <a href="cetak_barcode.php">Cetak Barcode</a>
        <a href="restore.php" class="<?= basename($_SERVER['PHP_SELF']) == 'restore.php' ? 'active' : '' ?>">Restore Database</a>
    </div>
    <div class="user-panel">
        <a href="logout.php" class="logout">Logout</a>
    </div>
</div>

<div class="main-content">
    <h2 class="page-title">Pusat Pemulihan Data (Restore)</h2>

    <?php if (!empty($pesan)): ?>
        <div class="<?= $tipe_pesan == 'sukses' ? 'alert-sukses' : 'alert-error' ?>">
            <?= $pesan ?>
        </div>
    <?php endif; ?>

    <div class="card-container">
        <p class="card-desc">
            Unggah file cadangan database dengan format <b>.sql</b> yang sebelumnya telah diunduh dari menu Backup Database. Proses ini akan memperbarui atau menimpa data yang ada saat ini di dalam sistem.
        </p>

        <form action="" method="POST" enctype="multipart/form-data" onsubmit="return confirm('Apakah Anda yakin ingin merestore database? Data saat ini mungkin akan tertimpa.');">
            <div class="form-group">
                <label>Pilih File Cadangan (.sql):</label>
                <input type="file" name="file_sql" accept=".sql" class="form-control-file" required>
            </div>
            <button type="submit" name="restore" class="btn-restore">📥 Jalankan Restore Database</button>
        </form>
    </div>
</div>

</body>
</html>