<?php
$host = "localhost";
$user = "root";
$pass = ""; // Biasanya kosong kalau di XAMPP/Laragon
$db   = "db_peminjaman_alat";

$koneksi = mysqli_connect($host, $user, $pass, $db);

if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
?>