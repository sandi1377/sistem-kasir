<?php
session_start();
include "../config/koneksi.php";

if(!isset($_SESSION['id_user']) || $_SESSION['id_level'] != 4){
    header("Location: ../login.php");
    exit;
}

$id_toko = (int)$_SESSION['id_toko'];

// Ambil nama toko untuk ditampilkan
$qToko = $conn->query("SELECT nama_toko FROM toko WHERE id_toko = $id_toko LIMIT 1");
$nama_toko = ($qToko && $qToko->num_rows > 0) ? $qToko->fetch_assoc()['nama_toko'] : 'Cabang';

// Ambil semua barang yang ditambahkan ke toko kasir saat ini
$barang = $conn->query("SELECT * FROM barang WHERE id_toko=$id_toko ORDER BY nama_barang ASC");

// Hitung total barang dan stok
$total_barang = 0;
$total_stok = 0;
$barang_data = [];

while($b = $barang->fetch_assoc()){ 
    $harga_jual = (float)($b['harga_jual'] ?? 0);
    $stok = (int)($b['stok'] ?? 0);
    
    $barang_data[] = [
        'nama_barang' => $b['nama_barang'],
        'barcode' => $b['barcode'],
        'harga_jual' => $harga_jual,
        'stok' => $stok
    ];
    
    $total_barang++;
    $total_stok += $stok;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Barang - <?= htmlspecialchars($nama_toko) ?></title>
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
        padding: 8px 16px;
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

    .stok-low {
        background-color: #fff3e0;
        color: #f57c00;
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 500;
    }

    .stok-normal {
        background-color: #e8f5e9;
        color: #388e3c;
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 500;
    }

    .stok-out {
        background-color: #ffebee;
        color: #d32f2f;
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 500;
    }

    .action-buttons {
        display: flex;
        gap: 10px;
        justify-content: flex-end;
        flex-wrap: wrap;
    }
    </style>
</head>
<body>
    <header class="admin-header">
        <div class="container admin-header-content">
            <h1><i class="fas fa-boxes"></i> Daftar Barang</h1>
            <nav class="admin-nav">
                <a href="dashboard_admin_cabang.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <h1 class="page-title"><i class="fas fa-box-open"></i> Daftar Barang - <?= htmlspecialchars($nama_toko) ?></h1>
            
            <a href="input_penjualan.php" class="back-link">
                <i class="fas fa-arrow-left"></i> Kembali ke Input Penjualan
            </a>

            <!-- Summary Stats -->
            <div class="summary-stats">
                <div class="stat-card">
                    <div class="stat-value"><?= $total_barang ?></div>
                    <div class="stat-label">Total Barang</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?= $total_stok ?></div>
                    <div class="stat-label">Total Stok</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">
                        <?= count(array_filter($barang_data, function($item) { return $item['stok'] <= 0; })) ?>
                    </div>
                    <div class="stat-label">Stok Habis</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">
                        <?= count(array_filter($barang_data, function($item) { return $item['stok'] > 0 && $item['stok'] <= 10; })) ?>
                    </div>
                    <div class="stat-label">Stok Menipis</div>
                </div>
            </div>

            <!-- Data Table -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-table"></i> Daftar Seluruh Barang</h3>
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
                                    <th>Barcode</th>
                                    <th>Harga Jual (Rp)</th>
                                    <th>Stok</th>
                                    <th>Status Stok</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($barang_data)): ?>
                                <tr>
                                    <td colspan="6" class="empty-state">
                                        <i class="fas fa-box-open"></i>
                                        <p>Belum ada barang yang terdaftar</p>
                                    </td>
                                </tr>
                                <?php else: ?>
                                <?php foreach($barang_data as $index => $b): ?>
                                <?php
                                $stok_status = '';
                                if ($b['stok'] <= 0) {
                                    $stok_status = 'stok-out';
                                    $status_text = 'HABIS';
                                } elseif ($b['stok'] <= 10) {
                                    $stok_status = 'stok-low';
                                    $status_text = 'MENIPIS';
                                } else {
                                    $stok_status = 'stok-normal';
                                    $status_text = 'TERSEDIA';
                                }
                                ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td class="text-left"><?= htmlspecialchars($b['nama_barang']) ?></td>
                                    <td><code><?= htmlspecialchars($b['barcode']) ?></code></td>
                                    <td class="text-right"><?= number_format($b['harga_jual'], 0, ',', '.') ?></td>
                                    <td class="text-right"><?= number_format($b['stok'], 0, ',', '.') ?></td>
                                    <td><span class="<?= $stok_status ?>"><?= $status_text ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                                
                                <tfoot>
                                    <tr class="total-row">
                                        <th colspan="3">TOTAL KESELURUHAN</th>
                                        <th></th>
                                        <th class="text-right"><?= number_format($total_stok, 0, ',', '.') ?></th>
                                        <th></th>
                                    </tr>
                                </tfoot>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
    // Auto-print functionality if needed
    document.addEventListener('DOMContentLoaded', function() {
        // Add any additional functionality here if needed
    });
    </script>
</body>
</html>