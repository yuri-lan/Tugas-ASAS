<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

// Ambil data statistik untuk kartu ringkasan
$q_menunggu = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM peminjaman WHERE status='menunggu'");
$d_menunggu = mysqli_fetch_assoc($q_menunggu);

$q_dipinjam = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM peminjaman WHERE status='disetujui'");
$d_dipinjam = mysqli_fetch_assoc($q_dipinjam);

$q_alat = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM unit_alat WHERE status='tersedia'");
$d_alat = mysqli_fetch_assoc($q_alat);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Admin - Peminjaman Alat</title>
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@400;500;600&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <!-- Library SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --bg-color: #f4f9f4;
            --primary: #81c784;
            --primary-hover: #66bb6a;
            --text-dark: #2f4f4f;
            --text-light: #6b8e8e;
            --white: #ffffff;
            --sidebar-bg: #ffffff;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Lora', serif; background: var(--bg-color); color: var(--text-dark); display: flex; min-height: 100vh; }

        /* SIDEBAR */
        .sidebar { width: 260px; background: var(--sidebar-bg); border-right: 2px solid #e8f5e9; display: flex; flex-direction: column; position: fixed; height: 100vh; box-shadow: 4px 0 20px rgba(0,0,0,0.02); z-index: 100; }
        .sidebar .brand { padding: 35px 20px; font-family: 'Playfair Display', serif; font-weight: 700; font-size: 24px; color: var(--primary); text-align: center; border-bottom: 1px solid #f1f8e9; letter-spacing: 0.5px; line-height: 1.3; white-space: normal; }
        .sidebar .menu { flex: 1; padding: 20px 15px; display: flex; flex-direction: column; gap: 10px; }
        .sidebar .menu a { display: block; padding: 12px 20px; text-decoration: none; color: var(--text-light); font-size: 14px; font-weight: 500; border-radius: 10px; transition: all 0.3s ease; white-space: nowrap; font-family: 'Lora', serif; }
        .sidebar .menu a:hover { background: #f1f8e9; color: var(--text-dark); }
        .sidebar .menu a.active { background: var(--primary); color: white; box-shadow: 0 4px 10px rgba(129, 199, 132, 0.3); }
        .sidebar .user-panel { padding: 25px; border-top: 1px solid #f1f8e9; display: flex; flex-direction: column; gap: 15px; }
        .sidebar .user-panel .user-name { font-size: 13px; color: var(--text-light); line-height: 1.4; }
        .sidebar .user-panel .user-name b { color: var(--text-dark); display: block; font-size: 16px; font-weight: 600; }
        .sidebar .user-panel a.logout { color: #ef9a9a; text-decoration: none; font-weight: 600; font-size: 14px; padding: 10px; text-align: center; border-radius: 8px; transition: all 0.3s; border: 1px solid transparent; background: #fff5f5; }
        .sidebar .user-panel a.logout:hover { background: #ffebee; border-color: #ffcdd2; color: #d32f2f; }

        /* MAIN CONTENT */
        .main-content { margin-left: 260px; flex: 1; padding: 40px; width: calc(100% - 260px); }
        .page-title { font-family: 'Playfair Display', serif; font-weight: 700; margin-bottom: 25px; color: var(--text-dark); font-size: 28px; }
        
        /* STATS CARDS */
        .stats-container { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: var(--white); padding: 25px; border-radius: 16px; box-shadow: 0 8px 30px rgba(0,0,0,0.04); border: 1px solid #e8f5e9; display: flex; flex-direction: column; gap: 8px; transition: transform 0.3s; }
        .stat-card:hover { transform: translateY(-3px); }
        .stat-card h3 { font-size: 14px; color: var(--text-light); font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-number { font-family: 'Playfair Display', serif; font-size: 32px; font-weight: 700; color: var(--text-dark); }

        .table-container { background: var(--white); border-radius: 16px; box-shadow: 0 8px 30px rgba(0,0,0,0.04); overflow: hidden; border: 1px solid #e8f5e9; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        thead { background: #f1f8e9; }
        th { padding: 18px 20px; font-weight: 600; font-size: 13px; color: #558b2f; text-transform: uppercase; letter-spacing: 0.5px; }
        td { padding: 16px 20px; font-size: 14px; border-bottom: 1px solid #f1f8e9; color: #455a64; font-weight: 500; }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #fafdfa; }

        .badge { padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; display: inline-block; }
        .badge-menunggu { background: #fff3e0; color: #f57c00; }
        .badge-disetujui { background: #e8f5e9; color: #388e3c; }
        .badge-ditolak { background: #ffebee; color: #d32f2f; }
        .badge-dikembalikan { background: #e3f2fd; color: #1976d2; }

        .btn { padding: 8px 12px; border-radius: 6px; text-decoration: none; font-size: 12px; font-weight: 600; color: white; margin-right: 5px; transition: 0.2s; display: inline-block; font-family: 'Lora', serif; border: none; cursor: pointer;}
        .btn-setujui { background: #66bb6a; }
        .btn-setujui:hover { background: #4caf50; }
        .btn-tolak { background: #ef5350; }
        .btn-tolak:hover { background: #e53935; }
        .btn-struk { background: #1976d2; }
        .btn-struk:hover { background: #1565c0; }
        
        .toast { position: fixed; top: 20px; right: 20px; padding: 15px 25px; border-radius: 8px; color: white; font-size: 14px; font-weight: 600; box-shadow: 0 4px 12px rgba(0,0,0,0.15); z-index: 9999; animation: slideIn 0.3s ease-out; }
        .toast-success { background: #66bb6a; }
        .toast-error { background: #ef5350; }
        @keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        .empty-state { padding: 40px; text-align: center; color: var(--text-light); font-style: italic; }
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
    
    <!-- Notifikasi -->
    <?php if (isset($_GET['msg'])): ?>
        <?php if ($_GET['msg'] == 'disetujui'): ?>
            <div class="toast toast-success">Peminjaman berhasil disetujui!</div>
        <?php elseif ($_GET['msg'] == 'ditolak'): ?>
            <div class="toast toast-success">Peminjaman berhasil ditolak.</div>
        <?php elseif ($_GET['msg'] == 'error'): ?>
            <div class="toast toast-error">Gagal: <?= htmlspecialchars($_GET['err']) ?></div>
        <?php endif; ?>
    <?php endif; ?>

    <h2 class="page-title">Dashboard Admin</h2>

    <!-- KARTU STATISTIK RINGKASAN -->
    <div class="stats-container">
        <div class="stat-card">
            <h3>Menunggu Verifikasi</h3>
            <p class="stat-number" style="color: #f57c00;"><?= $d_menunggu['total']; ?></p>
        </div>
        <div class="stat-card">
            <h3>Sedang Dipinjam</h3>
            <p class="stat-number" style="color: #1976d2;"><?= $d_dipinjam['total']; ?></p>
        </div>
        <div class="stat-card">
            <h3>Unit Alat Tersedia</h3>
            <p class="stat-number" style="color: #388e3c;"><?= $d_alat['total']; ?></p>
        </div>
    </div>
    
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Peminjam</th>
                    <th>Alat</th>
                    <th>Jumlah</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $query = "SELECT p.id_peminjaman, u.nama_lengkap AS peminjam, a.nama_alat, p.jumlah, p.status 
                          FROM peminjaman p
                          JOIN users u ON p.id_user = u.id_user
                          JOIN alat a ON p.id_alat = a.id_alat
                          ORDER BY p.id_peminjaman DESC";
                
                $result = mysqli_query($koneksi, $query);

                if (mysqli_num_rows($result) > 0) {
                    while ($row = mysqli_fetch_assoc($result)) {
                        $status = strtolower($row['status']);
                        echo "<tr>";
                        echo "<td><b>#" . $row['id_peminjaman'] . "</b></td>";
                        echo "<td>" . $row['peminjam'] . "</td>";
                        echo "<td>" . $row['nama_alat'] . "</td>";
                        echo "<td>" . $row['jumlah'] . " Unit</td>";
                        echo "<td><span class='badge badge-{$status}'>" . ucfirst($status) . "</span></td>";
                        
                        echo "<td>";
                        if ($status == 'menunggu') {
                            echo "<button onclick=\"konfirmasiAksi('setujui', " . $row['id_peminjaman'] . ")\" class='btn btn-setujui'>Setujui</button>";
                            echo "<button onclick=\"konfirmasiAksi('tolak', " . $row['id_peminjaman'] . ")\" class='btn btn-tolak'>Tolak</button>";
                        } else if ($status == 'disetujui') {
                            echo "<a href='cetak_nota.php?id=" . $row['id_peminjaman'] . "' target='_blank' class='btn btn-struk'>Cetak Struk</a>";
                        } else {
                            echo "<span style='color:#b0bec5; font-size:12px;'>Selesai</span>";
                        }
                        echo "</td>";
                        
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='6' class='empty-state'>Belum ada data peminjaman di sistem.</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<!-- SCRIPT SWEETALERT -->
<script>
    function konfirmasiAksi(aksi, id_peminjaman) {
        let judul = aksi === 'setujui' ? 'Setujui Peminjaman?' : 'Tolak Peminjaman?';
        let teks = aksi === 'setujui' ? 'Stok alat akan otomatis berkurang.' : 'Peminjaman ini akan dibatalkan.';
        let warnaTombol = aksi === 'setujui' ? '#81c784' : '#ef5350';
        
        Swal.fire({
            title: judul,
            text: teks,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: warnaTombol,
            cancelButtonColor: '#6b8e8e',
            confirmButtonText: 'Ya, Lanjutkan!',
            cancelButtonText: 'Batal',
            customClass: {
                popup: 'sweetalert-custom'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'proses_admin.php?aksi=' + aksi + '&id=' + id_peminjaman;
            }
        });
    }
</script>

<!-- Tambahan CSS buat bikin popup agak melengkung & fontnya nyesuain -->
<style>
    .sweetalert-custom {
        font-family: 'Lora', serif !important;
        border-radius: 16px !important;
    }
    .swal2-title {
        font-family: 'Playfair Display', serif !important;
    }
</style>

</body>
</html>