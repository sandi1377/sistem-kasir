<?php
session_start();
include "../config/koneksi.php";

$id_user = $_SESSION['id_user'] ?? 0;
$id_toko = $_SESSION['id_toko'] ?? 0;

$keyword = trim($_POST['barcode'] ?? ''); // bisa barcode / nama

if ($keyword != '' && $id_toko > 0) {
    // Cari barang: cocok barcode atau nama (LIKE)
    $keywordEsc = $conn->real_escape_string($keyword);
    $res = $conn->query("
        SELECT id_barang, nama_barang, harga_jual, stok 
        FROM barang 
        WHERE id_toko=$id_toko 
          AND (barcode='$keywordEsc' OR nama_barang LIKE '%$keywordEsc%')
        LIMIT 1
    ");

    if ($res && $res->num_rows > 0) {
        $b = $res->fetch_assoc();

        // 🔹 Tambahan baru: cek stok kosong
        if ((int)$b['stok'] <= 0) {
            echo json_encode([
                'success' => false,
                'message' => "Stok belum tersedia untuk barang: {$b['nama_barang']}"
            ]);
            exit;
        }

        // Kalau stok tersedia, kirim data ke AJAX
        echo json_encode([
            'success'    => true,
            'id_barang'  => (int)$b['id_barang'],
            'nama'       => $b['nama_barang'],
            'harga'      => (float)$b['harga_jual'], // angka murni
            'stok'       => (int)$b['stok']
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Barang tidak ditemukan']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Data tidak valid']);
}
?>