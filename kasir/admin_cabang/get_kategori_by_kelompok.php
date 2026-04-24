<?php
require_once "../config/koneksi.php";

$id_kelompok = (int)($_GET['id_kelompok'] ?? 0);
$result = [];

if ($id_kelompok > 0) {
    $q = $conn->query("
        SELECT id_kategori, nama_kategori 
        FROM kategori 
        WHERE id_kelompok = $id_kelompok 
        ORDER BY nama_kategori ASC
    ");
    while ($row = $q->fetch_assoc()) {
        $result[] = $row;
    }
}

header('Content-Type: application/json');
echo json_encode($result);
?>
