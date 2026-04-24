<?php
session_start();
include "../config/koneksi.php";

$login_level = (int)($_SESSION['id_level'] ?? 0);
$id_perusahaan = (int)($_SESSION['id_perusahaan'] ?? 0);
$id_toko = (int)($_SESSION['id_toko'] ?? 0);

// Helper
function safe($x) {
    global $conn;
    return trim(mysqli_real_escape_string($conn, $x));
}

/* ====================== TAMBAH ====================== */
if (isset($_POST['tambah_satuan'])) {
    $nama = safe($_POST['nama_satuan']);
    if ($nama) {
        $conn->query("INSERT INTO satuan (nama_satuan, id_perusahaan, id_toko)
                      VALUES ('$nama','$id_perusahaan'," . ($login_level == 3 ? "NULL" : "'$id_toko'") . ")");
    }
    header("Location: kelola_satuan_kategori_kelompok.php?tab=satuan");
    exit;
}

if (isset($_POST['tambah_kelompok'])) {
    $nama = safe($_POST['nama_kelompok']);
    if ($nama) {
        $conn->query("INSERT INTO kelompok (nama_kelompok, id_perusahaan, id_toko)
                      VALUES ('$nama','$id_perusahaan'," . ($login_level == 3 ? "NULL" : "'$id_toko'") . ")");
    }
    header("Location: kelola_satuan_kategori_kelompok.php?tab=kelompok");
    exit;
}

if (isset($_POST['tambah_kategori'])) {
    $nama = safe($_POST['nama_kategori']);
    $id_kelompok = (int) $_POST['id_kelompok'];
    if ($nama && $id_kelompok) {
        $conn->query("INSERT INTO kategori (nama_kategori, id_kelompok, id_perusahaan, id_toko)
                      VALUES ('$nama','$id_kelompok','$id_perusahaan'," . ($login_level == 3 ? "NULL" : "'$id_toko'") . ")");
    }
    header("Location: kelola_satuan_kategori_kelompok.php?tab=kategori");
    exit;
}

/* ====================== SOFT DELETE ====================== */
if (isset($_GET['hapus'])) {
    $t = safe($_GET['t']);
    $id = (int)$_GET['hapus'];
    if (in_array($t, ['satuan', 'kelompok', 'kategori'])) {
        $conn->query("UPDATE $t SET status='nonaktif' WHERE id_{$t}=$id AND id_perusahaan='$id_perusahaan'");
    }
    header("Location: kelola_satuan_kategori_kelompok.php?tab=$t");
    exit;
}

/* ====================== EDIT ====================== */
if (isset($_POST['edit_satuan'])) {
    $id = (int)$_POST['id_satuan'];
    $nama = safe($_POST['nama_satuan']);
    $conn->query("UPDATE satuan SET nama_satuan='$nama' WHERE id_satuan=$id AND id_perusahaan='$id_perusahaan'");
    header("Location: kelola_satuan_kategori_kelompok.php?tab=satuan");
    exit;
}

if (isset($_POST['edit_kelompok'])) {
    $id = (int)$_POST['id_kelompok'];
    $nama = safe($_POST['nama_kelompok']);
    $conn->query("UPDATE kelompok SET nama_kelompok='$nama' WHERE id_kelompok=$id AND id_perusahaan='$id_perusahaan'");
    header("Location: kelola_satuan_kategori_kelompok.php?tab=kelompok");
    exit;
}

if (isset($_POST['edit_kategori'])) {
    $id = (int)$_POST['id_kategori'];
    $nama = safe($_POST['nama_kategori']);
    $id_kelompok = (int)$_POST['id_kelompok'];
    $conn->query("UPDATE kategori SET nama_kategori='$nama', id_kelompok=$id_kelompok WHERE id_kategori=$id AND id_perusahaan='$id_perusahaan'");
    header("Location: kelola_satuan_kategori_kelompok.php?tab=kategori");
    exit;
}

/* ====================== AMBIL DATA (HANYA JOIN TOKO) ====================== */
$satuan = $conn->query("
    SELECT s.*, t.nama_toko 
    FROM satuan s
    LEFT JOIN toko t ON s.id_toko = t.id_toko
    WHERE s.id_perusahaan='$id_perusahaan' AND s.status='aktif'
    ORDER BY s.id_satuan ASC
");

$kelompok = $conn->query("
    SELECT k.*, t.nama_toko
    FROM kelompok k
    LEFT JOIN toko t ON k.id_toko = t.id_toko
    WHERE k.id_perusahaan='$id_perusahaan' AND k.status='aktif'
    ORDER BY k.id_kelompok ASC
");

$kategori = $conn->query("
    SELECT c.*, t.nama_toko, g.nama_kelompok 
    FROM kategori c
    LEFT JOIN toko t ON c.id_toko = t.id_toko
    LEFT JOIN kelompok g ON c.id_kelompok = g.id_kelompok
    WHERE c.id_perusahaan='$id_perusahaan' AND c.status='aktif'
    ORDER BY c.id_kategori ASC
");

/* ====================== EDIT MODE ====================== */
$edit_data = null;
if (isset($_GET['edit']) && isset($_GET['t'])) {
    $t = safe($_GET['t']);
    $id = (int)$_GET['edit'];
    $edit_data = $conn->query("SELECT * FROM $t WHERE id_{$t}=$id")->fetch_assoc();
}
$active_tab = $_GET['tab'] ?? 'satuan';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Kelola Satuan, Kelompok & Kategori</title>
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

/* Form Styles */
.form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
    margin-bottom: 25px;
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
</style>
</head>

<body>
    <header class="admin-header">
        <div class="container admin-header-content">
            <h1><i class="fas fa-boxes"></i> Kelola SKK</h1>
            <nav class="admin-nav">
                <a href="dashboard_admin_perusahaan.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <h1 class="page-title"><i class="fas fa-layer-group"></i> Kelola Satuan, Kelompok & Kategori</h1>

            <!-- Tabs Navigation -->
            <div class="tabs">
                <button class="tab-btn <?= $active_tab == 'satuan' ? 'active' : '' ?>" onclick="showTab('satuan')">
                    <i class="fas fa-ruler"></i> Satuan
                </button>
                <button class="tab-btn <?= $active_tab == 'kelompok' ? 'active' : '' ?>" onclick="showTab('kelompok')">
                    <i class="fas fa-layer-group"></i> Kelompok
                </button>
                <button class="tab-btn <?= $active_tab == 'kategori' ? 'active' : '' ?>" onclick="showTab('kategori')">
                    <i class="fas fa-tags"></i> Kategori
                </button>
            </div>

            <!-- SATUAN TAB -->
            <div id="tab-satuan" class="tab-content <?= $active_tab == 'satuan' ? 'active' : '' ?>">
                <!-- Form Tambah/Edit Satuan -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas <?= (isset($_GET['edit']) && $_GET['t'] == 'satuan') ? 'fa-edit' : 'fa-plus-circle'; ?>"></i> 
                            <?= (isset($_GET['edit']) && $_GET['t'] == 'satuan') ? 'Edit Satuan' : 'Tambah Satuan Baru'; ?>
                        </h3>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="form-group">
                                <label for="nama_satuan">Nama Satuan</label>
                                <input type="text" id="nama_satuan" name="nama_satuan" class="form-control" 
                                       placeholder="Masukkan nama satuan (contoh: pcs, kg, liter)" required
                                       value="<?= htmlspecialchars($edit_data['nama_satuan'] ?? ''); ?>">
                            </div>
                            
                            <?php if (isset($_GET['edit']) && $_GET['t'] == 'satuan'): ?>
                                <input type="hidden" name="id_satuan" value="<?= $edit_data['id_satuan']; ?>">
                                <button type="submit" name="edit_satuan" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Update Satuan
                                </button>
                                <a href="kelola_satuan_kategori_kelompok.php?tab=satuan" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Batal
                                </a>
                            <?php else: ?>
                                <button type="submit" name="tambah_satuan" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Tambah Satuan
                                </button>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <!-- Daftar Satuan -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-list"></i> Daftar Satuan</h3>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Nama Satuan</th>
                                        <th>Toko</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($satuan->num_rows > 0): ?>
                                        <?php 
                                        $no = 1;                                           
                                        while($r = $satuan->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= $no++; ?></td>
                                            <td><?= htmlspecialchars($r['nama_satuan']); ?></td>
                                            <td>
                                                <?php if($r['nama_toko']): ?>
                                                    <span class="badge badge-info"><?= htmlspecialchars($r['nama_toko']); ?></span>
                                                <?php else: ?>
                                                    <span class="badge badge-secondary">Global</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="action-buttons">
                                                    <a href="?edit=<?= $r['id_satuan']; ?>&t=satuan&tab=satuan" class="btn btn-success btn-sm">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </a>
                                                    <a href="?hapus=<?= $r['id_satuan']; ?>&t=satuan" class="btn btn-danger btn-sm" 
                                                       onclick="return confirm('Hapus satuan ini?')">
                                                        <i class="fas fa-trash"></i> Hapus
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="empty-state">
                                                <i class="fas fa-ruler"></i>
                                                <p>Belum ada data satuan</p>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- KELOMPOK TAB -->
            <div id="tab-kelompok" class="tab-content <?= $active_tab == 'kelompok' ? 'active' : '' ?>">
                <!-- Form Tambah/Edit Kelompok -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas <?= (isset($_GET['edit']) && $_GET['t'] == 'kelompok') ? 'fa-edit' : 'fa-plus-circle'; ?>"></i> 
                            <?= (isset($_GET['edit']) && $_GET['t'] == 'kelompok') ? 'Edit Kelompok' : 'Tambah Kelompok Baru'; ?>
                        </h3>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="form-group">
                                <label for="nama_kelompok">Nama Kelompok</label>
                                <input type="text" id="nama_kelompok" name="nama_kelompok" class="form-control" 
                                       placeholder="Masukkan nama kelompok (contoh: Elektronik, Fashion)" required
                                       value="<?= htmlspecialchars($edit_data['nama_kelompok'] ?? ''); ?>">
                            </div>
                            
                            <?php if (isset($_GET['edit']) && $_GET['t'] == 'kelompok'): ?>
                                <input type="hidden" name="id_kelompok" value="<?= $edit_data['id_kelompok']; ?>">
                                <button type="submit" name="edit_kelompok" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Update Kelompok
                                </button>
                                <a href="kelola_satuan_kategori_kelompok.php?tab=kelompok" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Batal
                                </a>
                            <?php else: ?>
                                <button type="submit" name="tambah_kelompok" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Tambah Kelompok
                                </button>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <!-- Daftar Kelompok -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-list"></i> Daftar Kelompok</h3>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Nama Kelompok</th>
                                        <th>Toko</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($kelompok->num_rows > 0): ?>
                                        <?php 
                                        $no = 1; 
                                        while($r = $kelompok->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= $no++; ?></td>
                                            <td><?= htmlspecialchars($r['nama_kelompok']); ?></td>
                                            <td>
                                                <?php if($r['nama_toko']): ?>
                                                    <span class="badge badge-info"><?= htmlspecialchars($r['nama_toko']); ?></span>
                                                <?php else: ?>
                                                    <span class="badge badge-secondary">Global</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="action-buttons">
                                                    <a href="?edit=<?= $r['id_kelompok']; ?>&t=kelompok&tab=kelompok" class="btn btn-success btn-sm">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </a>
                                                    <a href="?hapus=<?= $r['id_kelompok']; ?>&t=kelompok" class="btn btn-danger btn-sm" 
                                                       onclick="return confirm('Hapus kelompok ini?')">
                                                        <i class="fas fa-trash"></i> Hapus
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="empty-state">
                                                <i class="fas fa-layer-group"></i>
                                                <p>Belum ada data kelompok</p>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- KATEGORI TAB -->
            <div id="tab-kategori" class="tab-content <?= $active_tab == 'kategori' ? 'active' : '' ?>">
                <!-- Form Tambah/Edit Kategori -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas <?= (isset($_GET['edit']) && $_GET['t'] == 'kategori') ? 'fa-edit' : 'fa-plus-circle'; ?>"></i> 
                            <?= (isset($_GET['edit']) && $_GET['t'] == 'kategori') ? 'Edit Kategori' : 'Tambah Kategori Baru'; ?>
                        </h3>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="nama_kategori">Nama Kategori</label>
                                    <input type="text" id="nama_kategori" name="nama_kategori" class="form-control" 
                                           placeholder="Masukkan nama kategori" required
                                           value="<?= htmlspecialchars($edit_data['nama_kategori'] ?? ''); ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label for="id_kelompok">Kelompok</label>
                                    <select id="id_kelompok" name="id_kelompok" class="form-control" required>
                                        <option value="">Pilih Kelompok</option>
                                        <?php
                                        $kelompok_options = $conn->query("SELECT * FROM kelompok WHERE id_perusahaan='$id_perusahaan' ORDER BY nama_kelompok ASC");
                                        while($k = $kelompok_options->fetch_assoc()):
                                            $selected = (isset($edit_data['id_kelompok']) && $edit_data['id_kelompok'] == $k['id_kelompok']) ? 'selected' : '';
                                        ?>
                                            <option value="<?= $k['id_kelompok']; ?>" <?= $selected; ?>>
                                                <?= htmlspecialchars($k['nama_kelompok']); ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <?php if (isset($_GET['edit']) && $_GET['t'] == 'kategori'): ?>
                                <input type="hidden" name="id_kategori" value="<?= $edit_data['id_kategori']; ?>">
                                <button type="submit" name="edit_kategori" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Update Kategori
                                </button>
                                <a href="kelola_satuan_kategori_kelompok.php?tab=kategori" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Batal
                                </a>
                            <?php else: ?>
                                <button type="submit" name="tambah_kategori" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Tambah Kategori
                                </button>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <!-- Daftar Kategori -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-list"></i> Daftar Kategori</h3>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Nama Kategori</th>
                                        <th>Kelompok</th>
                                        <th>Toko</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($kategori->num_rows > 0): ?>
                                        <?php 
                                        $no = 1; 
                                        while($r = $kategori->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= $no++; ?></td>
                                            <td><?= htmlspecialchars($r['nama_kategori']); ?></td>
                                            <td><?= htmlspecialchars($r['nama_kelompok']); ?></td>
                                            <td>
                                                <?php if($r['nama_toko']): ?>
                                                    <span class="badge badge-info"><?= htmlspecialchars($r['nama_toko']); ?></span>
                                                <?php else: ?>
                                                    <span class="badge badge-secondary">Global</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="action-buttons">
                                                    <a href="?edit=<?= $r['id_kategori']; ?>&t=kategori&tab=kategori" class="btn btn-success btn-sm">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </a>
                                                    <a href="?hapus=<?= $r['id_kategori']; ?>&t=kategori" class="btn btn-danger btn-sm" 
                                                       onclick="return confirm('Hapus kategori ini?')">
                                                        <i class="fas fa-trash"></i> Hapus
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="empty-state">
                                                <i class="fas fa-tags"></i>
                                                <p>Belum ada data kategori</p>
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
        // Update URL without page reload
        const url = new URL(window.location.href);
        url.searchParams.set('tab', tabName);
        window.history.replaceState({}, '', url);
        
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

    // Auto-focus on input when editing
    document.addEventListener('DOMContentLoaded', function() {
        <?php if (isset($_GET['edit'])): ?>
            const firstInput = document.querySelector('.form-control');
            if (firstInput) {
                firstInput.focus();
                firstInput.select();
            }
        <?php endif; ?>
    });
    </script>
</body>
</html>