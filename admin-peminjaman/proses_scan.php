<?php
include 'koneksi.php';

$barcode = isset($_GET['barcode']) ? $_GET['barcode'] : '';

if ($barcode != '') {
    $query = "SELECT id_alat, kode_alat, nama_alat, barcode, stok AS stok_tersedia 
              FROM alat 
              WHERE barcode = '$barcode' OR kode_alat = '$barcode' LIMIT 1";
    $result = mysqli_query($koneksi, $query);
    
    if (mysqli_num_rows($result) > 0) {
        $data = mysqli_fetch_assoc($result);
        echo json_encode([
            'status' => 'sukses',
            'data' => [
                'id_alat' => $data['id_alat'],
                'kode_alat' => $data['kode_alat'],
                'nama_alat' => $data['nama_alat'],
                'stok_tersedia' => $data['stok_tersedia'],
                'barcode' => $data['barcode']
            ]
        ]);
        exit;
    }
}

echo json_encode(['status' => 'gagal']);
?>