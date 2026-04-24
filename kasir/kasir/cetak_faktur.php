<?php
session_start();
include "../config/koneksi.php";

if(!isset($_SESSION['id_user'])){
    exit('Tidak ada akses');
}

$idpenjualan = $_GET['id'] ?? 0;

// Ambil data master
$sql = $conn->query("SELECT * FROM penjualan WHERE idpenjualan='$idpenjualan'");
$data = $sql->fetch_assoc();

// Ambil data detail
$detail = $conn->query("SELECT * FROM penjualan_detail WHERE penjualan_id='$idpenjualan'");
?>
<h2>Faktur Penjualan</h2>
<p>No Faktur: <?= $data['idpenjualan'] ?></p>
<p>Nama Pelanggan: <?= $data['nama_pelanggan'] ?></p>
<p>Alamat: <?= $data['alamat'] ?></p>
<p>Tanggal: <?= $data['tgl_jual'].' '.$data['jam'] ?></p>

<table border="1">
    <tr>
        <th>Nama Barang</th>
        <th>Qty</th>
        <th>Harga Jual</th>
        <th>Subtotal</th>
    </tr>
    <?php while($d = $detail->fetch_assoc()): ?>
    <tr>
        <td><?= $d['nama_barang'] ?></td>
        <td><?= $d['qty'] ?></td>
        <td>Rp <?= number_format($d['harga_jual']) ?></td>
        <td>Rp <?= number_format($d['harga_jual'] * $d['qty']) ?></td>
    </tr>
    <?php endwhile; ?>
</table>
<p><strong>Total: Rp <?= number_format($data['total']) ?></strong></p>
<script>window.print();</script>