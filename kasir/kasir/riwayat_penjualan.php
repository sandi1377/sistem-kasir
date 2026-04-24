<?php
session_start();
include "../config/koneksi.php";

if(!isset($_SESSION['id_user']) || $_SESSION['id_level'] != 2){
    header("Location: ../login.php");
    exit;
}

$id_user = $_SESSION['id_user'];

// Ambil riwayat penjualan kasir tanpa diskon
$riwayat = $conn->query("
    SELECT pd.*, b.nama_barang, p.tgl_jual AS tanggal
    FROM penjualan_detail pd
    JOIN barang b ON pd.barang_id = b.id_barang
    JOIN penjualan p ON pd.penjualan_id = p.idpenjualan
    WHERE p.id_user = $id_user
    ORDER BY p.tgl_jual DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Riwayat Penjualan</title>
</head>
<body>
<h2>Riwayat Penjualan</h2>
<p><a href="dashboard_kasir.php">Kembali ke Dashboard</a></p>

<table border="1" cellpadding="5">
<tr>
    <th>Tanggal</th>
    <th>Barang</th>
    <th>Qty</th>
    <th>Total Harga</th>
</tr>
<?php while($r = $riwayat->fetch_assoc()){ 
    $total_harga = $r['harga_jual'] * $r['qty'];
?>
<tr>
    <td><?= $r['tanggal']; ?></td>
    <td><?= $r['nama_barang']; ?></td>
    <td><?= $r['qty']; ?></td>
    <td><?= number_format($total_harga,2); ?></td>
</tr>
<?php } ?>
</table>
</body>
</html>