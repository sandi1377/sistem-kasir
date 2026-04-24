<?php
session_start();
include "../config/koneksi.php";

// =======================
// Edit Toko
// =======================
if (isset($_POST['edit'])) {
    $id            = (int) $_POST['id'];
    $nama          = trim(mysqli_real_escape_string($conn, $_POST['nama_toko']));
    $alamat        = trim(mysqli_real_escape_string($conn, $_POST['alamat_toko']));
    $no_wa         = trim(mysqli_real_escape_string($conn, $_POST['no_wa']));
    $kepala        = trim(mysqli_real_escape_string($conn, $_POST['kepala_toko']));
    $id_perusahaan = $_SESSION['id_perusahaan'];

    if ($nama && $alamat && $id_perusahaan) {
        $conn->query("UPDATE toko SET 
                        nama_toko='$nama', 
                        alamat_toko='$alamat', 
                        no_wa='$no_wa', 
                        kepala_toko='$kepala',
                        id_perusahaan='$id_perusahaan'
                      WHERE id_toko=$id");
        header("Location: kelola_cabang.php");
        exit;
    } else {
        $error = "Nama, alamat, dan perusahaan wajib diisi!";
    }
}

// =======================
// Ambil data toko beserta perusahaan
// =======================
$id_toko = $_SESSION['id_toko'] ?? 0;

$result = $conn->query("SELECT t.*, p.nama_perusahaan 
                        FROM toko t 
                        LEFT JOIN perusahaan p ON t.id_perusahaan=p.id_perusahaan
                        WHERE t.id_toko='$id_toko'
                        LIMIT 1");


$nama_perusahaan = $_SESSION['nama_perusahaan'] ?? '';

if (!$nama_perusahaan) {
    // Ambil dari database jika session belum tersedia
    $id_perusahaan = $_SESSION['id_perusahaan'] ?? 0;
    if ($id_perusahaan) {
        $data = $conn->query("SELECT nama_perusahaan FROM perusahaan WHERE id_perusahaan=$id_perusahaan")->fetch_assoc();
        $nama_perusahaan = $data['nama_perusahaan'] ?? '';
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Toko</title>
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
            <h1><i class="fas fa-store"></i> Profil Toko</h1>
            <nav class="admin-nav">
                <a href="dashboard_admin_cabang.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <h1 class="page-title"><i class="fas fa-store"></i> Kelola Data Toko Anda</h1>

            <?php if(isset($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
            <?php endif; ?>

            <!-- Daftar Toko -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-list"></i> Profil Toko</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Nama Toko</th>
                                    <th>Alamat</th>
                                    <th>No. WA</th>
                                    <th>Kepala Toko</th>
                                    <th>Perusahaan</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $result->fetch_assoc()) { ?>
                                <tr>
                                    <td><?= $row['nama_toko']; ?></td>
                                    <td><?= $row['alamat_toko']; ?></td>
                                    <td><?= $row['no_wa']; ?></td>
                                    <td><?= $row['kepala_toko']; ?></td>
                                    <td><?= $row['nama_perusahaan']; ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="?edit_form=<?= $row['id_toko']; ?>" class="btn btn-success btn-sm">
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

            <!-- Form Edit Toko -->
            <?php if (isset($_GET['edit_form'])):
                $id = (int) $_GET['edit_form'];
                $data = $conn->query("
                SELECT t.*, p.nama_perusahaan
                FROM toko t
                LEFT JOIN perusahaan p ON t.id_perusahaan = p.id_perusahaan
                WHERE t.id_toko = $id
                LIMIT 1
            ")->fetch_assoc();
            ?>
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-edit"></i> Edit Data Toko</h3>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="id" value="<?= $data['id_toko']; ?>">

                        <div class="form-grid">
                            <div class="form-group">
                                <label for="edit_nama_toko">Nama Toko</label>
                                <input type="text" id="edit_nama_toko" name="nama_toko" class="form-control"
                                    value="<?= $data['nama_toko']; ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="edit_alamat_toko">Alamat Toko</label>
                                <input type="text" id="edit_alamat_toko" name="alamat_toko" class="form-control"
                                    value="<?= $data['alamat_toko']; ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="edit_no_wa">No. WhatsApp</label>
                                <input type="text" id="edit_no_wa" name="no_wa" class="form-control"
                                    value="<?= $data['no_wa']; ?>">
                            </div>

                            <div class="form-group">
                                <label for="edit_kepala_toko">Kepala Toko</label>
                                <input type="text" id="edit_kepala_toko" name="kepala_toko" class="form-control"
                                    value="<?= $data['kepala_toko']; ?>">
                            </div>

                            <div class="form-group">
                                <label>Perusahaan</label>
                                <input type="text" class="form-control" 
                                    value="<?= htmlspecialchars($data['nama_perusahaan'] ?? '') ?>" disabled>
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