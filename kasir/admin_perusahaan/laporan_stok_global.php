<?php
session_start();
include "../config/koneksi.php";

$id_perusahaan = $_SESSION['id_perusahaan'] ?? 0;
$nama_perusahaan = $_SESSION['nama_perusahaan'] ?? 'Admin Panel';

if(!$id_perusahaan){
    echo "Akses ditolak!";
    exit;
}

// Ambil semua barang dan stok perusahaan ini
$stok_all = $conn->query("
    SELECT b.*, t.nama_toko
    FROM barang b
    LEFT JOIN toko t ON b.id_toko = t.id_toko
    WHERE b.id_perusahaan = '$id_perusahaan'
    ORDER BY b.nama_barang ASC
");

// Hitung summary stok
$total_barang = 0;
$total_qty = 0;
$total_nilai = 0;
$stok_rendah = 0;

while($s = $stok_all->fetch_assoc()){
    $total_barang++;
    $stok = (int)$s['stok'];
    $harga_beli = (float)($s['harga_beli'] ?? 0);
    
    $total_qty += $stok;
    $total_nilai += $stok * $harga_beli;
    
    // Hitung stok rendah (kurang dari 10)
    if($stok < 10) {
        $stok_rendah++;
    }
}
mysqli_data_seek($stok_all, 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Stok Global - <?= htmlspecialchars($nama_perusahaan); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Roboto', sans-serif;
            background: #f8f9fa;
            color: #333;
            padding-top: 80px;
        }

        /* Header */
        .header {
            background: linear-gradient(135deg, #ee4d2d, #ff6633);
            color: white;
            padding: 16px 0;
            box-shadow: 0 2px 8px rgba(238, 77, 45, 0.15);
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            z-index: 1000;
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 18px;
            font-weight: 600;
        }

        .header-actions {
            display: flex;
            gap: 12px;
        }

        .btn-header {
            background: rgba(255,255,255,0.1);
            color: white;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            transition: background 0.2s;
            border: none;
            cursor: pointer;
        }

        .btn-header:hover {
            background: rgba(255,255,255,0.2);
            color: white;
        }

        /* Container */
        .container {
            max-width: 1200px;
            margin: 24px auto;
            padding: 0 20px;
        }

        /* Page Header */
        .page-header {
            text-align: center;
            margin-bottom: 32px;
        }

        .page-title {
            font-size: 28px;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }

        .page-subtitle {
            font-size: 16px;
            color: #666;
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
            transition: transform 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-2px);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            margin: 0 auto 12px;
        }

        .stat-icon.blue { background: #e3f2fd; color: #1976d2; }
        .stat-icon.green { background: #e8f5e8; color: #388e3c; }
        .stat-icon.orange { background: #fff3e0; color: #f57c00; }
        .stat-icon.red { background: #ffebee; color: #d32f2f; }

        .stat-value {
            font-size: 24px;
            font-weight: 600;
            color: #ee4d2d;
            margin-bottom: 4px;
        }

        .stat-label {
            font-size: 13px;
            color: #666;
            font-weight: 500;
        }

        /* Filter Section */
        .filter-section {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            border: 1px solid #f0f0f0;
            margin-bottom: 24px;
        }

        .filter-title {
            font-size: 16px;
            font-weight: 600;
            color: #333;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
        }

        .filter-item {
            display: flex;
            flex-direction: column;
        }

        .filter-label {
            font-size: 13px;
            color: #666;
            margin-bottom: 6px;
        }

        .filter-input,
        .filter-select {
            padding: 10px 12px;
            border: 2px solid #f0f0f0;
            border-radius: 8px;
            font-size: 14px;
        }

        .filter-input:focus,
        .filter-select:focus {
            outline: none;
            border-color: #ee4d2d;
        }

        /* Table Container */
        .table-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            border: 1px solid #f0f0f0;
            overflow: hidden;
        }

        .table-header {
            padding: 20px;
            background: #fafafa;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .table-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .table-actions {
            display: flex;
            gap: 8px;
        }

        .btn-export {
            background: #28a745;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 13px;
            cursor: pointer;
            transition: background 0.2s;
        }

        .btn-export:hover {
            background: #218838;
        }

        /* Data Table */
        .table-scroll {
            overflow-x: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #555;
            border-bottom: 2px solid #f0f0f0;
            font-size: 13px;
            white-space: nowrap;
        }

        .data-table td {
            padding: 12px;
            border-bottom: 1px solid #f0f0f0;
            font-size: 14px;
        }

        .data-table tr:hover {
            background: #f8f9fa;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        /* Stock Status */
        .stock-status {
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
        }

        .stock-high {
            background: #d4edda;
            color: #155724;
        }

        .stock-medium {
            background: #fff3cd;
            color: #856404;
        }

        .stock-low {
            background: #f8d7da;
            color: #721c24;
        }

        .stock-empty {
            background: #f5c6cb;
            color: #721c24;
        }

        /* No Data */
        .no-data {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            border: 1px solid #f0f0f0;
        }

        .no-data-icon {
            font-size: 48px;
            color: #ddd;
            margin-bottom: 16px;
        }

        .no-data-text {
            font-size: 16px;
            color: #666;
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

        /* Print Styles */
        @media print {
            .header, .btn-header, .filter-section, .table-actions, .btn-export {
                display: none;
            }

            .container {
                max-width: none;
                margin: 0;
                padding: 0;
            }

            .table-container {
                box-shadow: none;
                border: 1px solid #ddd;
            }

            .summary-stats {
                margin-bottom: 20px;
            }

            .stat-card {
                box-shadow: none;
                border: 1px solid #ddd;
            }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 12px;
            }

            .header-actions {
                width: 100%;
                justify-content: center;
            }

            .page-title {
                font-size: 22px;
                text-align: center;
            }

            .summary-stats {
                grid-template-columns: repeat(2, 1fr);
            }

            .filter-grid {
                grid-template-columns: 1fr;
            }

            .table-header {
                flex-direction: column;
                gap: 12px;
                align-items: flex-start;
            }

            .data-table {
                font-size: 12px;
            }

            .data-table th,
            .data-table td {
                padding: 8px 6px;
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 0 16px;
            }

            .summary-stats {
                grid-template-columns: 1fr;
            }

            .stat-card {
                padding: 16px;
            }

            .filter-section,
            .table-header {
                padding: 16px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-content">
            <div class="logo">
                <i class="fas fa-chart-line"></i>
                Laporan Stok Global
            </div>
            <nav class="admin-nav">
                <a href="dashboard_admin_perusahaan.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a href="riwayat_stok.php"><i class="fas fa-history"></i> Riwayat Stok</a>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">
                <i class="fas fa-boxes"></i>
                Laporan Stok Global
            </h1>
            <p class="page-subtitle"><?= htmlspecialchars($nama_perusahaan); ?></p>
        </div>

        <!-- Summary Stats -->
        <div class="summary-stats">
            <div class="stat-card">
                <div class="stat-icon blue">
                    <i class="fas fa-cubes"></i>
                </div>
                <div class="stat-value"><?= $total_barang ?></div>
                <div class="stat-label">Total Barang</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon green">
                    <i class="fas fa-boxes"></i>
                </div>
                <div class="stat-value"><?= number_format($total_qty) ?></div>
                <div class="stat-label">Total Stok</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon orange">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="stat-value">Rp <?= number_format($total_nilai, 0, ',', '.') ?></div>
                <div class="stat-label">Total Nilai Stok</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon red">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="stat-value"><?= $stok_rendah ?></div>
                <div class="stat-label">Stok Rendah</div>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="filter-section">
            <div class="filter-title">
                <i class="fas fa-filter"></i>
                Filter Data
            </div>
            <div class="filter-grid">
                <div class="filter-item">
                    <label class="filter-label">Cari Barang</label>
                    <input type="text" class="filter-input" id="searchInput" placeholder="Nama barang atau barcode...">
                </div>
                <div class="filter-item">
                    <label class="filter-label">Status Stok</label>
                    <select class="filter-select" id="stockFilter">
                        <option value="">Semua Status</option>
                        <option value="empty">Stok Habis</option>
                        <option value="low">Stok Rendah (&lt;10)</option>
                        <option value="medium">Stok Sedang (10-50)</option>
                        <option value="high">Stok Tinggi (&gt;50)</option>
                    </select>
                </div>
                <div class="filter-item">
                    <label class="filter-label">Toko</label>
                    <select class="filter-select" id="tokoFilter">
                        <option value="">Semua Toko</option>
                        <?php
                        $toko_list = $conn->query("SELECT DISTINCT nama_toko FROM toko WHERE id_perusahaan = '$id_perusahaan'");
                        while($toko = $toko_list->fetch_assoc()):
                        ?>
                            <option value="<?= htmlspecialchars($toko['nama_toko']) ?>"><?= htmlspecialchars($toko['nama_toko']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>
        </div>

        <!-- Data Table -->
        <?php if($stok_all->num_rows > 0): ?>
        <div class="table-container">
            <div class="table-header">
                <h2 class="table-title">
                    <i class="fas fa-table"></i>
                    Data Stok Barang
                </h2>
                <div class="table-actions">
                    <button class="btn-export" onclick="exportToExcel()">
                        <i class="fas fa-file-excel"></i> Export Excel
                    </button>
                </div>
            </div>
            
            <div class="table-scroll">
                <table class="data-table" id="stockTable">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Barang</th>
                            <th>Barcode</th>
                            <th class="text-center">Stok</th>
                            <th class="text-center">Status</th>
                            <th class="text-right">Harga Beli</th>
                            <th class="text-right">Harga Jual</th>
                            <th class="text-right">Nilai Stok</th>
                            <th>Toko</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        while($s = $stok_all->fetch_assoc()):
                            $stok = (int)$s['stok'];
                            $harga_beli = (float)($s['harga_beli'] ?? 0);
                            $harga_jual = (float)($s['harga_jual'] ?? 0);
                            $nilai_stok = $stok * $harga_beli;
                            
                            // Determine stock status
                            if($stok == 0) {
                                $status_class = 'stock-empty';
                                $status_text = 'Habis';
                            } elseif($stok < 10) {
                                $status_class = 'stock-low';
                                $status_text = 'Rendah';
                            } elseif($stok <= 50) {
                                $status_class = 'stock-medium';
                                $status_text = 'Sedang';
                            } else {
                                $status_class = 'stock-high';
                                $status_text = 'Tinggi';
                            }
                        ?>
                        <tr data-nama="<?= strtolower($s['nama_barang']) ?>" 
                            data-barcode="<?= strtolower($s['barcode']) ?>" 
                            data-stok="<?= $stok ?>" 
                            data-toko="<?= strtolower($s['nama_toko']) ?>">
                            <td class="text-center"><?= $no++ ?></td>
                            <td><?= htmlspecialchars($s['nama_barang']) ?></td>
                            <td><?= htmlspecialchars($s['barcode']) ?></td>
                            <td class="text-center"><?= number_format($stok) ?></td>
                            <td class="text-center">
                                <span class="stock-status <?= $status_class ?>"><?= $status_text ?></span>
                            </td>
                            <td class="text-right">Rp <?= number_format($harga_beli, 0, ',', '.') ?></td>
                            <td class="text-right">Rp <?= number_format($harga_jual, 0, ',', '.') ?></td>
                            <td class="text-right">Rp <?= number_format($nilai_stok, 0, ',', '.') ?></td>
                            <td><?= htmlspecialchars($s['nama_toko']) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php else: ?>
        <!-- No Data -->
        <div class="no-data">
            <div class="no-data-icon">
                <i class="fas fa-inbox"></i>
            </div>
            <div class="no-data-text">
                Belum ada data stok untuk perusahaan ini
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script>
        // Search and Filter functionality
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('searchInput');
            const stockFilter = document.getElementById('stockFilter');
            const tokoFilter = document.getElementById('tokoFilter');
            const tableRows = document.querySelectorAll('#stockTable tbody tr');

            function filterTable() {
                const searchTerm = searchInput.value.toLowerCase();
                const stockStatus = stockFilter.value;
                const tokoSelected = tokoFilter.value.toLowerCase();

                tableRows.forEach(row => {
                    const nama = row.getAttribute('data-nama');
                    const barcode = row.getAttribute('data-barcode');
                    const stok = parseInt(row.getAttribute('data-stok'));
                    const toko = row.getAttribute('data-toko');

                    // Search filter
                    const matchesSearch = nama.includes(searchTerm) || barcode.includes(searchTerm);

                    // Stock status filter
                    let matchesStock = true;
                    if (stockStatus) {
                        switch(stockStatus) {
                            case 'empty':
                                matchesStock = stok === 0;
                                break;
                            case 'low':
                                matchesStock = stok > 0 && stok < 10;
                                break;
                            case 'medium':
                                matchesStock = stok >= 10 && stok <= 50;
                                break;
                            case 'high':
                                matchesStock = stok > 50;
                                break;
                        }
                    }

                    // Toko filter
                    const matchesToko = !tokoSelected || toko.includes(tokoSelected);

                    // Show/hide row
                    if (matchesSearch && matchesStock && matchesToko) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            }

            // Add event listeners
            searchInput.addEventListener('input', filterTable);
            stockFilter.addEventListener('change', filterTable);
            tokoFilter.addEventListener('change', filterTable);
        });

        // Export to Excel functionality (basic implementation)
        function exportToExcel() {
            // Simple CSV export
            let csv = 'No,Nama Barang,Barcode,Stok,Status,Harga Beli,Harga Jual,Nilai Stok,Toko\n';
            
            const rows = document.querySelectorAll('#stockTable tbody tr');
            rows.forEach((row, index) => {
                if (row.style.display !== 'none') {
                    const cols = row.querySelectorAll('td');
                    const rowData = Array.from(cols).map(col => 
                        col.textContent.replace(/,/g, ';').trim()
                    );
                    csv += rowData.join(',') + '\n';
                }
            });

            // Download CSV
            const blob = new Blob([csv], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'laporan_stok_' + new Date().toISOString().split('T')[0] + '.csv';
            a.click();
            window.URL.revokeObjectURL(url);
        }
    </script>
</body>
</html>