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
        // Superadmin => id_perusahaan = 0 (global)
        // Admin perusahaan => id_perusahaan = id perusahaan login
        $target_perusahaan = ($login_level == 1) ? 0 : $id_perusahaan;

        if (isset($_POST['edit_ket_bayar'])) {
            $conn->query("UPDATE ket_bayar 
                          SET uraian='$uraian' 
                          WHERE id_ket=$id");
        } else {
            $conn->query("INSERT INTO ket_bayar (uraian, id_perusahaan) 
                          VALUES ('$uraian', $target_perusahaan)");
        }
        header("Location: setting_sistem.php");
        exit;
    } else $error = "Uraian wajib diisi!";
}

if (isset($_POST['tambah_ket_transaksi']) || isset($_POST['edit_ket_transaksi'])) {
    $uraian = trim(mysqli_real_escape_string($conn, $_POST['uraian']));
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($uraian) {
        $target_perusahaan = ($login_level == 1) ? 0 : $id_perusahaan;

        if (isset($_POST['edit_ket_transaksi'])) {
            $conn->query("UPDATE ket_transaksi 
                          SET uraian='$uraian' 
                          WHERE id_ket=$id");
        } else {
            $conn->query("INSERT INTO ket_transaksi (uraian, id_perusahaan) 
                          VALUES ('$uraian', $target_perusahaan)");
        }
        header("Location: setting_sistem.php");
        exit;
    } else $error = "Uraian wajib diisi!";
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
   AMBIL DATA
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

if ($login_level == 1) {
    // Superadmin => lihat semua data
    $ket_bayar = $conn->query("SELECT * FROM ket_bayar ORDER BY id_ket ASC");
    $ket_transaksi = $conn->query("SELECT * FROM ket_transaksi ORDER BY id_ket ASC");
} else {
    // Admin perusahaan => hanya global (0) dan perusahaannya
    $ket_bayar = $conn->query("SELECT * FROM ket_bayar WHERE id_perusahaan IN (0, $id_perusahaan) ORDER BY id_ket ASC");
    $ket_transaksi = $conn->query("SELECT * FROM ket_transaksi WHERE id_perusahaan IN (0, $id_perusahaan) ORDER BY id_ket ASC");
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
    body {
        font-family: 'Roboto', sans-serif;
        background: #f8f9fa;
        margin: 0;
        color: #333;
        padding-top: 80px;
    }

    /* Header */
    .header {
        background: linear-gradient(135deg, #ee4d2d, #ff6633);
        color: white;
        padding: 16px 0;
        box-shadow: 0 2px 8px rgba(238,77,45,0.15);
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        z-index: 1000;
    }

    .header-content {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .logo {
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 20px;
        font-weight: bold;
    }

    .logo i {
        background: white;
        color: #ee4d2d;
        width: 36px;
        height: 36px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .header-content a {
        color: white;
        text-decoration: none;
        background: rgba(255,255,255,0.1);
        padding: 8px 14px;
        border-radius: 8px;
        transition: 0.3s;
    }

    .header-content a:hover {
        background: rgba(255,255,255,0.25);
    }

    /* Container */
    .container {
        max-width: 1200px;
        margin: 30px auto;
        padding: 0 20px;
    }

    .tabs {
        display: flex;
        gap: 10px;
        margin-bottom: 20px;
    }

    .tabs button {
        background: #e0e0e0;
        border: none;
        padding: 10px 16px;
        border-radius: 8px;
        cursor: pointer;
        transition: 0.3s;
        font-weight: 500;
    }

    .tabs button.active {
        background: #ee4d2d;
        color: white;
    }

    /* Card */
    .card {
        background: white;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        border: 1px solid #f0f0f0;
        margin-bottom: 30px;
    }

    .card-header {
        padding: 16px 20px;
        background: #fafafa;
        border-bottom: 1px solid #eee;
        font-weight: 600;
        font-size: 16px;
    }

    .card-body { padding: 20px; }

    .form-group { margin-bottom: 15px; }

    label {
        font-weight: 500;
        display: block;
        margin-bottom: 5px;
    }

    input[type="text"] {
        width: 100%;
        padding: 10px;
        border-radius: 6px;
        border: 1px solid #ccc;
        outline: none;
        transition: 0.2s;
    }

    input[type="text"]:focus {
        border-color: #ee4d2d;
        box-shadow: 0 0 4px rgba(238,77,45,0.3);
    }

    .submit-btn {
        background: #ee4d2d;
        color: white;
        border: none;
        padding: 10px 16px;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 500;
        transition: 0.3s;
    }

    .submit-btn:hover { background: #d93c1d; }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 15px;
    }

    th, td {
        padding: 10px 12px;
        border-bottom: 1px solid #eee;
    }

    th {
        background: #f9f9f9;
        font-weight: 600;
        text-align: left;
    }

    .action-buttons a {
        text-decoration: none;
        padding: 6px 10px;
        border-radius: 6px;
        color: white;
        margin-right: 5px;
        font-size: 13px;
        transition: 0.3s;
    }

    .btn-edit { background: #27ae60; }
    .btn-delete { background: #e74c3c; }

    .btn-edit:hover, .btn-delete:hover { opacity: 0.9; }

    .alert {
        background: #fff2f0;
        color: #f5222d;
        padding: 10px 15px;
        border-radius: 8px;
        margin-bottom: 20px;
    }
    .card-body form {
        padding: 0 20px;
    }

</style>
</head>
<body>
<header class="header">
    <div class="header-content">
        <div class="logo">
            <i class="fas fa-cogs"></i> Pengaturan Sistem
        </div>
        <nav class="admin-nav">
            <a href="dashboard_admin_perusahaan.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        </nav>
    </div>
</header>

<div class="container">
    <?php if(isset($error)): ?>
        <div class="alert"><i class="fas fa-exclamation-triangle"></i> <?= $error; ?></div>
    <?php endif; ?>

    <div class="tabs">
        <button id="btn-bayar" class="active" onclick="showTab('bayar')"><i class="fas fa-money-bill"></i> Keterangan Bayar</button>
        <button id="btn-transaksi" onclick="showTab('transaksi')"><i class="fas fa-exchange-alt"></i> Keterangan Transaksi</button>
    </div>

    <!-- TAB BAYAR -->
    <div id="tab-bayar" class="tab-content">
        <div class="card">
            <div class="card-header"><?= $edit_bayar ? 'Edit Keterangan Bayar' : 'Daftar Keterangan Bayar'; ?></div>
            <div class="card-body">
                <form method="POST">
                    <?php if($edit_bayar): ?>
                        <input type="hidden" name="id" value="<?= $edit_bayar['id_ket']; ?>">
                    <?php endif; ?>
                    <div class="form-group">
                        <label>Uraian</label>
                        <input type="text" name="uraian" value="<?= htmlspecialchars($edit_bayar['uraian'] ?? ''); ?>" placeholder="Masukkan uraian keterangan bayar..." required>
                    </div>
                    <?php if($edit_bayar): ?>
                        <button type="submit" name="edit_ket_bayar" class="submit-btn"><i class="fas fa-save"></i> Simpan Perubahan</button>
                        <a href="setting_sistem.php" class="submit-btn" style="background:#888; text-decoration:none;"><i class="fas fa-times"></i> Batal</a>
                    <?php else: ?>
                        <button type="submit" name="tambah_ket_bayar" class="submit-btn"><i class="fas fa-plus"></i> Tambah</button>
                    <?php endif; ?>
                </form>

                <table>
                    <thead><tr><th>No</th><th>Uraian</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php 
                        $no = 1;
                        while($r=$ket_bayar->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td>
                                <?= htmlspecialchars($r['uraian']); ?>
                                <?= ($r['id_perusahaan'] == 0) ? "<small style='color:gray;'>(Global)</small>" : ""; ?>
                            </td>
                            <td class="action-buttons">
                            <?php if ($login_level == 1 || $r['id_perusahaan'] == $id_perusahaan): ?>
                                <a href="?edit_ket_bayar=<?= $r['id_ket']; ?>" class="btn-edit"><i class="fas fa-edit"></i></a>
                                <a href="?hapus_ket_bayar=<?= $r['id_ket']; ?>" class="btn-delete" onclick="return confirm('Hapus keterangan bayar ini?')"><i class="fas fa-trash"></i></a>
                            <?php else: ?>
                                <small style="color:#aaa;">(Global)</small>
                            <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB TRANSAKSI -->
    <div id="tab-transaksi" class="tab-content" style="display:none;">
        <div class="card">
            <div class="card-header"><?= $edit_transaksi ? 'Edit Keterangan Transaksi' : 'Daftar Keterangan Transaksi'; ?></div>
            <div class="card-body">
                <form method="POST">
                    <?php if($edit_transaksi): ?>
                        <input type="hidden" name="id" value="<?= $edit_transaksi['id_ket']; ?>">
                    <?php endif; ?>
                    <div class="form-group">
                        <label>Uraian</label>
                        <input type="text" name="uraian" value="<?= htmlspecialchars($edit_transaksi['uraian'] ?? ''); ?>" placeholder="Masukkan uraian keterangan transaksi..." required>
                    </div>
                    <?php if($edit_transaksi): ?>
                        <button type="submit" name="edit_ket_transaksi" class="submit-btn"><i class="fas fa-save"></i> Simpan Perubahan</button>
                        <a href="setting_sistem.php" class="submit-btn" style="background:#888; text-decoration:none;"><i class="fas fa-times"></i> Batal</a>
                    <?php else: ?>
                        <button type="submit" name="tambah_ket_transaksi" class="submit-btn"><i class="fas fa-plus"></i> Tambah</button>
                    <?php endif; ?>
                </form>

                <table>
                    <thead><tr><th>No</th><th>Uraian</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php 
                        $no = 1;
                        while($r=$ket_transaksi->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td>
                                <?= htmlspecialchars($r['uraian']); ?>
                                <?= ($r['id_perusahaan'] == 0) ? "<small style='color:gray;'>(Global)</small>" : ""; ?>
                            </td>
                            <td class="action-buttons">
                            <?php if ($login_level == 1 || $r['id_perusahaan'] == $id_perusahaan): ?>
                                <a href="?edit_ket_transaksi=<?= $r['id_ket']; ?>" class="btn-edit"><i class="fas fa-edit"></i></a>
                                <a href="?hapus_ket_transaksi=<?= $r['id_ket']; ?>" class="btn-delete" onclick="return confirm('Hapus keterangan transaksi ini?')"><i class="fas fa-trash"></i></a>
                            <?php else: ?>
                                <small style="color:#aaa;">(Global)</small>
                            <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function showTab(tab) {
  document.getElementById('tab-bayar').style.display = (tab === 'bayar') ? 'block' : 'none';
  document.getElementById('tab-transaksi').style.display = (tab === 'transaksi') ? 'block' : 'none';
  document.getElementById('btn-bayar').classList.toggle('active', tab === 'bayar');
  document.getElementById('btn-transaksi').classList.toggle('active', tab === 'transaksi');
}
</script>
</body>
</html>