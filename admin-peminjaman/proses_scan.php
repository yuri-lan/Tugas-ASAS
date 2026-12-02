<?php
include 'koneksi.php';

// Tangkap barcode dari URL
$barcode = isset($_GET['barcode']) ? $_GET['barcode'] : '';

if ($barcode != '') {
    // Pake mysqli_real_escape_string biar aman dari karakter aneh di barcode
    $barcode_aman = mysqli_real_escape_string($koneksi, $barcode);
    
    // Cari di tabel unit_alat berdasarkan barcode
    $query = "SELECT u.id_alat, u.barcode, u.nama_alat, u.status, a.nama_alat 
              FROM unit_alat u 
              JOIN alat a ON u.id_alat = a.id_alat 
              WHERE u.barcode = '$barcode_aman' AND u.status = 'tersedia' LIMIT 1";
              
    $result = mysqli_query($koneksi, $query);
    
    if (mysqli_num_rows($result) > 0) {
        $data = mysqli_fetch_assoc($result);
        
        echo json_encode([
            'status' => 'sukses',
            'data' => [
                'id_alat' => $data['id_alat'],
                'barcode' => $data['barcode'],
                'nama_alat' => $data['nama_alat']
            ]
        ]);
        exit;
    }
}

echo json_encode(['status' => 'gagal']);
?>