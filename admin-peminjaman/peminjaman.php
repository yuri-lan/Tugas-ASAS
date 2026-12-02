<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

$pesan = '';
$tipe_pesan = '';

if (isset($_POST['pinjam'])) {
    $id_user = $_POST['id_user'];
    $id_alat = $_POST['id_alat'];
    $jumlah = $_POST['jumlah'];
    $tgl_pinjam = date('Y-m-d');
    $tgl_kembali = date('Y-m-d', strtotime('+3 days'));

    if(empty($id_alat)) {
        $pesan = "Gagal: Silakan pilih alat terlebih dahulu!";
        $tipe_pesan = "error";
    } else {
        // Panggil Stored Procedure
        $query = "CALL sp_ajukan_peminjaman($id_user, $id_alat, $jumlah, '$tgl_pinjam', '$tgl_kembali')";
        
        if (mysqli_query($koneksi, $query)) {
            $pesan = "Peminjaman berhasil diajukan!";
            $tipe_pesan = "success";
        } else {
            $pesan = "Gagal: " . mysqli_error($koneksi);
            $tipe_pesan = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pinjam Alat (Scan) - Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@400;500;600&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
    <!-- Panggil Library SweetAlert -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { --bg-color: #f4f9f4; --primary: #81c784; --text-dark: #2f4f4f; --text-light: #6b8e8e; --white: #ffffff; --sidebar-bg: #ffffff; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Lora', serif; background: var(--bg-color); color: var(--text-dark); display: flex; min-height: 100vh; }
        
        /* SIDEBAR & MAIN CONTENT (Sama persis kayak sebelumnya) */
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

        .main-content { margin-left: 260px; flex: 1; padding: 40px; width: calc(100% - 260px); }
        .page-title { font-family: 'Playfair Display', serif; font-weight: 700; margin-bottom: 25px; color: var(--text-dark); font-size: 28px; }
        
        .card { background: var(--white); border-radius: 16px; box-shadow: 0 8px 30px rgba(0,0,0,0.04); border: 1px solid #e8f5e9; padding: 30px; max-width: 700px; margin: 0 auto; }
        .scan-area { background: #f8fbf8; border: 2px dashed #c8e6c9; border-radius: 12px; padding: 20px; text-align: center; margin-bottom: 30px; }
        .btn-scan-besar { background: #1976d2; color: white; padding: 15px 30px; border: none; border-radius: 10px; font-family: 'Lora', serif; font-size: 16px; font-weight: 600; cursor: pointer; transition: 0.3s; display: inline-flex; align-items: center; gap: 10px; }
        .btn-scan-besar:hover { background: #1565c0; transform: translateY(-2px); }
        #reader { width: 100%; max-width: 400px; margin: 15px auto 0; border-radius: 12px; overflow: hidden; display: none; }
        
        .info-alat { display: none; background: #e8f5e9; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #4caf50; }
        .info-alat h4 { color: #2e7d32; margin-bottom: 5px; font-weight: 600; }
        .info-alat p { font-size: 14px; color: #388e3c; font-weight: 500; }

        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-size: 14px; font-weight: 600; color: var(--text-dark); }
        .form-group input, .form-group select { width: 100%; padding: 12px 15px; border: 1px solid #c8e6c9; border-radius: 8px; font-family: 'Lora', serif; font-size: 14px; outline: none; transition: 0.3s; font-weight: 500; }
        .form-group input:focus, .form-group select:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(129, 199, 132, 0.2); }
        
        .btn { padding: 14px 24px; border: none; border-radius: 8px; font-family: 'Lora', serif; font-weight: 600; cursor: pointer; transition: 0.3s; font-size: 15px; width: 100%; }
        .btn-simpan { background: var(--primary); color: white; }
        .btn-simpan:hover { background: #66bb6a; transform: translateY(-2px); box-shadow: 0 4px 10px rgba(102, 187, 106, 0.3); }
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
        <a href="tambah_alat.php" class="<?= basename($_SERVER['PHP_SELF']) == 'tambah_alat.php' ? 'active' : '' ?>">Tambah Alat</a>
        <a href="tambah_user.php" class="<?= basename($_SERVER['PHP_SELF']) == 'tambah_user.php' ? 'active' : '' ?>">Tambah User</a>
        <a href="cetak_barcode.php" class="<?= basename($_SERVER['PHP_SELF']) == 'cetak_barcode.php' ? 'active' : '' ?>">Cetak Barcode</a>
    </div>
    <div class="user-panel">
        <div class="user-name">Login sebagai,<br><b><?= $_SESSION['admin']; ?></b></div>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</div>

<div class="main-content">
    <h2 class="page-title">Form Peminjaman Alat</h2>
    
    <div class="card">
        <!-- KOTAK HIJAU DIHAPUS, GANTI PAKAI SCRIPT PHP BUAT SWEETALERT -->
        <?php if ($pesan != ''): ?>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        icon: '<?= $tipe_pesan ?>',
                        title: '<?= $tipe_pesan == 'success' ? 'Berhasil!' : 'Gagal!' ?>',
                        text: '<?= $pesan ?>',
                        confirmButtonColor: '<?= $tipe_pesan == 'success' ? '#81c784' : '#ef5350' ?>',
                        confirmButtonText: 'Tutup'
                    });
                });
            </script>
        <?php endif; ?>

        <div class="scan-area">
            <p style="margin-bottom: 15px; color: #666; font-size: 14px;">Scan barcode unit alat (LPT-01, CRM-01, dll).</p>
            <button type="button" id="btn-scan" class="btn-scan-besar" onclick="bukaKamera()">📷 Buka Kamera Scan</button>
            <div id="reader"></div>
        </div>

        <form method="POST">
            <div class="form-group">
                <label>Pilih Peminjam (Siswa)</label>
                <select name="id_user" required>
                    <option value="">-- Pilih Siswa --</option>
                    <?php
                    $users = mysqli_query($koneksi, "SELECT * FROM users WHERE role='peminjam'");
                    while($u = mysqli_fetch_assoc($users)){
                        echo "<option value='".$u['id_user']."'>".$u['nama_lengkap']."</option>";
                    }
                    ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Pilih Unit Alat (Bisa dari Scan atau Manual)</label>
                <select name="id_alat" id="id_alat_select" required onchange="tampilkanInfoAlat()">
                    <option value="">-- Pilih Unit Alat --</option>
                    <?php
                    $query_alat = "SELECT u.id_alat, u.barcode, u.kode_unit, u.status, a.nama_alat 
                                   FROM unit_alat u 
                                   JOIN alat a ON u.id_alat = a.id_alat 
                                   WHERE u.status = 'tersedia'
                                   ORDER BY u.barcode ASC";
                    $alat = mysqli_query($koneksi, $query_alat);
                    
                    while($a = mysqli_fetch_assoc($alat)){
                        echo "<option value='".$a['id_alat']."' data-nama='".$a['nama_alat']."' data-kode='".$a['barcode']."'>";
                        echo $a['barcode'] . " - " . $a['nama_alat'];
                        echo "</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="info-alat" id="info_alat">
                <h4 id="info_nama">Nama Alat</h4>
                <p>Barcode yang dipilih: <span id="info_kode">-</span></p>
            </div>

            <div class="form-group">
                <label>Jumlah Pinjam</label>
                <input type="number" name="jumlah" min="1" value="1" required>
            </div>

            <button type="submit" name="pinjam" class="btn btn-simpan">Ajukan Peminjaman</button>
        </form>
    </div>
</div>

<script>
    // SCRIPT KAMERA
    let html5QrCode;
    let isScanning = false;

    function bukaKamera() {
        const reader = document.getElementById('reader');
        if (isScanning) {
            html5QrCode.stop().then(() => { reader.style.display = 'none'; isScanning = false; });
            return;
        }
        reader.style.display = 'block';
        html5QrCode = new Html5Qrcode("reader");
        isScanning = true;

        html5QrCode.start(
            { facingMode: "environment" }, 
            { fps: 10, qrbox: { width: 250, height: 150 } },
            (decodedText) => {
                cariAlat(decodedText);
                html5QrCode.stop().then(() => { reader.style.display = 'none'; isScanning = false; });
            },
            (error) => { }
        ).catch(err => {
            alert("Gagal buka kamera.");
            isScanning = false;
            reader.style.display = 'none';
        });
    }

    function cariAlat(barcode) {
        fetch('proses_scan.php?barcode=' + barcode)
            .then(response => response.json())
            .then(data => {
                if(data.status === 'sukses') {
                    document.getElementById('id_alat_select').value = data.data.id_alat;
                    tampilkanInfoAlat();
                } else {
                    // Pake SweetAlert buat error scan
                    Swal.fire({
                        icon: 'error',
                        title: 'Barcode Tidak Ditemukan',
                        text: 'Unit alat tidak dikenali atau sedang tidak tersedia.',
                        confirmButtonColor: '#ef5350'
                    });
                }
            })
            .catch(err => console.error(err));
    }

    function tampilkanInfoAlat() {
        const select = document.getElementById('id_alat_select');
        const selectedOption = select.options[select.selectedIndex];

        if (select.value !== "") {
            document.getElementById('info_nama').innerText = selectedOption.getAttribute('data-nama');
            document.getElementById('info_kode').innerText = selectedOption.getAttribute('data-kode');
            document.getElementById('info_alat').style.display = 'block';
        } else {
            document.getElementById('info_alat').style.display = 'none';
        }
    }
</script>

</body>
</html>