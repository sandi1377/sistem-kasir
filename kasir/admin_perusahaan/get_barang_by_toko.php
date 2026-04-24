<?php
session_start();
include "../config/koneksi.php";

$id_toko = (int)($_GET['id_toko'] ?? 0);
$id_supplier = (int)($_GET['id_supplier'] ?? 0);
$id_perusahaan = (int)($_SESSION['id_perusahaan'] ?? 0);

$where = "WHERE id_perusahaan = $id_perusahaan AND status = 'aktif'";

if ($id_toko > 0) {
    $where .= " AND id_toko = $id_toko";
}

$sql = "SELECT id_barang, nama_barang FROM barang $where ORDER BY nama_barang ASC";
$result = $conn->query($sql);

$options = "<option value=''>-- Pilih Barang --</option>";
while ($b = $result->fetch_assoc()) {
    $options .= "<option value='{$b['id_barang']}'>{$b['nama_barang']}</option>";
}
echo $options;
?>