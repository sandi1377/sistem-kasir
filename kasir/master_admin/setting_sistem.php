<?php
session_start();
include "../config/koneksi.php";

// Ambil ID dari session
$login_level     = (int)($_SESSION['id_level'] ?? 0);
$login_id        = (int)($_SESSION['id_user'] ?? 0);
$id_perusahaan   = (int)($_SESSION['id_perusahaan'] ?? 0);
$id_toko         = (int)($_SESSION['id_toko'] ?? 0);

/* ===========================================================
   TAMBAH / EDIT DATA
=========================================================== */
if (isset($_POST['tambah_ket_bayar']) || isset($_POST['edit_ket_bayar'])) {
    $uraian = trim(mysqli_real_escape_string($conn, $_POST['uraian']));
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($uraian) {
        $target_perusahaan = ($login_level == 1) ? 0 : $id_perusahaan;

        if (isset($_POST['edit_ket_bayar'])) {
            $conn->query("UPDATE ket_bayar SET uraian='$uraian' WHERE id_ket=$id");
        } else {
            $conn->query("INSERT INTO ket_bayar (uraian, id_perusahaan) VALUES ('$uraian', $target_perusahaan)");
        }
        header("Location: setting_sistem.php");
        exit;
    } else {
        $error = "Uraian wajib diisi!";
    }
}

if (isset($_POST['tambah_ket_transaksi']) || isset($_POST['edit_ket_transaksi'])) {
    $uraian = trim(mysqli_real_escape_string($conn, $_POST['uraian']));
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($uraian) {
        $target_perusahaan = ($login_level == 1) ? 0 : $id_perusahaan;

        if (isset($_POST['edit_ket_transaksi'])) {
            $conn->query("UPDATE ket_transaksi SET uraian='$uraian' WHERE id_ket=$id");
        } else {
            $conn->query("INSERT INTO ket_transaksi (uraian, id_perusahaan) VALUES ('$uraian', $target_perusahaan)");
        }
        header("Location: setting_sistem.php");
        exit;
    } else {
        $error = "Uraian wajib diisi!";
    }
}

/* ===========================================================
   HAPUS DATA
=========================================================== */
if (isset($_GET['hapus_ket_bayar'])) {
    $id = (int) $_GET['hapus_ket_bayar'];
    $conn->query("DELETE FROM ket_bayar WHERE id_ket=$id");
    header("Location: setting_sistem.php");
    exit;
}

if (isset($_GET['hapus_ket_transaksi'])) {
    $id = (int) $_GET['hapus_ket_transaksi'];
    $conn->query("DELETE FROM ket_transaksi WHERE id_ket=$id");
    header("Location: setting_sistem.php");
    exit;
}

/* ===========================================================
   AMBIL DATA UNTUK EDIT
=========================================================== */
$edit_bayar = null;
$edit_transaksi = null;

if (isset($_GET['edit_ket_bayar'])) {
    $id = (int)$_GET['edit_ket_bayar'];
    $edit_bayar = $conn->query("SELECT * FROM ket_bayar WHERE id_ket=$id")->fetch_assoc();
}
if (isset($_GET['edit_ket_transaksi'])) {
    $id = (int)$_GET['edit_ket_transaksi'];
    $edit_transaksi = $conn->query("SELECT * FROM ket_transaksi WHERE id_ket=$id")->fetch_assoc();
}

/* ===========================================================
   JOIN DENGAN TABEL PERUSAHAAN
=========================================================== */
if ($login_level == 1) {
    $ket_bayar = $conn->query("
        SELECT kb.*, COALESCE(p.nama_perusahaan, 'Global') AS nama_perusahaan
        FROM ket_bayar kb
        LEFT JOIN perusahaan p ON kb.id_perusahaan = p.id_perusahaan
        ORDER BY kb.id_ket ASC
    ");
    $ket_transaksi = $conn->query("
        SELECT kt.*, COALESCE(p.nama_perusahaan, 'Global') AS nama_perusahaan
        FROM ket_transaksi kt
        LEFT JOIN perusahaan p ON kt.id_perusahaan = p.id_perusahaan
        ORDER BY kt.id_ket ASC
    ");
} else {
    $ket_bayar = $conn->query("
        SELECT kb.*, COALESCE(p.nama_perusahaan, 'Global') AS nama_perusahaan
        FROM ket_bayar kb
        LEFT JOIN perusahaan p ON kb.id_perusahaan = p.id_perusahaan
        WHERE kb.id_perusahaan IN (0, $id_perusahaan)
        ORDER BY kb.id_ket ASC
    ");
    $ket_transaksi = $conn->query("
        SELECT kt.*, COALESCE(p.nama_perusahaan, 'Global') AS nama_perusahaan
        FROM ket_transaksi kt
        LEFT JOIN perusahaan p ON kt.id_perusahaan = p.id_perusahaan
        WHERE kt.id_perusahaan IN (0, $id_perusahaan)
        ORDER BY kt.id_ket ASC
    ");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pengaturan Keterangan Sistem</title>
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
    padding: 20px 0;
    margin-top: 85px;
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
.form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 15px;
}

.form-group {
    margin-bottom: 15px;
}

.form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: 500;
    color: var(--text-secondary);
}

.form-control {
    width: 100%;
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

.btn-secondary {
    background-color: #6c757d;
    color: white;
}

.btn-secondary:hover {
    background-color: #5a6268;
}

.btn-sm {
    padding: 6px 10px;
    font-size: 13px;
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

.action-buttons {
    display: flex;
    gap: 8px;
}

/* Tab Styles */
.tabs {
    display: flex;
    gap: 10px;
    margin-bottom: 25px;
    border-bottom: 1px solid var(--border-color);
    padding-bottom: 10px;
}

.tab-btn {
    background: none;
    border: none;
    padding: 12px 20px;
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

/* Alert Styles */
.alert {
    padding: 12px 15px;
    border-radius: 4px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.alert-error {
    background-color: #ffebee;
    color: #d32f2f;
    border-left: 4px solid #d32f2f;
}

.alert-success {
    background-color: #e8f5e9;
    color: #2e7d32;
    border-left: 4px solid #2e7d32;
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
    
    .form-grid {
        grid-template-columns: 1fr;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .tabs {
        flex-direction: column;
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
</style>
</head>

<body>
    <header class="admin-header">
        <div class="container admin-header-content">
            <h1><i class="fas fa-cogs"></i> Pengaturan</h1>
            <nav class="admin-nav">
                <a href="dashboard_admin.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <h1 class="page-title"><i class="fas fa-sliders-h"></i> Pengaturan Keterangan Sistem</h1>

            <?php if(isset($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
            <?php endif; ?>

            <!-- Tabs Navigation -->
            <div class="tabs">
                <button class="tab-btn active" onclick="showTab('bayar')">
                    <i class="fas fa-money-bill-wave"></i> Keterangan Bayar
                </button>
                <button class="tab-btn" onclick="showTab('transaksi')">
                    <i class="fas fa-exchange-alt"></i> Keterangan Transaksi
                </button>
            </div>

            <!-- TAB BAYAR -->
            <div id="tab-bayar" class="tab-content active">
                <!-- Form Tambah/Edit Keterangan Bayar -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas <?= $edit_bayar ? 'fa-edit' : 'fa-plus-circle'; ?>"></i> 
                            <?= $edit_bayar ? 'Edit Keterangan Bayar' : 'Tambah Keterangan Bayar Baru'; ?>
                        </h3>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="form-group">
                                <label for="uraian_bayar">Uraian Keterangan Bayar</label>
                                <input type="text" id="uraian_bayar" name="uraian" class="form-control" 
                                       placeholder="Masukkan uraian keterangan bayar" required
                                       value="<?= htmlspecialchars($edit_bayar['uraian'] ?? ''); ?>">
                            </div>
                            
                            <?php if ($edit_bayar): ?>
                                <input type="hidden" name="id" value="<?= $edit_bayar['id_ket']; ?>">
                                <button type="submit" name="edit_ket_bayar" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Update Keterangan
                                </button>
                                <a href="setting_sistem.php" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Batal
                                </a>
                            <?php else: ?>
                                <button type="submit" name="tambah_ket_bayar" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Tambah Keterangan
                                </button>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <!-- Daftar Keterangan Bayar -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-list"></i> Daftar Keterangan Bayar</h3>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Uraian</th>
                                        <th>Perusahaan</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($r = $ket_bayar->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= $r['id_ket']; ?></td>
                                        <td><?= htmlspecialchars($r['uraian']); ?></td>
                                        <td>
                                            <?php if($r['nama_perusahaan'] == 'Global'): ?>
                                                <span class="badge badge-info">Global</span>
                                            <?php else: ?>
                                                <span class="badge badge-secondary"><?= htmlspecialchars($r['nama_perusahaan']); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <?php if ($login_level == 1 || $r['id_perusahaan'] == $id_perusahaan): ?>
                                                    <a href="?edit_ket_bayar=<?= $r['id_ket']; ?>" class="btn btn-success btn-sm">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </a>
                                                    <a href="?hapus_ket_bayar=<?= $r['id_ket']; ?>" class="btn btn-danger btn-sm" 
                                                       onclick="return confirm('Hapus keterangan bayar ini?')">
                                                        <i class="fas fa-trash"></i> Hapus
                                                    </a>
                                                <?php else: ?>
                                                    <span class="badge badge-secondary">Read Only</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB TRANSAKSI -->
            <div id="tab-transaksi" class="tab-content">
                <!-- Form Tambah/Edit Keterangan Transaksi -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas <?= $edit_transaksi ? 'fa-edit' : 'fa-plus-circle'; ?>"></i> 
                            <?= $edit_transaksi ? 'Edit Keterangan Transaksi' : 'Tambah Keterangan Transaksi Baru'; ?>
                        </h3>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="form-group">
                                <label for="uraian_transaksi">Uraian Keterangan Transaksi</label>
                                <input type="text" id="uraian_transaksi" name="uraian" class="form-control" 
                                       placeholder="Masukkan uraian keterangan transaksi" required
                                       value="<?= htmlspecialchars($edit_transaksi['uraian'] ?? ''); ?>">
                            </div>
                            
                            <?php if ($edit_transaksi): ?>
                                <input type="hidden" name="id" value="<?= $edit_transaksi['id_ket']; ?>">
                                <button type="submit" name="edit_ket_transaksi" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Update Keterangan
                                </button>
                                <a href="setting_sistem.php" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Batal
                                </a>
                            <?php else: ?>
                                <button type="submit" name="tambah_ket_transaksi" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Tambah Keterangan
                                </button>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <!-- Daftar Keterangan Transaksi -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-list"></i> Daftar Keterangan Transaksi</h3>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Uraian</th>
                                        <th>Perusahaan</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($r = $ket_transaksi->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= $r['id_ket']; ?></td>
                                        <td><?= htmlspecialchars($r['uraian']); ?></td>
                                        <td>
                                            <?php if($r['nama_perusahaan'] == 'Global'): ?>
                                                <span class="badge badge-info">Global</span>
                                            <?php else: ?>
                                                <span class="badge badge-secondary"><?= htmlspecialchars($r['nama_perusahaan']); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <?php if ($login_level == 1 || $r['id_perusahaan'] == $id_perusahaan): ?>
                                                    <a href="?edit_ket_transaksi=<?= $r['id_ket']; ?>" class="btn btn-success btn-sm">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </a>
                                                    <a href="?hapus_ket_transaksi=<?= $r['id_ket']; ?>" class="btn btn-danger btn-sm" 
                                                       onclick="return confirm('Hapus keterangan transaksi ini?')">
                                                        <i class="fas fa-trash"></i> Hapus
                                                    </a>
                                                <?php else: ?>
                                                    <span class="badge badge-secondary">Read Only</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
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
        // Hide all tab contents
        document.querySelectorAll('.tab-content').forEach(tab => {
            tab.classList.remove('active');
        });
        
        // Remove active class from all tab buttons
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('active');
        });
        
        // Show selected tab content
        document.getElementById('tab-' + tabName).classList.add('active');
        
        // Add active class to clicked tab button
        event.currentTarget.classList.add('active');
    }

    // Auto-detect tab based on URL parameters
    window.addEventListener('DOMContentLoaded', () => {
        const urlParams = new URLSearchParams(window.location.search);
        
        if (urlParams.has('edit_ket_transaksi') || urlParams.has('tambah_ket_transaksi')) {
            showTab('transaksi');
        } else if (urlParams.has('edit_ket_bayar') || urlParams.has('tambah_ket_bayar')) {
            showTab('bayar');
        }
        // Default tab is already set to 'bayar'
    });

    // Confirm before delete
    document.addEventListener('DOMContentLoaded', function() {
        const deleteLinks = document.querySelectorAll('a[href*="hapus_"]');
        deleteLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                if (!confirm('Apakah Anda yakin ingin menghapus data ini?')) {
                    e.preventDefault();
                }
            });
        });
    });
    </script>
</body>
</html>