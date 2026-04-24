<?php
session_start();
include "../config/koneksi.php";

// Ambil level & id user yang login
$login_level = (int)($_SESSION['id_level'] ?? 0);
$login_id    = (int)($_SESSION['id_user'] ?? 0);
$id_perusahaan_owner = (int)($_SESSION['id_perusahaan'] ?? 0);

// =========================
// Tambah Barang
// =========================
if (isset($_POST['tambah'])) {
    $nama          = trim(mysqli_real_escape_string($conn, $_POST['nama_barang']));
    $barcode       = trim(mysqli_real_escape_string($conn, $_POST['barcode']));
    $harga_beli    = $_POST['harga_beli'] !== '' ? (float)$_POST['harga_beli'] : NULL;
    $harga_jual    = $_POST['harga_jual'] !== '' ? (float)$_POST['harga_jual'] : NULL;
    $diskon        = $_POST['diskon'] !== '' ? (float)$_POST['diskon'] : 0;
    $id_kategori   = (int) $_POST['id_kategori'];
    $id_satuan     = (int) $_POST['id_satuan'];
    $id_perusahaan = $_SESSION['id_perusahaan'];
    $id_toko = (int)($_SESSION['id_toko'] ?? 0);
    $stok          = 0;

    // Ambil kelompok dari kategori
    $q_kelompok = $conn->query("SELECT id_kelompok FROM kategori WHERE id_kategori = $id_kategori LIMIT 1");
    $data_kel = $q_kelompok->fetch_assoc();
    $id_kelompok = (int)($data_kel['id_kelompok'] ?? 0);

    // ======== AMBIL PENGATURAN PROFIT ========
    $id_perusahaan = (int)$_SESSION['id_perusahaan'];
    $id_toko = (isset($_POST['id_toko']) && $_POST['id_toko'] !== '') 
    ? (int)$_POST['id_toko'] 
    : (int)($_SESSION['id_toko'] ?? 0);

    // default fallback
    $persen_selisih = 10; 
    $persen_laba    = 50; 

    // Cek pengaturan di level toko dulu
    $q_toko = $conn->query("
        SELECT margin_persen, laba_persen 
        FROM setting_profit_toko 
        WHERE id_toko = $id_toko 
        LIMIT 1
    ");

    if ($q_toko && $q_toko->num_rows > 0) {
        $data = $q_toko->fetch_assoc();
        $persen_selisih = (float)$data['margin_persen'];
        $persen_laba    = (float)$data['laba_persen'];
    } else {
        // Kalau toko belum punya setting sendiri, ambil setting global perusahaan
        $q_global = $conn->query("
            SELECT margin_persen, laba_persen 
            FROM setting_profit 
            WHERE id_perusahaan = $id_perusahaan 
            LIMIT 1
        ");

        if ($q_global && $q_global->num_rows > 0) {
            $data = $q_global->fetch_assoc();
            $persen_selisih = (float)$data['margin_persen'];
            $persen_laba    = (float)$data['laba_persen'];
        }
    }

    // ======== HITUNG HARGA | Data Barang Otomatis Saat Pembelian ========
    $harga_jual  = $harga_beli + ($harga_beli * $persen_selisih / 100);
    $selisih     = $harga_jual - $harga_beli;
    $laba_bersih = $selisih * ($persen_laba / 100);

    $conn->query("
        INSERT INTO barang 
        (barcode, nama_barang, harga_beli, harga_jual, diskon, 
        id_kategori, id_satuan, id_kelompok, id_perusahaan, id_toko, stok)
        VALUES (
            '$barcode','$nama',
            ".($harga_beli !== NULL ? $harga_beli : "NULL").",
            ".($harga_jual !== NULL ? $harga_jual : "NULL").",
            '$diskon',
            '$id_kategori','$id_satuan','$id_kelompok',
            '$id_perusahaan','$id_toko',$stok
        )    
    ");
    header("Location: kelola_barang.php");
    exit;
}

// =========================
// Hapus Barang
// =========================
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];

    // Nonaktifkan barang, jangan dihapus
    $conn->query("UPDATE barang SET status='nonaktif' WHERE id_barang = $id");

    header("Location: kelola_barang.php");
    exit;
}

// =========================
// Edit Barang
// =========================
if (isset($_POST['edit'])) {
    $id            = (int) $_POST['id'];
    $nama          = trim(mysqli_real_escape_string($conn, $_POST['nama_barang']));
    $barcode       = trim(mysqli_real_escape_string($conn, $_POST['barcode']));
    $harga_beli    = $_POST['harga_beli'] !== '' ? (float)$_POST['harga_beli'] : NULL;
    $harga_jual    = $_POST['harga_jual'] !== '' ? (float)$_POST['harga_jual'] : NULL;
    $diskon        = $_POST['diskon'] !== '' ? (float)$_POST['diskon'] : 0;
    $id_kategori   = (int) $_POST['id_kategori'];
    $id_satuan     = (int) $_POST['id_satuan'];
    $id_perusahaan = (int)($_SESSION['id_perusahaan'] ?? 0);
    $id_toko       = (int)($_SESSION['id_toko'] ?? 0);

    $q_kelompok = $conn->query("SELECT id_kelompok FROM kategori WHERE id_kategori = $id_kategori LIMIT 1");
    $data_kel = $q_kelompok->fetch_assoc();
    $id_kelompok = (int)($data_kel['id_kelompok'] ?? 0);

    // ======== AMBIL PENGATURAN PROFIT ========

    // default fallback
    $persen_selisih = 10; 
    $persen_laba    = 50; 

    // Cek pengaturan di level toko dulu
    $q_toko = $conn->query("
        SELECT margin_persen, laba_persen 
        FROM setting_profit_toko 
        WHERE id_toko = $id_toko 
        LIMIT 1
    ");

    if ($q_toko && $q_toko->num_rows > 0) {
        $data = $q_toko->fetch_assoc();
        $persen_selisih = (float)$data['margin_persen'];
        $persen_laba    = (float)$data['laba_persen'];
    } else {
        // Kalau toko belum punya setting sendiri, ambil setting global perusahaan
        $q_global = $conn->query("
            SELECT margin_persen, laba_persen 
            FROM setting_profit 
            WHERE id_perusahaan = $id_perusahaan 
            LIMIT 1
        ");

        if ($q_global && $q_global->num_rows > 0) {
            $data = $q_global->fetch_assoc();
            $persen_selisih = (float)$data['margin_persen'];
            $persen_laba    = (float)$data['laba_persen'];
        }
    }

    // ======== HITUNG HARGA ========
    $harga_jual  = $harga_beli + ($harga_beli * $persen_selisih / 100);
    $selisih     = $harga_jual - $harga_beli;
    $laba_bersih = $selisih * ($persen_laba / 100);

    $conn->query("
        UPDATE barang SET 
            barcode       = '$barcode',
            nama_barang   = '$nama',
            harga_beli    = ".($harga_beli !== NULL ? $harga_beli : "NULL").",
            harga_jual    = ".($harga_jual !== NULL ? $harga_jual : "NULL").",
            diskon        = '$diskon',
            id_kategori   = '$id_kategori',
            id_satuan     = '$id_satuan',
            id_kelompok   = '$id_kelompok',
            id_perusahaan = '$id_perusahaan',
            id_toko       = $id_toko
        WHERE id_barang = $id
    ");
    header("Location: kelola_barang.php");
    exit;
}

// Ambil id_toko dari session (admin cabang)
$id_toko_login = (int)($_SESSION['id_toko'] ?? 0);

// =========================
// Pagination
// =========================
$limit = 10; // jumlah data per halaman
$page  = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Hitung total data
$total_result = $conn->query("
    SELECT COUNT(*) as total 
    FROM barang 
    WHERE id_toko = $id_toko_login
    AND status = 'aktif'
")->fetch_assoc();
$total_data = $total_result['total'];
$total_pages = ceil($total_data / $limit);

// =========================
// FILTER DATA BARANG
// =========================
$filter_kelompok = isset($_GET['filter_kelompok']) ? (int)$_GET['filter_kelompok'] : 0;
$filter_kategori = isset($_GET['filter_kategori']) ? (int)$_GET['filter_kategori'] : 0;
$filter_satuan   = isset($_GET['filter_satuan']) ? (int)$_GET['filter_satuan'] : 0;

$where_filter = "";
if ($filter_kelompok) $where_filter .= " AND b.id_kelompok = $filter_kelompok";
if ($filter_kategori) $where_filter .= " AND b.id_kategori = $filter_kategori";
if ($filter_satuan)   $where_filter .= " AND b.id_satuan = $filter_satuan";

// Query dengan LIMIT dan OFFSET | Data Barang
$result = $conn->query("
    SELECT b.*, k.nama_kategori, s.nama_satuan, g.nama_kelompok, 
           sp.nama_supplier, p.nama_perusahaan, t.nama_toko
    FROM barang b
    LEFT JOIN kategori k   ON b.id_kategori   = k.id_kategori
    LEFT JOIN satuan s     ON b.id_satuan     = s.id_satuan
    LEFT JOIN kelompok g   ON b.id_kelompok   = g.id_kelompok
    LEFT JOIN supplier sp  ON b.suplier_id    = sp.suplier_id
    LEFT JOIN perusahaan p ON b.id_perusahaan = p.id_perusahaan
    LEFT JOIN toko t       ON b.id_toko       = t.id_toko
    WHERE b.id_toko = $id_toko_login
    AND b.status = 'aktif'
    $where_filter
    ORDER BY b.id_barang ASC
    LIMIT $limit OFFSET $offset
");

// =========================
// Ambil data untuk edit
// =========================
$barang_edit = null;
if(isset($_GET['edit_form'])){
    $id_edit = (int) $_GET['edit_form'];
    $barang_edit = $conn->query("SELECT * FROM barang WHERE id_barang = $id_edit AND id_toko = $id_toko_login")->fetch_assoc();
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
    <title>Kelola Barang</title>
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
        max-width: 1400px;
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
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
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
        margin-top: 20px;
    }

    .data-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 1000px;
    }

    .data-table th {
        background-color: #f5f7fa;
        padding: 12px 10px;
        text-align: left;
        font-weight: 600;
        color: var(--secondary);
        border-bottom: 1px solid var(--border-color);
        white-space: nowrap;
    }

    .data-table td {
        padding: 12px 10px;
        border-bottom: 1px solid var(--border-color);
        white-space: nowrap;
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

    .pagination a {
    text-decoration: none; /* Hilangkan garis bawah */
    margin: 0 3px;
    }

    .pagination a:hover {
        text-decoration: none; /* Tetap tanpa garis bawah saat hover */
        opacity: 0.8; /* efek hover halus */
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
            padding: 8px 6px;
        }
    }

    .text-right {
        text-align: right;
    }

    .text-center {
        text-align: center;
    }

    .btn-secondary {
        background-color: #6c757d;
        color: white;
        text-decoration: none;
    }
    .btn-secondary:hover {
        background-color: #5a6268;
        text-decoration: none;
    }
    </style>
</head>

<body>
    <header class="admin-header">
        <div class="container admin-header-content">
            <h1><i class="fas fa-box"></i> Kelola Barang</h1>
            <nav class="admin-nav">
                <a href="dashboard_admin_cabang.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <h1 class="page-title"><i class="fas fa-box"></i> Kelola Data Barang</h1>

            <!-- Form Tambah/Edit Barang -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas <?= $barang_edit ? 'fa-edit' : 'fa-plus-circle'; ?>"></i>
                        <?= $barang_edit ? 'Edit Barang' : 'Tambah Barang Baru'; ?></h3>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="nama_barang">Nama Barang</label>
                                <input type="text" id="nama_barang" name="nama_barang" class="form-control"
                                    placeholder="Masukkan nama barang" required
                                    value="<?= $barang_edit['nama_barang'] ?? ''; ?>">
                            </div>

                            <div class="form-group">
                                <label for="barcode">Barcode</label>
                                <input type="text" id="barcode" name="barcode" class="form-control"
                                    placeholder="Masukkan barcode" required
                                    value="<?= $barang_edit['barcode'] ?? ''; ?>">
                            </div>

                            <div class="form-group">
                                <label for="harga_beli">Harga Beli</label>
                                <input type="number" id="harga_beli" name="harga_beli" class="form-control"
                                    placeholder="Harga beli" value="<?= $barang_edit['harga_beli'] ?? ''; ?>">
                            </div>

                            <div class="form-group">
                                <label for="harga_jual">Harga Jual</label>
                                <input type="number" id="harga_jual" name="harga_jual" class="form-control"
                                    placeholder="Harga jual" value="<?= $barang_edit['harga_jual'] ?? ''; ?>">
                            </div>

                            <div class="form-group">
                                <label for="diskon">Diskon (%)</label>
                                <input type="number" step="0.01" id="diskon" name="diskon" class="form-control"
                                    placeholder="Diskon" value="<?= $barang_edit['diskon'] ?? 0; ?>">
                            </div>

                            <!-- Dropdown Kelompok -->
                            <div class="form-group">
                                <label for="id_kelompok">Kelompok</label>
                                <select id="id_kelompok" name="id_kelompok" class="form-control" required>
                                    <option value="">Pilih Kelompok</option>
                                    <?php
                                    $kelompok = $conn->query("
                                        SELECT * FROM kelompok 
                                        WHERE id_perusahaan = '$id_perusahaan_owner'
                                        ORDER BY nama_kelompok ASC
                                    ");
                                    while ($g = $kelompok->fetch_assoc()) {
                                        $selected = ($barang_edit && $barang_edit['id_kelompok'] == $g['id_kelompok']) ? 'selected' : '';
                                        echo "<option value='{$g['id_kelompok']}' $selected>{$g['nama_kelompok']}</option>";
                                    }
                                    ?>
                                </select>
                            </div>

                            <!-- Dropdown Kategori -->
                            <div class="form-group">
                                <label for="id_kategori">Kategori</label>
                                <select id="id_kategori" name="id_kategori" class="form-control" required>
                                    <option value="">Pilih Kategori</option>
                                    <?php
                                    // Jika sedang edit, tampilkan kategori dari kelompok terkait
                                    if ($barang_edit) {
                                        $id_kel = (int)$barang_edit['id_kelompok'];
                                        $kategori = $conn->query("
                                            SELECT * FROM kategori 
                                            WHERE id_kelompok = $id_kel 
                                            AND id_perusahaan = '$id_perusahaan_owner' 
                                            ORDER BY nama_kategori ASC
                                        ");
                                        while ($k = $kategori->fetch_assoc()) {
                                            $selected = ($barang_edit['id_kategori'] == $k['id_kategori']) ? 'selected' : '';
                                            echo "<option value='{$k['id_kategori']}' $selected>{$k['nama_kategori']}</option>";
                                        }
                                    }
                                    ?>
                                </select>
                            </div>

                            <!-- Dropdown Satuan -->
                            <div class="form-group">
                                <label for="id_satuan">Satuan</label>
                                <select id="id_satuan" name="id_satuan" class="form-control" required>
                                    <option value="">Pilih Satuan</option>
                                    <?php
                                    $satuan = $conn->query("
                                    SELECT * FROM satuan 
                                    WHERE id_perusahaan = '$id_perusahaan_owner' 
                                    AND (id_toko = '{$_SESSION['id_toko']}' OR id_toko IS NULL)
                                    ORDER BY nama_satuan ASC
                                ");
                                
                                    while ($s = $satuan->fetch_assoc()) {
                                        $selected = ($barang_edit && $barang_edit['id_satuan']==$s['id_satuan'])?'selected':'';
                                        echo "<option value='{$s['id_satuan']}' $selected>{$s['nama_satuan']}</option>";
                                    }
                                    ?>
                                </select>
                            </div>

                            <!-- Dropdown Perusahaan -->
                            <div class="form-group">
                                <label>Perusahaan</label>
                                <input type="text" class="form-control" 
                                    value="<?= htmlspecialchars($nama_perusahaan); ?>" disabled>
                            </div>

                            <!-- Dropdown Toko -->
                            <div class="form-group">
                                <label>Toko</label>
                                <input type="text" class="form-control" 
                                    value="<?= htmlspecialchars($data['nama_toko'] ?? '') ?>" disabled>
                            </div>
                        </div>

                        <?php if($barang_edit): ?>
                        <input type="hidden" name="id" value="<?= $barang_edit['id_barang']; ?>">
                        <button type="submit" name="edit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Simpan Perubahan
                        </button>
                        <?php else: ?>
                        <button type="submit" name="tambah" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Tambah Barang
                        </button>
                        <?php endif; ?>
                    </form>
                    <script>
                        document.getElementById('id_kelompok').addEventListener('change', function() {
                            const id_kelompok = this.value;
                            const kategoriSelect = document.getElementById('id_kategori');
                            
                            // Reset kategori
                            kategoriSelect.innerHTML = '<option value="">Memuat...</option>';

                            if (id_kelompok) {
                                fetch('get_kategori_by_kelompok.php?id_kelompok=' + id_kelompok)
                                    .then(response => response.json())
                                    .then(data => {
                                        kategoriSelect.innerHTML = '<option value="">Pilih Kategori</option>';
                                        data.forEach(k => {
                                            const opt = document.createElement('option');
                                            opt.value = k.id_kategori;
                                            opt.textContent = k.nama_kategori;
                                            kategoriSelect.appendChild(opt);
                                        });
                                    })
                                    .catch(err => {
                                        kategoriSelect.innerHTML = '<option value="">Gagal memuat</option>';
                                        console.error(err);
                                    });
                            } else {
                                kategoriSelect.innerHTML = '<option value="">Pilih Kelompok dahulu</option>';
                            }
                        });
                    </script>
                </div>
            </div>

            <!-- Daftar Barang -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-list"></i> Daftar Barang</h3>
                </div>
                <div class="card-body">
                    <!-- Filter Barang -->
                    <form method="GET" style="margin-bottom: 20px;">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="filter_kelompok">Kelompok</label>
                                <select id="filter_kelompok" name="filter_kelompok" class="form-control">
                                    <option value="">Semua Kelompok</option>
                                    <?php
                                    $kelompok_filter = $conn->query("
                                        SELECT * FROM kelompok 
                                        WHERE id_perusahaan = '$id_perusahaan_owner' 
                                        AND (id_toko IS NULL OR id_toko = '$id_toko_login')
                                        ORDER BY nama_kelompok ASC
                                    ");
                                    while ($g = $kelompok_filter->fetch_assoc()) {
                                        $selected = (isset($_GET['filter_kelompok']) && $_GET['filter_kelompok'] == $g['id_kelompok']) ? 'selected' : '';
                                        echo "<option value='{$g['id_kelompok']}' $selected>{$g['nama_kelompok']}</option>";
                                    }
                                    ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="filter_kategori">Kategori</label>
                                <select id="filter_kategori" name="filter_kategori" class="form-control">
                                    <option value="">Semua Kategori</option>
                                    <?php
                                    $kategori_filter = $conn->query("
                                        SELECT * FROM kategori 
                                        WHERE id_perusahaan = '$id_perusahaan_owner' 
                                        AND (id_toko IS NULL OR id_toko = '$id_toko_login')
                                        ORDER BY nama_kategori ASC
                                    ");
                                    while ($k = $kategori_filter->fetch_assoc()) {
                                        $selected = (isset($_GET['filter_kategori']) && $_GET['filter_kategori'] == $k['id_kategori']) ? 'selected' : '';
                                        echo "<option value='{$k['id_kategori']}' $selected>{$k['nama_kategori']}</option>";
                                    }
                                    ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="filter_satuan">Satuan</label>
                                <select id="filter_satuan" name="filter_satuan" class="form-control">
                                    <option value="">Semua Satuan</option>
                                    <?php
                                    $satuan_filter = $conn->query("
                                        SELECT * FROM satuan 
                                        WHERE id_perusahaan = '$id_perusahaan_owner' 
                                        AND (id_toko IS NULL OR id_toko = '$id_toko_login')
                                        ORDER BY nama_satuan ASC
                                    ");
                                    while ($s = $satuan_filter->fetch_assoc()) {
                                        $selected = (isset($_GET['filter_satuan']) && $_GET['filter_satuan'] == $s['id_satuan']) ? 'selected' : '';
                                        echo "<option value='{$s['id_satuan']}' $selected>{$s['nama_satuan']}</option>";
                                    }
                                    ?>
                                </select>
                            </div>

                            <div class="form-group" style="align-self: end;">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search"></i> Terapkan Filter
                                </button>
                                <a href="kelola_barang.php" class="btn btn-secondary">
                                    <i class="fas fa-undo"></i> Reset
                                </a>
                            </div>
                        </div>
                    </form>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama</th>
                                    <th>Barcode</th>
                                    <th class="text-right">Harga Beli</th>
                                    <th class="text-right">Harga Jual</th>                                  
                                    <th class="text-right">Selisih</th>
                                    <th class="text-right">Laba Bersih</th>
                                    <th class="text-center">Diskon</th>
                                    <th>Kelompok</th>
                                    <th>Kategori</th>
                                    <th>Satuan</th>
                                    <th class="text-center">Stok</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                while($row = $result->fetch_assoc()){ ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td><?= $row['nama_barang']; ?></td>
                                    <td><?= $row['barcode']; ?></td>
                                    <td class="text-right">
                                        <?= $row['harga_beli'] ? 'Rp ' . number_format($row['harga_beli'], 0, ',', '.') : '-'; ?>
                                    </td>
                                    <td class="text-right">
                                        <?= $row['harga_jual'] ? 'Rp ' . number_format($row['harga_jual'], 0, ',', '.') : '-'; ?>
                                    </td>
                                    <td class="text-right"><?= number_format($row['selisih'], 0, ',', '.'); ?></td>
                                    <td class="text-right"><?= number_format($row['laba_bersih'], 0, ',', '.'); ?></td>
                                    <td class="text-center"><?= $row['diskon'] ? $row['diskon'] . '%' : '-'; ?></td>
                                    <td><?= $row['nama_kelompok']; ?></td>
                                    <td><?= $row['nama_kategori']; ?></td>
                                    <td><?= $row['nama_satuan']; ?></td>
                                    <td class="text-center"><?= $row['stok']; ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="?edit_form=<?= $row['id_barang']; ?>"
                                                class="btn btn-success btn-sm">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="?hapus=<?= $row['id_barang']; ?>" class="btn btn-danger btn-sm"
                                                onclick="return confirm('Hapus barang ini?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                        <!-- Pagination -->
                        <div style="margin-top: 20px; text-align: center;">
                            <?php if ($total_pages > 1): ?>
                                <div class="pagination">
                                    <?php if ($page > 1): ?>
                                        <a href="?page=<?= $page - 1; ?>" class="btn btn-sm btn-primary">← Sebelumnya</a>
                                    <?php endif; ?>

                                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                        <a href="?page=<?= $i; ?>" 
                                        class="btn btn-sm <?= $i == $page ? 'btn-success' : 'btn-primary'; ?>">
                                            <?= $i; ?>
                                        </a>
                                    <?php endfor; ?>

                                    <?php if ($page < $total_pages): ?>
                                        <a href="?page=<?= $page + 1; ?>" class="btn btn-sm btn-primary">Selanjutnya →</a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>

</html>