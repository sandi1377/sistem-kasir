<?php
session_start();
require_once "../config/koneksi.php";

// Ambil level & id user yang login
$login_level = (int)($_SESSION['id_level'] ?? 0);
$id_toko_session = (int)($_SESSION['id_toko'] ?? 0);
$login_id    = (int)($_SESSION['id_user'] ?? 0);
$id_perusahaan_owner = (int)($_SESSION['id_perusahaan'] ?? 0);

// ===== Nonaktifkan user (soft delete) =====
if (isset($_GET['nonaktifkan'])) {
    $id_user = (int) $_GET['nonaktifkan'];
    mysqli_query($conn, "UPDATE users SET status='nonaktif' WHERE id_user=$id_user");
    header("Location: kelola_users.php");
    exit;
}

// ===== Aktifkan kembali user =====
if (isset($_GET['aktifkan'])) {
    $id_user = (int) $_GET['aktifkan'];
    mysqli_query($conn, "UPDATE users SET status='aktif' WHERE id_user=$id_user");
    header("Location: kelola_users.php?nonaktif=1");
    exit;
}

// ===== Tambah user =====
if (isset($_POST['tambah'])) {
    $nama     = mysqli_real_escape_string($conn, $_POST['nama']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $level    = (int) $_POST['id_level'];
    $id_toko  = !empty($_POST['id_toko']) ? (int) $_POST['id_toko'] : $id_toko_session;

    $cek = mysqli_query($conn, "SELECT id_user FROM users WHERE username='$username'");
    if (mysqli_num_rows($cek) > 0) {
        echo "<script>alert('Username sudah digunakan!'); window.location='kelola_users.php';</script>";
        exit;
    }

    // Tentukan kolom dan nilai id_perusahaan
    $id_perusahaan_col = "";
    $id_perusahaan_val = "";
    if ($level == 2) { 
        // Kasir dibuat oleh admin cabang → ikut perusahaan dan toko admin cabang
        $id_perusahaan_col = ", id_perusahaan";
        $id_perusahaan_val = ", $id_perusahaan_owner";
        $id_toko = $id_toko_session;
    } elseif ($level == 4 && $login_level == 3) { 
        // Admin perusahaan boleh buat admin cabang
        $id_perusahaan_col = ", id_perusahaan";
        $id_perusahaan_val = ", $id_perusahaan_owner";
    }
    

    $sql = "INSERT INTO users (nama_user, username, pass, id_level, id_toko$id_perusahaan_col)
            VALUES ('$nama', '$username', '$password', $level, $id_toko$id_perusahaan_val)";
    
    mysqli_query($conn, $sql);
    header("Location: kelola_users.php");
    exit;
}

// ===== Edit user =====
if (isset($_POST['edit'])) {
    $id_user  = (int) $_POST['id_user'];
    $nama     = mysqli_real_escape_string($conn, $_POST['nama']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $level    = (int) $_POST['id_level'];

    // Hanya ambil id_toko jika dikirim lewat form
    $id_toko_sql = "";
    if (isset($_POST['id_toko']) && $_POST['id_toko'] !== '') {
        $id_toko = (int) $_POST['id_toko'];
        $id_toko_sql = ", id_toko=$id_toko";
    }

    // Cek apakah username sudah dipakai oleh user lain
    $cek = mysqli_query($conn, "SELECT id_user FROM users WHERE username='$username' AND id_user!=$id_user");
    if (mysqli_num_rows($cek) > 0) {
        echo "<script>
                alert('⚠️ Username sudah digunakan, silakan pilih username lain!');
                window.history.back();
              </script>";
        exit;
    }

    // Kalau ada password baru, ubah password-nya
    $password_sql = "";
    if (!empty($_POST['password'])) {
        $hashed = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $password_sql = ", pass='$hashed'";
    }

    // Jalankan update
    $sql = "UPDATE users SET 
                nama_user='$nama',
                username='$username',
                id_level=$level
                $id_toko_sql
                $password_sql
            WHERE id_user=$id_user";

    if (mysqli_query($conn, $sql)) {
        echo "<script>
                alert('✅ Data user berhasil diperbarui!');
                window.location='kelola_users.php';
              </script>";
    } else {
        echo "<script>
                alert('❌ Terjadi kesalahan saat memperbarui user.');
                window.location='kelola_users.php';
              </script>";
    }
    exit;
}

// ===== Mode edit =====
$edit_data = null;
$is_tambah = isset($_GET['tambah']);

if (isset($_GET['edit'])) {
    $id_user   = (int) $_GET['edit'];
    $edit_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id_user=$id_user"));
}

// ===== Data dropdown toko (hanya yang terkait dengan perusahaan owner) =====
if ($login_level == 3 && $id_perusahaan_owner) {
    $toko = mysqli_query($conn, "SELECT * FROM toko WHERE id_perusahaan = $id_perusahaan_owner");
} else {
    $toko = mysqli_query($conn, "SELECT * FROM toko");
}


// Ambil data toko beserta perusahaan
$nama_perusahaan = '';
$nama_toko       = '';
if (!$nama_perusahaan || !$nama_toko) {
    // Ambil dari database jika session belum tersedia
    $id_perusahaan = $_SESSION['id_perusahaan'] ?? 0;
    $id_toko       = $_SESSION['id_toko'] ?? 0;

    if ($id_perusahaan && $id_toko) {
        $data = $conn->query("
            SELECT p.nama_perusahaan, t.nama_toko
            FROM perusahaan p
            LEFT JOIN toko t ON p.id_perusahaan = t.id_perusahaan
            WHERE p.id_perusahaan = $id_perusahaan 
              AND t.id_toko = $id_toko
            LIMIT 1
        ")->fetch_assoc();

        $nama_perusahaan = $data['nama_perusahaan'] ?? '';
        $nama_toko       = $data['nama_toko'] ?? '';
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola User</title>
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
        background-color: #545b62;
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

    .btn.active {
        background-color: var(--primary);
        color: white;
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

    .alert-info {
        background-color: #e3f2fd;
        color: #1976d2;
        border-left: 4px solid #1976d2;
    }

    /* Badge Styles */
    .badge {
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 500;
    }

    .badge-admin {
        background-color: #e3f2fd;
        color: #1976d2;
    }

    .badge-kasir {
        background-color: #fff3e0;
        color: #ef6c00;
    }

    .badge-manager {
        background-color: #f3e5f5;
        color: #7b1fa2;
    }

    .badge-cabang {
        background-color: #e8f5e9;
        color: #2e7d32;
    }

    .user-section {
        margin-top: 20px;
    }

    .page-title-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }

    .page-title-container .btn {
        padding: 10px 15px;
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
            flex-wrap: wrap;
        }

        .form-grid {
            grid-template-columns: 1fr;
        }

        .action-buttons {
            flex-direction: column;
        }

        .card-header {
            flex-wrap: wrap;
            gap: 10px;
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
            <h1><i class="fas fa-users"></i> Kelola User</h1>
            <nav class="admin-nav">
                <a href="dashboard_admin_cabang.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <div class="page-title-container">
                <h1 class="page-title">
                    <i class="fas fa-users"></i> Kelola Data User
                </h1>
                <?php if (!isset($_GET['edit_form']) && !isset($_GET['tambah'])): ?>
                    <button class="btn btn-primary" onclick="window.location='?tambah=1'">
                        <i class="fas fa-plus-circle"></i> Tambah User Baru
                    </button>
                <?php endif; ?>
            </div>

            <!-- Form Tambah/Edit User -->
            <?php if ($edit_data || $is_tambah): ?>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas <?= $edit_data ? 'fa-edit' : 'fa-plus-circle'; ?>"></i>
                            <?= $edit_data ? 'Edit User' : 'Tambah User Baru'; ?></h3>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="id_user" value="<?= $edit_data['id_user'] ?? ''; ?>">

                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="nama">Nama Lengkap</label>
                                    <input type="text" id="nama" name="nama" class="form-control"
                                        placeholder="Masukkan nama lengkap" required
                                        value="<?= $edit_data['nama_user'] ?? ''; ?>">
                                </div>

                                <div class="form-group">
                                    <label for="username">Username</label>
                                    <input type="text" id="username" name="username" class="form-control"
                                        placeholder="Masukkan username" required
                                        value="<?= $edit_data['username'] ?? ''; ?>">
                                </div>

                                <div class="form-group">
                                    <label for="password">Password</label>
                                    <input type="password" id="password" name="password" class="form-control"
                                        placeholder="Masukkan password" <?= !$edit_data ? 'required' : ''; ?>>
                                    <?php if ($edit_data): ?>
                                        <small style="color: var(--text-secondary);">Kosongkan jika tidak ingin mengubah password</small>
                                    <?php endif; ?>
                                </div>

                                <div class="form-group">
                                    <label for="id_level">Level User</label>
                                    <select id="id_level" name="id_level" class="form-control" required>
                                        <option value="">--Pilih Level--</option>
                                        <option value="4" <?= (isset($edit_data) && $edit_data['id_level']==4)?'selected':''; ?>>Admin Cabang</option>
                                        <option value="2" <?= (isset($edit_data) && $edit_data['id_level']==2)?'selected':''; ?>>Kasir</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label>Perusahaan</label>
                                    <input type="text" class="form-control" 
                                        value="<?= htmlspecialchars($data['nama_perusahaan'] ?? '') ?>" disabled>
                                </div>

                                <div class="form-group">
                                    <label>Toko</label>
                                    <input type="text" class="form-control" 
                                        value="<?= htmlspecialchars($data['nama_toko'] ?? '') ?>" disabled>
                                </div>

                            </div>

                            <div style="margin-top:20px;">
                                <button type="submit" name="<?= $edit_data ? 'edit' : 'tambah'; ?>" class="btn btn-primary">
                                    <i class="fas fa-save"></i> <?= $edit_data ? 'Update' : 'Simpan'; ?>
                                </button>

                                <button type="button" class="btn btn-secondary" style="margin-left:8px;" onclick="window.location.href='kelola_users.php'">
                                    <i class="fas fa-times"></i> Batal
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Daftar User -->
            <div class="card">
                <div class="card-header">                  
                    <button class="btn btn-secondary" onclick="showSection('cabang')" id="btn-cabang">
                        <i class="fas fa-users-cog"></i> Admin Cabang
                    </button>
                    <button class="btn btn-secondary" onclick="showSection('kasir')" id="btn-kasir">
                        <i class="fas fa-cash-register"></i> Kasir
                    </button>
                    <button class="btn btn-secondary" onclick="showSection('nonaktif')" id="btn-nonaktif">
                        <i class="fas fa-user-slash"></i> User Nonaktif
                    </button>
                </div>

                <div class="card-body">

                    <!-- ADMIN CABANG -->
                    <div id="cabang" class="user-section" style="display:none;">
                        <h4><i class="fas fa-users-cog"></i> Admin Cabang (Anda)</h4><br>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Nama</th><th>Username</th><th>Level</th><th>Toko</th><th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    // Query untuk Admin Cabang - hanya yang terkait dengan perusahaan owner yang login
                                    $sql_cabang = "SELECT u.id_user, u.nama_user, u.username, u.id_level, t.nama_toko 
                                                 FROM users u
                                                 LEFT JOIN toko t ON u.id_toko = t.id_toko
                                                 WHERE u.id_level = 4 AND u.status='aktif'";
                                    
                                    if ($login_level == 3 && $id_perusahaan_owner) {
                                        $sql_cabang .= " AND u.id_perusahaan = $id_perusahaan_owner";
                                    } elseif ($login_level == 4 && $id_toko_session) {
                                        $sql_cabang .= " AND u.id_toko = $id_toko_session";
                                    }                                    
                                    
                                    $q_cabang = mysqli_query($conn, $sql_cabang);
                                    $cabang_count = mysqli_num_rows($q_cabang);
                                    
                                    if ($cabang_count > 0) {
                                        while ($row = mysqli_fetch_assoc($q_cabang)) { ?>
                                            <tr>
                                                <td><?= $row['nama_user']; ?></td>
                                                <td><?= $row['username']; ?></td>
                                                <td>
                                                    <span class="badge badge-cabang">Admin Cabang</span>
                                                </td>
                                                <td><?= $row['nama_toko'] ?: "-"; ?></td>
                                                <td class="action-buttons">
                                                    <a href="kelola_users.php?edit=<?= $row['id_user']; ?>" class="btn btn-success btn-sm">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php }
                                    } else { ?>
                                        <tr>
                                        <td colspan="6" style="text-align: center; color: #666;">
                                            <?php if ($login_level == 4): ?>
                                                Anda login sebagai Admin Cabang, hanya data cabang Anda yang ditampilkan
                                            <?php else: ?>
                                                Tidak ada data admin cabang
                                            <?php endif; ?>
                                        </td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- KASIR -->
                    <div id="kasir" class="user-section" style="display:none;">
                        <h4><i class="fas fa-cash-register"></i> Daftar Kasir</h4><br>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>No</th><th>Nama</th><th>Username</th><th>Level</th><th>Toko</th><th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    // Query untuk Kasir - hanya yang terkait dengan perusahaan owner yang login
                                    $sql_kasir = "SELECT u.id_user, u.nama_user, u.username, u.id_level, t.nama_toko 
                                                FROM users u
                                                LEFT JOIN toko t ON u.id_toko = t.id_toko
                                                WHERE u.id_level = 2 AND u.status='aktif'";
                                    
                                    if ($login_level == 3 && $id_perusahaan_owner) {
                                        $sql_kasir .= " AND u.id_perusahaan = $id_perusahaan_owner";
                                    } elseif ($login_level == 4 && $id_toko_session) {
                                        $sql_kasir .= " AND u.id_toko = $id_toko_session";
                                    }                                    
                                    
                                    $q_kasir = mysqli_query($conn, $sql_kasir);
                                    $kasir_count = mysqli_num_rows($q_kasir);
                                    
                                    if ($kasir_count > 0) {
                                        $no = 1;
                                        while ($row = mysqli_fetch_assoc($q_kasir)) { ?>
                                            <tr>
                                                <td><?= $no++; ?></td>
                                                <td><?= $row['nama_user']; ?></td>
                                                <td><?= $row['username']; ?></td>
                                                <td>
                                                    <span class="badge badge-kasir">Kasir</span>
                                                </td>
                                                <td><?= $row['nama_toko'] ?: "-"; ?></td>
                                                <td class="action-buttons">
                                                    <a href="kelola_users.php?edit=<?= $row['id_user']; ?>" class="btn btn-success btn-sm">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </a>
                                                    <a href="kelola_users.php?nonaktifkan=<?= $row['id_user']; ?>" 
                                                    class="btn btn-danger btn-sm"
                                                    onclick="return confirm('Yakin ingin menonaktifkan user ini?');">
                                                    <i class="fas fa-ban"></i> Nonaktifkan
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php }
                                    } else { ?>
                                        <tr>
                                            <td colspan="6" style="text-align: center; color: #666;">
                                                <?php if ($login_level == 3): ?>
                                                    Belum ada kasir yang ditambahkan untuk perusahaan Anda
                                                <?php else: ?>
                                                    Tidak ada data kasir
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- USER NONAKTIF -->
                    <div id="nonaktif" class="user-section" style="display:none;">
                        <h4><i class="fas fa-user-slash"></i> User Nonaktif</h4><br>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>No</th><th>Nama</th><th>Username</th><th>Level</th><th>Toko</th><th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $sql_nonaktif = "SELECT u.id_user, u.nama_user, u.username, u.id_level, t.nama_toko 
                                                    FROM users u
                                                    LEFT JOIN toko t ON u.id_toko = t.id_toko
                                                    WHERE u.status='nonaktif'";

                                    if ($login_level == 3 && $id_perusahaan_owner) {
                                        $sql_nonaktif .= " AND u.id_perusahaan = $id_perusahaan_owner";
                                    } elseif ($login_level == 4 && $id_toko_session) {
                                        $sql_nonaktif .= " AND u.id_toko = $id_toko_session";
                                    }

                                    $q_nonaktif = mysqli_query($conn, $sql_nonaktif);
                                    $no = 1;

                                    if (mysqli_num_rows($q_nonaktif) > 0) {
                                        while ($row = mysqli_fetch_assoc($q_nonaktif)) { ?>
                                            <tr>
                                                <td><?= $no++; ?></td>
                                                <td><?= $row['nama_user']; ?></td>
                                                <td><?= $row['username']; ?></td>
                                                <td>
                                                    <?= ($row['id_level'] == 4) ? '<span class="badge badge-cabang">Admin Cabang</span>' : '<span class="badge badge-kasir">Kasir</span>'; ?>
                                                </td>
                                                <td><?= $row['nama_toko'] ?: "-"; ?></td>
                                                <td class="action-buttons">
                                                    <a href="kelola_users.php?aktifkan=<?= $row['id_user']; ?>" 
                                                    class="btn btn-success btn-sm"
                                                    onclick="return confirm('Aktifkan kembali user ini?');">
                                                    <i class="fas fa-check"></i> Aktifkan
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php }
                                    } else { ?>
                                        <tr><td colspan="6" style="text-align:center; color:#777;">Tidak ada user nonaktif</td></tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </main>

    <script>
    function showSection(section) {
        // Reset semua button
        document.querySelectorAll('.card-header .btn').forEach(btn => {
            btn.className = btn.className.replace('btn-primary active', 'btn-secondary');
        });
        
        // Aktifkan button yang dipilih
        document.getElementById('btn-' + section).className = 'btn btn-primary active';
        
        // Sembunyikan semua section
        document.querySelectorAll('.user-section').forEach(el => el.style.display = "none");
        
        // Tampilkan section yang dipilih
        document.getElementById(section).style.display = "block";
    }

    // Set default section saat halaman load
    document.addEventListener('DOMContentLoaded', function() {
        showSection('cabang');
    });
    </script>

</body>

</html>