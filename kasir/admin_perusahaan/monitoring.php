<?php
session_start();
include "../config/koneksi.php";

// Hanya admin perusahaan (level 3)
if (!isset($_SESSION['id_user']) || $_SESSION['id_level'] != 3) {
    header("Location: ../login.php");
    exit;
}

$id_perusahaan = (int)$_SESSION['id_perusahaan'];
$nama_perusahaan = $_SESSION['nama_perusahaan'] ?? 'Perusahaan';

// === Filter Tanggal ===
$tgl_awal  = $_GET['tgl_awal']  ?? date("Y-m-01");
$tgl_akhir = $_GET['tgl_akhir'] ?? date("Y-m-d");

// === Tambahan: Pilihan tampilan (progress/detail)
$tab = $_GET['tab'] ?? 'progress'; // default tab progress

// === 1. Statistik Global Perusahaan ===
$stat_query = $conn->query("
    SELECT 
        COUNT(DISTINCT t.id_toko) AS total_toko,
        COUNT(DISTINCT u.id_user) AS total_user,
        COUNT(DISTINCT b.id_barang) AS total_barang,
        (
            SELECT COUNT(*) 
            FROM pembelian p 
            JOIN toko tx ON p.id_toko = tx.id_toko 
            WHERE tx.id_perusahaan = $id_perusahaan 
              AND DATE(p.tgl_beli) BETWEEN '$tgl_awal' AND '$tgl_akhir'
        ) AS total_pembelian,
        (
            SELECT COUNT(*) 
            FROM penjualan j 
            JOIN toko tj ON j.id_toko = tj.id_toko 
            WHERE tj.id_perusahaan = $id_perusahaan 
              AND DATE(j.tgl_jual) BETWEEN '$tgl_awal' AND '$tgl_akhir'
        ) AS total_penjualan,
        (
            SELECT COALESCE(SUM(pd.qty * pd.harga_beli_baru), 0)
            FROM pembelian p 
            JOIN toko tx ON p.id_toko = tx.id_toko 
            JOIN pembelian_det pd ON p.id_beli = pd.id_beli
            WHERE tx.id_perusahaan = $id_perusahaan 
              AND DATE(p.tgl_beli) BETWEEN '$tgl_awal' AND '$tgl_akhir'
        ) AS nilai_pembelian,
        (
            SELECT COALESCE(SUM(jd.qty * jd.harga_jual), 0)
            FROM penjualan j 
            JOIN toko tj ON j.id_toko = tj.id_toko 
            JOIN penjualan_detail jd ON j.idpenjualan = jd.penjualan_id
            WHERE tj.id_perusahaan = $id_perusahaan 
              AND DATE(j.tgl_jual) BETWEEN '$tgl_awal' AND '$tgl_akhir'
        ) AS nilai_penjualan
    FROM toko t
    LEFT JOIN users u ON t.id_perusahaan = u.id_perusahaan
    LEFT JOIN barang b ON t.id_perusahaan = b.id_perusahaan
    WHERE t.id_perusahaan = $id_perusahaan
");

$stat = $stat_query->fetch_assoc();

// === Pastikan semua variabel keuangan ada nilai awal ===
$total_pembelian      = isset($stat['nilai_pembelian']) ? (float)$stat['nilai_pembelian'] : 0.0;
$total_penjualan      = isset($stat['nilai_penjualan']) ? (float)$stat['nilai_penjualan'] : 0.0;
$total_modal          = $total_pembelian; // alias modal = pembelian
$total_selisih        = $total_penjualan - $total_modal;
$total_selisih_final  = 0.0;
$total_laba_bersih    = 0.0;
$laba_bersih          = 0.0;
$persentase_laba      = 0.0;
$profit_margin        = 0.0;

// === Ambil setting profit global dari pusat ===
$profit_q = $conn->query("
    SELECT margin_persen, laba_persen
    FROM setting_profit
    WHERE id_perusahaan = $id_perusahaan
    LIMIT 1
");

$profit = $profit_q->fetch_assoc();
$margin_persen = isset($profit['margin_persen']) ? (float)$profit['margin_persen'] : 0;
$laba_persen   = isset($profit['laba_persen']) ? (float)$profit['laba_persen'] : 0;

// === 2. Progress Transaksi per Cabang ===
$progress_sql = "
    SELECT 
        t.id_toko,
        t.nama_toko,

        -- Total pembelian per toko (gunakan subquery agar tidak double)
        (
            SELECT COUNT(DISTINCT p.id_beli)
            FROM pembelian p
            WHERE p.id_toko = t.id_toko
              AND DATE(p.tgl_beli) BETWEEN '$tgl_awal' AND '$tgl_akhir'
        ) AS jumlah_pembelian,
        (
            SELECT COALESCE(SUM(pd.qty * pd.harga_beli_baru), 0)
            FROM pembelian p
            JOIN pembelian_det pd ON p.id_beli = pd.id_beli
            WHERE p.id_toko = t.id_toko
              AND DATE(p.tgl_beli) BETWEEN '$tgl_awal' AND '$tgl_akhir'
        ) AS total_pembelian,

        -- Total penjualan per toko (juga lewat subquery agar tidak gandakan)
        (
            SELECT COUNT(DISTINCT j.idpenjualan)
            FROM penjualan j
            WHERE j.id_toko = t.id_toko
              AND DATE(j.tgl_jual) BETWEEN '$tgl_awal' AND '$tgl_akhir'
        ) AS jumlah_penjualan,
        (
            SELECT COALESCE(SUM(jd.qty * jd.harga_jual), 0)
            FROM penjualan j
            JOIN penjualan_detail jd ON j.idpenjualan = jd.penjualan_id
            WHERE j.id_toko = t.id_toko
              AND DATE(j.tgl_jual) BETWEEN '$tgl_awal' AND '$tgl_akhir'
        ) AS total_penjualan

    FROM toko t
    WHERE t.id_perusahaan = $id_perusahaan
    ORDER BY total_penjualan DESC
";
$progress_result = $conn->query($progress_sql);
$progress_result_for_summary = $conn->query($progress_sql);

// === Progress Detail Penjualan per Cabang & Kasir ===
$detail_sql = "
    SELECT 
        t.nama_toko,
        u.nama_user AS nama_kasir,
        b.nama_barang,
        SUM(jd.qty) AS total_qty,
        SUM(jd.qty * jd.harga_jual) AS total_penjualan
    FROM penjualan j
    JOIN toko t ON j.id_toko = t.id_toko
    JOIN users u ON j.id_user = u.id_user
    JOIN penjualan_detail jd ON j.idpenjualan = jd.penjualan_id
    JOIN barang b ON jd.barang_id = b.id_barang
    WHERE t.id_perusahaan = $id_perusahaan
      AND DATE(j.tgl_jual) BETWEEN '$tgl_awal' AND '$tgl_akhir'
    GROUP BY t.id_toko, u.id_user, b.id_barang
    ORDER BY t.nama_toko ASC, u.nama_user ASC, total_penjualan DESC
";
$detail_result = $conn->query($detail_sql);

// === HITUNG TOTAL KEUANGAN PERUSAHAAN (REAL SEMUA TOKO) ===
$total_all_pembelian = 0;
$total_all_penjualan = 0;
$total_laba_rugi = 0;

if ($progress_result_for_summary && $progress_result_for_summary->num_rows > 0) {
    while ($row = $progress_result_for_summary->fetch_assoc()) {
        // Ambil setting profit toko (kalau ada)
        $profit_toko_q = $conn->query("
            SELECT margin_persen, laba_persen 
            FROM setting_profit_toko 
            WHERE id_toko = {$row['id_toko']} 
            ORDER BY tanggal_update DESC 
            LIMIT 1
        ");
        $profit_toko = $profit_toko_q->fetch_assoc();

        $margin_toko = $profit_toko ? (float)$profit_toko['margin_persen'] : $margin_persen;
        $laba_toko   = $profit_toko ? (float)$profit_toko['laba_persen'] : $laba_persen;

        // Hitung selisih dan laba toko
        $selisih_toko = $row['total_penjualan'] - $row['total_pembelian'];
        $laba_bersih_toko = $selisih_toko * ($laba_toko / 100);

        // Akumulasi total perusahaan
        $total_all_pembelian += $row['total_pembelian'];
        $total_all_penjualan += $row['total_penjualan'];
        $total_laba_rugi += $laba_bersih_toko;
    }
}

// Hasil akhir ringkasan
$total_modal = $total_all_pembelian;
$total_penjualan = $total_all_penjualan;
$total_selisih = $total_penjualan - $total_modal;
$total_selisih_final = $total_selisih;
$total_laba_bersih = $total_laba_rugi;
$laba_bersih = $total_laba_bersih;
$profit_margin = $total_all_penjualan > 0 ? ($total_laba_bersih / $total_all_penjualan * 100) : 0;
$persentase_laba = $profit_margin;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Monitoring & Reporting - <?= htmlspecialchars($nama_perusahaan) ?></title>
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
    min-width: 1000px;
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

.progress-card {
    background: white;
    border-radius: 8px;
    padding: 15px;
    margin-bottom: 15px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.05);
    border-left: 4px solid var(--info);
}

.progress-header {
    display: flex;
    justify-content: between;
    align-items: center;
    margin-bottom: 10px;
}

.progress-title {
    font-weight: 600;
    color: var(--secondary);
}

.progress-value {
    font-weight: 600;
    color: var(--primary);
}

.progress-bar {
    height: 8px;
    background: #f0f0f0;
    border-radius: 4px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(to right, var(--primary), var(--primary-hover));
    border-radius: 4px;
    transition: width 0.3s ease;
}

.btn-secondary.active {
    background-color: var(--primary);
    color: white;
}

.stat-card.profit {
    border-left: 4px solid var(--success);
}
.stat-card.loss {
    border-left: 4px solid var(--danger);
}
</style>
</head>

<body>
    <header class="admin-header">
        <div class="container admin-header-content">
            <h1><i class="fas fa-chart-line"></i> Monitoring & Reporting</h1>
            <nav class="admin-nav">
                <a href="dashboard_admin_perusahaan.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <h1 class="page-title"><i class="fas fa-chart-bar"></i> Monitoring & Reporting - <?= htmlspecialchars($nama_perusahaan) ?></h1>
            
            <!-- Filter Form -->
            <div class="filter-form">
                <form method="get" action="">
                    <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
                    <div class="form-group">
                        <div>
                            <label class="form-label">Dari Tanggal</label>
                            <input type="date" name="tgl_awal" value="<?= htmlspecialchars($tgl_awal) ?>" class="form-control">
                        </div>
                        <div>
                            <label class="form-label">Sampai Tanggal</label>
                            <input type="date" name="tgl_akhir" value="<?= htmlspecialchars($tgl_akhir) ?>" class="form-control">
                        </div>
                        <div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i> Filter Data
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Summary Stats -->
            <div class="summary-stats">
                <div class="stat-card">
                    <div class="stat-value"><?= $stat['total_toko'] ?></div>
                    <div class="stat-label">Total Cabang</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?= $stat['total_user'] ?></div>
                    <div class="stat-label">Total User</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?= $stat['total_barang'] ?></div>
                    <div class="stat-label">Total Barang</div>
                </div>

                <div class="stat-card">
                    <div class="stat-value"><?= number_format($total_pembelian, 0, ',', '.') ?></div>
                    <div class="stat-label">Total Nilai Pembelian (Rp)</div>
                </div>

                <div class="stat-card">
                    <div class="stat-value"><?= number_format($total_penjualan, 0, ',', '.') ?></div>
                    <div class="stat-label">Total Nilai Penjualan (Rp)</div>
                </div>

                <div class="stat-card <?= $laba_bersih >= 0 ? 'profit' : 'loss' ?>">
                    <div class="stat-value" style="color: <?= $laba_bersih >= 0 ? 'var(--success)' : 'var(--danger)' ?>;">
                        <?= number_format($laba_bersih, 0, ',', '.') ?>
                    </div>
                    <div class="stat-label">
                        <?= $laba_bersih >= 0 ? 'Laba Bersih Perusahaan (Rp)' : 'Rugi Bersih Perusahaan (Rp)' ?>
                    </div>
                    <div style="font-size:12px; color:#777;">Margin: <?= number_format($persentase_laba, 2) ?>%</div>
                </div>
            </div>

            <!-- === RINGKASAN KEUANGAN PERUSAHAAN (REAL DARI SEMUA TOKO) === -->
            <div class="card" style="margin-top:20px;">
            <div class="card-header">
                <h3><i class="fas fa-money-bill-trend-up"></i> Ringkasan Keuangan Perusahaan</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                <table class="data-table" style="min-width:600px;">
                    <thead>
                    <tr>
                        <th>Total Modal (Rp)</th>
                        <th>Total Penjualan (Rp)</th>
                        <th>Total Laba Kotor (Rp)</th>
                        <th>Total Laba Bersih (Rp)</th>
                        <th>Profit Margin (%)</th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr>
                        <td class="text-right"><?= number_format($total_modal, 0, ',', '.') ?></td>
                        <td class="text-right"><?= number_format($total_penjualan, 0, ',', '.') ?></td>
                        <td class="text-right"><?= number_format($total_selisih_final, 0, ',', '.') ?></td>
                        <td class="text-right <?= $total_laba_bersih >= 0 ? 'profit-positive' : 'profit-negative' ?>">
                        <?= number_format($total_laba_bersih, 0, ',', '.') ?>
                        </td>
                        <td class="text-right"><?= number_format($profit_margin, 2) ?>%</td>
                    </tr>
                    </tbody>
                </table>
                </div>
            </div>
            </div>

            <!-- Tombol Tab Pilihan -->
            <div style="display:flex; gap:10px; margin-bottom:20px;">
                <a href="?tab=progress&tgl_awal=<?= $tgl_awal ?>&tgl_akhir=<?= $tgl_akhir ?>" 
                    class="btn <?= $tab == 'progress' ? 'btn-primary' : 'btn-secondary' ?>">
                    <i class="fas fa-store"></i> Progress
                    </a>
                    <a href="?tab=detail&tgl_awal=<?= $tgl_awal ?>&tgl_akhir=<?= $tgl_akhir ?>" 
                    class="btn <?= $tab == 'detail' ? 'btn-primary' : 'btn-secondary' ?>">
                    <i class="fas fa-users"></i> Detail
                </a>
            </div>

            <!-- Progress Transaksi Cabang -->
            <?php if ($tab == 'progress'): ?>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-store"></i> Progress Transaksi per Cabang</h3>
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
                                        <th>Nama Cabang</th>
                                        <th>Jumlah Pembelian</th>
                                        <th>Total Pembelian (Rp)</th>
                                        <th>Jumlah Penjualan</th>
                                        <th>Total Penjualan (Rp)</th>
                                        <th>Laba Kotor (Rp)</th>
                                        <th>Laba Kotor (%)</th>
                                        <th>Laba Bersih (Rp)</th>
                                        <th>Laba Bersih (%)</th>
                                        <th>Sumber Profit</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    if ($progress_result && $progress_result->num_rows > 0) {
                                        $no = 1;
                                        $total_all_pembelian = 0;
                                        $total_all_penjualan = 0;
                                        $total_laba_rugi = 0; // inisialisasi sebelum perulangan
                                        
                                        while($row = $progress_result->fetch_assoc()) {
                                            // Ambil setting profit toko (kalau ada)
                                            $profit_toko_q = $conn->query("
                                            SELECT margin_persen, laba_persen 
                                            FROM setting_profit_toko 
                                            WHERE id_toko = {$row['id_toko']} 
                                            ORDER BY tanggal_update DESC 
                                            LIMIT 1
                                            ");
                                            $profit_toko = $profit_toko_q->fetch_assoc();

                                            $margin_toko = $profit_toko ? (float)$profit_toko['margin_persen'] : $margin_persen;
                                            $laba_toko   = $profit_toko ? (float)$profit_toko['laba_persen'] : $laba_persen;

                                            // Hitung selisih & laba bersih berdasarkan setting toko
                                            $selisih_toko = $row['total_penjualan'] - $row['total_pembelian'];
                                            $margin_selisih = $row['total_pembelian'] > 0 ? ($selisih_toko / $row['total_pembelian'] * 100) : 0;
                                            $laba_bersih_toko = $selisih_toko * ($laba_toko / 100);
                                            $margin_laba = $selisih_toko != 0 ? ($laba_bersih_toko / $selisih_toko * 100) : 0;

                                            $laba_rugi = $laba_bersih_toko;
                                            $total_all_pembelian += $row['total_pembelian'];
                                            $total_all_penjualan += $row['total_penjualan'];
                                            $total_laba_rugi += $laba_rugi; // akumulasi total laba tiap toko
                                    
                                            echo "<tr>
                                                <td>{$no}</td>
                                                <td class='text-left'>".htmlspecialchars($row['nama_toko'])."</td>
                                                <td>".number_format($row['jumlah_pembelian'],0,',','.')."</td>
                                                <td class='text-right'>".number_format($row['total_pembelian'],0,',','.')."</td>
                                                <td>".number_format($row['jumlah_penjualan'],0,',','.')."</td>
                                                <td class='text-right'>".number_format($row['total_penjualan'],0,',','.')."</td>
                                                <td class='text-right'>".number_format($selisih_toko,0,',','.')."</td>
                                                <td class='text-right'>".number_format($margin_selisih,2)."%</td>
                                                <td class='text-right ".($laba_bersih_toko >= 0 ? 'profit-positive' : 'profit-negative')."'>".number_format($laba_bersih_toko,0,',','.')."</td>
                                                <td class='text-right'>".number_format($margin_laba,2)."%</td>
                                                <td>".($profit_toko ? 'Toko' : 'Global')."</td>
                                            </tr>";
                                            $no++;
                                        }

                                        echo "<tfoot>
                                        <tr class='total-row'>
                                            <th colspan='2'>TOTAL KESELURUHAN</th>
                                            <th>-</th>
                                            <th class='text-right'>".number_format($total_all_pembelian,0,',','.')."</th>
                                            <th>-</th>
                                            <th class='text-right'>".number_format($total_all_penjualan,0,',','.')."</th>
                                            <th class='text-right ".($total_selisih_final >= 0 ? 'profit-positive' : 'profit-negative')."'>".number_format($total_selisih_final,0,',','.')."</th>
                                            <th>-</th>
                                            <th class='text-right ".($total_laba_bersih >= 0 ? 'profit-positive' : 'profit-negative')."'>".number_format($total_laba_bersih,0,',','.')."</th>
                                            <th>-</th>
                                            <th>-</th>
                                        </tr>
                                        </tfoot>";
                                    } else {
                                        echo "<tr>
                                            <td colspan='7' class='empty-state'>
                                                <i class='fas fa-store'></i>
                                                <p>Tidak ada data transaksi untuk periode yang dipilih</p>
                                            </td>
                                        </tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            <!-- Progress Detail Transaksi Cabang -->
            <?php elseif ($tab == 'detail'): ?>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-users"></i> Detail Penjualan per Cabang & Kasir</h3>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Nama Cabang</th>
                                        <th>Nama Kasir</th>
                                        <th>Nama Barang</th>
                                        <th>Jumlah Terjual</th>
                                        <th>Total Penjualan (Rp)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    if ($detail_result && $detail_result->num_rows > 0) {
                                        $no = 1;
                                        while ($row = $detail_result->fetch_assoc()) {
                                            echo "<tr>
                                                <td>{$no}</td>
                                                <td class='text-left'>".htmlspecialchars($row['nama_toko'])."</td>
                                                <td class='text-left'>".htmlspecialchars($row['nama_kasir'])."</td>
                                                <td class='text-left'>".htmlspecialchars($row['nama_barang'])."</td>
                                                <td>".number_format($row['total_qty'],0,',','.')."</td>
                                                <td class='text-right'>".number_format($row['total_penjualan'],0,',','.')."</td>
                                            </tr>";
                                            $no++;
                                        }
                                    } else {
                                        echo "<tr>
                                            <td colspan='6' class='empty-state'>
                                                <i class='fas fa-box'></i>
                                                <p>Tidak ada data penjualan detail untuk periode ini</p>
                                            </td>
                                        </tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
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
                this.form.submit();
            });
        });
    });
    </script>
</body>
</html>