<?php
session_start();
include "../config/koneksi.php";

// Pastikan user login dan memiliki hak akses pusat (misalnya level 3 = admin perusahaan)
if (!isset($_SESSION['id_user']) || $_SESSION['id_level'] != 3) {
    header("Location: ../login.php");
    exit;
}

$id_perusahaan = (int)$_SESSION['id_perusahaan'];

// Filter tanggal
$tgl_awal  = $_GET['tgl_awal']  ?? date("Y-m-01");
$tgl_akhir = $_GET['tgl_akhir'] ?? date("Y-m-d");

// Pagination settings
$limit = 15; // Jumlah data per halaman
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Hitung total data
$count_sql = "
    SELECT COUNT(*) as total 
    FROM (
        SELECT DISTINCT t.id_toko, d.barang_id
        FROM penjualan_detail d
        JOIN penjualan p ON d.penjualan_id = p.idpenjualan
        JOIN toko t ON p.id_toko = t.id_toko
        WHERE t.id_perusahaan = $id_perusahaan
          AND DATE(p.tgl_jual) BETWEEN '$tgl_awal' AND '$tgl_akhir'
    ) as subquery
";

$count_result = $conn->query($count_sql);
$total_data = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_data / $limit);

// ===============================
// QUERY: Laporan penjualan global semua cabang dengan pagination
// ===============================
$sql = "
    SELECT 
        t.nama_toko,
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
    JOIN toko t ON p.id_toko = t.id_toko
    WHERE t.id_perusahaan = $id_perusahaan
      AND DATE(p.tgl_jual) BETWEEN '$tgl_awal' AND '$tgl_akhir'
    GROUP BY 
        t.id_toko, 
        t.nama_toko, 
        d.barang_id, 
        d.nama_barang, 
        d.harga_beli, 
        d.harga_jual
    ORDER BY t.nama_toko ASC, d.nama_barang ASC
    LIMIT $limit OFFSET $offset
";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Laporan Global Penjualan Semua Cabang</title>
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
</style>
</head>

<body>
    <header class="admin-header">
        <div class="container admin-header-content">
            <h1><i class="fas fa-chart-line"></i> Laporan Global</h1>
            <nav class="admin-nav">
                <a href="laporan_penjualan.php"><i class="fas fa-arrow-left"></i> Kembali</a>
                <a href="dashboard_admin_perusahaan.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <h1 class="page-title"><i class="fas fa-globe"></i> Laporan Global Penjualan Semua Toko</h1>
            <!-- Filter Form -->
            <div class="filter-form">
                <form method="get" action="">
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
                            <input type="hidden" name="page" value="1">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i> Filter Data
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Data Table -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-table"></i> Data Penjualan Global</h3>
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
                                    <th class="text-left">Nama Cabang</th>
                                    <th class="text-left">Nama Barang</th>
                                    <th>Harga Beli</th>
                                    <th>Harga Jual</th>
                                    <th>Qty Terjual</th>
                                    <th>Total Modal</th>
                                    <th>Total Penjualan</th>
                                    <th>Total Selisih</th>
                                    <th>Total Laba Bersih</th>
                                    <th>Profit Margin</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                if ($result && $result->num_rows > 0) {
                                    $no = $offset + 1;
                                    $grand_penjualan = $grand_modal = $grand_selisih = $grand_laba = 0;

                                    while($row = $result->fetch_assoc()){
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

                                        $grand_penjualan += $total_penjualan;
                                        $grand_modal += $total_modal;
                                        $grand_selisih += $total_selisih;
                                        $grand_laba += $total_laba;

                                        $margin_class = $margin >= 0 ? 'profit-positive' : 'profit-negative';
                                        
                                        echo "<tr>
                                            <td>{$no}</td>
                                            <td class='text-left'><strong>".htmlspecialchars($row['nama_toko'])."</strong></td>
                                            <td class='text-left'>".htmlspecialchars($row['nama_barang'])."</td>
                                            <td>".number_format($harga_beli,0,',','.')."</td>
                                            <td>".number_format($harga_jual,0,',','.')."</td>
                                            <td><span class='badge badge-info'>".number_format($total_qty,0,',','.')."</span></td>
                                            <td>".number_format($total_modal,0,',','.')."</td>
                                            <td>".number_format($total_penjualan,0,',','.')."</td>
                                            <td>".number_format($total_selisih,0,',','.')."</td>
                                            <td>".number_format($total_laba,0,',','.')."</td>
                                            <td class='{$margin_class}'>".number_format($margin,2,',','.')."%</td>
                                        </tr>";
                                        $no++;
                                    }

                                    $margin_global = ($grand_penjualan > 0)
                                        ? ($grand_laba / $grand_penjualan) * 100
                                        : 0;

                                    $global_class = $margin_global >= 0 ? 'profit-positive' : 'profit-negative';

                                    echo "<tfoot>
                                    <tr class='total-row'>
                                        <th colspan='6'>TOTAL KESELURUHAN</th>
                                        <th>".number_format($grand_modal,0,',','.')."</th>
                                        <th>".number_format($grand_penjualan,0,',','.')."</th>
                                        <th>".number_format($grand_selisih,0,',','.')."</th>
                                        <th>".number_format($grand_laba,0,',','.')."</th>
                                        <th class='{$global_class}'>".number_format($margin_global,2,',','.')."%</th>
                                    </tr>
                                    </tfoot>";
                                } else {
                                    echo "<tr>
                                        <td colspan='11' class='empty-state'>
                                            <i class='fas fa-chart-line'></i>
                                            <p>Tidak ada data penjualan pada periode yang dipilih</p>
                                        </td>
                                    </tr>";
                                }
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
                        Menampilkan <?= min($limit, $result->num_rows) ?> dari <?= $total_data ?> data
                        (Halaman <?= $page ?> dari <?= $total_pages ?>)
                    </div>
                </div>
            </div>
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
    </script>
</body>
</html>