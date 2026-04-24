<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['id_user']) || $_SESSION['id_level'] != 4) {
    header("Location: ../login.php");
    exit;
}

$id_toko = (int)$_SESSION['id_toko'];
$id_perusahaan = (int)$_SESSION['id_perusahaan'];
$id = (int)($_GET['idpenjualan'] ?? 0);

$qInfo = $conn->query("
    SELECT p.nama_perusahaan, t.nama_toko, t.alamat_toko
    FROM perusahaan p
    JOIN toko t ON p.id_perusahaan = t.id_perusahaan
    WHERE p.id_perusahaan='$id_perusahaan' AND t.id_toko='$id_toko'
");
$info = $qInfo->fetch_assoc();

$qT = $conn->query("SELECT * FROM penjualan WHERE idpenjualan=$id");
$t = $qT->fetch_assoc();

if (!$t) {
    die('Transaksi tidak ditemukan.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Cetak Struk</title>
<style>
body{font-family:monospace;font-size:12px;width:7cm;margin:0 auto;}
hr{border:none;border-top:1px dashed #000;margin:4px 0;}
table{width:100%;font-size:12px;}
td,th{padding:2px;}
td:nth-child(1){text-align:left;}
td:nth-child(2),td:nth-child(3),td:nth-child(4){text-align:right;}
</style>
</head>
<body onload="window.print();setTimeout(()=>window.location.href='input_penjualan.php', 1500);">

<div style="text-align:center;">
    <div style="font-size:11px;line-height:1.4;">
        <?= strtoupper($info['nama_toko']) ?><br>
        <?= strtoupper($info['nama_perusahaan']) ?><br>
        <?= strtoupper($info['alamat_toko']) ?><br>
    </div>
</div>

<hr>
<table>
<tr><td>Bon</td><td style="text-align:right;"><?= $t['no_faktur'] ?: $t['idpenjualan'] ?></td></tr>
<tr><td>Kasir</td><td style="text-align:right;"><?= $_SESSION['nama_user'] ?? '-' ?></td></tr>
</table>

<hr>
<table>
<?php
$qd = $conn->query("SELECT * FROM penjualan_detail WHERE penjualan_id=".$t['idpenjualan']);
while($d = $qd->fetch_assoc()):
    $sub = ($d['harga_jual']*$d['qty'])*(1-$d['diskon']/100);
?>
<tr>
    <td><?= strtoupper($d['nama_barang']) ?></td>
    <td><?= $d['qty'] ?></td>
    <td><?= number_format($d['harga_jual'],0,",",".") ?></td>
    <td><?= number_format($sub,0,",",".") ?></td>
</tr>
<?php endwhile; ?>
</table>

<hr>
<table>
<tr><td>Total</td><td style="text-align:right;" colspan="3"><?= number_format($t['Total'],0,",",".") ?></td></tr>
<tr><td>Tunai</td><td style="text-align:right;" colspan="3"><?= number_format($t['bayar'],0,",",".") ?></td></tr>
<tr><td>Kembalian</td><td style="text-align:right;" colspan="3"><?= number_format($t['kembali'],0,",",".") ?></td></tr>
<tr><td>PPN (10%)</td><td style="text-align:right;" colspan="3"><?= number_format(($t['Total']*10/100),0,",",".") ?></td></tr>
</table>

<hr>
<div style="text-align:left;">
    Tgl: <?= $t['tgl_jual']." ".$t['jam'] ?> V.2025.1.0
</div>
<p style="margin-top:5px;">Terima kasih sudah berbelanja<br>
=== Struk Sah Tanpa Tanda Tangan ===</p>

</body>
</html>