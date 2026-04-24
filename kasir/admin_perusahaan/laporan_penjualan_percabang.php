<?php
session_start();
include "../config/koneksi.php";

// Pastikan admin perusahaan login
$id_perusahaan = $_SESSION['id_perusahaan'] ?? 0;
$nama_perusahaan = $_SESSION['nama_perusahaan'] ?? 'Admin Panel';

if(!$id_perusahaan){
    echo "Akses ditolak!";
    exit;
}

$cabang_input = $_GET['cabang'] ?? '';
$tgl_awal  = $_GET['tgl_awal']  ?? date("Y-m-01");
$tgl_akhir = $_GET['tgl_akhir'] ?? date("Y-m-d");

$penjualan_all = null;
$cabang = '';

if ($cabang_input) {
    // Tentukan kondisi pencarian cabang
    if (is_numeric($cabang_input)) {
        $where_penjualan = "t.id_toko = " . (int)$cabang_input . " AND t.id_perusahaan = '$id_perusahaan'";
        $cabang_row = $conn->query("
            SELECT nama_toko FROM toko 
            WHERE id_toko = " . (int)$cabang_input . " AND id_perusahaan = '$id_perusahaan'
        ")->fetch_assoc();
    } else {
        $search = $conn->real_escape_string($cabang_input);
        $where_penjualan = "t.nama_toko LIKE '%$search%' AND t.id_perusahaan = '$id_perusahaan'";
        $cabang_row = $conn->query("
            SELECT nama_toko FROM toko 
            WHERE nama_toko LIKE '%$search%' AND id_perusahaan = '$id_perusahaan' 
            LIMIT 1
        ")->fetch_assoc();
    }

    $cabang = $cabang_row['nama_toko'] ?? 'Tidak Diketahui';

    // Query laporan per cabang — sama seperti laporan global tapi difilter satu cabang
    $sql = "
        SELECT 
            t.nama_toko,
            d.barang_id,
            d.nama_barang,
            d.harga_beli,
            d.harga_jual,
            SUM(d.qty) AS total_qty,
            SUM(d.harga_beli * d.qty) AS total_modal,
            SUM(d.harga_jual * d.qty * (1 - d.diskon / 100)) AS total_penjualan,
            SUM(d.selisih * d.qty) AS total_selisih,
            SUM(d.laba_bersih * d.qty) AS total_laba_bersih
        FROM penjualan_detail d
        JOIN penjualan p ON d.penjualan_id = p.idpenjualan
        JOIN toko t ON p.id_toko = t.id_toko
        WHERE $where_penjualan
          AND DATE(p.tgl_jual) BETWEEN '$tgl_awal' AND '$tgl_akhir'
        GROUP BY 
            t.id_toko, 
            t.nama_toko, 
            d.barang_id, 
            d.nama_barang, 
            d.harga_beli, 
            d.harga_jual
        ORDER BY d.nama_barang ASC
    ";

    $penjualan_all = $conn->query($sql);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Laporan Penjualan Per Cabang - <?= htmlspecialchars($nama_perusahaan) ?></title>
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
    flex: 1;
    min-width: 250px;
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
    
    .form-control {
        min-width: auto;
    }
    
    .main-content {
        padding: 120px 0 40px;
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

.cabang-info {
    background: linear-gradient(to right, var(--primary), var(--primary-hover));
    color: white;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    text-align: center;
}

.cabang-info h2 {
    margin-bottom: 5px;
    font-size: 20px;
}

.cabang-info p {
    opacity: 0.9;
    font-size: 14px;
}

.action-buttons {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
    margin-bottom: 20px;
}
</style>
</head>

<body>
    <header class="admin-header">
        <div class="container admin-header-content">
            <h1><i class="fas fa-store"></i> Laporan Per Cabang</h1>
            <nav class="admin-nav">
                <a href="laporan_penjualan.php"><i class="fas fa-arrow-left"></i> Kembali</a>
                <a href="dashboard_admin_perusahaan.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container"><h1 class="page-title"><i class="fas fa-chart-bar"></i> Laporan Penjualan Per Cabang</h1>
            <!-- Filter Form -->
            <div class="filter-form">
                <form method="get" action="">
                    <div class="form-group">
                        <div style="flex: 2;">
                            <label class="form-label">Cari Cabang</label>
                            <input type="text" name="cabang" class="form-control" 
                                   placeholder="Masukkan ID toko atau nama cabang..." 
                                   value="<?= htmlspecialchars($cabang_input) ?>" required>
                        </div>
                        <div style="flex: 1;">
                            <label class="form-label">Dari Tanggal</label>
                            <input type="date" name="tgl_awal" value="<?= htmlspecialchars($tgl_awal) ?>" class="form-control">
                        </div>
                        <div style="flex: 1;">
                            <label class="form-label">Sampai Tanggal</label>
                            <input type="date" name="tgl_akhir" value="<?= htmlspecialchars($tgl_akhir) ?>" class="form-control">
                        </div>
                        <div style="align-self: end;">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i> Cari Laporan
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <?php if (!$cabang_input): ?>
                <!-- Empty Search State -->
                <div class="card">
                    <div class="card-body">
                        <div class="empty-state">
                            <i class="fas fa-search fa-3x" style="color: var(--primary);"></i>
                            <h3>Masukkan Kriteria Pencarian</h3>
                            <p>Gunakan form di atas untuk mencari laporan penjualan cabang tertentu</p>
                        </div>
                    </div>
                </div>

            <?php elseif ($penjualan_all && $penjualan_all->num_rows > 0): ?>
                <!-- Cabang Info -->
                <div class="cabang-info">
                    <h2><i class="fas fa-store"></i> <?= htmlspecialchars($cabang) ?></h2>
                    <p>Laporan Penjualan Periode <?= date('d/m/Y', strtotime($tgl_awal)) ?> - <?= date('d/m/Y', strtotime($tgl_akhir)) ?></p>
                </div>

                <!-- Action Buttons -->
                <div class="action-buttons">
                    <button onclick="window.print()" class="btn btn-secondary">
                        <i class="fas fa-print"></i> Cetak Laporan
                    </button>
                    <a href="?cabang=<?= urlencode($cabang_input) ?>&tgl_awal=<?= $tgl_awal ?>&tgl_akhir=<?= $tgl_akhir ?>&export=excel" class="btn btn-success">
                        <i class="fas fa-file-excel"></i> Export Excel
                    </a>
                </div>

                <!-- Data Table -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-table"></i> Detail Penjualan Per Barang</h3>
                        <span class="badge badge-info"><?= $penjualan_all->num_rows ?> Barang</span>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>No</th>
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
                                    $no = 1;
                                    $grand_penjualan = $grand_modal = $grand_selisih = $grand_laba = 0;
                                    while($row = $penjualan_all->fetch_assoc()):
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
                                    ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td class="text-left"><?= htmlspecialchars($row['nama_barang']) ?></td>
                                        <td><?= number_format($harga_beli, 0, ',', '.') ?></td>
                                        <td><?= number_format($harga_jual, 0, ',', '.') ?></td>
                                        <td>
                                            <span class="badge badge-info"><?= number_format($total_qty, 0, ',', '.') ?></span>
                                        </td>
                                        <td><?= number_format($total_modal, 0, ',', '.') ?></td>
                                        <td><?= number_format($total_penjualan, 0, ',', '.') ?></td>
                                        <td><?= number_format($total_selisih, 0, ',', '.') ?></td>
                                        <td><?= number_format($total_laba, 0, ',', '.') ?></td>
                                        <td class="<?= $margin_class ?>"><?= number_format($margin, 2, ',', '.') ?>%</td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                                <tfoot>
                                    <?php
                                    $margin_global = ($grand_penjualan > 0)
                                        ? ($grand_laba / $grand_penjualan) * 100
                                        : 0;
                                    $global_class = $margin_global >= 0 ? 'profit-positive' : 'profit-negative';
                                    ?>
                                    <tr class="total-row">
                                        <th colspan="5">TOTAL <?= htmlspecialchars($cabang) ?></th>
                                        <th><?= number_format($grand_modal, 0, ',', '.') ?></th>
                                        <th><?= number_format($grand_penjualan, 0, ',', '.') ?></th>
                                        <th><?= number_format($grand_selisih, 0, ',', '.') ?></th>
                                        <th><?= number_format($grand_laba, 0, ',', '.') ?></th>
                                        <th class="<?= $global_class ?>"><?= number_format($margin_global, 2, ',', '.') ?>%</th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

            <?php else: ?>
                <!-- No Data State -->
                <div class="card">
                    <div class="card-body">
                        <div class="empty-state">
                            <i class="fas fa-inbox fa-3x"></i>
                            <h3>Data Tidak Ditemukan</h3>
                            <p>Tidak ada data penjualan untuk cabang "<?= htmlspecialchars($cabang_input) ?>" pada periode yang dipilih</p>
                            <p class="text-secondary" style="margin-top: 10px; font-size: 14px;">
                                Pastikan ID toko atau nama cabang benar dan terdapat transaksi pada periode tersebut
                            </p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
    // Auto-focus on search input
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.querySelector('input[name="cabang"]');
        if (searchInput) {
            searchInput.focus();
        }
    });

    // Add confirmation for Excel export
    document.addEventListener('DOMContentLoaded', function() {
        const excelLinks = document.querySelectorAll('a[href*="export=excel"]');
        excelLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                if (!confirm('Export data ke Excel?')) {
                    e.preventDefault();
                }
            });
        });
    });
    </script>
</body>
</html>