<?php
session_start();
include "../config/koneksi.php";

// =======================
// Edit Perusahaan
// =======================
if (isset($_POST['edit'])) {
    $id        = (int) $_POST['id'];
    $nama      = trim(mysqli_real_escape_string($conn, $_POST['nama_perusahaan']));
    $alamat    = trim(mysqli_real_escape_string($conn, $_POST['alamat']));
    $pemilik   = trim(mysqli_real_escape_string($conn, $_POST['pemilik']));

    if ($nama && $alamat && $pemilik) {
        $conn->query("UPDATE perusahaan SET 
                        nama_perusahaan='$nama', 
                        alamat='$alamat', 
                        pemilik='$pemilik'
                      WHERE id_perusahaan=$id");
        header("Location: kelola_perusahaan.php");
        exit;
    } else {
        $error = "Nama, alamat, dan pemilik wajib diisi!";
    }
}

// =======================
// Ambil data perusahaan
// =======================
$id_perusahaan = $_SESSION['id_perusahaan'] ?? 0;

$result = $conn->query("
    SELECT * FROM perusahaan 
    WHERE id_perusahaan='$id_perusahaan'
    LIMIT 1
");
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Perusahaan</title>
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

    .btn-success {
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
            <h1><i class="fas fa-building"></i> Profil Perusahaan</h1>
            <nav class="admin-nav">
                <a href="dashboard_admin_perusahaan.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <h1 class="page-title"><i class="fas fa-building"></i> Data Perusahaan Anda</h1>

            <?php if(isset($error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?= $error; ?>
                </div>
            <?php endif; ?>

            <!-- Daftar Perusahaan -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-list"></i> Profil Perusahaan</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Nama Perusahaan</th>
                                    <th>Alamat</th>
                                    <th>Pemilik</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $result->fetch_assoc()) { ?>
                                <tr>
                                    <td><?= $row['nama_perusahaan']; ?></td>
                                    <td><?= $row['alamat']; ?></td>
                                    <td><?= $row['pemilik']; ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="?edit_form=<?= $row['id_perusahaan']; ?>" class="btn btn-success btn-sm">
                                                <i class="fas fa-edit"></i> Edit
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

            <!-- Form Edit Perusahaan -->
            <?php if (isset($_GET['edit_form'])):
                $id = (int) $_GET['edit_form'];
                $data = $conn->query("SELECT * FROM perusahaan WHERE id_perusahaan=$id LIMIT 1")->fetch_assoc();
            ?>
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-edit"></i> Edit Data Perusahaan</h3>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="id" value="<?= $data['id_perusahaan']; ?>">

                        <div class="form-grid">
                            <div class="form-group">
                                <label for="edit_nama_perusahaan">Nama Perusahaan</label>
                                <input type="text" id="edit_nama_perusahaan" name="nama_perusahaan" class="form-control"
                                    value="<?= $data['nama_perusahaan']; ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="edit_alamat">Alamat</label>
                                <input type="text" id="edit_alamat" name="alamat" class="form-control"
                                    value="<?= $data['alamat']; ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="edit_pemilik">Pemilik</label>
                                <input type="text" id="edit_pemilik" name="pemilik" class="form-control"
                                    value="<?= $data['pemilik']; ?>" required>
                            </div>
                        </div>

                        <button type="submit" name="edit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Simpan Perubahan
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="window.history.back();">
                            <i class="fas fa-times"></i> Batal
                        </button>
                    </form>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </main>
</body>

</html>