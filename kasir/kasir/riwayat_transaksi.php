<?php
session_start();
include "../config/koneksi.php";

// Pastikan user login dan level admin cabang
if (!isset($_SESSION['id_user']) || $_SESSION['id_level'] != 2) {
    header("Location: ../login.php");
    exit;
}

$id_user = (int)$_SESSION['id_user'];
$id_toko       = (int)$_SESSION['id_toko'];
$id_perusahaan = (int)$_SESSION['id_perusahaan'];

// Ambil nama toko untuk ditampilkan
$qToko = $conn->query("SELECT nama_toko FROM toko WHERE id_toko = $id_toko LIMIT 1");
$nama_toko = ($qToko && $qToko->num_rows > 0) ? $qToko->fetch_assoc()['nama_toko'] : 'Cabang';

// Hapus transaksi
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];

    // hapus detail dulu
    $conn->query("DELETE FROM penjualan_detail WHERE penjualan_id=$id");
    $conn->query("DELETE FROM penjualan WHERE idpenjualan=$id AND id_toko=$id_toko AND id_user=$id_user");

    header("Location: riwayat_transaksi.php");
    exit;
}

// Ambil riwayat
$q = $conn->query("
    SELECT p.* 
    FROM penjualan p
    JOIN users u ON p.id_user = u.id_user
    WHERE p.id_toko = $id_toko
      AND p.id_user = $id_user
      AND u.id_level = 2
      AND DATE(p.tgl_jual) = CURDATE() -- hanya tampilkan transaksi hari ini
    ORDER BY p.tgl_jual DESC, p.jam DESC
");
$transaksi = [];
while ($row = $q->fetch_assoc()) {
    $transaksi[] = $row;
}

$qInfo = $conn->query("
    SELECT p.nama_perusahaan, t.nama_toko, t.alamat_toko
    FROM perusahaan p
    JOIN toko t ON p.id_perusahaan = t.id_perusahaan
    WHERE p.id_perusahaan='$id_perusahaan' AND t.id_toko='$id_toko'
");
$info = $qInfo->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Riwayat Transaksi - <?= htmlspecialchars($nama_toko) ?></title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<style>
:root {
    --primary: #ee4d2d;
    --primary-hover: #ff3b1e;
    --secondary: #1f2d3d;
    --light-bg: #f5f5f5;
    --card-bg: #ffffff;
    --text-primary: #333;
    --text-secondary: #555;
    --border-color: #e8e8e8;
    --success: #27ae60;
    --danger: #e74c3c;
    --warning: #f39c12;
    --info: #3498db;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background-color: var(--light-bg);
    color: var(--text-primary);
    line-height: 1.6;
}

.container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 15px;
}

/* Header Styles */
.admin-header {
    background: linear-gradient(to right, var(--primary), var(--primary-hover));
    color: white;
    padding: 15px 0;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    z-index: 1000;
}

.admin-header-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.admin-header h1 {
    font-size: 22px;
    font-weight: 600;
}

.admin-nav {
    display: flex;
    gap: 20px;
}

.admin-nav a {
    color: white;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 5px;
    padding: 5px 10px;
    border-radius: 4px;
    transition: background 0.3s;
}

.admin-nav a:hover {
    background: rgba(255, 255, 255, 0.2);
}

/* Main Content */
.main-content {
    padding: 100px 0 40px;
}

.page-title {
    margin-bottom: 20px;
    font-size: 24px;
    color: var(--secondary);
    display: flex;
    align-items: center;
    gap: 10px;
}

/* Card Styles */
.card {
    background: var(--card-bg);
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
    margin-bottom: 25px;
    overflow: hidden;
}

.card-header {
    padding: 15px 20px;
    border-bottom: 1px solid var(--border-color);
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: #f9f9f9;
}

.card-header h3 {
    font-size: 18px;
    color: var(--secondary);
    display: flex;
    align-items: center;
    gap: 8px;
}

.card-body {
    padding: 20px;
}

/* Button Styles */
.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 8px 12px;
    border: none;
    border-radius: 4px;
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s;
    text-decoration: none;
}

.btn-primary {
    background-color: var(--primary);
    color: white;
}

.btn-primary:hover {
    background-color: var(--primary-hover);
}

.btn-secondary {
    background-color: #6c757d;
    color: white;
}

.btn-secondary:hover {
    background-color: #5a6268;
}

.btn-success {
    background-color: var(--success);
    color: white;
}

.btn-success:hover {
    background-color: #2cc56f;
}

.btn-danger {
    background-color: var(--danger);
    color: white;
}

.btn-danger:hover {
    background-color: #c0392b;
}

.btn-info {
    background-color: var(--info);
    color: white;
}

.btn-info:hover {
    background-color: #2980b9;
}

.btn-sm {
    padding: 6px 10px;
    font-size: 12px;
}

/* Table Styles */
.table-responsive {
    overflow-x: auto;
    width: 100%;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 800px;
}

.data-table th {
    background-color: #f5f7fa;
    padding: 12px 8px;
    text-align: center;
    font-weight: 600;
    color: var(--secondary);
    border-bottom: 1px solid var(--border-color);
    font-size: 13px;
}

.data-table td {
    padding: 10px 8px;
    border-bottom: 1px solid var(--border-color);
    text-align: center;
    font-size: 13px;
}

.data-table tr:hover {
    background-color: #f9f9f9;
}

.data-table .detail-row {
    background-color: #fafafa;
}

/* Detail Table */
.detail-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
    margin-bottom: 10px;
}

.detail-table th {
    background-color: #f8f9fa;
    padding: 8px 6px;
    text-align: left;
    font-weight: 600;
    color: var(--secondary);
    border-bottom: 1px solid var(--border-color);
    font-size: 12px;
}

.detail-table td {
    padding: 6px;
    border-bottom: 1px solid var(--border-color);
    text-align: left;
    font-size: 12px;
}

.detail-table tr:last-child td {
    border-bottom: none;
}

/* Responsive Styles */
@media (max-width: 768px) {
    .admin-header-content {
        flex-direction: column;
        gap: 10px;
    }
    
    .admin-nav {
        width: 100%;
        justify-content: center;
        flex-wrap: wrap;
    }
    
    .main-content {
        padding: 120px 0 40px;
    }
    
    .action-buttons {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
    }
}

@media (max-width: 576px) {
    .card-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }
    
    .data-table {
        font-size: 12px;
    }
    
    .data-table th, 
    .data-table td {
        padding: 6px 4px;
    }
}

.text-right {
    text-align: right;
}

.text-center {
    text-align: center;
}

.text-left {
    text-align: left;
}

.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: var(--text-secondary);
}

.empty-state i {
    font-size: 48px;
    margin-bottom: 15px;
    color: #ddd;
}

.back-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: var(--primary);
    text-decoration: none;
    margin-bottom: 20px;
    font-weight: 500;
    padding: 8px 16px;
    border-radius: 4px;
    background: white;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.back-link:hover {
    color: var(--primary-hover);
    background: #f8f9fa;
}

/* Struk print */
@media print {
  body * { visibility: hidden; }
  .print-area, .print-area * { visibility: visible; }
  .print-area { 
      position: absolute; 
      left:0; 
      top:0; 
      width: 7cm; 
      font-family: monospace; 
      font-size:12px; 
      background: white;
      padding: 10px;
  }
}

.struk {
    text-align:center;
    padding: 10px;
}

.struk h4 {
    margin:0; 
    font-size:14px;
}

.struk small {
    font-size:11px;
}

.struk hr {
    border: none; 
    border-top:1px dashed #000; 
    margin:4px 0;
}

.struk table {
    width:100%; 
    border:none; 
    font-size:12px;
}

.struk th, .struk td {
    border:none; 
    padding:2px;
}

.struk td:nth-child(1) {
    text-align:left;
}

.struk td:nth-child(2), .struk td:nth-child(3), .struk td:nth-child(4) {
    text-align:right;
}

.struk .total {
    font-weight:bold; 
    border-top:1px dashed #000; 
    border-bottom:1px dashed #000; 
    padding:4px 0; 
    margin:4px 0;
}

.action-buttons {
    display: flex;
    gap: 5px;
    justify-content: center;
    flex-wrap: wrap;
}
</style>
</head>

<body>
    <header class="admin-header">
        <div class="container admin-header-content">
            <h1><i class="fas fa-history"></i> Riwayat Transaksi</h1>
            <nav class="admin-nav">
                <a href="dashboard_kasir.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <div class="page-title" style="display: flex; justify-content: space-between; align-items: center;">
                <h4><i class="fas fa-file-alt"></i> Riwayat Transaksi - <?= htmlspecialchars($nama_toko) ?></h4>
                <span style="font-size: 15px; color: #555; font-weight: 500;">
                    <i class="fa-regular fa-calendar"></i> <?= date("d-m-Y") ?>
                </span>
            </div>
            
            <a href="input_penjualan.php" class="back-link">
                <i class="fas fa-arrow-left"></i> Kembali ke Input Penjualan
            </a>
            <!-- Data Table -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-table"></i> Daftar Transaksi</h3>
                    <div class="action-buttons">
                        <span class="badge" style="background: var(--primary); color: white; padding: 4px 8px; border-radius: 4px;">
                            Total: <?= count($transaksi) ?> Transaksi
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Bon</th>
                                    <th>Tanggal & Waktu</th>
                                    <th>Total</th>
                                    <th>Bayar</th>
                                    <th>Kembali</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($transaksi)): ?>
                                <tr>
                                    <td colspan="7" class="empty-state">
                                        <i class="fas fa-receipt"></i>
                                        <p>Belum ada transaksi</p>
                                    </td>
                                </tr>
                                <?php else: ?>
                                <?php foreach($transaksi as $index => $t): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><strong><?= $t['no_faktur'] ?: $t['idpenjualan'] ?></strong></td>
                                    <td><?= $t['tgl_jual']." ".$t['jam'] ?></td>
                                    <td class="text-right">Rp <?= number_format($t['Total'],0,",",".") ?></td>
                                    <td class="text-right">Rp <?= number_format($t['bayar'],0,",",".") ?></td>
                                    <td class="text-right">Rp <?= number_format($t['kembali'],0,",",".") ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn btn-info btn-sm" onclick="previewStruk(<?= $t['idpenjualan'] ?>)">
                                                <i class="fas fa-eye"></i> Preview
                                            </button>
                                            <button class="btn btn-success btn-sm" onclick="cetakStruk(<?= $t['idpenjualan'] ?>)">
                                                <i class="fas fa-print"></i> Cetak
                                            </button>
                                            <button class="btn btn-secondary btn-sm" onclick="toggleDetail(<?= $t['idpenjualan'] ?>)">
                                                <i class="fas fa-list"></i> Detail
                                            </button>
                                            <a class="btn btn-danger btn-sm" href="?hapus=<?= $t['idpenjualan'] ?>" onclick="return confirm('Hapus transaksi ini?')">
                                                <i class="fas fa-trash"></i> Hapus
                                            </a>
                                        </div>
                                    </td>
                                </tr>

                                <!-- DETAIL TRANSAKSI -->
                                <tr id="detail-<?= $t['idpenjualan'] ?>" class="detail-row" style="display:none;">
                                    <td colspan="7">
                                        <div style="padding: 15px;">
                                            <h4 style="margin-bottom: 10px; color: var(--secondary);">
                                                <i class="fas fa-list-alt"></i> Detail Transaksi #<?= $t['no_faktur'] ?: $t['idpenjualan'] ?>
                                            </h4>
                                            <div class="table-responsive">
                                                <table class="detail-table">
                                                    <thead>
                                                        <tr>
                                                            <th>Nama Barang</th>
                                                            <th>Qty</th>
                                                            <th>Harga</th>
                                                            <th>Subtotal</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php
                                                        $qd = $conn->query("SELECT * FROM penjualan_detail WHERE penjualan_id=".$t['idpenjualan']);
                                                        while($d = $qd->fetch_assoc()):
                                                            $sub = $d['harga_jual'] * $d['qty'];
                                                        ?>
                                                        <tr>
                                                            <td><?= htmlspecialchars($d['nama_barang']) ?></td>
                                                            <td class="text-center"><?= $d['qty'] ?></td>
                                                            <td class="text-right">Rp <?= number_format($d['harga_jual'],0,",",".") ?></td>
                                                            <td class="text-right">Rp <?= number_format($sub,0,",",".") ?></td>
                                                        </tr>
                                                        <?php endwhile; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </td>
                                </tr>

                                <!-- STRUK HIDDEN -->
                                <tr style="display:none;">
                                    <td colspan="7">
                                        <div id="struk-<?= $t['idpenjualan'] ?>" class="print-area">
                                            <div class="struk">
                                                <div style="text-align:center;">
                                                    <div style="font-size:11px; line-height:1.4;">
                                                        <strong><?= strtoupper($info['nama_toko']) ?></strong><br>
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
                                                    $sub = $d['harga_jual'] * $d['qty'];
                                                ?>
                                                <tr>
                                                    <td style="text-align:left;"><?= strtoupper($d['nama_barang']) ?></td>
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
                                                    <tr><td>PPN (10%)</td><td style="text-align:right;" colspan="3"><?= number_format(($t['Total'] * 10 / 100),0,",",".") ?></td></tr>
                                                </table>
                                                <hr>
                                                <div style="text-align:left;">
                                                    Tgl: <?= $t['tgl_jual']." ".$t['jam'] ?> V.2025.1.0
                                                </div>
                                                <p style="margin-top:5px;">Terima kasih sudah berbelanja<br>
                                                === Struk Sah Tanpa Tanda Tangan ===</p>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
    function toggleDetail(id){
        var row = document.getElementById("detail-"+id);
        if(row.style.display === "none"){
            row.style.display = "";
        } else {
            row.style.display = "none";
        }
    }

    function previewStruk(id){
        var area = document.getElementById("struk-"+id).innerHTML;
        var previewWindow = window.open('', '', 'width=400,height=600');
        previewWindow.document.write('<html><head><title>Preview Struk</title>');
        previewWindow.document.write('<style>body{font-family:monospace;font-size:12px;width:7cm;margin:0 auto;} hr{border:none;border-top:1px dashed #000;margin:4px 0;} table{width:100%;font-size:12px;} td,th{padding:2px;} td:nth-child(1){text-align:left;} td:nth-child(2),td:nth-child(3),td:nth-child(4){text-align:right;}</style>');
        previewWindow.document.write('</head><body>');
        previewWindow.document.write(area);
        previewWindow.document.write('</body></html>');
        previewWindow.document.close();
    }

    function cetakStruk(id){
        var area = document.getElementById("struk-"+id).innerHTML;
        var printWindow = window.open('', '', 'width=400,height=600');
        printWindow.document.write('<html><head><title>Cetak Struk</title></head><body>');
        printWindow.document.write(area);
        printWindow.document.write('</body></html>');
        printWindow.document.close();
        printWindow.print();
    }
    </script>
</body>
</html>