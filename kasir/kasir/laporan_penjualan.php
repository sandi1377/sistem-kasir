<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['id_user']) || $_SESSION['id_level'] != 2) {
    header("Location: ../login.php");
    exit;
}

$id_user = (int)$_SESSION['id_user'];
$id_toko = (int)$_SESSION['id_toko'];
$id_perusahaan = (int)$_SESSION['id_perusahaan'];

// Ambil nama toko untuk ditampilkan
$qToko = $conn->query("SELECT nama_toko FROM toko WHERE id_toko = $id_toko LIMIT 1");
$nama_toko = ($qToko && $qToko->num_rows > 0) ? $qToko->fetch_assoc()['nama_toko'] : 'Toko';

// Filter tanggal
$tgl = date("Y-m-d"); // selalu ambil tanggal hari ini

// ===============================
// QUERY: laporan penjualan per kombinasi harga beli & jual
// ===============================
$sql = "
    SELECT 
        d.barang_id,
        d.nama_barang,
        d.harga_beli,
        d.harga_jual,
        SUM(d.qty) AS total_qty,
        SUM(d.harga_beli * d.qty) AS total_modal,
        SUM(d.harga_jual * d.qty) AS total_penjualan,
        SUM(d.selisih * d.qty) AS total_selisih,
        SUM(d.laba_bersih * d.qty) AS total_laba_bersih
    FROM penjualan_detail d
    JOIN penjualan p ON d.penjualan_id = p.idpenjualan
    JOIN users u ON p.id_user = u.id_user
    WHERE p.id_toko = $id_toko
      AND p.id_user = $id_user
      AND u.id_level = 2
      AND DATE(p.tgl_jual) = '$tgl'
    GROUP BY d.barang_id, d.nama_barang, d.harga_beli, d.harga_jual
    ORDER BY d.nama_barang ASC, d.harga_beli ASC
";

$result = $conn->query($sql);

// Hitung total keseluruhan
$grand_penjualan = $grand_modal = $grand_selisih = $grand_laba = 0;
$rows = [];

if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()){
        $rows[] = $row;
        $grand_modal += (float)$row['total_modal'];
        $grand_penjualan += (float)$row['total_penjualan'];
        $grand_selisih += (float)$row['total_selisih'];
        $grand_laba += (float)$row['total_laba_bersih'];
    }
}

$margin_global = ($grand_penjualan > 0) ? ($grand_laba / $grand_penjualan) * 100 : 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Laporan Penjualan Barang - <?= htmlspecialchars($nama_toko) ?></title>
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

/* Form Styles */
.filter-form {
    background: var(--card-bg);
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    margin-bottom: 25px;
}

.form-group {
    display: flex;
    gap: 15px;
    align-items: end;
    flex-wrap: wrap;
}

.form-control {
    padding: 10px 12px;
    border: 1px solid var(--border-color);
    border-radius: 4px;
    font-size: 14px;
    transition: border 0.3s;
}

.form-control:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 2px rgba(238, 77, 45, 0.2);
}

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 10px 16px;
    border: none;
    border-radius: 4px;
    font-size: 14px;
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
    min-width: 1200px;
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

.data-table .total-row {
    background-color: #e8f5e9;
    font-weight: 600;
}

.data-table .total-row td {
    border-bottom: 2px solid var(--success);
    font-size: 14px;
}

/* Summary Stats */
.summary-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    margin-bottom: 32px;
}

.stat-card {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    border: 1px solid #f0f0f0;
    text-align: center;
    border-left: 4px solid var(--primary);
}

.stat-value {
    font-size: 24px;
    font-weight: 600;
    color: var(--primary);
    margin-bottom: 4px;
}

.stat-label {
    font-size: 13px;
    color: #666;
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
    
    .form-group {
        flex-direction: column;
        align-items: stretch;
    }
    
    .main-content {
        padding: 120px 0 40px;
    }
    
    .summary-stats {
        grid-template-columns: repeat(2, 1fr);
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
    
    .summary-stats {
        grid-template-columns: 1fr;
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

.form-label {
    display: block;
    margin-bottom: 5px;
    font-weight: 500;
    color: var(--text-secondary);
    font-size: 14px;
}

.profit-positive {
    color: var(--success);
    font-weight: 600;
}

.profit-negative {
    color: var(--danger);
    font-weight: 600;
}

.margin-positive {
    background-color: #e8f5e9;
    color: #388e3c;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 500;
}

.margin-negative {
    background-color: #ffebee;
    color: #d32f2f;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 500;
}
</style>
</head>

<body>
    <header class="admin-header">
        <div class="container admin-header-content">
            <h1><i class="fas fa-chart-line"></i> Laporan Penjualan Harian</h1>
            <nav class="admin-nav">
                <a href="dashboard_kasir.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <div class="page-title" style="display: flex; justify-content: space-between; align-items: center;">
                <h4><i class="fas fa-file-alt"></i> Laporan Penjualan Toko - <?= htmlspecialchars($nama_toko) ?></h4>
                <span style="font-size: 15px; color: #555; font-weight: 500;">
                    <i class="fa-regular fa-calendar"></i> <?= date("d-m-Y") ?>
                </span>
            </div>

            <!-- Summary Stats -->
            <div class="summary-stats">
                <div class="stat-card">
                    <div class="stat-value"><?= count($rows) ?></div>
                    <div class="stat-label">Total Produk Terjual</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">Rp <?= number_format($grand_modal, 0, ',', '.') ?></div>
                    <div class="stat-label">Total Modal</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">Rp <?= number_format($grand_penjualan, 0, ',', '.') ?></div>
                    <div class="stat-label">Total Penjualan</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value <?= $grand_laba >= 0 ? 'profit-positive' : 'profit-negative' ?>">
                        Rp <?= number_format($grand_laba, 0, ',', '.') ?>
                    </div>
                    <div class="stat-label">Total Laba Bersih</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value <?= $margin_global >= 0 ? 'profit-positive' : 'profit-negative' ?>">
                        <?= number_format($margin_global, 2, ',', '.') ?>%
                    </div>
                    <div class="stat-label">Profit Margin</div>
                </div>
            </div>

            <!-- Data Table -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-table"></i> Detail Penjualan per Barang & Harga</h3>
                    <div class="action-buttons">
                        <button onclick="window.print()" class="btn btn-secondary btn-sm">
                            <i class="fas fa-print"></i> Cetak Laporan
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Barang</th>
                                    <th>Harga Beli (Rp)</th>
                                    <th>Harga Jual (Rp)</th>
                                    <th>Qty Terjual</th>
                                    <th>Total Modal (Rp)</th>
                                    <th>Total Penjualan (Rp)</th>
                                    <th>Total Selisih (Rp)</th>
                                    <th>Total Laba Bersih (Rp)</th>
                                    <th>Profit Margin (%)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                if (count($rows) > 0) {
                                    $no = 1;
                                    foreach ($rows as $row) {
                                        $harga_beli = (float)$row['harga_beli'];
                                        $harga_jual = (float)$row['harga_jual'];
                                        $total_qty  = (float)$row['total_qty'];
                                        $total_modal = (float)$row['total_modal'];
                                        $total_penjualan = (float)$row['total_penjualan'];
                                        $total_selisih = (float)$row['total_selisih'];
                                        $total_laba = (float)$row['total_laba_bersih'];

                                        $margin = ($total_penjualan > 0) 
                                            ? ($total_laba / $total_penjualan) * 100 
                                            : 0;

                                        $margin_class = $margin >= 0 ? 'margin-positive' : 'margin-negative';

                                        echo "<tr>
                                            <td>{$no}</td>
                                            <td class='text-left'>".htmlspecialchars($row['nama_barang'])."</td>
                                            <td class='text-right'>".number_format($harga_beli,0,',','.')."</td>
                                            <td class='text-right'>".number_format($harga_jual,0,',','.')."</td>
                                            <td class='text-right'>".number_format($total_qty,0,',','.')."</td>
                                            <td class='text-right'>".number_format($total_modal,0,',','.')."</td>
                                            <td class='text-right'>".number_format($total_penjualan,0,',','.')."</td>
                                            <td class='text-right'>".number_format($total_selisih,0,',','.')."</td>
                                            <td class='text-right ".($total_laba >= 0 ? 'profit-positive' : 'profit-negative')."'>".number_format($total_laba,0,',','.')."</td>
                                            <td><span class='{$margin_class}'>".number_format($margin,2,',','.')."%</span></td>
                                        </tr>";
                                        $no++;
                                    }

                                    echo "<tfoot>
                                    <tr class='total-row'>
                                        <th colspan='5'>TOTAL KESELURUHAN</th>
                                        <th class='text-right'>".number_format($grand_modal,0,',','.')."</th>
                                        <th class='text-right'>".number_format($grand_penjualan,0,',','.')."</th>
                                        <th class='text-right'>".number_format($grand_selisih,0,',','.')."</th>
                                        <th class='text-right ".($grand_laba >= 0 ? 'profit-positive' : 'profit-negative')."'>".number_format($grand_laba,0,',','.')."</th>
                                        <th><span class='".($margin_global >= 0 ? 'margin-positive' : 'margin-negative')."'>".number_format($margin_global,2,',','.')."%</span></th>
                                    </tr>
                                    </tfoot>";
                                } else {
                                    echo "<tr>
                                        <td colspan='10' class='empty-state'>
                                            <i class='fas fa-shopping-cart'></i>
                                            <p>Tidak ada data penjualan pada periode yang dipilih</p>
                                        </td>
                                    </tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>