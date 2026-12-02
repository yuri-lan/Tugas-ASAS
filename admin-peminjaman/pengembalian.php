<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

// Proses pengembalian menggunakan Stored Procedure database
if (isset($_GET['aksi']) && $_GET['aksi'] == 'kembali' && isset($_GET['id'])) {
    $id_peminjaman = (int)$_GET['id'];
    
    // Ambil ID petugas/admin yang sedang login (fallback ke 1 jika session belum ada)
    $id_petugas = isset($_SESSION['id_user']) ? $_SESSION['id_user'] : 1;
    $tgl_kembali = date('Y-m-d');
    $kondisi = 'baik'; // Kondisi default saat alat dikembalikan

    // Panggil Stored Procedure sp_proses_pengembalian yang ada di database
    $query = "CALL sp_proses_pengembalian($id_peminjaman, $id_petugas, '$tgl_kembali', '$kondisi')";

    if (mysqli_multi_query($koneksi, $query)) {
        // Bersihkan buffer result dari stored procedure agar tidak terjadi out of sync
        do {
            if ($result = mysqli_store_result($koneksi)) {
                mysqli_free_result($result);
            }
        } while (mysqli_more_results($koneksi) && mysqli_next_result($koneksi));

        header("Location: pengembalian.php?msg=sukses");
        exit;
    } else {
        $error_msg = mysqli_error($koneksi);
        echo "<script>alert('Gagal memproses pengembalian: " . $error_msg . "'); window.location='pengembalian.php';</script>";
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pengelolaan Pengembalian & Denda</title>
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@400;500;600&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { --bg-color: #f4f9f4; --primary: #81c784; --text-dark: #2f4f4f; --text-light: #6b8e8e; --white: #ffffff; --sidebar-bg: #ffffff; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Lora', serif; background: var(--bg-color); color: var(--text-dark); display: flex; min-height: 100vh; }
        
        .sidebar { width: 260px; background: var(--sidebar-bg); border-right: 2px solid #e8f5e9; display: flex; flex-direction: column; position: fixed; height: 100vh; box-shadow: 4px 0 20px rgba(0,0,0,0.02); z-index: 100; }
        .sidebar .brand { padding: 35px 20px; font-family: 'Playfair Display', serif; font-weight: 700; font-size: 24px; color: var(--primary); text-align: center; border-bottom: 1px solid #f1f8e9; letter-spacing: 0.5px; line-height: 1.3; }
        .sidebar .menu { flex: 1; padding: 20px 15px; display: flex; flex-direction: column; gap: 10px; overflow-y: auto; }
        .sidebar .menu a { display: block; padding: 12px 20px; text-decoration: none; color: var(--text-light); font-size: 14px; font-weight: 500; border-radius: 10px; transition: all 0.3s ease; white-space: nowrap; font-family: 'Lora', serif; }
        .sidebar .menu a:hover { background: #f1f8e9; color: var(--text-dark); }
        .sidebar .menu a.active { background: var(--primary); color: white; box-shadow: 0 4px 10px rgba(129, 199, 132, 0.3); }
        .sidebar .user-panel { padding: 20px; border-top: 1px solid #f1f8e9; }
        .sidebar .user-panel a.logout { color: #d32f2f; text-decoration: none; font-weight: 600; font-size: 14px; display: block; text-align: center; background: #ffebee; padding: 8px; border-radius: 6px; }

        .main-content { margin-left: 260px; flex: 1; padding: 40px; width: calc(100% - 260px); }
        .page-title { font-family: 'Playfair Display', serif; font-weight: 700; margin-bottom: 25px; font-size: 28px; color: var(--text-dark); }
        .table-container { background: var(--white); border-radius: 16px; box-shadow: 0 8px 30px rgba(0,0,0,0.04); overflow: hidden; border: 1px solid #e8f5e9; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { padding: 18px 20px; background: #f1f8e9; color: #558b2f; font-size: 13px; text-transform: uppercase; }
        td { padding: 16px 20px; font-size: 14px; border-bottom: 1px solid #f1f8e9; color: #455a64; }
        .btn-kembali { background: #1976d2; color: white; padding: 8px 12px; border-radius: 6px; text-decoration: none; font-size: 12px; font-weight: 600; display: inline-block; transition: 0.2s; }
        .btn-kembali:hover { background: #1565c0; }
        .badge-denda { background: #ffebee; color: #d32f2f; padding: 4px 8px; border-radius: 4px; font-weight: bold; }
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
        <a href="pengembalian.php" class="active">Pengembalian & Denda</a>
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
    <h2 class="page-title">Pengelolaan Pengembalian & Denda Alat</h2>

    <?php if (isset($_GET['msg'])): ?>
        <script>
            Swal.fire({ 
                icon: 'success', 
                title: 'Berhasil!', 
                text: 'Stored Procedure database berhasil dieksekusi, status dan stok unit alat kembali tersedia.', 
                confirmButtonColor: '#81c784' 
            });
        </script>
    <?php endif; ?>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Peminjam</th>
                    <th>Alat</th>
                    <th>Batas Kembali</th>
                    <th>Status</th>
                    <th>Denda Tercatat</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $query = "SELECT p.*, u.nama_lengkap AS peminjam, a.nama_alat 
                          FROM peminjaman p
                          JOIN users u ON p.id_user = u.id_user
                          JOIN alat a ON p.id_alat = a.id_alat
                          ORDER BY p.id_peminjaman DESC";
                $result = mysqli_query($koneksi, $query);

                while ($row = mysqli_fetch_assoc($result)) {
                    $tgl_kembali = isset($row['tgl_kembali']) ? $row['tgl_kembali'] : (isset($row['tanggal_kembali']) ? $row['tanggal_kembali'] : '-');
                    $status = strtolower($row['status']);
                    
                    echo "<tr>";
                    echo "<td><b>#" . $row['id_peminjaman'] . "</b></td>";
                    echo "<td>" . $row['peminjam'] . "</td>";
                    echo "<td>" . $row['nama_alat'] . "</td>";
                    echo "<td>" . $tgl_kembali . "</td>";
                    echo "<td><b>" . ucfirst($status) . "</b></td>";
                    
                    // Cek denda
                    $denda_tampil = isset($row['denda']) && $row['denda'] > 0 ? "Rp " . number_format($row['denda'], 0, ',', '.') : "Rp 0 (Aman)";
                    echo "<td><span class='" . (isset($row['denda']) && $row['denda'] > 0 ? "badge-denda" : "") . "'>{$denda_tampil}</span></td>";
                    
                    echo "<td>";
                    if ($status == 'disetujui' || $status == 'menunggu') {
                        echo "<a href='pengembalian.php?aksi=kembali&id=" . $row['id_peminjaman'] . "' class='btn-kembali'>Proses Pengembalian</a>";
                    } else {
                        echo "<span style='color: #888; font-size: 12px;'>Selesai / Dikembalikan</span>";
                    }
                    echo "</td>";
                    echo "</tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>