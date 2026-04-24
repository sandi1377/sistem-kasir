<?php
session_start();
include "../config/koneksi.php";

// Pastikan user login dan memiliki hak akses pusat (misalnya level 3 = admin perusahaan)
if (!isset($_SESSION['id_user']) || $_SESSION['id_level'] != 3) {
    header("Location: ../login.php");
    exit;
}

$id_perusahaan = (int)$_SESSION['id_perusahaan'];
$nama_perusahaan = $_SESSION['nama_perusahaan'] ?? 'Perusahaan';

// Filter tanggal dan cabang
$tgl_awal  = $_GET['tgl_awal']  ?? date("Y-m-01");
$tgl_akhir = $_GET['tgl_akhir'] ?? date("Y-m-d");
$cabang_input = $_GET['cabang'] ?? '';

// Pagination settings
$limit = 10; // Jumlah data per halaman
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Inisialisasi variabel
$pembelian_result = null;
$cabang = '';
$total_pembelian = 0;
$total_bayar = 0;
$jumlah_transaksi = 0;
$total_data = 0;

if ($cabang_input) {
    // Tentukan kondisi pencarian: ID (angka) atau nama (string)
    if (is_numeric($cabang_input)) {
        $where_pembelian = "p.id_toko = " . (int)$cabang_input . " AND t.id_perusahaan = '$id_perusahaan'";
        $cabang_row = $conn->query("
            SELECT nama_toko FROM toko 
            WHERE id_toko = " . (int)$cabang_input . " AND id_perusahaan = '$id_perusahaan'
        ")->fetch_assoc();
    } else {
        $search = $conn->real_escape_string($cabang_input);
        $where_pembelian = "t.nama_toko LIKE '%$search%' AND t.id_perusahaan = '$id_perusahaan'";
        $cabang_row = $conn->query("
            SELECT nama_toko FROM toko 
            WHERE nama_toko LIKE '%$search%' AND id_perusahaan = '$id_perusahaan' 
            LIMIT 1
        ")->fetch_assoc();
    }

    $cabang = $cabang_row['nama_toko'] ?? 'Tidak Diketahui';

    // Hitung total data
    $count_sql = "
        SELECT COUNT(*) as total 
        FROM pembelian p
        JOIN toko t ON p.id_toko = t.id_toko
        WHERE $where_pembelian
          AND DATE(p.tgl_beli) BETWEEN '$tgl_awal' AND '$tgl_akhir'
    ";

    $count_result = $conn->query($count_sql);
    $total_data = $count_result->fetch_assoc()['total'];
    $total_pages = ceil($total_data / $limit);

    // Query data dengan pagination
    $sql = "
        SELECT 
            p.id_beli,
            p.no_faktur,
            p.tgl_beli,
            p.nama_supplier,
            p.pengirim,
            p.bayar,
            t.nama_toko,
            (
                SELECT SUM(qty * harga_beli_baru) 
                FROM pembelian_det 
                WHERE id_beli = p.id_beli
            ) AS total_pembelian
        FROM pembelian p
        JOIN toko t ON p.id_toko = t.id_toko
        WHERE $where_pembelian
          AND DATE(p.tgl_beli) BETWEEN '$tgl_awal' AND '$tgl_akhir'
        ORDER BY p.tgl_beli DESC
        LIMIT $limit OFFSET $offset
    ";

    $pembelian_result = $conn->query($sql);

    // Hitung total keseluruhan
    if ($pembelian_result && $pembelian_result->num_rows > 0) {
        $jumlah_transaksi = $total_data;
        while($row = $pembelian_result->fetch_assoc()){
            $total_pembelian += (float)$row['total_pembelian'];
            $total_bayar += (float)$row['bayar'];
        }
        mysqli_data_seek($pembelian_result, 0);
    }
}

$profit_positive = "color: #27ae60; font-weight: 600;"; // hijau
$profit_negative = "color: #e74c3c; font-weight: 600;"; // merah

?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Laporan Pembelian Per Cabang</title>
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

/* Badge Styles */
.badge {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 500;
}

.badge-success {
    background-color: #e8f5e9;
    color: #388e3c;
}

.badge-warning {
    background-color: #fff3e0;
    color: #f57c00;
}

.badge-info {
    background-color: #e3f2fd;
    color: #1976d2;
}

.badge-secondary {
    background-color: #f5f5f5;
    color: #666;
}

/* Pagination Styles */
.pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 10px;
    margin-top: 20px;
    padding: 20px 0;
}

.pagination a, .pagination span {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 8px 12px;
    border: 1px solid var(--border-color);
    border-radius: 4px;
    text-decoration: none;
    color: var(--text-primary);
    font-size: 14px;
    min-width: 40px;
    transition: all 0.3s;
}

.pagination a:hover {
    background-color: var(--primary);
    color: white;
    border-color: var(--primary);
}

.pagination .active {
    background-color: var(--primary);
    color: white;
    border-color: var(--primary);
}

.pagination .disabled {
    color: #ccc;
    cursor: not-allowed;
}

/* Info Box */
.info-box {
    background: #e3f2fd;
    border-left: 4px solid var(--info);
    padding: 15px 20px;
    border-radius: 6px;
    margin-bottom: 20px;
}

.info-box h4 {
    color: var(--secondary);
    margin-bottom: 8px;
    display: flex;
    align-items: center;
    gap: 8px;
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

.cabang-info {
    background: linear-gradient(135deg, var(--primary), var(--primary-hover));
    color: white;
    border-radius: 12px;
    padding: 20px;
    text-align: center;
}

.cabang-name {
    font-size: 20px;
    font-weight: 600;
    margin-bottom: 4px;
}

.cabang-label {
    font-size: 14px;
    opacity: 0.9;
}

/* Detail Table */
.detail-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
    margin-bottom: 15px;
}

.detail-table th {
    background-color: #f8f9fa;
    padding: 10px 8px;
    text-align: left;
    font-weight: 600;
    color: var(--secondary);
    border-bottom: 1px solid var(--border-color);
    font-size: 12px;
}

.detail-table td {
    padding: 8px;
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
    
    .form-group {
        flex-direction: column;
        align-items: stretch;
    }
    
    .main-content {
        padding: 120px 0 40px;
    }
    
    .pagination {
        flex-wrap: wrap;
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

.status-lunas {
    background-color: #e8f5e9;
    color: #388e3c;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 500;
}

.status-belum {
    background-color: #fff3e0;
    color: #f57c00;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 500;
}

.detail-section {
    margin-top: 15px;
    padding: 15px;
    background-color: #f9f9f9;
    border-radius: 6px;
    border-left: 4px solid var(--info);
}

.detail-title {
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 10px;
    color: var(--secondary);
    display: flex;
    align-items: center;
    gap: 8px;
}

.search-input {
    flex: 1;
    min-width: 300px;
    padding: 12px 16px;
    border: 2px solid var(--border-color);
    border-radius: 8px;
    font-size: 14px;
    transition: border-color 0.2s;
}

.search-input:focus {
    outline: none;
    border-color: var(--primary);
}

.search-input::placeholder {
    color: #999;
}

.no-search {
    text-align: center;
    padding: 60px 20px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    border: 1px solid var(--border-color);
}

.no-search-icon {
    font-size: 48px;
    color: var(--primary);
    margin-bottom: 16px;
}

.no-search-text {
    font-size: 18px;
    color: #333;
    margin-bottom: 8px;
}

.no-search-subtext {
    font-size: 14px;
    color: #666;
}
</style>
</head>

<body>
    <header class="admin-header">
        <div class="container admin-header-content">
            <h1><i class="fas fa-store"></i> Laporan Per Cabang</h1>
            <nav class="admin-nav">
                <a href="laporan_pembelian.php"><i class="fas fa-arrow-left"></i> Kembali</a>
                <a href="dashboard_admin_perusahaan.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <h1 class="page-title"><i class="fas fa-store"></i> Laporan Pembelian Per Cabang</h1>
            
            <!-- Filter Form -->
            <div class="filter-form">
                <form method="get" action="">
                    <div class="form-group">
                        <div>
                            <label class="form-label">Cari Cabang</label>
                            <input 
                                type="text" 
                                name="cabang" 
                                class="search-input"
                                placeholder="Masukkan ID atau nama cabang..."
                                value="<?= htmlspecialchars($cabang_input) ?>"
                            >
                        </div>
                        <div>
                            <label class="form-label">Dari Tanggal</label>
                            <input type="date" name="tgl_awal" value="<?= htmlspecialchars($tgl_awal) ?>" class="form-control">
                        </div>
                        <div>
                            <label class="form-label">Sampai Tanggal</label>
                            <input type="date" name="tgl_akhir" value="<?= htmlspecialchars($tgl_akhir) ?>" class="form-control">
                        </div>
                        <div>
                            <input type="hidden" name="page" value="1">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i> Cari Laporan
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <?php if (!$cabang_input): ?>
            <!-- No Search State -->
            <div class="no-search">
                <div class="no-search-icon">
                    <i class="fas fa-search"></i>
                </div>
                <div class="no-search-text">Masukkan ID atau Nama Cabang</div>
                <div class="no-search-subtext">Gunakan form pencarian di atas untuk melihat laporan pembelian cabang tertentu</div>
            </div>

            <?php elseif ($pembelian_result && $pembelian_result->num_rows > 0): ?>
            <!-- Summary Stats -->
            <div class="summary-stats">
                <div class="stat-card">
                    <div class="stat-value"><?= $jumlah_transaksi ?></div>
                    <div class="stat-label">Total Transaksi</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">Rp <?= number_format($total_pembelian, 0, ',', '.') ?></div>
                    <div class="stat-label">Total Pembelian</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">Rp <?= number_format($total_bayar, 0, ',', '.') ?></div>
                    <div class="stat-label">Total Dibayar</div>
                </div>
                <div class="cabang-info">
                    <div class="cabang-name"><?= htmlspecialchars($cabang) ?></div>
                    <div class="cabang-label">Cabang Dipilih</div>
                </div>
            </div>

            <!-- Data Table -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-table"></i> Data Pembelian Cabang: <?= htmlspecialchars($cabang) ?></h3>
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
                                    <th>Tanggal</th>
                                    <th>No Faktur</th>
                                    <th>Supplier</th>
                                    <th>Pengirim</th>
                                    <th>Total Pembelian</th>
                                    <th>Total Bayar</th>
                                    <th>Sisa</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = $offset + 1;
                                
                                while($row = $pembelian_result->fetch_assoc()){
                                    $id_beli = $row['id_beli'];
                                    $total_pembelian_item = (float)$row['total_pembelian'];
                                    $bayar = (float)$row['bayar'];
                                    $sisa = $total_pembelian_item - $bayar;
                                    if ($sisa > 0) {
                                        $status = "BELUM LUNAS";
                                        $status_class = "status-belum";
                                    } elseif ($sisa < 0) {
                                        $status = "LEBIH BAYAR";
                                        $status_class = "status-lunas";
                                    } else {
                                        $status = "LUNAS";
                                        $status_class = "status-lunas";
                                    }                                
                                    $status_class = ($sisa > 0) ? "status-belum" : "status-lunas";
                                    
                                    echo "<tr>
                                        <td>{$no}</td>
                                        <td>".date('d/m/Y', strtotime($row['tgl_beli']))."</td>
                                        <td><strong>".htmlspecialchars($row['no_faktur'])."</strong></td>
                                        <td class='text-left'>".htmlspecialchars($row['nama_supplier'])."</td>
                                        <td class='text-left'>".($row['pengirim'] ? htmlspecialchars($row['pengirim']) : '-')."</td>
                                        <td class='text-right'>".number_format($total_pembelian_item,0,',','.')."</td>
                                        <td class='text-right'>".number_format($bayar,0,',','.')."</td>
                                        <td class='text-right' style='".($sisa < 0 ? $profit_positive : ($sisa > 0 ? $profit_negative : ''))."'>
                                            ".number_format($sisa, 0, ',', '.')."
                                        </td>
                                        <td><span class='{$status_class}'>{$status}</span></td>
                                        <td>
                                            <button class='btn btn-sm btn-primary' onclick='toggleDetails({$id_beli})'>
                                                <i class='fas fa-eye'></i> Detail
                                            </button>
                                        </td>
                                    </tr>";
                                    
                                    // Detail section (hidden by default)
                                    echo "<tr id='detail-{$id_beli}' style='display: none;'>
                                        <td colspan='10'>
                                            <div class='detail-section'>
                                                <h4 class='detail-title'><i class='fas fa-boxes'></i> Detail Barang - Faktur: ".htmlspecialchars($row['no_faktur'])."</h4>
                                                <div class='table-responsive'>
                                                    <table class='detail-table'>
                                                        <thead>
                                                            <tr>
                                                                <th>No</th>
                                                                <th>Nama Barang</th>
                                                                <th>Barcode</th>
                                                                <th class='text-center'>Qty</th>
                                                                <th class='text-right'>Harga Lama</th>
                                                                <th class='text-right'>Harga Baru</th>
                                                                <th class='text-right'>Subtotal</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>";
                                                    
                                                    // Query detail barang
                                                    $detail_sql = "SELECT * FROM pembelian_det WHERE id_beli = '$id_beli'";
                                                    $detail_result = $conn->query($detail_sql);
                                                    $detail_no = 1;
                                                    
                                                    if ($detail_result && $detail_result->num_rows > 0) {
                                                        while($detail = $detail_result->fetch_assoc()){
                                                            $subtotal = $detail['qty'] * $detail['harga_beli_baru'];
                                                            echo "<tr>
                                                                <td>{$detail_no}</td>
                                                                <td>".htmlspecialchars($detail['nama_barang'])."</td>
                                                                <td>".htmlspecialchars($detail['barcode'])."</td>
                                                                <td class='text-center'>".number_format($detail['qty'],0,',','.')."</td>
                                                                <td class='text-right'>Rp ".number_format($detail['harga_beli_lama'],0,',','.')."</td>
                                                                <td class='text-right'>Rp ".number_format($detail['harga_beli_baru'],0,',','.')."</td>
                                                                <td class='text-right'>Rp ".number_format($subtotal,0,',','.')."</td>
                                                            </tr>";
                                                            $detail_no++;
                                                        }
                                                    } else {
                                                        echo "<tr><td colspan='7' class='text-center'>Tidak ada data detail</td></tr>";
                                                    }
                                                    
                                                    echo "</tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>";
                                    $no++;
                                }

                                echo "<tfoot>
                                <tr class='total-row'>
                                    <th colspan='5'>TOTAL KESELURUHAN</th>
                                    <th class='text-right'>".number_format($total_pembelian,0,',','.')."</th>
                                    <th class='text-right'>".number_format($total_bayar,0,',','.')."</th>
                                    <th class='text-right'>".number_format($total_pembelian - $total_bayar,0,',','.')."</th>
                                    <th colspan='2'></th>
                                </tr>
                                </tfoot>";
                                ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => 1])) ?>">
                                <i class="fas fa-angle-double-left"></i>
                            </a>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                                <i class="fas fa-angle-left"></i>
                            </a>
                        <?php else: ?>
                            <span class="disabled"><i class="fas fa-angle-double-left"></i></span>
                            <span class="disabled"><i class="fas fa-angle-left"></i></span>
                        <?php endif; ?>

                        <?php
                        $start = max(1, $page - 2);
                        $end = min($total_pages, $page + 2);
                        
                        for ($i = $start; $i <= $end; $i++):
                        ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])) ?>" class="<?php echo $i == $page ? 'active' : '' ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>

                        <?php if ($page < $total_pages): ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
                                <i class="fas fa-angle-right"></i>
                            </a>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $total_pages])) ?>">
                                <i class="fas fa-angle-double-right"></i>
                            </a>
                        <?php else: ?>
                            <span class="disabled"><i class="fas fa-angle-right"></i></span>
                            <span class="disabled"><i class="fas fa-angle-double-right"></i></span>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <!-- Pagination Info -->
                    <div style="text-align: center; color: var(--text-secondary); font-size: 14px; margin-top: 10px;">
                        Menampilkan <?= min($limit, $pembelian_result->num_rows) ?> dari <?= $total_data ?> data
                        (Halaman <?= $page ?> dari <?= $total_pages ?>)
                    </div>
                </div>
            </div>

            <?php else: ?>
            <!-- No Data -->
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <p>Tidak ada data pembelian</p>
                <p style="margin-top: 10px; font-size: 14px;">Untuk cabang "<?= htmlspecialchars($cabang) ?>" belum ada transaksi pembelian pada periode yang dipilih</p>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
    // Auto-submit form when dates change
    document.addEventListener('DOMContentLoaded', function() {
        const dateInputs = document.querySelectorAll('input[type="date"]');
        dateInputs.forEach(input => {
            input.addEventListener('change', function() {
                // Reset to page 1 when filter changes
                document.querySelector('input[name="page"]').value = 1;
            });
        });
    });
    
    // Toggle detail view
    function toggleDetails(id) {
        const detailRow = document.getElementById('detail-' + id);
        if (detailRow.style.display === 'none') {
            detailRow.style.display = 'table-row';
        } else {
            detailRow.style.display = 'none';
        }
    }
    </script>
</body>
</html>