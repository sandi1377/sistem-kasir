<?php
session_start();
include "../config/koneksi.php";

// Pastikan user login dan memiliki hak akses
if (!isset($_SESSION['id_user'])) {
    header("Location: ../login.php");
    exit;
}

$login_level   = (int)($_SESSION['id_level'] ?? 0);
$id_perusahaan = (int)($_SESSION['id_perusahaan'] ?? 0);
$id_toko       = (int)($_SESSION['id_toko'] ?? 0);
$filter = $_GET['filter'] ?? 'satuan';

/* =================== TAMBAH DATA =================== */
if (isset($_POST['tambah_satuan'])) {
    $nama = trim(mysqli_real_escape_string($conn, $_POST['nama_satuan']));
    $conn->query("INSERT INTO satuan (nama_satuan, id_perusahaan, id_toko) 
                  VALUES ('$nama','$id_perusahaan'," . ($login_level == 3 ? "NULL" : "'$id_toko'") . ")");
    header("Location: ?filter=satuan");
    exit;
}
if (isset($_POST['tambah_kelompok'])) {
    $nama = trim(mysqli_real_escape_string($conn, $_POST['nama_kelompok']));
    $conn->query("INSERT INTO kelompok (nama_kelompok, id_perusahaan, id_toko) 
                  VALUES ('$nama','$id_perusahaan'," . ($login_level == 3 ? "NULL" : "'$id_toko'") . ")");
    header("Location: ?filter=kelompok");
    exit;
}
if (isset($_POST['tambah_kategori'])) {
    $nama = trim(mysqli_real_escape_string($conn, $_POST['nama_kategori']));
    $id_kelompok = (int) $_POST['id_kelompok'];
    $conn->query("INSERT INTO kategori (nama_kategori, id_kelompok, id_perusahaan, id_toko) 
                  VALUES ('$nama','$id_kelompok','$id_perusahaan'," . ($login_level == 3 ? "NULL" : "'$id_toko'") . ")");
    header("Location: ?filter=kategori");
    exit;
}

/* =================== SOFT DELETE =================== */
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    $tbl = $_GET['tbl'];
    if (in_array($tbl, ['satuan','kelompok','kategori'])) {
        $where = $login_level == 3 
            ? "id_perusahaan='$id_perusahaan'" 
            : "id_perusahaan='$id_perusahaan' AND id_toko='$id_toko'";
        $conn->query("UPDATE $tbl SET status='nonaktif' WHERE id_{$tbl}=$id AND $where");
    }
    header("Location: ?filter=$tbl");
    exit;
}

/* =================== EDIT DATA =================== */
if (isset($_POST['edit_data'])) {
    $tbl  = $_POST['tbl'];
    $id   = (int) $_POST['id'];
    $nama = trim(mysqli_real_escape_string($conn, $_POST['nama']));
    if ($tbl == 'kategori') {
        $id_kelompok = (int) $_POST['id_kelompok'];
        $where = $login_level == 3 ? "" : "AND id_toko='$id_toko'";
        $conn->query("UPDATE kategori SET nama_kategori='$nama', id_kelompok='$id_kelompok'
                      WHERE id_kategori=$id AND id_perusahaan='$id_perusahaan' $where");
    } else {
        $field = "nama_" . $tbl;
        $where = $login_level == 3 ? "" : "AND id_toko='$id_toko'";
        $conn->query("UPDATE $tbl SET $field='$nama' 
                      WHERE id_{$tbl}=$id AND id_perusahaan='$id_perusahaan' $where");
    }
    header("Location: ?filter=$tbl");
    exit;
}

/* =================== AMBIL DATA =================== */
// hanya tampilkan data global (id_toko IS NULL) atau data milik cabang sendiri (id_toko = $id_toko)
$satuan = $conn->query("
    SELECT * FROM satuan 
    WHERE id_perusahaan='$id_perusahaan' 
      AND status='aktif'
      AND (id_toko IS NULL OR id_toko='$id_toko')
    ORDER BY id_satuan ASC
");

$kelompok = $conn->query("
    SELECT * FROM kelompok 
    WHERE id_perusahaan='$id_perusahaan' 
      AND status='aktif'
      AND (id_toko IS NULL OR id_toko='$id_toko')
    ORDER BY id_kelompok ASC
");

$kategori = $conn->query("
    SELECT k.*, g.nama_kelompok 
    FROM kategori k
    LEFT JOIN kelompok g ON k.id_kelompok=g.id_kelompok
    WHERE k.id_perusahaan='$id_perusahaan'
      AND k.status='aktif'
      AND (k.id_toko IS NULL OR k.id_toko='$id_toko')
    ORDER BY k.id_kategori ASC
");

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
    padding-top: 80px;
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

.edit-form {
    background: #f8f9fa;
    border-radius: 6px;
    padding: 20px;
    margin-top: 20px;
    border-left: 4px solid var(--info);
}

.edit-form h4 {
    color: var(--secondary);
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.form-row {
    display: flex;
    gap: 15px;
    align-items: end;
    flex-wrap: wrap;
    margin-bottom: 15px;
}

.select-control {
    padding: 10px 12px;
    border: 1px solid var(--border-color);
    border-radius: 4px;
    font-size: 14px;
    transition: border 0.3s;
    background: white;
    flex: 1;
    min-width: 200px;
}

.select-control:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 2px rgba(238, 77, 45, 0.2);
}
</style>
</head>

<body>
    <header class="admin-header">
        <div class="container admin-header-content">
            <h1><i class="fas fa-database"></i> Kelola SKK</h1>
            <nav class="admin-nav">
                <a href="dashboard_admin_cabang.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <h1 class="page-title"><i class="fas fa-database"></i> Kelola Satuan, Kelompok & Kategori</h1>
            
            <!-- Navigation Tabs -->
            <div class="tabs">
                <button class="tab-btn <?= $filter=='satuan'?'active':'' ?>" onclick="window.location.href='?filter=satuan'">
                    <i class="fas fa-ruler"></i> Satuan
                </button>
                <button class="tab-btn <?= $filter=='kelompok'?'active':'' ?>" onclick="window.location.href='?filter=kelompok'">
                    <i class="fas fa-layer-group"></i> Kelompok
                </button>
                <button class="tab-btn <?= $filter=='kategori'?'active':'' ?>" onclick="window.location.href='?filter=kategori'">
                    <i class="fas fa-tags"></i> Kategori
                </button>
            </div>

            <!-- SATUAN SECTION -->
            <?php if($filter=='satuan'): ?>
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-ruler"></i> Tambah Satuan Baru</h3>
                </div>
                <div class="card-body">
                    <!-- Add Form -->
                    <div class="form-grid">
                        <div>
                            <form method="POST">
                                <div class="form-group">
                                    <label for="nama_satuan">Nama Satuan</label>
                                    <input type="text" id="nama_satuan" name="nama_satuan" class="form-control" placeholder="Masukkan nama satuan" required>
                                </div>
                                <button type="submit" name="tambah_satuan" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Tambah Satuan
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Data Table -->
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Satuan</th>
                                    <th>Status</th>
                                    <th width="120">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($satuan->num_rows > 0): ?>
                                <?php 
                                $no = 1;
                                while($r=$satuan->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td><?= $r['nama_satuan']; ?></td>
                                    <td>
                                        <?php if(is_null($r['id_toko'])): ?>
                                            <span class="badge badge-info">Global</span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary">Lokal</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="action-buttons">
                                        <?php if($login_level==3 || (!is_null($r['id_toko']) && $r['id_toko']==$id_toko)): ?>
                                            <a href="?filter=satuan&edit=<?= $r['id_satuan']; ?>" class="btn btn-success btn-sm">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <a href="?hapus=<?= $r['id_satuan']; ?>&tbl=satuan" class="btn btn-danger btn-sm" onclick="return confirm('Hapus data ini?')">
                                                <i class="fas fa-trash"></i> Hapus
                                            </a>
                                        <?php else: ?>
                                            <span class="badge badge-warning">Terkunci</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                                <?php else: ?>
                                <tr>
                                    <td colspan="4" class="empty-state">
                                        <i class="fas fa-inbox"></i>
                                        <p>Belum ada data satuan</p>
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Edit Form -->
                    <?php if(isset($_GET['edit'])):
                        $id=(int)$_GET['edit'];
                        $data=$conn->query("SELECT * FROM satuan WHERE id_satuan=$id")->fetch_assoc();
                        if($data): ?>
                    <div class="edit-form">
                        <h4><i class="fas fa-edit"></i> Edit Satuan</h4>
                        <form method="POST">
                            <div class="form-row">
                                <input type="hidden" name="tbl" value="satuan">
                                <input type="hidden" name="id" value="<?= $data['id_satuan']; ?>">
                                <div style="flex: 1;">
                                    <input type="text" name="nama" class="form-control" value="<?= $data['nama_satuan']; ?>" required>
                                </div>
                                <div>
                                    <button type="submit" name="edit_data" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Simpan Perubahan
                                    </button>
                                    <a href="?filter=satuan" class="btn btn-secondary">
                                        <i class="fas fa-times"></i> Batal
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                    <?php endif; endif; ?>
                </div>
            </div>

            <!-- KELOMPOK SECTION -->
            <?php elseif($filter=='kelompok'): ?>
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-layer-group"></i> Tambah Kelompok Baru</h3>
                </div>
                <div class="card-body">
                    <!-- Add Form -->
                    <div class="form-grid">
                        <div>
                            <form method="POST">
                                <div class="form-group">
                                    <label for="nama_kelompok">Nama Kelompok</label>
                                    <input type="text" id="nama_kelompok" name="nama_kelompok" class="form-control" placeholder="Masukkan nama kelompok" required>
                                </div>
                                <button type="submit" name="tambah_kelompok" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Tambah Kelompok
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Data Table -->
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Kelompok</th>
                                    <th>Status</th>
                                    <th width="120">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($kelompok->num_rows > 0): ?>
                                <?php 
                                $no = 1;
                                while($r=$kelompok->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td><?= $r['nama_kelompok']; ?></td>
                                    <td>
                                        <?php if(is_null($r['id_toko'])): ?>
                                            <span class="badge badge-info">Global</span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary">Lokal</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="action-buttons">
                                        <?php if($login_level==3 || (!is_null($r['id_toko']) && $r['id_toko']==$id_toko)): ?>
                                            <a href="?filter=kelompok&edit=<?= $r['id_kelompok']; ?>" class="btn btn-success btn-sm">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <a href="?hapus=<?= $r['id_kelompok']; ?>&tbl=kelompok" class="btn btn-danger btn-sm" onclick="return confirm('Hapus data ini?')">
                                                <i class="fas fa-trash"></i> Hapus
                                            </a>
                                        <?php else: ?>
                                            <span class="badge badge-warning">Terkunci</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                                <?php else: ?>
                                <tr>
                                    <td colspan="4" class="empty-state">
                                        <i class="fas fa-inbox"></i>
                                        <p>Belum ada data kelompok</p>
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Edit Form -->
                    <?php if(isset($_GET['edit'])):
                        $id=(int)$_GET['edit'];
                        $data=$conn->query("SELECT * FROM kelompok WHERE id_kelompok=$id")->fetch_assoc();
                        if($data): ?>
                    <div class="edit-form">
                        <h4><i class="fas fa-edit"></i> Edit Kelompok</h4>
                        <form method="POST">
                            <div class="form-row">
                                <input type="hidden" name="tbl" value="kelompok">
                                <input type="hidden" name="id" value="<?= $data['id_kelompok']; ?>">
                                <div style="flex: 1;">
                                    <input type="text" name="nama" class="form-control" value="<?= $data['nama_kelompok']; ?>" required>
                                </div>
                                <div>
                                    <button type="submit" name="edit_data" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Simpan Perubahan
                                    </button>
                                    <a href="?filter=kelompok" class="btn btn-secondary">
                                        <i class="fas fa-times"></i> Batal
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                    <?php endif; endif; ?>
                </div>
            </div>

            <!-- KATEGORI SECTION -->
            <?php elseif($filter=='kategori'): ?>
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-tags"></i> Tambah Kategori Baru</h3>
                </div>
                <div class="card-body">
                    <!-- Add Form -->
                    <div class="form-grid">
                        <div>
                            <form method="POST">
                                <div class="form-group">
                                    <label for="nama_kategori">Nama Kategori</label>
                                    <input type="text" id="nama_kategori" name="nama_kategori" class="form-control" placeholder="Masukkan nama kategori" required>
                                </div>
                                <div class="form-group">
                                    <label for="id_kelompok">Kelompok</label>
                                    <select name="id_kelompok" id="id_kelompok" class="select-control" required>
                                        <option value="">-- Pilih Kelompok --</option>
                                        <?php 
                                        $ops=$conn->query("SELECT * FROM kelompok WHERE id_perusahaan='$id_perusahaan'");
                                        while($g=$ops->fetch_assoc()): ?>
                                        <option value="<?= $g['id_kelompok']; ?>">
                                            <?= $g['nama_kelompok']; ?> <?= is_null($g['id_toko'])?'(Global)':'(Lokal)'; ?>
                                        </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                <button type="submit" name="tambah_kategori" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Tambah Kategori
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Data Table -->
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Kategori</th>
                                    <th>Kelompok</th>
                                    <th>Status</th>
                                    <th width="120">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($kategori->num_rows > 0): ?>
                                <?php 
                                $no = 1;    
                                while($r=$kategori->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td><?= $r['nama_kategori']; ?></td>
                                    <td><?= $r['nama_kelompok']; ?></td>
                                    <td>
                                        <?php if(is_null($r['id_toko'])): ?>
                                            <span class="badge badge-info">Global</span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary">Lokal</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="action-buttons">
                                        <?php if($login_level==3 || (!is_null($r['id_toko']) && $r['id_toko']==$id_toko)): ?>
                                            <a href="?filter=kategori&edit=<?= $r['id_kategori']; ?>" class="btn btn-success btn-sm">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <a href="?hapus=<?= $r['id_kategori']; ?>&tbl=kategori" class="btn btn-danger btn-sm" onclick="return confirm('Hapus data ini?')">
                                                <i class="fas fa-trash"></i> Hapus
                                            </a>
                                        <?php else: ?>
                                            <span class="badge badge-warning">Terkunci</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                                <?php else: ?>
                                <tr>
                                    <td colspan="5" class="empty-state">
                                        <i class="fas fa-inbox"></i>
                                        <p>Belum ada data kategori</p>
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Edit Form -->
                    <?php if(isset($_GET['edit'])):
                        $id=(int)$_GET['edit'];
                        $data=$conn->query("SELECT k.*, g.nama_kelompok FROM kategori k 
                                          LEFT JOIN kelompok g ON k.id_kelompok=g.id_kelompok 
                                          WHERE k.id_kategori=$id")->fetch_assoc();
                        if($data): ?>
                    <div class="edit-form">
                        <h4><i class="fas fa-edit"></i> Edit Kategori</h4>
                        <form method="POST">
                            <div class="form-row">
                                <input type="hidden" name="tbl" value="kategori">
                                <input type="hidden" name="id" value="<?= $data['id_kategori']; ?>">
                                <div style="flex: 1;">
                                    <input type="text" name="nama" class="form-control" value="<?= $data['nama_kategori']; ?>" required>
                                </div>
                                <div style="flex: 1;">
                                    <select name="id_kelompok" class="select-control" required>
                                        <option value="">-- Pilih Kelompok --</option>
                                        <?php 
                                        $ops=$conn->query("SELECT * FROM kelompok WHERE id_perusahaan='$id_perusahaan'");
                                        while($g=$ops->fetch_assoc()): ?>
                                        <option value="<?= $g['id_kelompok']; ?>" <?= $g['id_kelompok']==$data['id_kelompok']?'selected':'' ?>>
                                            <?= $g['nama_kelompok']; ?> <?= is_null($g['id_toko'])?'(Global)':'(Lokal)'; ?>
                                        </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                <div>
                                    <button type="submit" name="edit_data" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Simpan Perubahan
                                    </button>
                                    <a href="?filter=kategori" class="btn btn-secondary">
                                        <i class="fas fa-times"></i> Batal
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                    <?php endif; endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>