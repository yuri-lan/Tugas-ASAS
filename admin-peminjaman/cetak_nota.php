<?php
session_start();
include 'koneksi.php';

if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit;
}

$id_peminjaman = $_GET['id'];

$query = mysqli_query($koneksi, "SELECT p.*, u.nama_lengkap, a.nama_alat 
                                 FROM peminjaman p 
                                 JOIN users u ON p.id_user = u.id_user 
                                 JOIN alat a ON p.id_alat = a.id_alat 
                                 WHERE p.id_peminjaman = '$id_peminjaman'");
$data = mysqli_fetch_assoc($query);

if (!$data) {
    echo "Data peminjaman tidak ditemukan!";
    exit;
}

$tgl_pinjam_raw = isset($data['tgl_pinjam']) ? $data['tgl_pinjam'] : (isset($data['tanggal_pinjam']) ? $data['tanggal_pinjam'] : date('Y-m-d'));
$tgl_pinjam = date('d/m/Y', strtotime($tgl_pinjam_raw));

$tgl_kembali_raw = isset($data['tgl_kembali']) ? $data['tgl_kembali'] : (isset($data['tanggal_kembali']) ? $data['tanggal_kembali'] : '');
if (empty($tgl_kembali_raw) || $tgl_kembali_raw == $tgl_pinjam_raw) {
    $tgl_kembali = date('d/m/Y', strtotime($tgl_pinjam_raw . ' +3 days'));
} else {
    $tgl_kembali = date('d/m/Y', strtotime($tgl_kembali_raw));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk Peminjaman #<?= $data['id_peminjaman']; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Courier+Prime:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Courier Prime', monospace; background: #f4f9f4; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .receipt { background: #ffffff; width: 380px; padding: 30px 25px; border-radius: 8px; box-shadow: 0 4px 25px rgba(0,0,0,0.08); border: 1px dashed #78909c; position: relative; }
        .receipt h3 { text-align: center; font-size: 18px; margin-bottom: 5px; font-weight: 700; letter-spacing: 1px; color: #263238; }
        .receipt .subtitle { text-align: center; font-size: 11px; margin-bottom: 20px; color: #607d8b; text-transform: uppercase; letter-spacing: 0.5px; }
        .divider { border-top: 1px dashed #78909c; margin: 15px 0; }
        
        /* Tabel penataan teks agar titik dua lurus sempurna */
        .receipt-table { width: 100%; font-size: 13px; color: #37474f; border-collapse: collapse; }
        .receipt-table td { padding: 4px 0; vertical-align: top; }
        .col-label { width: 38%; font-weight: bold; }
        .col-colon { width: 4%; text-align: center; }
        .col-value { width: 58%; text-align: left; }

        .footer-note { text-align: center; font-size: 11px; color: #546e7a; margin-top: 20px; line-height: 1.4; }
        
        .btn-container { text-align: center; margin-top: 25px; display: flex; gap: 10px; flex-direction: column; }
        .btn { padding: 12px; border: none; border-radius: 6px; font-family: 'Courier Prime', monospace; font-weight: bold; cursor: pointer; font-size: 13px; text-decoration: none; display: block; text-align: center; transition: 0.2s; }
        .btn-print { background: #81c784; color: white; }
        .btn-print:hover { background: #66bb6a; }
        .btn-back { background: #e0e0e0; color: #424242; }
        .btn-back:hover { background: #d6d6d6; }

        @media print {
            body { background: none; }
            .receipt { box-shadow: none; border: none; width: 100%; padding: 0; }
            .btn-container { display: none; }
        }
    </style>
</head>
<body>

<div class="receipt">
    <h3>INVENTARIS SEKOLAH</h3>
    <div class="subtitle">Struk Bukti Peminjaman Alat</div>
    
    <div class="divider"></div>
    
    <table class="receipt-table">
        <tr>
            <td class="col-label">No. Transaksi</td>
            <td class="col-colon">:</td>
            <td class="col-value">#<?= $data['id_peminjaman']; ?></td>
        </tr>
        <tr>
            <td class="col-label">Tanggal Pinjam</td>
            <td class="col-colon">:</td>
            <td class="col-value"><?= $tgl_pinjam; ?></td>
        </tr>
        <tr>
            <td class="col-label">Batas Kembali</td>
            <td class="col-colon">:</td>
            <td class="col-value"><?= $tgl_kembali; ?> (3 Hari)</td>
        </tr>
        <tr>
            <td class="col-label">Peminjam</td>
            <td class="col-colon">:</td>
            <td class="col-value"><?= $data['nama_lengkap']; ?></td>
        </tr>
        <tr>
            <td class="col-label">Nama Alat</td>
            <td class="col-colon">:</td>
            <td class="col-value"><?= $data['nama_alat']; ?></td>
        </tr>
        <tr>
            <td class="col-label">Jumlah</td>
            <td class="col-colon">:</td>
            <td class="col-value"><?= $data['jumlah']; ?> Unit</td>
        </tr>
        <tr>
            <td class="col-label">Status</td>
            <td class="col-colon">:</td>
            <td class="col-value"><b><?= strtoupper($data['status']); ?></b></td>
        </tr>
    </table>

    <div class="divider"></div>
    
    <div class="footer-note">
        Barang yang dipinjam wajib dikembalikan<br>
        dalam kondisi baik dan tepat waktu.<br>
        Denda keterlambatan: Rp 2.000 / hari.<br><br>
        <b>--- TERIMA KASIH ---</b>
    </div>

    <div class="btn-container">
        <button onclick="window.print()" class="btn btn-print">🖨️ Cetak / Print Struk</button>
        <a href="dashboard.php" class="btn btn-back">Kembali ke Dashboard</a>
    </div>
</div>

</body>
</html>