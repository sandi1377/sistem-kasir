<?php
session_start();
include "../config/koneksi.php";

// =======================
// Simpan Tambah / Edit
// =======================
if (isset($_POST['tambah']) || isset($_POST['edit'])) {
    $id            = isset($_POST['id']) ? (int) $_POST['id'] : 0;
    $nama          = trim(mysqli_real_escape_string($conn, $_POST['nama_toko']));
    $alamat        = trim(mysqli_real_escape_string($conn, $_POST['alamat_toko']));
    $no_wa         = trim(mysqli_real_escape_string($conn, $_POST['no_wa']));
    $kepala        = trim(mysqli_real_escape_string($conn, $_POST['kepala_toko']));
    $id_perusahaan = $_SESSION['id_perusahaan'];

    if ($nama && $alamat && $no_wa && $kepala && $id_perusahaan) {
        if ($id > 0) {
            // Update
            $conn->query("UPDATE toko SET 
                            nama_toko='$nama', 
                            alamat_toko='$alamat', 
                            no_wa='$no_wa', 
                            kepala_toko='$kepala'
                          WHERE id_toko=$id");
        } else {
            // Tambah
            $conn->query("INSERT INTO toko (nama_toko, alamat_toko, no_wa, kepala_toko, id_perusahaan, status)
                          VALUES ('$nama','$alamat','$no_wa','$kepala','$id_perusahaan','aktif')");
        }
        header("Location: kelola_toko.php");
        exit;
    } else {
        $error = "Semua field wajib diisi!";
    }
}

// =======================
// Nonaktifkan toko
// =======================
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    $conn->query("UPDATE toko SET status='nonaktif' WHERE id_toko=$id");
    header("Location: kelola_toko.php");
    exit;
}

// =======================
// Aktifkan toko kembali
// =======================
if (isset($_GET['aktifkan'])) {
    $id = (int) $_GET['aktifkan'];
    $conn->query("UPDATE toko SET status='aktif' WHERE id_toko=$id");
    header("Location: kelola_toko.php?filter=nonaktif");
    exit;
}

// =======================
// Edit mode
// =======================
$edit_data = null;
if (isset($_GET['edit_form'])) {
    $id = (int) $_GET['edit_form'];
    $edit_data = $conn->query("SELECT * FROM toko WHERE id_toko=$id")->fetch_assoc();
}

// =======================
// Filter, Pagination, Search
// =======================
$id_perusahaan = $_SESSION['id_perusahaan'];
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'aktif';
$limit = 10;
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$search = isset($_GET['search']) ? trim(mysqli_real_escape_string($conn, $_GET['search'])) : '';
$where = "WHERE t.status='$filter' AND t.id_perusahaan='$id_perusahaan'";
if ($search !== '') {
    $where .= " AND (t.nama_toko LIKE '%$search%' OR t.no_wa LIKE '%$search%' OR t.kepala_toko LIKE '%$search%')";
}

// Hitung total data
$total_result = $conn->query("SELECT COUNT(*) as total FROM toko t $where");
$total_data = $total_result->fetch_assoc()['total'];
$total_pages = ceil($total_data / $limit);

// Ambil data toko
$result = $conn->query("
    SELECT t.*, p.nama_perusahaan 
    FROM toko t
    LEFT JOIN perusahaan p ON t.id_perusahaan = p.id_perusahaan
    $where
    ORDER BY t.id_toko ASC
    LIMIT $limit OFFSET $offset
");

// Ambil nama perusahaan (dari session / DB)
$nama_perusahaan = $_SESSION['nama_perusahaan'] ?? '';
if (!$nama_perusahaan && $id_perusahaan) {
    $data = $conn->query("SELECT nama_perusahaan FROM perusahaan WHERE id_perusahaan=$id_perusahaan")->fetch_assoc();
    $nama_perusahaan = $data['nama_perusahaan'] ?? '';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Toko</title>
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

    /* Form Styles */
    .form-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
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

    .btn-success, .btn-danger {
        text-decoration: none;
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

    .page-title-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }

    .page-title-container .btn {
        padding: 10px 16px;
        font-size: 14px;
    }

    /* Hilangkan underline dari semua tombol/link pagination & reset */
    a, .btn, .btn-outline, .pagination a {
        text-decoration: none !important;
    }

    /* Biar pagination rata tengah */
    .pagination {
        display: flex;
        justify-content: center;
        gap: 6px;
        margin-top: 20px;
    }

    /* Style untuk tombol pagination agar lebih rapih */
    .pagination .btn {
        border: 1px solid #ddd;
        background: #fff;
        color: #333;
    }
    .pagination .btn:hover {
        background: var(--primary);
        color: #fff;
        border-color: var(--primary);
    }

    .btn-secondary {
        background-color: #9e9e9e;
        color: white;
    }
    .btn-secondary:hover {
        background-color: #7e7e7e;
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
        }

        .form-grid {
            grid-template-columns: 1fr;
        }

        .action-buttons {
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
    </style>
</head>
<body>

<header class="admin-header">
    <div class="container admin-header-content">
        <h1><i class="fas fa-store"></i> Manajemen Toko</h1>
        <nav class="admin-nav">
            <a href="dashboard_admin_perusahaan.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        </nav>
    </div>
</header>

<main class="main-content">
<div class="container">
    <div class="page-title-container">
        <h1 class="page-title">
            <i class="fas fa-store"></i> Kelola Data Toko
        </h1>
        <?php if (!isset($_GET['edit_form']) && !isset($_GET['tambah'])): ?>
            <button class="btn btn-primary" onclick="window.location='?tambah=1'">
                <i class="fas fa-plus-circle"></i> Tambah Toko Baru
            </button>
        <?php endif; ?>
    </div>

    <?php if(isset($error)): ?>
        <div class="alert alert-error" style="background:#ffebee;color:#d32f2f;padding:10px 15px;border-radius:4px;margin-bottom:15px;">
            <i class="fas fa-exclamation-circle"></i> <?= $error; ?>
        </div>
    <?php endif; ?>

    <!-- Form Tambah/Edit -->
    <?php if ($edit_data || isset($_GET['tambah'])): ?>
    <div class="card">
        <div class="card-header">
            <h3><i class="fas <?= $edit_data ? 'fa-edit':'fa-plus-circle'; ?>"></i> <?= $edit_data ? 'Edit Data Toko':'Tambah Toko Baru'; ?></h3>
        </div>
        <div class="card-body">
            <form method="POST">
                <?php if($edit_data): ?><input type="hidden" name="id" value="<?= $edit_data['id_toko']; ?>"><?php endif; ?>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Nama Toko</label>
                        <input type="text" name="nama_toko" class="form-control" required value="<?= $edit_data['nama_toko'] ?? ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>Alamat Toko</label>
                        <input type="text" name="alamat_toko" class="form-control" required value="<?= $edit_data['alamat_toko'] ?? ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>No. WhatsApp</label>
                        <input type="text" name="no_wa" class="form-control" required value="<?= $edit_data['no_wa'] ?? ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>Kepala Toko</label>
                        <input type="text" name="kepala_toko" class="form-control" required value="<?= $edit_data['kepala_toko'] ?? ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>Perusahaan</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($nama_perusahaan); ?>" disabled>
                    </div>
                </div>
                <button type="button" class="btn btn-secondary" onclick="window.location='kelola_toko.php'">
                    <i class="fas fa-times"></i> Batal
                </button>
                <button type="submit" name="<?= $edit_data ? 'edit' : 'tambah'; ?>" class="btn btn-primary">
                    <i class="fas fa-save"></i> <?= $edit_data ? 'Simpan Perubahan' : 'Simpan'; ?>
                </button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Daftar Toko -->
    <div class="card">
        <div class="card-header">
        <h3><i class="fas fa-list"></i> Daftar Toko</h3>

        <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
            <!-- Filter aktif / nonaktif -->
            <div>
                <a href="?filter=aktif" class="btn btn-sm <?= $filter=='aktif'?'btn-primary':'btn-outline'; ?>">
                    <i class="fas fa-check-circle"></i> Aktif
                </a>
                <a href="?filter=nonaktif" class="btn btn-sm <?= $filter=='nonaktif'?'btn-primary':'btn-outline'; ?>">
                    <i class="fas fa-ban"></i> Nonaktif
                </a>
            </div>

            <!-- Search -->
            <form method="GET" style="display:flex; gap:8px;">
                <input type="hidden" name="filter" value="<?= htmlspecialchars($filter); ?>">
                <input type="text" name="search" class="form-control" placeholder="Cari toko / no WA / kepala..." 
                    value="<?= htmlspecialchars($_GET['search'] ?? ''); ?>" style="width:200px;">
                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i> Cari</button>
                <?php if(!empty($_GET['search'])): ?>
                    <a href="kelola_toko.php?filter=<?= htmlspecialchars($filter); ?>" class="btn btn-outline btn-sm">
                        <i class="fas fa-times"></i> Reset
                    </a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Toko</th>
                        <th>Alamat</th>
                        <th>No. WA</th>
                        <th>Kepala Toko</th>
                        <th>Perusahaan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = $offset + 1;
                    if ($result->num_rows > 0):
                    while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $no++; ?></td>
                        <td><?= $row['nama_toko']; ?></td>
                        <td><?= $row['alamat_toko']; ?></td>
                        <td><?= $row['no_wa']; ?></td>
                        <td><?= $row['kepala_toko']; ?></td>
                        <td><?= $row['nama_perusahaan']; ?></td>
                        <td><?= ucfirst($row['status']); ?></td>
                        <td>
                            <div class="action-buttons">
                                <?php if($row['status'] == 'aktif'): ?>
                                    <a href="?edit_form=<?= $row['id_toko']; ?>" class="btn btn-success btn-sm">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="?hapus=<?= $row['id_toko']; ?>" class="btn btn-danger btn-sm" 
                                    onclick="return confirm('Nonaktifkan toko ini?')">
                                        <i class="fas fa-ban"></i> Nonaktifkan
                                    </a>
                                <?php else: ?>
                                    <a href="?aktifkan=<?= $row['id_toko']; ?>" class="btn btn-success btn-sm"
                                    onclick="return confirm('Aktifkan kembali toko ini?')">
                                        <i class="fas fa-check-circle"></i> Aktifkan
                                    </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                        <tr><td colspan="8" style="text-align:center;color:#777;">Tidak ada data toko.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</main>
</body>
</html>