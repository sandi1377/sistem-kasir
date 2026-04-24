<?php
session_start();
include "../config/koneksi.php";

// Ambil ID toko dari parameter atau dari session
$id_toko = (int)($_GET['id_toko'] ?? ($_SESSION['id_toko'] ?? 0));
$id_perusahaan = (int)($_SESSION['id_perusahaan'] ?? 0);

// Siapkan filter dasar
$where = "WHERE id_perusahaan = $id_perusahaan AND status = 'aktif'";

// Filter hanya barang milik toko login
if ($id_toko > 0) {
    $where .= " AND id_toko = $id_toko";
}

if ($id_perusahaan === 0) {
    exit("<option value=''>Data perusahaan tidak ditemukan</option>");
}

// Jalankan query
$sql = "SELECT id_barang, nama_barang FROM barang $where ORDER BY nama_barang ASC";
$result = $conn->query($sql);

// Buat output opsi dropdown
$options = "<option value=''>-- Pilih Barang --</option>";
while ($b = $result->fetch_assoc()) {
    $options .= "<option value='{$b['id_barang']}'>{$b['nama_barang']}</option>";
}

// Tampilkan hasil
echo $options;
?>