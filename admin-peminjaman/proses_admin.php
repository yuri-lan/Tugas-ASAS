<?php
session_start();
include 'koneksi.php';

// Proteksi kalau belum login
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

$id_admin = $_SESSION['id_user'];
$aksi = isset($_GET['aksi']) ? $_GET['aksi'] : '';
$id_peminjaman = isset($_GET['id']) ? $_GET['id'] : '';

if ($aksi == 'setujui' && $id_peminjaman != '') {
    // Memanggil Stored Procedure yang udah kita bikin di Tugas 5
    $query = "CALL sp_setujui_peminjaman($id_peminjaman, $id_admin)";
    
    if (mysqli_query($koneksi, $query)) {
        header("Location: dashboard.php?msg=disetujui");
    } else {
        // Kalau gagal (misal stok kurang), tangkap errornya
        $error = mysqli_error($koneksi);
        header("Location: dashboard.php?msg=error&err=" . urlencode($error));
    }
    exit;

} elseif ($aksi == 'tolak' && $id_peminjaman != '') {
    // Catatan penolakan statis, atau bisa dikembangkan pakai form input nanti
    $catatan = "Ditolak oleh Admin";
    
    // Memanggil Stored Procedure Tugas 5
    $query = "CALL sp_tolak_peminjaman($id_peminjaman, $id_admin, '$catatan')";
    
    if (mysqli_query($koneksi, $query)) {
        header("Location: dashboard.php?msg=ditolak");
    } else {
        $error = mysqli_error($koneksi);
        header("Location: dashboard.php?msg=error&err=" . urlencode($error));
    }
    exit;
    
} else {
    header("Location: dashboard.php");
    exit;
}
?>