<?php
session_start();
include "../config/koneksi.php";

if (isset($_POST['simpan'])) {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $nama = trim(mysqli_real_escape_string($conn, $_POST['nama_perusahaan']));
    $pemilik = trim(mysqli_real_escape_string($conn, $_POST['pemilik']));
    $alamat = trim(mysqli_real_escape_string($conn, $_POST['alamat']));

    if ($nama !== "" && $pemilik !== "" && $alamat !== "") {
        if ($id > 0) {
            // Edit data
            $conn->query("UPDATE perusahaan 
                          SET nama_perusahaan='$nama', pemilik='$pemilik', alamat='$alamat'
                          WHERE id_perusahaan=$id");
        } else {
            // Tambah baru
            $conn->query("INSERT INTO perusahaan (nama_perusahaan, pemilik, alamat, status)
                          VALUES ('$nama','$pemilik','$alamat','aktif')");
        }
        header("Location: kelola_perusahaan.php");
        exit;
    } else {
        $error = "Nama, pemilik, dan alamat wajib diisi!";
    }
}

// =======================
// Hapus Perusahaan
// =======================
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    $conn->query("UPDATE perusahaan SET status='nonaktif' WHERE id_perusahaan=$id");
    header("Location: kelola_perusahaan.php");
    exit;
}

if (isset($_GET['aktifkan'])) {
    $id = (int) $_GET['aktifkan'];
    $conn->query("UPDATE perusahaan SET status='aktif' WHERE id_perusahaan=$id");
    header("Location: kelola_perusahaan.php?filter=nonaktif");
    exit;
}

// =======================
// Ambil data edit (jika ada)
// =======================
$edit_data = null;
if (isset($_GET['edit_form'])) {
    $id = (int) $_GET['edit_form'];
    $edit_data = $conn->query("SELECT * FROM perusahaan WHERE id_perusahaan=$id")->fetch_assoc();
}

// =======================
// Ambil data berdasarkan filter
// =======================
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'aktif';

// Pagination
$per_page = 10; // jumlah data per halaman
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $per_page;

// Hitung total data sesuai filter
$total_query = $conn->query("SELECT COUNT(*) as total FROM perusahaan WHERE status='$filter'");
$total_rows = $total_query->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $per_page);

// Ambil data sesuai halaman
$result = $conn->query("
    SELECT * FROM perusahaan 
    WHERE status='$filter' 
    ORDER BY id_perusahaan ASC 
    LIMIT $per_page OFFSET $offset
");
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Perusahaan</title>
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

    .btn-outline {
        background: #fff;
        border: 1px solid #ddd;
        color: #333;
    }
    .btn-outline:hover {
        background: var(--primary);
        color: #fff;
        border-color: var(--primary);
    }

    .btn, .btn-outline, .action-buttons a {
        text-decoration: none !important;
    }

    a, .btn, .action-buttons a {
        text-decoration: none !important;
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
            <h1><i class="fas fa-building"></i> Manajemen Perusahaan</h1>
            <nav class="admin-nav">
                <a href="dashboard_admin.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <div class="page-title-container" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h1 class="page-title"><i class="fas fa-building"></i> Kelola Data Perusahaan</h1>
                <?php if (!isset($_GET['tambah']) && !$edit_data): ?>
                    <button class="btn btn-primary" onclick="window.location='?tambah=1'">
                        <i class="fas fa-plus-circle"></i> Tambah Perusahaan Baru
                    </button>
                <?php endif; ?>
            </div>

            <?php if(isset($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
            <?php endif; ?>

            <?php if (isset($_GET['tambah']) || $edit_data): ?>
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-building"></i> <?= $edit_data ? 'Edit Perusahaan' : 'Tambah Perusahaan Baru' ?></h3>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="id" value="<?= $edit_data['id_perusahaan'] ?? '' ?>">
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Nama Perusahaan</label>
                                <input type="text" name="nama_perusahaan" class="form-control" 
                                    value="<?= $edit_data['nama_perusahaan'] ?? '' ?>" placeholder="Masukkan nama perusahaan" required>
                            </div>
                            <div class="form-group">
                                <label>Pemilik</label>
                                <input type="text" name="pemilik" class="form-control" 
                                    value="<?= $edit_data['pemilik'] ?? '' ?>" placeholder="Masukan pemilik perusahaan" required>
                            </div>
                            <div class="form-group">
                                <label>Alamat</label>
                                <input type="text" name="alamat" class="form-control" 
                                    value="<?= $edit_data['alamat'] ?? '' ?>" placeholder="Masukkan alamat perusahaan" required>
                            </div>
                        </div>
                        <a href="kelola_perusahaan.php" class="btn btn-secondary" style="margin-right:8px;">
                            <i class="fas fa-times"></i> Batal
                        </a>
                        <button type="submit" name="simpan" class="btn btn-primary">
                            <i class="fas fa-save"></i> <?= $edit_data ? 'Simpan Perubahan' : 'Tambah Perusahaan' ?>
                        </button>
                    </form>
                </div>
            </div>
            <?php endif; ?>

            <div style="margin-bottom: 20px; display: flex; gap: 10px;">
                <a href="kelola_perusahaan.php?filter=aktif" 
                class="btn <?= (!isset($_GET['filter']) || $_GET['filter']=='aktif') ? 'btn-primary' : 'btn-outline'; ?>">
                <i class="fas fa-list"></i> Daftar Perusahaan
                </a>
                <a href="kelola_perusahaan.php?filter=nonaktif" 
                class="btn <?= (isset($_GET['filter']) && $_GET['filter']=='nonaktif') ? 'btn-primary' : 'btn-outline'; ?>">
                <i class="fas fa-ban"></i> Perusahaan Nonaktif
                </a>
            </div>

            <!-- Daftar Perusahaan -->
            <div class="card">
                <div class="card-header">
                    <h3>
                        <i class="<?= ($filter=='nonaktif') ? 'fas fa-ban' : 'fas fa-list'; ?>"></i> 
                        <?= ($filter=='nonaktif') ? 'Perusahaan Nonaktif' : 'Daftar Perusahaan'; ?>
                    </h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nama Perusahaan</th>
                                    <th>Pemilik</th>
                                    <th>Alamat</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $result->fetch_assoc()) { ?>
                                <tr>
                                    <td><?= $row['id_perusahaan']; ?></td>
                                    <td><?= $row['nama_perusahaan']; ?></td>
                                    <td><?= $row['pemilik']; ?></td>
                                    <td><?= $row['alamat']; ?></td>
                                    <td><?= $row['status']; ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if ($filter == 'nonaktif'): ?>
                                                <a href="?aktifkan=<?= $row['id_perusahaan']; ?>" class="btn btn-success btn-sm"
                                                    onclick="return confirm('Aktifkan kembali perusahaan ini?')">
                                                    <i class="fas fa-undo"></i> Aktifkan
                                                </a>
                                            <?php else: ?>
                                                <a href="?edit_form=<?= $row['id_perusahaan']; ?>" class="btn btn-success btn-sm">
                                                    <i class="fas fa-edit"></i> Edit
                                                </a>
                                                <a href="?hapus=<?= $row['id_perusahaan']; ?>" class="btn btn-danger btn-sm"
                                                    onclick="return confirm('Apakah ingin menonaktifkan perusahaan ini?')">
                                                    <i class="fas fa-ban"></i> Nonaktif
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if ($total_pages > 1): ?>
                        <div style="margin-top: 20px; display: flex; justify-content: center; gap: 8px;">
                            <?php if ($page > 1): ?>
                                <a href="?filter=<?= $filter ?>&page=<?= $page - 1 ?>" class="btn btn-outline btn-sm">
                                    <i class="fas fa-chevron-left"></i> Prev
                                </a>
                            <?php endif; ?>

                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <a href="?filter=<?= $filter ?>&page=<?= $i ?>" 
                                class="btn btn-sm <?= ($i == $page) ? 'btn-primary' : 'btn-outline'; ?>">
                                <?= $i; ?>
                                </a>
                            <?php endfor; ?>

                            <?php if ($page < $total_pages): ?>
                                <a href="?filter=<?= $filter ?>&page=<?= $page + 1 ?>" class="btn btn-outline btn-sm">
                                    Next <i class="fas fa-chevron-right"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</body>

</html>