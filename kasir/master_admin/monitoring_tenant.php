<?php
session_start();
include "../config/koneksi.php";

// Pastikan hanya superadmin yang bisa akses
if (!isset($_SESSION['id_user']) || $_SESSION['id_level'] != 1) {
    header("Location: ../login/index.php");
    exit;
}

$nama_user = $_SESSION['nama_user'] ?? 'Super Admin';

// Ambil data perusahaan + ringkasan
$query = $conn->query("
    SELECT 
        p.id_perusahaan,
        p.nama_perusahaan,
        p.pemilik,
        p.tanggal_dibuat,
        COUNT(DISTINCT t.id_toko) AS total_toko,
        COUNT(DISTINCT u.id_user) AS total_user,
        COUNT(DISTINCT b.id_barang) AS total_barang
    FROM perusahaan p
    LEFT JOIN toko t ON p.id_perusahaan = t.id_perusahaan
    LEFT JOIN users u ON p.id_perusahaan = u.id_perusahaan
    LEFT JOIN barang b ON p.id_perusahaan = b.id_perusahaan
    GROUP BY p.id_perusahaan
    ORDER BY p.id_perusahaan DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Monitoring Tenant - SuperAdmin</title>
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
    max-width: 1200px;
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

/* Table Styles */
.table-responsive {
    overflow-x: auto;
    width: 100%;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
}

.data-table th {
    background-color: #f5f7fa;
    padding: 12px 15px;
    text-align: left;
    font-weight: 600;
    color: var(--secondary);
    border-bottom: 1px solid var(--border-color);
}

.data-table td {
    padding: 12px 15px;
    border-bottom: 1px solid var(--border-color);
}

.data-table tr:hover {
    background-color: #f9f9f9;
}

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
    background-color: #e62e1c;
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

/* Stats Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: var(--card-bg);
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    border-left: 4px solid var(--primary);
}

.stat-card h3 {
    font-size: 14px;
    color: var(--text-secondary);
    margin-bottom: 8px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.stat-card .value {
    font-size: 24px;
    font-weight: 600;
    color: var(--primary);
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
    
    .stats-grid {
        grid-template-columns: 1fr;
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
        font-size: 14px;
    }
    
    .data-table th, 
    .data-table td {
        padding: 8px 10px;
    }
}

.text-right {
    text-align: right;
}

.text-center {
    text-align: center;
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

.footer {
    text-align: center;
    color: var(--text-secondary);
    padding: 20px;
    margin-top: 40px;
    border-top: 1px solid var(--border-color);
}
</style>
</head>

<body>
    <header class="admin-header">
        <div class="container admin-header-content">
            <h1><i class="fas fa-clipboard-list"></i> Monitoring Tenant</h1>
            <nav class="admin-nav">
                <a href="dashboard_admin.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <h1 class="page-title"><i class="fas fa-building"></i> Monitoring Semua Perusahaan (Tenant)</h1>

            <!-- Statistics Overview -->
            <?php
            // Hitung statistik total
            $total_perusahaan = $query->num_rows;
            $total_toko_all   = $conn->query("SELECT COUNT(*) AS total FROM toko")->fetch_assoc()['total'] ?? 0;
            $total_user_all   = $conn->query("SELECT COUNT(*) AS total FROM users")->fetch_assoc()['total'] ?? 0;
            $total_barang_all = $conn->query("SELECT COUNT(*) AS total FROM barang")->fetch_assoc()['total'] ?? 0;

            $total_query = [
                'total_toko_all'   => $total_toko_all,
                'total_user_all'   => $total_user_all,
                'total_barang_all' => $total_barang_all
            ];
            ?>
            <div class="stats-grid">
                <div class="stat-card">
                    <h3><i class="fas fa-building"></i> Total Perusahaan</h3>
                    <div class="value"><?= number_format($total_perusahaan); ?></div>
                </div>
                <div class="stat-card">
                    <h3><i class="fas fa-store"></i> Total Toko</h3>
                    <div class="value"><?= number_format($total_query['total_toko_all'] ?? 0); ?></div>
                </div>
                <div class="stat-card">
                    <h3><i class="fas fa-users"></i> Total User</h3>
                    <div class="value"><?= number_format($total_query['total_user_all'] ?? 0); ?></div>
                </div>
                <div class="stat-card">
                    <h3><i class="fas fa-box"></i> Total Barang</h3>
                    <div class="value"><?= number_format($total_query['total_barang_all'] ?? 0); ?></div>
                </div>
            </div>

            <!-- Daftar Perusahaan -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-list"></i> Daftar Semua Perusahaan</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nama Perusahaan</th>
                                    <th>Pemilik</th>
                                    <th>Tanggal Dibuat</th>
                                    <th class="text-center">Toko</th>
                                    <th class="text-center">User</th>
                                    <th class="text-center">Barang</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($query->num_rows > 0): 
                                    mysqli_data_seek($query, 0);
                                    while($r = $query->fetch_assoc()): 
                                        $tgl_dibuat = date('d/m/Y H:i', strtotime($r['tanggal_dibuat'] ?? 'now'));
                                ?>
                                    <tr>
                                        <td>
                                            <span class="badge badge-secondary"><?= $r['id_perusahaan']; ?></span>
                                        </td>
                                        <td>
                                            <strong><?= htmlspecialchars($r['nama_perusahaan']); ?></strong>
                                        </td>
                                        <td><?= htmlspecialchars($r['pemilik'] ?? '-'); ?></td>
                                        <td><?= $tgl_dibuat; ?></td>
                                        <td class="text-center">
                                            <span class="badge <?= $r['total_toko'] > 0 ? 'badge-success' : 'badge-secondary'; ?>">
                                                <?= $r['total_toko']; ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge <?= $r['total_user'] > 0 ? 'badge-info' : 'badge-secondary'; ?>">
                                                <?= $r['total_user']; ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge <?= $r['total_barang'] > 0 ? 'badge-warning' : 'badge-secondary'; ?>">
                                                <?= $r['total_barang']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="detail_tenant.php?id=<?= $r['id_perusahaan']; ?>" class="btn btn-info btn-sm">
                                                    <i class="fas fa-eye"></i> Detail
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; 
                                else: ?>
                                    <tr>
                                        <td colspan="8" class="empty-state">
                                            <i class="fas fa-building"></i>
                                            <p>Belum ada data perusahaan</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>