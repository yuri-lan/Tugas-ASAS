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
    <title>Scan Barcode Alat - Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <!-- Library buat kamera -->
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
    <style>
        :root { --bg-color: #f4f9f4; --primary: #81c784; --text-dark: #2f4f4f; --text-light: #6b8e8e; --white: #ffffff; --sidebar-bg: #ffffff; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Poppins', sans-serif; background: var(--bg-color); color: var(--text-dark); display: flex; min-height: 100vh; }
        
        .sidebar { width: 260px; background: var(--sidebar-bg); border-right: 2px solid #e8f5e9; display: flex; flex-direction: column; position: fixed; height: 100vh; box-shadow: 4px 0 20px rgba(0,0,0,0.02); z-index: 100; }
        .sidebar .brand { padding: 30px 25px; font-weight: 600; font-size: 20px; color: var(--primary); text-align: center; border-bottom: 1px solid #f1f8e9; }
        .sidebar .menu { flex: 1; padding: 20px 15px; display: flex; flex-direction: column; gap: 10px; }
        .sidebar .menu a { display: block; padding: 12px 20px; text-decoration: none; color: var(--text-light); font-size: 14px; font-weight: 500; border-radius: 10px; transition: all 0.3s ease; }
        .sidebar .menu a:hover { background: #f1f8e9; color: var(--text-dark); }
        .sidebar .menu a.active { background: var(--primary); color: white; box-shadow: 0 4px 10px rgba(129, 199, 132, 0.3); }
        .sidebar .user-panel { padding: 25px; border-top: 1px solid #f1f8e9; display: flex; flex-direction: column; gap: 15px; }
        .sidebar .user-panel .user-name { font-size: 14px; color: var(--text-light); }
        .sidebar .user-panel .user-name b { color: var(--text-dark); display: block; font-size: 16px; }
        .sidebar .user-panel a.logout { color: #ef9a9a; text-decoration: none; font-weight: 500; font-size: 14px; padding: 10px; text-align: center; border-radius: 8px; transition: all 0.3s; border: 1px solid transparent; background: #fff5f5; }
        .sidebar .user-panel a.logout:hover { background: #ffebee; border-color: #ffcdd2; color: #d32f2f; }

        .main-content { margin-left: 260px; flex: 1; padding: 40px; width: calc(100% - 260px); }
        .page-title { font-weight: 500; margin-bottom: 25px; color: var(--text-dark); }
        
        .card { background: var(--white); border-radius: 16px; box-shadow: 0 8px 30px rgba(0,0,0,0.04); border: 1px solid #e8f5e9; padding: 30px; max-width: 700px; margin: 0 auto; text-align: center; }
        
        #reader { width: 100%; max-width: 500px; margin: 0 auto; border-radius: 12px; overflow: hidden; border: 2px solid #c8e6c9; display: none; }
        
        .btn-scan { background: var(--primary); color: white; padding: 15px 30px; border: none; border-radius: 10px; font-family: 'Poppins', sans-serif; font-size: 16px; font-weight: 600; cursor: pointer; transition: 0.3s; display: inline-flex; align-items: center; gap: 10px; margin-bottom: 20px; }
        .btn-scan:hover { background: #66bb6a; transform: translateY(-2px); box-shadow: 0 6px 15px rgba(102, 187, 106, 0.3); }
        
        .result-box { margin-top: 30px; padding: 20px; background: #f1f8e9; border-radius: 12px; border: 1px dashed #a5d6a7; display: none; text-align: left; }
        .result-box h3 { color: #388e3c; margin-bottom: 15px; border-bottom: 1px solid #c8e6c9; padding-bottom: 10px; }
        .result-box p { margin-bottom: 10px; font-size: 15px; }
        .result-box span { font-weight: 600; color: var(--text-dark); }
        
        .alert-error { background: #ffebee; color: #d32f2f; padding: 15px; border-radius: 8px; margin-top: 20px; font-size: 14px; display: none; }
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
    <h2 class="page-title">Scan Barcode Pencarian Alat</h2>
    
    <div class="card">
        <p style="color: var(--text-light); margin-bottom: 20px;">Arahkan kamera ke barcode alat (atau ketik kode manual di bawah).</p>
        
        <!-- Tombol Start -->
        <button id="btn-start" class="btn-scan" onclick="startScanner()">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h18a2 2 0 0 1 2 2z"></path><circle cx="12" cy="13" r="4"></circle></svg>
            Buka Kamera
        </button>
        
        <!-- Area Kamera -->
        <div id="reader"></div>
        
        <!-- Hasil Pencarian -->
        <div id="result-box" class="result-box">
            <h3>Data Alat Ditemukan</h3>
            <p>Kode Alat: <span id="res-kode"></span></p>
            <p>Nama Alat: <span id="res-nama"></span></p>
            <p>Stok Tersedia: <span id="res-stok"></span> Unit</p>
            <p>Barcode Terbaca: <span id="res-barcode"></span></p>
        </div>

        <!-- Pesan Error -->
        <div id="alert-error" class="alert-error"></div>
    </div>
</div>

<script>
    let html5QrCode;

    function startScanner() {
        document.getElementById('reader').style.display = 'block';
        document.getElementById('btn-start').style.display = 'none';
        document.getElementById('result-box').style.display = 'none';
        document.getElementById('alert-error').style.display = 'none';

        html5QrCode = new Html5Qrcode("reader");
        
        // Konfigurasi: pakai kamera belakang (environment), FPS 10
        const config = { fps: 10, qrbox: { width: 250, height: 150 } };

        html5QrCode.start(
            { facingMode: "environment" }, 
            config,
            onScanSuccess,
            onScanFailure
        ).catch(err => {
            alert("Gagal membuka kamera. Pastikan kamu mengakses lewat localhost/https dan memberikan izin kamera.");
            console.error(err);
            stopScanner();
        });
    }

    function onScanSuccess(decodedText, decodedResult) {
        // Barcode berhasil terbaca!
        stopScanner();
        
        // Kirim data barcode ke server via AJAX/Fetch
        fetch('proses_scan.php?barcode=' + decodedText)
            .then(response => response.json())
            .then(data => {
                if(data.status === 'sukses') {
                    document.getElementById('res-kode').innerText = data.data.kode_alat;
                    document.getElementById('res-nama').innerText = data.data.nama_alat;
                    document.getElementById('res-stok').innerText = data.data.stok_tersedia;
                    document.getElementById('res-barcode').innerText = data.data.barcode;
                    
                    document.getElementById('result-box').style.display = 'block';
                } else {
                    document.getElementById('alert-error').innerText = "Barcode tidak ditemukan di database: " + decodedText;
                    document.getElementById('alert-error').style.display = 'block';
                    document.getElementById('btn-start').style.display = 'inline-flex';
                }
            })
            .catch(err => {
                console.error("Error fetch:", err);
                document.getElementById('alert-error').innerText = "Terjadi kesalahan sistem.";
                document.getElementById('alert-error').style.display = 'block';
            });
    }

    function onScanFailure(error) {
        // Biarkan kosong, ini dipanggil terus-terusan setiap frame kalau belum ada barcode yang kebaca
    }

    function stopScanner() {
        if (html5QrCode) {
            html5QrCode.stop().then(() => {
                document.getElementById('reader').style.display = 'none';
                document.getElementById('btn-start').style.display = 'inline-flex';
            }).catch(err => {
                console.error("Gagal stop scanner", err);
            });
        }
    }
</script>

</body>
</html>