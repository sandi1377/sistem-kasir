<?php
session_start();
include "../config/koneksi.php";

// Pastikan hanya superadmin yang bisa akses
if (!isset($_SESSION['id_user']) || $_SESSION['id_level'] != 1) {
    header("Location: ../login/index.php");
    exit;
}

// Ambil parameter ID perusahaan
$id_perusahaan = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id_perusahaan <= 0) {
    header("Location: monitoring_tenant.php");
    exit;
}

// Ambil data perusahaan
$q_perusahaan = $conn->query("SELECT * FROM perusahaan WHERE id_perusahaan = $id_perusahaan");
if ($q_perusahaan->num_rows == 0) {
    echo "<h2>Data perusahaan tidak ditemukan.</h2>";
    exit;
}
$perusahaan = $q_perusahaan->fetch_assoc();

// Ambil data toko
$q_toko = $conn->query("
    SELECT id_toko, nama_toko, alamat_toko, no_wa, kepala_toko
    FROM toko 
    WHERE id_perusahaan = $id_perusahaan
    ORDER BY id_toko ASC
");

// Ambil data user
$q_user = $conn->query("
    SELECT 
        u.id_user, 
        u.nama_user, 
        u.username, 
        l.nama_level
    FROM users AS u
    LEFT JOIN level AS l ON u.id_level = l.id_level
    WHERE u.id_perusahaan = $id_perusahaan
    ORDER BY u.id_level ASC
");

// Ambil data barang
$q_barang = $conn->query("
    SELECT id_barang, nama_barang, stok, harga_beli, harga_jual
    FROM barang
    WHERE id_perusahaan = $id_perusahaan
    ORDER BY id_barang ASC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Detail Tenant - <?= htmlspecialchars($perusahaan['nama_perusahaan']); ?></title>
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

.badge-danger {
    background-color: #ffebee;
    color: #d32f2f;
}

/* Info Box Styles */
.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 15px;
    margin-bottom: 20px;
}

.info-item {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 6px;
    border-left: 4px solid var(--primary);
}

.info-item h4 {
    color: var(--text-secondary);
    margin-bottom: 5px;
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.info-item p {
    color: var(--text-primary);
    font-size: 16px;
    font-weight: 500;
}

/* Stats Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 15px;
    margin-bottom: 25px;
}

.stat-card {
    background: var(--card-bg);
    padding: 15px;
    border-radius: 8px;
    text-align: center;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    border: 1px solid var(--border-color);
}

.stat-card .value {
    font-size: 24px;
    font-weight: 600;
    color: var(--primary);
    margin-bottom: 5px;
}

.stat-card .label {
    font-size: 12px;
    color: var(--text-secondary);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
}

/* Tabs (Filter Tampilan Data) */
.tabs {
    display: flex;
    gap: 10px;
    margin: 20px 0;
    border-bottom: 1px solid var(--border-color);
    padding-bottom: 10px;
}

.tab-btn {
    background: none;
    border: none;
    padding: 10px 18px;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 500;
    color: var(--text-secondary);
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 8px;
}

.tab-btn.active {
    background-color: var(--primary);
    color: white;
}

.tab-btn:hover:not(.active) {
    background-color: #f0f0f0;
}

.tab-content {
    display: none;
}

.tab-content.active {
    display: block;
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
    
    .info-grid {
        grid-template-columns: 1fr;
    }
    
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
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
    
    .stats-grid {
        grid-template-columns: 1fr;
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
</style>
</head>

<body>
    <header class="admin-header">
        <div class="container admin-header-content">
            <h1><i class="fas fa-building"></i> Detail Tenant</h1>
            <nav class="admin-nav">
                <a href="monitoring_tenant.php"><i class="fas fa-arrow-left"></i> Kembali</a>
                <a href="dashboard_admin.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <h1 class="page-title"><i class="fas fa-building"></i> Detail Perusahaan: <?= htmlspecialchars($perusahaan['nama_perusahaan']); ?></h1>

            <!-- Statistics Overview -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="value"><?= $q_toko->num_rows; ?></div>
                    <div class="label"><i class="fas fa-store"></i> Total Toko</div>
                </div>
                <div class="stat-card">
                    <div class="value"><?= $q_user->num_rows; ?></div>
                    <div class="label"><i class="fas fa-users"></i> Total User</div>
                </div>
                <div class="stat-card">
                    <div class="value"><?= $q_barang->num_rows; ?></div>
                    <div class="label"><i class="fas fa-box"></i> Total Barang</div>
                </div>
            </div>

            <!-- Informasi Perusahaan -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-info-circle"></i> Informasi Perusahaan</h3>
                </div>
                <div class="card-body">
                    <div class="info-grid">
                        <div class="info-item">
                            <h4><i class="fas fa-user-tie"></i> Pemilik Perusahaan</h4>
                            <p><?= htmlspecialchars($perusahaan['pemilik'] ?? '-'); ?></p>
                        </div>
                        <div class="info-item">
                            <h4><i class="fas fa-map-marker-alt"></i> Alamat</h4>
                            <p><?= htmlspecialchars($perusahaan['alamat'] ?? '-'); ?></p>
                        </div>
                        <div class="info-item">
                            <h4><i class="fas fa-calendar"></i> Tanggal Dibuat</h4>
                            <p><?= htmlspecialchars(date('d/m/Y H:i', strtotime($perusahaan['tanggal_dibuat']))); ?></p>
                        </div>
                        <div class="info-item">
                            <h4><i class="fas fa-id-card"></i> ID Perusahaan</h4>
                            <p><span class="badge badge-secondary"><?= $perusahaan['id_perusahaan']; ?></span></p>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Tabs Navigation -->
            <div class="tabs">
                <button class="tab-btn active" onclick="showTab('toko')">
                    <i class="fas fa-store"></i> Toko
                </button>
                <button class="tab-btn" onclick="showTab('user')">
                    <i class="fas fa-users"></i> User
                </button>
                <button class="tab-btn" onclick="showTab('barang')">
                    <i class="fas fa-box"></i> Barang
                </button>
            </div>

            <!-- Daftar Toko -->
            <div id="tab-toko" class="tab-content active">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-store"></i> Daftar Toko (<?= $q_toko->num_rows; ?>)</h3>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nama Toko</th>
                                        <th>Alamat</th>
                                        <th>No. WhatsApp</th>
                                        <th>Kepala Toko</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($q_toko->num_rows > 0): 
                                        mysqli_data_seek($q_toko, 0);
                                        while($t = $q_toko->fetch_assoc()): ?>
                                        <tr>
                                            <td><span class="badge badge-secondary"><?= $t['id_toko']; ?></span></td>
                                            <td><strong><?= htmlspecialchars($t['nama_toko']); ?></strong></td>
                                            <td><?= htmlspecialchars($t['alamat_toko']); ?></td>
                                            <td>
                                                <?php if($t['no_wa']): ?>
                                                    <span class="badge badge-info"><?= htmlspecialchars($t['no_wa']); ?></span>
                                                <?php else: ?>
                                                    <span class="badge badge-secondary">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars($t['kepala_toko']); ?></td>
                                        </tr>
                                    <?php endwhile; 
                                    else: ?>
                                        <tr>
                                            <td colspan="5" class="empty-state">
                                                <i class="fas fa-store"></i>
                                                <p>Belum ada toko terdaftar</p>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Daftar User -->
            <div id="tab-user" class="tab-content">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-users"></i> Daftar User (<?= $q_user->num_rows; ?>)</h3>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nama User</th>
                                        <th>Username</th>
                                        <th>Level</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if ($q_user->num_rows > 0): 
                                    mysqli_data_seek($q_user, 0);
                                    while($u = $q_user->fetch_assoc()): 
                                        $level_name = $u['nama_level'] ?? 'User';
                                        $badge_class = match(strtolower($u['nama_level'])) {
                                            'super admin' => 'badge-danger',
                                            'kasir' => 'badge-info',
                                            'owner' => 'badge-success',
                                            'admin cabang' => 'badge-warning',
                                            default => 'badge-secondary'
                                        };
                                ?>
                                    <tr>
                                        <td><span class="badge badge-secondary"><?= $u['id_user']; ?></span></td>
                                        <td><strong><?= htmlspecialchars($u['nama_user']); ?></strong></td>
                                        <td>
                                            <?php
                                            // Username hanya ditampilkan jika level-nya Owner, selain itu "-"
                                            echo (strtolower($u['nama_level']) === 'owner')
                                                ? htmlspecialchars($u['username'])
                                                : '-';
                                            ?>
                                        </td>
                                        <td><span class="badge <?= $badge_class; ?>"><?= htmlspecialchars($u['nama_level']); ?></span></td>
                                    </tr>
                                <?php endwhile; else: ?>
                                    <tr>
                                        <td colspan="4" class="empty-state">
                                            <i class="fas fa-users"></i>
                                            <p>Belum ada user terdaftar</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Daftar Barang -->
            <div id="tab-barang" class="tab-content">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-boxes"></i> Daftar Barang (<?= $q_barang->num_rows; ?>)</h3>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nama Barang</th>
                                        <th class="text-center">Stok</th>
                                        <th class="text-right">Harga Beli</th>
                                        <th class="text-right">Harga Jual</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($q_barang->num_rows > 0): 
                                        mysqli_data_seek($q_barang, 0);
                                        while($b = $q_barang->fetch_assoc()): 
                                            $stok_badge = $b['stok'] > 0 ? 'badge-success' : 'badge-warning';
                                    ?>
                                        <tr>
                                            <td><span class="badge badge-secondary"><?= $b['id_barang']; ?></span></td>
                                            <td><strong><?= htmlspecialchars($b['nama_barang']); ?></strong></td>
                                            <td class="text-center">
                                                <span class="badge <?= $stok_badge; ?>">
                                                    <?= number_format($b['stok'] ?? 0); ?>
                                                </span>
                                            </td>
                                            <td class="text-right">Rp <?= number_format($b['harga_beli'] ?? 0, 0, ',', '.'); ?></td>
                                            <td class="text-right">Rp <?= number_format($b['harga_jual'] ?? 0, 0, ',', '.'); ?></td>
                                        </tr>
                                    <?php endwhile; 
                                    else: ?>
                                        <tr>
                                            <td colspan="5" class="empty-state">
                                                <i class="fas fa-box"></i>
                                                <p>Belum ada barang terdaftar</p>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <script>
        function showTab(tabName) {
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            document.getElementById('tab-' + tabName).classList.add('active');
            event.currentTarget.classList.add('active');
        }
    </script>
</body>
</html>