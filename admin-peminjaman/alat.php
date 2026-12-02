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
    <title>Data Inventaris - Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@400;500;600&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <style>
        :root { --bg-color: #f4f9f4; --primary: #81c784; --text-dark: #2f4f4f; --text-light: #6b8e8e; --white: #ffffff; --sidebar-bg: #ffffff; }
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
        
        .table-container { background: var(--white); border-radius: 16px; box-shadow: 0 8px 30px rgba(0,0,0,0.04); overflow: hidden; border: 1px solid #e8f5e9; }
        
        /* ACCORDION */
        details { border-bottom: 1px solid #f1f8e9; transition: all 0.3s; }
        details:last-child { border-bottom: none; }
        summary { display: grid; grid-template-columns: 1fr 2.5fr 1.5fr 1fr 2fr 100px 40px; align-items: center; padding: 18px 20px; cursor: pointer; list-style: none; transition: background 0.2s; font-size: 14px; }
        summary::-webkit-details-marker { display: none; }
        summary:hover { background: #fafdfa; }
        .arrow-icon { text-align: center; transition: transform 0.3s ease; color: var(--primary); font-size: 18px; }
        details[open] .arrow-icon { transform: rotate(180deg); }
        
        /* ISI DETAIL */
        .detail-content { background: #f8fbf8; padding: 20px 40px; border-top: 1px dashed #c8e6c9; }
        .detail-table { width: 100%; border-collapse: collapse; background: var(--white); border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.02); border: 1px solid #e8f5e9; }
        .detail-table th { background: #e8f5e9; padding: 12px 15px; font-size: 12px; text-transform: uppercase; color: #558b2f; text-align: left; }
        .detail-table td { padding: 12px 15px; font-size: 13px; border-bottom: 1px solid #f1f8e9; color: #455a64; font-weight: 500; }
        .detail-table tr:last-child td { border-bottom: none; }

        /* BADGE */
        .badge { padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; display: inline-block; }
        .badge-tersedia { background: #e8f5e9; color: #388e3c; }
        .badge-dipinjam { background: #fff3e0; color: #f57c00; }
        .badge-rusak { background: #ffebee; color: #d32f2f; }
        
        /* TOMBOL EDIT */
        .btn-edit-unit { background: #fff3e0; color: #f57c00; border: 1px solid #ffe0b2; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 12px; font-weight: 600; transition: 0.2s; display: inline-block; }
        .btn-edit-unit:hover { background: #ffe0b2; }

        .btn-edit-induk { background: #e3f2fd; color: #1976d2; border: 1px solid #bbdefb; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 12px; font-weight: 600; transition: 0.2s; display: inline-block; text-align: center; }
        .btn-edit-induk:hover { background: #bbdefb; }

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
    <h2 class="page-title">Data Inventaris Alat</h2>
    
    <?php if (isset($_GET['msg']) && $_GET['msg'] == 'edit_sukses'): ?>
        <div style="background: #e8f5e9; color: #388e3c; padding: 15px; border-radius: 8px; margin-bottom: 20px; font-weight: 600;">Kondisi unit fisik berhasil diperbarui!</div>
    <?php endif; ?>

    <?php if (isset($_GET['msg']) && $_GET['msg'] == 'edit_induk_sukses'): ?>
        <div style="background: #e8f5e9; color: #388e3c; padding: 15px; border-radius: 8px; margin-bottom: 20px; font-weight: 600;">Data induk alat berhasil diperbarui!</div>
    <?php endif; ?>

    <div class="table-container">
        <!-- Header Tabel Ringkasan -->
        <div style="display: grid; grid-template-columns: 1fr 2.5fr 1.5fr 1fr 2fr 100px 40px; padding: 18px 20px; background: #f1f8e9; font-weight: 600; font-size: 13px; color: #558b2f; text-transform: uppercase; letter-spacing: 0.5px;">
            <div>Awalan</div>
            <div>Nama Alat</div>
            <div>Kategori</div>
            <div>Kondisi Default</div>
            <div>Status</div>
            <div style="text-align: center;">Aksi Induk</div>
            <div style="text-align: center;">Detail</div>
        </div>

        <?php
        $query = "SELECT a.id_alat, a.nama_alat, a.kondisi, k.nama_kategori,
                         COUNT(u.id_unit) AS total_unit,
                         SUM(CASE WHEN u.status = 'tersedia' THEN 1 ELSE 0 END) AS tersedia,
                         SUM(CASE WHEN u.status = 'dipinjam' THEN 1 ELSE 0 END) AS dipinjam,
                         SUM(CASE WHEN u.status = 'rusak' THEN 1 ELSE 0 END) AS rusak,
                         MIN(u.kode_unit) AS kode_awal
                  FROM alat a
                  JOIN kategori k ON a.id_kategori = k.id_kategori
                  LEFT JOIN unit_alat u ON a.id_alat = u.id_alat
                  GROUP BY a.id_alat, a.nama_alat, a.kondisi, k.nama_kategori
                  ORDER BY a.id_alat ASC";
        
        $result = mysqli_query($koneksi, $query);

        if (mysqli_num_rows($result) > 0) {
            while ($row = mysqli_fetch_assoc($result)) {
                $kode_awal = $row['kode_awal'];
                $prefix = $kode_awal ? strtoupper(substr($kode_awal, 0, 3)) : '???';
                
                $status_text = $row['tersedia'] . " Tersedia";
                if ($row['dipinjam'] > 0) $status_text .= ", " . $row['dipinjam'] . " Dipinjam";
                if ($row['rusak'] > 0) $status_text .= ", " . $row['rusak'] . " Rusak";

                echo "<details>";
                echo "<summary>";
                echo "<div><code style='background:#e8f5e9; padding:4px 8px; border-radius:4px; font-family:monospace; font-weight:bold; color:#2f4f4f;'>" . $prefix . "</code></div>";
                echo "<div style='font-weight: 600; color: var(--text-dark);'>" . $row['nama_alat'] . "</div>";
                echo "<div>" . $row['nama_kategori'] . "</div>";
                echo "<div>" . ucfirst($row['kondisi']) . "</div>";
                echo "<div><span style='color: #388e3c; font-weight: 600;'>" . $status_text . "</span> <span style='font-size:12px; color:#888;'>(Total: ".$row['total_unit']." Unit)</span></div>";
                // TOMBOL EDIT INDUK DI BARIS UTAMA
                echo "<div style='text-align: center;'><a href='edit_alat_induk.php?id=" . $row['id_alat'] . "' class='btn-edit-induk' onclick='event.stopPropagation();'>Edit Induk</a></div>";
                echo "<div class='arrow-icon'>▼</div>";
                echo "</summary>";

                // Isi Detail (Tabel Unit)
                echo "<div class='detail-content'>";
                echo "<table class='detail-table'>";
                echo "<thead><tr><th>Barcode Unit</th><th>Status</th><th>Kondisi Spesifik</th><th style='text-align:center;'>Aksi Unit</th></tr></thead>";
                echo "<tbody>";
                
                $id_alat = $row['id_alat'];
                $query_unit = "SELECT id_unit, kode_unit, status, kondisi FROM unit_alat WHERE id_alat = $id_alat ORDER BY kode_unit ASC";
                $res_unit = mysqli_query($koneksi, $query_unit);
                
                if (mysqli_num_rows($res_unit) > 0) {
                    while ($unit = mysqli_fetch_assoc($res_unit)) {
                        $status_unit = strtolower($unit['status']);
                        echo "<tr>";
                        echo "<td><code style='color:#2f4f4f; font-weight:bold;'>" . $unit['kode_unit'] . "</code></td>";
                        echo "<td><span class='badge badge-{$status_unit}'>" . ucfirst($status_unit) . "</span></td>";
                        echo "<td>" . ucfirst($unit['kondisi']) . "</td>";
                        // TOMBOL EDIT PER UNIT
                        echo "<td style='text-align:center;'><a href='edit_unit.php?id=" . $unit['id_unit'] . "' class='btn-edit-unit'>Edit Unit</a></td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='4' style='text-align:center; font-style:italic;'>Belum ada unit fisik.</td></tr>";
                }
                
                echo "</tbody></table>";
                echo "</div>";
                echo "</details>";
            }
        } else {
            echo "<div class='empty-state'>Belum ada data alat di sistem.</div>";
        }
        ?>
    </div>
</div>

</body>
</html>