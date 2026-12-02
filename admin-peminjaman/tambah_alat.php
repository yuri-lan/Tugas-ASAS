<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

if (isset($_POST['simpan'])) {
    $id_kategori = $_POST['id_kategori'];
    $kode_alat   = trim($_POST['kode_alat']);
    $nama_alat   = $_POST['nama_alat'];
    $stok        = (int) $_POST['stok'];
    $kondisi     = $_POST['kondisi'];

    // Jika kode alat dikosongkan, buat otomatis dari 3 huruf nama alat
    if (empty($kode_alat)) {
        $bersih_nama = preg_replace('/[^a-zA-Z]/', '', $nama_alat);
        $kode_alat   = strtoupper(substr($bersih_nama, 0, 3));
        if (empty($kode_alat)) {
            $kode_alat = 'ALT';
        }
    } else {
        $kode_alat = strtoupper($kode_alat);
    }

    // 1. Simpan ke tabel alat dengan kode_alat tersendiri
    $query = "INSERT INTO alat (id_kategori, kode_alat, nama_alat, stok, kondisi) 
              VALUES ('$id_kategori', '$kode_alat', '$nama_alat', '$stok', '$kondisi')";
    
    if (mysqli_query($koneksi, $query)) {
        $id_alat_baru = mysqli_insert_id($koneksi);

        // 2. Loop insert unit alat sejumlah stok (Hasil: MIN-001, MIN-002, dst)
        $sukses_unit = true;
        for ($i = 1; $i <= $stok; $i++) {
            $kode_unit = $kode_alat . '-' . str_pad($i, 3, '0', STR_PAD_LEFT);
            
            $query_unit = "INSERT INTO unit_alat (id_alat, kode_unit, barcode, status, kondisi) 
                           VALUES ('$id_alat_baru', '$kode_unit', '$kode_unit', 'tersedia', '$kondisi')";
            
            if (!mysqli_query($koneksi, $query_unit)) {
                $sukses_unit = false;
                $error = "Gagal di unit: " . mysqli_error($koneksi);
                break;
            }
        }

        if ($sukses_unit) {
            header("Location: alat.php?msg=ditambah");
            exit;
        }
    } else {
        $error = mysqli_error($koneksi);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Alat - Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@400;500;600&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <style>
        :root { --bg-color: #f4f9f4; --primary: #81c784; --text-dark: #2f4f4f; --text-light: #6b8e8e; --white: #ffffff; --sidebar-bg: #ffffff; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Lora', serif; background: var(--bg-color); color: var(--text-dark); display: flex; min-height: 100vh; }
        
        .sidebar { width: 260px; background: var(--sidebar-bg); border-right: 2px solid #e8f5e9; display: flex; flex-direction: column; position: fixed; height: 100vh; box-shadow: 4px 0 20px rgba(0,0,0,0.02); z-index: 100; }
        
        .sidebar .brand {
            padding: 35px 20px;
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            font-size: 24px; 
            color: var(--primary);
            text-align: center;
            border-bottom: 1px solid #f1f8e9;
            letter-spacing: 0.5px;
            line-height: 1.3;
            white-space: normal;
        }

        .sidebar .menu { flex: 1; padding: 20px 15px; display: flex; flex-direction: column; gap: 10px; }
        .sidebar .menu a { display: block; padding: 12px 20px; text-decoration: none; color: var(--text-light); font-size: 14px; font-weight: 500; border-radius: 10px; transition: all 0.3s ease; white-space: nowrap; font-family: 'Lora', serif; }
        .sidebar .menu a:hover { background: #f1f8e9; color: var(--text-dark); }
        .sidebar .menu a.active { background: var(--primary); color: white; box-shadow: 0 4px 10px rgba(129, 199, 132, 0.3); }
        
        .sidebar .user-panel { padding: 25px; border-top: 1px solid #f1f8e9; display: flex; flex-direction: column; gap: 15px; }
        .sidebar .user-panel .user-name { font-size: 13px; color: var(--text-light); line-height: 1.4; }
        .sidebar .user-panel .user-name b { color: var(--text-dark); display: block; font-size: 16px; font-weight: 600; }
        .sidebar .user-panel a.logout { color: #ef9a9a; text-decoration: none; font-weight: 600; font-size: 14px; padding: 10px; text-align: center; border-radius: 8px; transition: all 0.3s; border: 1px solid transparent; background: #fff5f5; }
        .sidebar .user-panel a.logout:hover { background: #ffebee; border-color: #ffcdd2; color: #d32f2f; }

        .main-content { margin-left: 260px; flex: 1; padding: 40px; width: calc(100% - 260px); }
        .page-title { font-family: 'Playfair Display', serif; font-weight: 700; margin-bottom: 25px; color: var(--text-dark); font-size: 28px; }
        
        .card { background: var(--white); border-radius: 16px; box-shadow: 0 8px 30px rgba(0,0,0,0.04); border: 1px solid #e8f5e9; padding: 30px; max-width: 600px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-size: 14px; font-weight: 600; color: var(--text-dark); }
        .form-group input, .form-group select { width: 100%; padding: 12px 15px; border: 1px solid #c8e6c9; border-radius: 8px; font-family: 'Lora', serif; font-size: 14px; outline: none; transition: 0.3s; font-weight: 500;}
        .form-group input:focus, .form-group select:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(129, 199, 132, 0.2); }
        
        .btn { padding: 12px 24px; border: none; border-radius: 8px; font-family: 'Lora', serif; font-weight: 600; cursor: pointer; transition: 0.3s; font-size: 14px; }
        .btn-simpan { background: var(--primary); color: white; }
        .btn-simpan:hover { background: #66bb6a; transform: translateY(-2px); box-shadow: 0 4px 10px rgba(102, 187, 106, 0.3); }
        .btn-batal { background: #ffebee; color: #d32f2f; text-decoration: none; display: inline-block; margin-left: 10px; }
        .btn-batal:hover { background: #ffcdd2; }

        .alert { background: #ffebee; color: #d32f2f; padding: 15px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; font-weight: 500;}
        .info-text { font-size: 12px; color: var(--text-light); margin-top: 5px; }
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
    <h2 class="page-title">Tambah Alat Baru</h2>
    
    <div class="card">
        <?php if (isset($error)) echo "<div class='alert'>Gagal: $error</div>"; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Kategori Alat</label>
                <select name="id_kategori" required>
                    <option value="">-- Pilih Kategori --</option>
                    <?php
                    $kat = mysqli_query($koneksi, "SELECT * FROM kategori");
                    while($k = mysqli_fetch_assoc($kat)){
                        echo "<option value='".$k['id_kategori']."'>".$k['nama_kategori']."</option>";
                    }
                    ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Kode Awalan Alat (Opsional)</label>
                <input type="text" name="kode_alat" placeholder="Contoh: MIN (Kosongkan untuk otomatis dari nama)">
                <div class="info-text">*Jika diisi, kode ini jadi awalan unit (misal: MIN-001). Jika dikosongkan, otomatis diambil dari 3 huruf nama alat.</div>
            </div>

            <div class="form-group">
                <label>Nama Alat</label>
                <input type="text" name="nama_alat" placeholder="Contoh: mineral" required>
            </div>

            <div class="form-group">
                <label>Stok Awal (Jumlah Unit)</label>
                <input type="number" name="stok" min="1" value="1" required>
            </div>

            <div class="form-group">
                <label>Kondisi</label>
                <select name="kondisi" required>
                    <option value="baik">Baik</option>
                    <option value="rusak ringan">Rusak Ringan</option>
                    <option value="rusak berat">Rusak Berat</option>
                </select>
            </div>

            <button type="submit" name="simpan" class="btn btn-simpan">Simpan Alat</button>
            <a href="alat.php" class="btn btn-batal">Batal</a>
        </form>
    </div>
</div>

</body>
</html>