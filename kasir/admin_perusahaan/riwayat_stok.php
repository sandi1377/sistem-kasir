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

// Filter tanggal
$tgl_awal  = $_GET['tgl_awal']  ?? date("Y-m-01");
$tgl_akhir = $_GET['tgl_akhir'] ?? date("Y-m-d");
$id_toko_filter = $_GET['id_toko'] ?? '';

// Pagination settings
$limit = 15; // Jumlah data per halaman
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Filter toko
$filter_toko = $id_toko_filter ? "AND p.id_toko = '$id_toko_filter'" : '';
$filter_toko_penjualan = $id_toko_filter ? "AND pj.id_toko = '$id_toko_filter'" : '';

// Hitung total data
$count_sql = "
    SELECT COUNT(*) as total 
    FROM pembelian_det pd
    JOIN pembelian p ON p.id_beli = pd.id_beli
    LEFT JOIN toko t ON t.id_toko = p.id_toko
    WHERE t.id_perusahaan = $id_perusahaan
      AND DATE(p.tgl_beli) BETWEEN '$tgl_awal' AND '$tgl_akhir'
      $filter_toko
";

$count_result = $conn->query($count_sql);
$total_data = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_data / $limit);

// Query data riwayat pembelian
$sql = "
    SELECT 
        pd.idpembelian_det,
        pd.id_barang,
        pd.barcode,
        pd.nama_barang,
        t.nama_toko,
        p.tgl_beli AS tanggal_pembelian,
        pd.qty AS stok_masuk,
        pd.harga_beli_baru AS harga_beli,
        (pd.qty * pd.harga_beli_baru) AS total_beli
    FROM pembelian_det pd
    JOIN pembelian p ON p.id_beli = pd.id_beli
    LEFT JOIN toko t ON t.id_toko = p.id_toko
    WHERE t.id_perusahaan = $id_perusahaan
      AND DATE(p.tgl_beli) BETWEEN '$tgl_awal' AND '$tgl_akhir'
      $filter_toko
    ORDER BY p.tgl_beli DESC, pd.idpembelian_det DESC
";

// Ambil total penjualan per barang
$jual_sql = "
    SELECT pjdet.barang_id, SUM(pjdet.qty) AS total_terjual
    FROM penjualan_detail pjdet
    JOIN penjualan pj ON pj.idpenjualan = pjdet.penjualan_id
    WHERE pj.id_toko IN (SELECT id_toko FROM toko WHERE id_perusahaan = $id_perusahaan)
      AND DATE(pj.tgl_jual) BETWEEN '$tgl_awal' AND '$tgl_akhir'
      $filter_toko_penjualan
    GROUP BY pjdet.barang_id
";

$jual_result = $conn->query($jual_sql);
$penjualan = [];
while ($r = $jual_result->fetch_assoc()) {
    $penjualan[$r['barang_id']] = $r['total_terjual'];
}

// Hitung stok sisa per batch (LIFO)
$rows = [];
$result = $conn->query($sql);
while($row = $result->fetch_assoc()) {
    $id_barang = $row['id_barang'];
    $stok_masuk = (int)$row['stok_masuk'];
    $stok_terjual = 0;

    if (isset($penjualan[$id_barang]) && $penjualan[$id_barang] > 0) {
        if ($penjualan[$id_barang] >= $stok_masuk) {
            $stok_terjual = $stok_masuk;
            $penjualan[$id_barang] -= $stok_masuk;
        } else {
            $stok_terjual = $penjualan[$id_barang];
            $penjualan[$id_barang] = 0;
        }
    }

    $row['stok_terjual'] = $stok_terjual;
    $row['stok_sisa'] = $stok_masuk - $stok_terjual;
    $rows[] = $row;
}

// Hitung total keseluruhan (tanpa query ulang)
$total_keseluruhan_qty = 0;
$total_keseluruhan_pembelian = 0;
$total_stok_terjual = 0;
$total_stok_sisa = 0;

foreach ($rows as $row) {
    $total_keseluruhan_qty       += (int)($row['stok_masuk'] ?? 0);
    $total_stok_terjual          += (int)($row['stok_terjual'] ?? 0);
    $total_stok_sisa             += (int)($row['stok_sisa'] ?? 0);
    $total_keseluruhan_pembelian += (float)($row['stok_masuk'] * ($row['harga_beli'] ?? 0));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Riwayat Pembelian Stok - <?= htmlspecialchars($nama_perusahaan); ?></title>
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
</style>
</head>

<body>
    <header class="admin-header">
        <div class="container admin-header-content">
            <h1><i class="fas fa-history"></i> Riwayat Stok</h1>
            <nav class="admin-nav">
                <a href="laporan_stok_global.php"><i class="fas fa-arrow-left"></i> Kembali</a>
                <a href="dashboard_admin_perusahaan.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <h1 class="page-title"><i class="fas fa-file-alt"></i> Riwayat Stok Semua Toko</h1>
            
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
                            <label class="form-label">Toko</label>
                            <select name="id_toko" class="form-control">
                                <option value="">Semua Toko</option>
                                <?php
                                $toko = $conn->query("SELECT id_toko, nama_toko FROM toko WHERE id_perusahaan='$id_perusahaan'");
                                while($t = $toko->fetch_assoc()){
                                    $selected = ($id_toko_filter == $t['id_toko']) ? 'selected' : '';
                                    echo "<option value='{$t['id_toko']}' $selected>{$t['nama_toko']}</option>";
                                }
                                ?>
                            </select>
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

            <!-- Summary Stats -->
            <div class="summary-stats">
                <div class="stat-card">
                    <div class="stat-value"><?= $total_data ?></div>
                    <div class="stat-label">Total Transaksi</div>
                </div>

                <div class="stat-card">
                    <div class="stat-value"><?= number_format($total_keseluruhan_qty, 0, ',', '.') ?></div>
                    <div class="stat-label">Total Qty Masuk</div>
                </div>

                <div class="stat-card">
                    <div class="stat-value"><?= number_format($total_stok_terjual, 0, ',', '.') ?></div>
                    <div class="stat-label">Total Terjual</div>
                </div>

                <div class="stat-card">
                    <div class="stat-value"><?= number_format($total_stok_sisa, 0, ',', '.') ?></div>
                    <div class="stat-label">Total Sisa Stok</div>
                </div>

                <div class="stat-card">
                    <div class="stat-value">Rp <?= number_format($total_keseluruhan_pembelian, 0, ',', '.') ?></div>
                    <div class="stat-label">Total Pembelian</div>
                </div>
            </div>

            <!-- Data Table -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-table"></i> Data Riwayat Stok</h3>
                    <div class="action-buttons">
                        <button onclick="exportToExcel()" class="btn btn-success btn-sm">
                            <i class="fas fa-file-excel"></i> Export Excel
                        </button>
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
                                <th>Tanggal Pembelian</th>
                                <th>Nama Barang</th>
                                <th>Barcode</th>
                                <th>Toko</th>
                                <th>Stok Masuk</th>
                                <th>Terjual</th>
                                <th>Sisa</th>
                                <th>Harga Beli Baru</th>
                                <th>Total Beli</th>
                                </tr>
                            </thead>    
                            <tbody>
                                <?php 
                                if (count($rows) > 0) {
                                    $no = $offset + 1;
                                    foreach ($rows as $row) {
                                        $total = (float)($row['stok_masuk'] * $row['harga_beli']);
                                
                                        echo '
                                        <tr>
                                            <td>'.$no.'</td>
                                            <td>'.date('d/m/Y', strtotime($row['tanggal_pembelian'])).'</td>
                                            <td class="text-left">'.htmlspecialchars($row['nama_barang']).'</td>
                                            <td>'.htmlspecialchars($row['barcode']).'</td>
                                            <td class="text-left">'.htmlspecialchars($row['nama_toko']).'</td>
                                            <td class="text-right">'.number_format($row['stok_masuk'],0,',','.').'</td>
                                            <td class="text-right">'.number_format((int)($row['stok_terjual'] ?? 0), 0, ',', '.').'</td>
                                            <td class="text-right">'.number_format((int)($row['stok_sisa'] ?? 0), 0, ',', '.').'</td>
                                            <td class="text-right">'.number_format($row['harga_beli'],0,',','.').'</td>
                                            <td class="text-right">'.number_format($row['total_beli'],0,',','.').'</td>
                                        </tr>';
                                        $no++;
                                    }

                                echo "<tfoot>
                                    <tr class='total-row'>
                                        <th colspan='5'>TOTAL KESELURUHAN</th>
                                        <th class='text-right'>".number_format($total_keseluruhan_qty,0,',','.')."</th>
                                        <th class='text-right'>".number_format($total_stok_terjual,0,',','.')."</th>
                                        <th class='text-right'>".number_format($total_stok_sisa,0,',','.')."</th>
                                        <th></th>
                                        <th class='text-right'>".number_format($total_keseluruhan_pembelian,0,',','.')."</th>
                                    </tr>
                                </tfoot>";
                                } else {
                                    echo "<tr>
                                        <td colspan='10' class='empty-state'>
                                            <i class='fas fa-inbox'></i>
                                            <p>Tidak ada data riwayat pembelian stok pada periode yang dipilih</p>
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
                        Menampilkan <?= min($limit, $result ? $result->num_rows : 0) ?> dari <?= $total_data ?> data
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
    
    // Export to Excel (CSV)
    function exportToExcel() {
        let csv = 'No,Tanggal Pembelian,Nama Barang,Barcode,Toko,Stok Masuk,Terjual,Sisa, Harga Beli Baru,Total Beli\n';
        const rows = document.querySelectorAll('.data-table tbody tr');
        rows.forEach((row, index) => {
            // Skip footer row
            if (row.classList.contains('total-row')) return;
            
            const cols = row.querySelectorAll('td');
            const rowData = Array.from(cols).map(col => {
                let text = col.textContent.trim();
                // Handle currency formatting
                if (text.includes('Rp')) {
                    text = text.replace('Rp', '').replace(/\./g, '');
                }
                // Escape commas and quotes
                return `"${text.replace(/"/g, '""')}"`;
            });
            csv += rowData.join(',') + '\n';
        });
        
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'riwayat_stok_' + new Date().toISOString().split('T')[0] + '.csv';
        a.click();
        window.URL.revokeObjectURL(url);
    }
    </script>
</body>
</html>