<?php
session_start();
include "../config/koneksi.php";

// Ambil level & id user yang login
$login_level = (int)($_SESSION['id_level'] ?? 0);
$login_id    = (int)($_SESSION['id_user'] ?? 0);
$id_perusahaan_owner = (int)($_SESSION['id_perusahaan'] ?? 0);

// ===== Tambah Supplier =====
if(isset($_POST['tambah'])){
    $nama = trim(mysqli_real_escape_string($conn, $_POST['nama_supplier']));
    $alamat = trim(mysqli_real_escape_string($conn, $_POST['alamat']));
    $wa = trim(mysqli_real_escape_string($conn, $_POST['WA']));
    $id_perusahaan = $_SESSION['id_perusahaan'];
    $id_toko  = !empty($_POST['id_toko']) ? (int) $_POST['id_toko'] : "NULL";

    $conn->query("INSERT INTO supplier (nama_supplier, alamat, WA, id_perusahaan, id_toko)
              VALUES ('$nama','$alamat','$wa','$id_perusahaan'," . ($id_toko ?? "NULL") . ")");
    header("Location: kelola_supplier.php");
    exit;
}

// ===== Hapus Supplier =====
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $conn->query("UPDATE supplier SET status='nonaktif' WHERE suplier_id=$id");
    header("Location: kelola_supplier.php");
    exit;
}

// ===== Edit Supplier =====
if(isset($_POST['edit'])){
    $id = (int)$_POST['id'];
    $nama = trim(mysqli_real_escape_string($conn, $_POST['nama_supplier']));
    $alamat = trim(mysqli_real_escape_string($conn, $_POST['alamat']));
    $wa = trim(mysqli_real_escape_string($conn, $_POST['WA']));
    $id_perusahaan = $_SESSION['id_perusahaan'];
    $id_toko  = !empty($_POST['id_toko']) ? (int) $_POST['id_toko'] : "NULL";

    $conn->query("UPDATE supplier SET 
    nama_supplier='$nama', 
    alamat='$alamat', 
    WA='$wa', 
    id_perusahaan='$id_perusahaan', 
    id_toko=" . ($id_toko ?? "NULL") . "
    WHERE suplier_id=$id");
    header("Location: kelola_supplier.php");
    exit;
}

// ===== Ambil Data Supplier =====
$result = $conn->query("SELECT s.*, p.nama_perusahaan, t.nama_toko 
                        FROM supplier s
                        LEFT JOIN perusahaan p ON s.id_perusahaan = p.id_perusahaan
                        LEFT JOIN toko t ON s.id_toko = t.id_toko
                        WHERE s.id_perusahaan = $id_perusahaan_owner 
                          AND s.status = 'aktif'
                        ORDER BY s.suplier_id ASC");

// Ambil data untuk edit atau tambah
$supplier_edit = null;
$is_tambah = isset($_GET['tambah']); // <- pindahkan ke luar kondisi agar tetap dikenali

if (isset($_GET['edit_form'])) {
    $id_edit = (int)$_GET['edit_form'];
    $supplier_edit = $conn->query("SELECT * FROM supplier WHERE suplier_id=$id_edit")->fetch_assoc();
}

$nama_perusahaan = $_SESSION['nama_perusahaan'] ?? '';

if (!$nama_perusahaan) {
    // Ambil dari database jika session belum tersedia
    $id_perusahaan = $_SESSION['id_perusahaan'] ?? 0;
    if ($id_perusahaan) {
        $data = $conn->query("SELECT nama_perusahaan FROM perusahaan WHERE id_perusahaan=$id_perusahaan")->fetch_assoc();
        $nama_perusahaan = $data['nama_perusahaan'] ?? '';
    }
}

// ===== Data dropdown toko (hanya yang terkait dengan perusahaan owner) =====
if ($login_level == 3 && $id_perusahaan_owner) {
    $toko = mysqli_query($conn, "SELECT * FROM toko WHERE id_perusahaan = $id_perusahaan_owner");
} else {
    $toko = mysqli_query($conn, "SELECT * FROM toko");
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Supplier</title>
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
            <h1><i class="fas fa-truck-loading"></i> Kelola Supplier</h1>
            <nav class="admin-nav">
                <a href="dashboard_admin_perusahaan.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <div class="page-title-container">
                <h1 class="page-title">
                    <i class="fas fa-store"></i> Kelola Data Supplier
                </h1>
                <?php if (!isset($_GET['edit_form']) && !isset($_GET['tambah'])): ?>
                    <button class="btn btn-primary" onclick="window.location='?tambah=1'">
                        <i class="fas fa-plus-circle"></i> Tambah Supplier Baru
                    </button>
                <?php endif; ?>
            </div>

            <!-- Form Tambah/Edit Supplier -->
            <?php if ($supplier_edit || $is_tambah): ?>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas <?= $supplier_edit ? 'fa-edit' : 'fa-plus-circle'; ?>"></i>
                            <?= $supplier_edit ? 'Edit Supplier' : 'Tambah Supplier Baru'; ?></h3>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="nama_supplier">Nama Supplier</label>
                                    <input type="text" id="nama_supplier" name="nama_supplier" class="form-control"
                                        placeholder="Masukkan nama supplier" required
                                        value="<?= $supplier_edit['nama_supplier'] ?? ''; ?>">
                                </div>

                                <div class="form-group">
                                    <label for="alamat">Alamat</label>
                                    <input type="text" id="alamat" name="alamat" class="form-control"
                                        placeholder="Masukkan alamat supplier"
                                        value="<?= $supplier_edit['alamat'] ?? ''; ?>">
                                </div>

                                <div class="form-group">
                                    <label for="WA">Nomor WhatsApp</label>
                                    <input type="text" id="WA" name="WA" class="form-control"
                                        placeholder="Masukkan nomor WhatsApp" value="<?= $supplier_edit['WA'] ?? ''; ?>">
                                </div>

                                <div class="form-group">
                                    <label>Perusahaan</label>
                                    <input type="text" class="form-control" 
                                        value="<?= htmlspecialchars($nama_perusahaan); ?>" disabled>
                                </div>

                                <div class="form-group">
                                    <label for="id_toko">Toko</label>
                                    <select id="id_toko" name="id_toko" class="form-control">
                                        <option value="">--Pilih Toko--</option>
                                        <?php
                                        mysqli_data_seek($toko, 0);
                                        while ($t = mysqli_fetch_assoc($toko)) {
                                            $selected = (isset($supplier_edit) && $supplier_edit['id_toko'] == $t['id_toko']) ? 'selected' : '';
                                            echo "<option value='{$t['id_toko']}' $selected>{$t['nama_toko']}</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>

                            <div style="margin-top:20px;">
                                <?php if($supplier_edit): ?>
                                    <input type="hidden" name="id" value="<?= $supplier_edit['suplier_id']; ?>">
                                    <button type="submit" name="edit" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Simpan Perubahan
                                    </button>
                                <?php else: ?>
                                    <button type="submit" name="tambah" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Simpan
                                    </button>
                                <?php endif; ?>

                                <a href="kelola_supplier.php" class="btn btn-secondary" style="margin-left:8px;">
                                    <i class="fas fa-times"></i> Batal
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Daftar Supplier -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-list"></i> Daftar Supplier</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Supplier</th>
                                    <th>Alamat</th>
                                    <th>WhatsApp</th>
                                    <th>Perusahaan</th>
                                    <th>Toko</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                while($row=$result->fetch_assoc()){ ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td><?= $row['nama_supplier']; ?></td>
                                    <td><?= $row['alamat']; ?></td>
                                    <td><?= $row['WA']; ?></td>
                                    <td><?= $row['nama_perusahaan']; ?></td>
                                    <td><?= $row['nama_toko']; ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="?edit_form=<?= $row['suplier_id']; ?>"
                                                class="btn btn-success btn-sm">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <a href="?hapus=<?= $row['suplier_id']; ?>" class="btn btn-danger btn-sm"
                                                onclick="return confirm('Hapus supplier ini?')">
                                                <i class="fas fa-trash"></i> Hapus
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>

</html>