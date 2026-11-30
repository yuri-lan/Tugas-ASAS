<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

if (isset($_POST['simpan'])) {
    $id_kategori = $_POST['id_kategori'];
    $kode_alat   = $_POST['kode_alat'];
    $nama_alat   = $_POST['nama_alat'];
    $stok        = $_POST['stok'];
    $kondisi     = $_POST['kondisi'];

    $query = "INSERT INTO alat (id_kategori, kode_alat, nama_alat, stok, kondisi) 
              VALUES ('$id_kategori', '$kode_alat', '$nama_alat', '$stok', '$kondisi')";
    
    if (mysqli_query($koneksi, $query)) {
        header("Location: alat.php?msg=ditambah");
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
    <title>Tambah Alat - Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@400;500;600&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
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
        
        .input-with-scan { display: flex; gap: 10px; }
        .input-with-scan input { flex: 1; }
        .btn-scan-mini { background: #e3f2fd; color: #1976d2; border: 1px solid #bbdefb; padding: 0 20px; border-radius: 8px; cursor: pointer; font-weight: 600; font-family: 'Lora', serif; transition: 0.2s; display: flex; align-items: center; gap: 5px; }
        .btn-scan-mini:hover { background: #bbdefb; }
        
        #reader { width: 100%; max-width: 400px; margin-top: 15px; border-radius: 12px; overflow: hidden; border: 2px solid var(--primary); display: none; }

        .btn { padding: 12px 24px; border: none; border-radius: 8px; font-family: 'Lora', serif; font-weight: 600; cursor: pointer; transition: 0.3s; font-size: 14px; }
        .btn-simpan { background: var(--primary); color: white; }
        .btn-simpan:hover { background: #66bb6a; transform: translateY(-2px); box-shadow: 0 4px 10px rgba(102, 187, 106, 0.3); }
        .btn-batal { background: #ffebee; color: #d32f2f; text-decoration: none; display: inline-block; margin-left: 10px; }
        .btn-batal:hover { background: #ffcdd2; }

        .alert { background: #ffebee; color: #d32f2f; padding: 15px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; font-weight: 500;}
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
        <a href="tambah_alat.php" class="active">Tambah Alat</a>
        <a href="tambah_user.php">Tambah User</a>
        <a href="cetak_barcode.php">Cetak Barcode</a>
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
                <label>Kode Alat / Barcode</label>
                <div class="input-with-scan">
                    <input type="text" name="kode_alat" id="kode_alat_input" placeholder="Scan atau ketik kode (ALT-XXX)" required>
                    <button type="button" class="btn-scan-mini" onclick="bukaKamera()">📷 Scan</button>
                </div>
                <div id="reader"></div>
            </div>
            <div class="form-group">
                <label>Nama Alat</label>
                <input type="text" name="nama_alat" placeholder="Nama lengkap alat" required>
            </div>
            <div class="form-group">
                <label>Stok Awal</label>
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

<script>
    let html5QrCode;
    let isScanning = false;

    function bukaKamera() {
        const reader = document.getElementById('reader');
        
        if (isScanning) {
            html5QrCode.stop().then(() => {
                reader.style.display = 'none';
                isScanning = false;
            });
            return;
        }

        reader.style.display = 'block';
        html5QrCode = new Html5Qrcode("reader");
        isScanning = true;

        html5QrCode.start(
            { facingMode: "environment" }, 
            { fps: 10, qrbox: { width: 250, height: 150 } },
            (decodedText) => {
                document.getElementById('kode_alat_input').value = decodedText;
                html5QrCode.stop().then(() => {
                    reader.style.display = 'none';
                    isScanning = false;
                });
            },
            (error) => { }
        ).catch(err => {
            alert("Gagal buka kamera. Pastikan pakai localhost & izinkan akses kamera.");
            isScanning = false;
            reader.style.display = 'none';
        });
    }
</script>

</body>
</html>