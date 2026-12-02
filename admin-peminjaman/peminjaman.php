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
    $id_unit = $_POST['id_unit']; 
    $jumlah = $_POST['jumlah'];
    $tgl_pinjam = date('Y-m-d');
    $tgl_kembali = date('Y-m-d', strtotime('+3 days'));

    if(empty($id_unit)) {
        $pesan = "Gagal: Silakan pilih unit alat terlebih dahulu!";
        $tipe_pesan = "error";
    } else {
        // Ambil id_alat dari unit_alat yang dipilih
        $q_unit = mysqli_query($koneksi, "SELECT id_alat FROM unit_alat WHERE id_unit = '$id_unit'");
        $d_unit = mysqli_fetch_assoc($q_unit);
        $id_alat = $d_unit['id_alat'];

        // Jalankan Stored Procedure dengan multi_query untuk mencegah out of sync
        $query = "CALL sp_ajukan_peminjaman($id_user, $id_alat, $jumlah, '$tgl_pinjam', '$tgl_kembali')";
        
        if (mysqli_multi_query($koneksi, $query)) {
            // Bersihkan buffer result dari stored procedure
            do {
                if ($result = mysqli_store_result($koneksi)) {
                    mysqli_free_result($result);
                }
            } while (mysqli_more_results($koneksi) && mysqli_next_result($koneksi));

            // Update status unit fisik menjadi dipinjam
            mysqli_query($koneksi, "UPDATE unit_alat SET status = 'dipinjam' WHERE id_unit = '$id_unit'");
            
            $pesan = "Peminjaman berhasil diajukan dan unit berhasil dipilih!";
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
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { --bg-color: #f4f9f4; --primary: #81c784; --text-dark: #2f4f4f; --text-light: #6b8e8e; --white: #ffffff; --sidebar-bg: #ffffff; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Lora', serif; background: var(--bg-color); color: var(--text-dark); display: flex; min-height: 100vh; }
        
        .sidebar { width: 260px; background: var(--sidebar-bg); border-right: 2px solid #e8f5e9; display: flex; flex-direction: column; position: fixed; height: 100vh; box-shadow: 4px 0 20px rgba(0,0,0,0.02); z-index: 100; }
        .sidebar .brand { padding: 35px 20px; font-family: 'Playfair Display', serif; font-weight: 700; font-size: 24px; color: var(--primary); text-align: center; border-bottom: 1px solid #f1f8e9; letter-spacing: 0.5px; line-height: 1.3; white-space: normal; }
        .sidebar .menu { flex: 1; padding: 20px 15px; display: flex; flex-direction: column; gap: 10px; overflow-y: auto; }
        .sidebar .menu a { display: block; padding: 12px 20px; text-decoration: none; color: var(--text-light); font-size: 14px; font-weight: 500; border-radius: 10px; transition: all 0.3s ease; white-space: nowrap; font-family: 'Lora', serif; }
        .sidebar .menu a:hover { background: #f1f8e9; color: var(--text-dark); }
        .sidebar .menu a.active { background: var(--primary); color: white; box-shadow: 0 4px 10px rgba(129, 199, 132, 0.3); }
        .sidebar .user-panel { padding: 20px; border-top: 1px solid #f1f8e9; }
        .sidebar .user-panel a.logout { color: #d32f2f; text-decoration: none; font-weight: 600; font-size: 14px; display: block; text-align: center; background: #ffebee; padding: 8px; border-radius: 6px; }

        .main-content { margin-left: 260px; flex: 1; padding: 40px; width: calc(100% - 260px); }
        .page-title { font-family: 'Playfair Display', serif; font-weight: 700; margin-bottom: 25px; color: var(--text-dark); font-size: 28px; }
        
        .card { background: var(--white); border-radius: 16px; box-shadow: 0 8px 30px rgba(0,0,0,0.04); border: 1px solid #e8f5e9; padding: 30px; max-width: 700px; margin: 0 auto; }
        
        .scanner-box { background: #e8f5e9; border: 2px solid #81c784; border-radius: 12px; padding: 20px; text-align: center; margin-bottom: 20px; }
        .scanner-box p { font-size: 14px; color: #388e3c; font-weight: 600; margin-bottom: 10px; }
        .scanner-box input { width: 100%; padding: 15px; border: 2px solid #c8e6c9; border-radius: 8px; font-size: 20px; font-family: monospace; text-align: center; outline: none; text-transform: uppercase; }
        .scanner-box input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(129, 199, 132, 0.3); }
        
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
        <a href="dashboard.php">Daftar Peminjaman</a>
        <a href="alat.php">Data Alat</a>
        <a href="user.php">Data User</a>
        <a href="peminjaman.php" class="active">Pinjam Alat (Scan)</a>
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
    <h2 class="page-title">Form Peminjaman Alat</h2>
    
    <div class="card">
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

        <!-- KOTAK SCANNER USB -->
        <div class="scanner-box">
            <p>📠 Tembak Barcode Pakai Mesin Scanner</p>
            <input type="text" id="scanner_input" placeholder="Arahkan mesin ke barcode..." autofocus autocomplete="off">
        </div>

        <p style="text-align: center; margin-bottom: 20px; color: #888;">--- ATAU ---</p>

        <div class="scan-area">
            <p style="margin-bottom: 15px; color: #666; font-size: 14px;">Scan pakai Kamera Webcam/HP (MIN-001, LPT-01, dll).</p>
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
                <select name="id_unit" id="id_unit_select" required onchange="tampilkanInfoAlat()">
                    <option value="">-- Pilih Unit Alat --</option>
                    <?php
                    $query_alat = "SELECT u.id_unit, u.kode_unit, u.status, a.nama_alat 
                                   FROM unit_alat u 
                                   JOIN alat a ON u.id_alat = a.id_alat 
                                   WHERE u.status = 'tersedia'
                                   ORDER BY u.kode_unit ASC";
                    $alat = mysqli_query($koneksi, $query_alat);
                    
                    while($a = mysqli_fetch_assoc($alat)){
                        echo "<option value='".$a['id_unit']."' data-nama='".$a['nama_alat']."' data-kode='".$a['kode_unit']."'>";
                        echo $a['kode_unit'] . " - " . $a['nama_alat'];
                        echo "</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="info-alat" id="info_alat">
                <h4 id="info_nama">Nama Alat</h4>
                <p>Kode Unit yang dipilih: <span id="info_kode">-</span></p>
            </div>

            <div class="form-group">
                <label>Jumlah Pinjam</label>
                <input type="number" name="jumlah" min="1" value="1" required>
            </div>

            <!-- Keterangan Masa Tenggang & Denda -->
            <div style="background: #fff8e1; border-left: 4px solid #ffb300; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 13px; color: #8d6e63; line-height: 1.5;">
                <b>⚠️ Catatan Masa Tenggang & Denda:</b><br>
                Batas waktu peminjaman adalah <b>3 hari</b> dari tanggal pinjam. Keterlambatan pengembalian akan dikenakan denda otomatis sebesar <b>Rp 2.000 per hari</b>.
            </div>

            <button type="submit" name="pinjam" class="btn btn-simpan">Ajukan Peminjaman</button>
        </form>
    </div>
</div>

<script>
    const scannerInput = document.getElementById('scanner_input');
    
    scannerInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            let inputScan = scannerInput.value.trim();
            if(inputScan != '') {
                cariAlat(inputScan);
                scannerInput.value = '';
            }
        }
    });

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
            Swal.fire('Gagal', 'Kamera tidak bisa dibuka. Pastikan pakai localhost.', 'error');
            isScanning = false;
            reader.style.display = 'none';
        });
    }

    function cariAlat(inputScan) {
        const select = document.getElementById('id_unit_select');
        let found = false;
        let cleanInput = inputScan.trim().toUpperCase();

        for (let i = 0; i < select.options.length; i++) {
            let option = select.options[i];
            let kodeData = option.getAttribute('data-kode'); 
            
            if (kodeData) {
                let cleanKodeData = kodeData.trim().toUpperCase();

                if (cleanKodeData === cleanInput || cleanKodeData.startsWith(cleanInput + '-')) {
                    select.value = option.value;
                    tampilkanInfoAlat();
                    found = true;
                    
                    Swal.fire({
                        icon: 'success',
                        title: 'Terdeteksi Otomatis!',
                        text: kodeData + ' - ' + option.getAttribute('data-nama'),
                        timer: 1500,
                        showConfirmButton: false
                    });
                    break;
                }
            }
        }

        if (!found) {
            Swal.fire({
                icon: 'error',
                title: 'Barcode Tidak Ditemukan',
                text: 'Unit alat "' + inputScan + '" tidak dikenali atau sedang tidak tersedia.',
                confirmButtonColor: '#ef5350'
            });
        }
    }

    function tampilkanInfoAlat() {
        const select = document.getElementById('id_unit_select');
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