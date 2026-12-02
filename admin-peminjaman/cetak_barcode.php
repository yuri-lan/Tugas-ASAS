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
    <title>Cetak Label Barcode (Per Unit) - Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@400;500;600&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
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
        
        /* TOOLBAR */
        .toolbar { background: var(--white); padding: 20px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.02); margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; border: 1px solid #e8f5e9;}
        .form-group-inline { display: flex; align-items: center; gap: 10px; }
        .form-group-inline label { font-size: 14px; font-weight: 600; color: var(--text-dark); }
        .form-group-inline select { padding: 10px 15px; border: 1px solid #c8e6c9; border-radius: 8px; font-family: 'Lora', serif; font-size: 14px; outline: none; font-weight: 500; }
        .btn-print { background: #1976d2; color: white; padding: 10px 20px; border: none; border-radius: 8px; font-family: 'Lora', serif; font-weight: 600; cursor: pointer; transition: 0.3s; display: flex; align-items: center; gap: 8px; }
        .btn-print:hover { background: #1565c0; transform: translateY(-2px); box-shadow: 0 4px 10px rgba(25, 118, 210, 0.3); }

        /* GRID BARCODE */
        .barcode-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px; }
        .barcode-card { background: var(--white); border: 2px solid #e8f5e9; border-radius: 12px; padding: 20px; text-align: center; box-shadow: 0 4px 15px rgba(0,0,0,0.02); position: relative; transition: all 0.3s; cursor: pointer; }
        .barcode-card.selected { border-color: var(--primary); background: #f8fbf8; box-shadow: 0 4px 15px rgba(129, 199, 132, 0.2); }
        .barcode-card input[type="checkbox"] { position: absolute; top: 15px; right: 15px; width: 20px; height: 20px; cursor: pointer; accent-color: var(--primary); }
        .barcode-card h4 { font-size: 15px; margin-bottom: 2px; color: var(--text-dark); font-weight: 600;}
        .barcode-card p { font-size: 12px; color: var(--text-light); margin-bottom: 10px; }
        .barcode-card svg { max-width: 100%; height: auto; margin: 0 auto; display: block; pointer-events: none; }
        
        /* PRINT MEDIA */
        @media print {
            @page { margin: 15mm; }
            body { background: white; }
            .sidebar, .toolbar, .page-title, .instruksi-print, .header-area { display: none !important; }
            .main-content { margin-left: 0; padding: 0; width: 100%; }
            .barcode-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; }
            .barcode-card { border: 1px solid #000 !important; box-shadow: none !important; padding: 10px; display: none; margin: 0; }
            .barcode-card.print-this { display: block !important; }
            .barcode-card input[type="checkbox"] { display: none; }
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
    <div class="header-area">
        <h2 class="page-title" style="margin-bottom: 0;">Cetak Label Barcode (Per Unit)</h2>
    </div>
    
    <!-- TOOLBAR -->
    <div class="toolbar">
        <div class="form-group-inline">
            <label>Filter Kategori:</label>
            <select id="filter_kategori" onchange="filterKategori()">
                <option value="semua">-- Tampilkan Semua --</option>
                <?php
                $kat = mysqli_query($koneksi, "SELECT * FROM kategori");
                while($k = mysqli_fetch_assoc($kat)){
                    echo "<option value='".$k['nama_kategori']."'>".$k['nama_kategori']."</option>";
                }
                ?>
            </select>
            <button type="button" onclick="pilihSemua()" style="padding: 10px; border-radius: 8px; border: 1px solid #c8e6c9; background: white; cursor: pointer; font-family: 'Lora';">Pilih Semua</button>
        </div>

        <button class="btn-print" onclick="cetakTerpilih()">🖨️ Cetak yang Dipilih</button>
    </div>
    
    <p class="instruksi-print" style="margin-bottom: 25px; color: #666; font-size: 14px;">Centang label yang ingin dicetak. Label yang tidak dicentang tidak akan muncul di hasil print.</p>

    <div class="barcode-grid" id="grid_container">
        <?php
        // DIPERBAIKI: Mengambil langsung dari u.kode_unit
        $query = "SELECT u.kode_unit, a.nama_alat, k.nama_kategori 
                  FROM unit_alat u 
                  JOIN alat a ON u.id_alat = a.id_alat 
                  JOIN kategori k ON a.id_kategori = k.id_kategori 
                  ORDER BY a.nama_alat, u.kode_unit ASC";
        $result = mysqli_query($koneksi, $query);

        while ($row = mysqli_fetch_assoc($result)) {
            $barcode_value = $row['kode_unit'];
            $svg_id = "barcode_" . preg_replace('/[^a-zA-Z0-9]/', '_', $row['kode_unit']); 
            
            echo "<label class='barcode-card' data-kategori='" . $row['nama_kategori'] . "' onclick='toggleCard(this)'>";
            echo "<input type='checkbox' class='checkbox-print' onchange='updateCard(this)'>";
            echo "<h4>" . $row['nama_alat'] . "</h4>";
            echo "<p>" . $row['kode_unit'] . "</p>";
            echo "<svg class='barcode-svg' id='" . $svg_id . "'></svg>";
            echo "</label>";
            
            echo "<script>";
            echo "JsBarcode('#" . $svg_id . "', '" . $barcode_value . "', {";
            echo "format: 'CODE128', width: 1.5, height: 40, displayValue: true, fontSize: 12, margin: 5";
            echo "});";
            echo "</script>";
        }
        ?>
    </div>
</div>

<script>
    function toggleCard(labelElement) {
        const checkbox = labelElement.querySelector('input[type="checkbox"]');
        if (event.target !== checkbox) {
            checkbox.checked = !checkbox.checked;
        }
        updateCard(checkbox);
    }

    function updateCard(checkbox) {
        const card = checkbox.closest('.barcode-card');
        if (checkbox.checked) {
            card.classList.add('selected');
        } else {
            card.classList.remove('selected');
        }
    }

    function filterKategori() {
        const filter = document.getElementById('filter_kategori').value;
        const cards = document.querySelectorAll('.barcode-card');

        cards.forEach(card => {
            const kategori = card.getAttribute('data-kategori');
            if (filter === 'semua' || kategori === filter) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
    }

    function pilihSemua() {
        const cards = document.querySelectorAll('.barcode-card');
        cards.forEach(card => {
            if (card.style.display !== 'none') {
                const cb = card.querySelector('input[type="checkbox"]');
                cb.checked = true;
                updateCard(cb);
            }
        });
    }

    function cetakTerpilih() {
        const cards = document.querySelectorAll('.barcode-card');
        let adaYangDipilih = false;

        cards.forEach(card => {
            const checkbox = card.querySelector('input[type="checkbox"]');
            if (checkbox.checked) {
                card.classList.add('print-this'); 
                adaYangDipilih = true;
            } else {
                card.classList.remove('print-this');
            }
        });

        if (adaYangDipilih) {
            window.print();
        } else {
            alert("Pilih minimal satu label barcode dulu ya!");
        }
    }
</script>

</body>
</html>