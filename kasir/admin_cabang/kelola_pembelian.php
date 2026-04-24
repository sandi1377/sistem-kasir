<?php
session_start();
include "../config/koneksi.php";

// Ambil level & id user yang login
$login_level = (int)($_SESSION['id_level'] ?? 0);
$login_id    = (int)($_SESSION['id_user'] ?? 0);
$id_perusahaan_owner = (int)($_SESSION['id_perusahaan'] ?? 0);

// Simpan transaksi baru
if(isset($_POST['simpan'])){
    $tgl_beli      = date('Y-m-d');
    $id_supplier = (int)($_POST['id_supplier'] ?? 0);
    $no_faktur     = $_POST['no_faktur'];
    $pengirim      = $_POST['pengirim'];
    $total         = 0;
    $ket_bayar_id  = $_POST['ket_bayar_id'];
    // Ambil ket_barang_id, jika kosong set NULL
    $ket_barang_id = isset($_POST['ket_barang_id']) && $_POST['ket_barang_id'] !== '' 
    ? (int)$_POST['ket_barang_id'] 
    : null;

    // Ambil nama supplier
    $nama_supplier = '';
    if($id_supplier){
        $supplier = $conn->query("SELECT nama_supplier FROM supplier WHERE suplier_id='$id_supplier'");
        if($supplier && $supplier->num_rows > 0){
            $nama_supplier = $supplier->fetch_assoc()['nama_supplier'];
        }
    }

    $id_perusahaan = $_SESSION['id_perusahaan'] ?? 2;
    $id_toko = (int)($_SESSION['id_toko'] ?? 0);

    foreach($_POST['qty'] as $i => $qty){
        $harga_beli = $_POST['harga_beli_baru'][$i];
        $total += $harga_beli * $qty;
    }

    $bayar = $_POST['bayar'];
    $sisa  = $total - $bayar;

    // Insert ke tabel pembelian
    $sql = "INSERT INTO pembelian 
    (tgl_beli, id_supplier, nama_supplier, no_faktur, pengirim, total, bayar, sisa, id_perusahaan, id_toko, suplier_id, ket_bayar_id, ket_barang_id) 
    VALUES 
    ('$tgl_beli','$id_supplier','$nama_supplier','$no_faktur','$pengirim','$total','$bayar','$sisa','$id_perusahaan','$id_toko','$id_supplier','$ket_bayar_id', ".($ket_barang_id ?? 'NULL').")";

    if($conn->query($sql)){
        $idbeli = $conn->insert_id;

        foreach($_POST['id_barang'] as $i => $id_barang){
            $qty        = $_POST['qty'][$i];
            $harga_lama = $_POST['harga_beli_lama'][$i];
            $harga_baru = $_POST['harga_beli_baru'][$i];

            $b = $conn->query("SELECT nama_barang, barcode FROM barang WHERE id_barang='$id_barang'")->fetch_assoc();
            $nama    = $b['nama_barang'];
            $barcode = $b['barcode'];

            $conn->query("INSERT INTO pembelian_det 
                (barcode, nama_barang, harga_beli_lama, harga_beli_baru, qty, id_barang, id_beli) 
                VALUES 
                ('$barcode','$nama','$harga_lama','$harga_baru','$qty','$id_barang','$idbeli')");

            // === Simpan ke tabel riwayat_pembelian ===
            $conn->query("
                INSERT INTO riwayat_pembelian 
                (id_perusahaan, id_toko, id_barang, tanggal, waktu_input, qty, harga_beli, suplier_id, keterangan)
                VALUES 
                ('$id_perusahaan', '$id_toko', '$id_barang', '$tgl_beli', NOW(), '$qty', '$harga_baru', '$id_supplier', 'Pembelian no faktur: $no_faktur')
            ");
            // === Update suplier_id di tabel barang ===
            $conn->query("
            UPDATE barang 
            SET suplier_id = '$id_supplier'
            WHERE id_barang = '$id_barang'
            ");

            // ======== AMBIL PENGATURAN PROFIT ========
            $id_perusahaan = (int)$_SESSION['id_perusahaan'];
            $id_toko       = (int)$_SESSION['id_toko'];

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

            // === Update data barang otomatis ===
            $conn->query("
                UPDATE barang 
                SET stok = stok + $qty, 
                    harga_beli = $harga_baru, 
                    harga_jual = $harga_jual, 
                    selisih = $selisih, 
                    laba_bersih = $laba_bersih 
                WHERE id_barang = $id_barang
            ");

            // === Catat stok masuk ===
            $conn->query("
                INSERT INTO stok_barang (id_barang, id_perusahaan, id_toko, jumlah, tgl_update) 
                VALUES ('$id_barang','$id_perusahaan','$id_toko','$qty','$tgl_beli')
            ");
        }

        echo "<script>alert('Pembelian berhasil disimpan');window.location='kelola_pembelian.php';</script>";
        exit;   
    } else {
        echo "Error: ".$conn->error;
    }
}

// ===== Data dropdown toko (hanya yang terkait dengan perusahaan owner) =====
if ($login_level == 3 && $id_perusahaan_owner) {
    $toko = mysqli_query($conn, "SELECT * FROM toko WHERE id_perusahaan = $id_perusahaan_owner");
} elseif ($login_level == 4 && $id_perusahaan_owner && $login_id) {
    $id_toko = (int)($_SESSION['id_toko'] ?? 0);
    $toko = mysqli_query($conn, "SELECT * FROM toko WHERE id_perusahaan = $id_perusahaan_owner AND id_toko = $id_toko");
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
    <title>Kelola Pembelian</title>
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

    .btn-primary {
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

    .items-table {
        width: 100%;
        border-collapse: collapse;
        margin: 15px 0;
    }

    .items-table th {
        background-color: #f5f7fa;
        padding: 10px;
        text-align: left;
        font-weight: 600;
        color: var(--secondary);
        border-bottom: 1px solid var(--border-color);
    }

    .items-table td {
        padding: 10px;
        border-bottom: 1px solid var(--border-color);
    }

    .items-table input,
    .items-table select {
        width: 100%;
        padding: 8px;
        border: 1px solid var(--border-color);
        border-radius: 4px;
    }
    </style>
    <script>
        // Ambil id_toko dari session PHP
        const id_toko = <?= (int)$_SESSION['id_toko']; ?>;

        function tambahBarang() {
            let table = document.getElementById("tabelBarang");
            let row = table.insertRow();

            let barangOptions = "<option value=''>-- Pilih Barang --</option>";

            if (id_toko) {
                // Ambil data barang berdasarkan toko yang sedang login
                const xhr = new XMLHttpRequest();
                xhr.open("GET", `get_barang_by_toko.php?id_toko=${id_toko}`, false);
                xhr.send(null);
                if (xhr.status === 200) {
                    barangOptions = xhr.responseText;
                }
            }

            row.innerHTML = `
                <td>
                    <select name="id_barang[]" class="form-control" required>
                        ${barangOptions}
                    </select>
                </td>
                <td><input type="number" name="qty[]" class="form-control" value="1" required></td>
                <td><input type="number" name="harga_beli_lama[]" class="form-control" value="0"></td>
                <td><input type="number" name="harga_beli_baru[]" class="form-control" value="0" required></td>
                <td>
                    <button type="button" class="btn btn-danger btn-sm" onclick="hapusBarang(this)">
                        <i class="fas fa-trash"></i> Hapus
                    </button>
                </td>`;
        }

        function hapusBarang(btn) {
            let row = btn.parentNode.parentNode;
            row.parentNode.removeChild(row);
        }
    </script>
</head>

<body>
    <header class="admin-header">
        <div class="container admin-header-content">
            <h1><i class="fas fa-shopping-cart"></i> Kelola Pembelian</h1>
            <nav class="admin-nav">
                <a href="dashboard_admin_cabang.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <h1 class="page-title"><i class="fas fa-shopping-cart"></i> Kelola Pembelian</h1>

            <!-- Form Tambah Pembelian -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-plus-circle"></i> Tambah Transaksi Pembelian</h3>
                </div>
                <div class="card-body">
                    <form method="post" action="">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="id_supplier">Supplier</label>
                                <select id="id_supplier" name="id_supplier" class="form-control" required>
                                    <option value="">Pilih Supplier</option>
                                    <?php
                                    $id_toko = $_SESSION['id_toko']; // pastikan session tersedia
                                    $supplier = $conn->query("SELECT * FROM supplier WHERE id_toko = $id_toko");
                                        while ($sp = $supplier->fetch_assoc()) {
                                            $selected = (isset($barang_edit) && $barang_edit['suplier_id'] == $sp['suplier_id']) ? 'selected' : '';
                                            echo "<option value='{$sp['suplier_id']}' $selected>{$sp['nama_supplier']}</option>";
                                        }
                                    ?>
                                </select>
                            </div>


                            <div class="form-group">
                                <label>Perusahaan</label>
                                <input type="text" class="form-control" 
                                    value="<?= htmlspecialchars($nama_perusahaan); ?>" disabled>
                            </div>

                            <div class="form-group">
                                <label>Toko</label>
                                <input type="text" class="form-control" 
                                    value="<?= htmlspecialchars($data['nama_toko'] ?? '') ?>" disabled>
                            </div>

                            <div class="form-group">
                                <label for="no_faktur">No Faktur</label>
                                <input type="text" id="no_faktur" name="no_faktur" class="form-control" required>
                            </div>

                            <div class="form-group">
                                <label for="pengirim">Pengirim</label>
                                <input type="text" id="pengirim" name="pengirim" class="form-control">
                            </div>
                        </div>

                        <h3 style="margin-top: 20px; margin-bottom: 15px;"><i class="fas fa-boxes"></i> Barang</h3>

                        <div class="table-responsive">
                            <table class="items-table" id="tabelBarang">
                                <thead>
                                    <tr>
                                        <th>Barang</th>
                                        <th width="100">Qty</th>
                                        <th width="120">Harga Beli Lama</th>
                                        <th width="120">Harga Beli Baru</th>
                                        <th width="100">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>
                                            <select name="id_barang[]" class="form-control" required>
                                                <option value="">-- Pilih Barang --</option>
                                                <?php 
                                                $qbarang = $conn->query("
                                                    SELECT id_barang, nama_barang 
                                                    FROM barang 
                                                    WHERE id_toko = $id_toko 
                                                    ORDER BY nama_barang ASC
                                                ");
                                                while($b = $qbarang->fetch_assoc()){ 
                                                    echo "<option value='{$b['id_barang']}'>{$b['nama_barang']}</option>"; 
                                                } 
                                                ?>
                                            </select>
                                        </td>
                                        <td><input type="number" name="qty[]" class="form-control qty" value="1" required></td>
                                        <td><input type="number" name="harga_beli_lama[]" class="form-control" value="0"></td>
                                        <td><input type="number" name="harga_beli_baru[]" class="form-control harga-beli" value="0" required></td>
                                        <td>
                                            <button type="button" class="btn btn-danger btn-sm" onclick="hapusBarang(this)">
                                                <i class="fas fa-trash"></i> Hapus
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <script>
                            function hitungTotal() {
                                let total = 0;
                                const rows = document.querySelectorAll("#tabelBarang tbody tr");
                                rows.forEach(row => {
                                    const qty = parseFloat(row.querySelector(".qty")?.value || 0);
                                    const harga = parseFloat(row.querySelector(".harga-beli")?.value || 0);
                                    total += qty * harga;
                                });
                                document.getElementById("total_bayar").value = total.toFixed(0);
                            }

                            // Jalankan otomatis saat isi qty / harga berubah
                            document.addEventListener("input", function(e) {
                                if (e.target.classList.contains("qty") || e.target.classList.contains("harga-beli")) {
                                    hitungTotal();
                                }
                            });

                            // Panggil ulang setiap kali tambah barang
                            function tambahBarang() {
                                let table = document.getElementById("tabelBarang");
                                let row = table.insertRow();

                                let barangOptions = "<option value=''>-- Pilih Barang --</option>";

                                if (id_toko) {
                                    const xhr = new XMLHttpRequest();
                                    xhr.open("GET", `get_barang_by_toko.php?id_toko=${id_toko}`, false);
                                    xhr.send(null);
                                    if (xhr.status === 200) {
                                        barangOptions = xhr.responseText;
                                    }
                                }

                                row.innerHTML = `
                                    <td><select name="id_barang[]" class="form-control" required>${barangOptions}</select></td>
                                    <td><input type="number" name="qty[]" class="form-control qty" value="1" required></td>
                                    <td><input type="number" name="harga_beli_lama[]" class="form-control" value="0"></td>
                                    <td><input type="number" name="harga_beli_baru[]" class="form-control harga-beli" value="0" required></td>
                                    <td><button type="button" class="btn btn-danger btn-sm" onclick="hapusBarang(this)">
                                        <i class="fas fa-trash"></i> Hapus
                                    </button></td>
                                `;
                            }
                        </script>

                        <!-- Tombol Tambah Barang -->
                        <button type="button" class="btn btn-primary btn-sm" onclick="tambahBarang()">
                            <i class="fas fa-plus"></i> Tambah Barang
                        </button>

                        <hr style="margin: 20px 0;">

                        <!-- Total & Form Pembayaran -->
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="total_bayar">Total Bayar (Otomatis)</label>
                                <input type="number" id="total_bayar" name="total_bayar" class="form-control" readonly>
                            </div>

                            <div class="form-group">
                                <label for="bayar">Bayar</label>
                                <input type="number" id="bayar" name="bayar" class="form-control" value="0" required>
                            </div>

                            <div class="form-group">
                                <label for="ket_bayar_id">Keterangan Bayar</label>
                                <select id="ket_bayar_id" name="ket_bayar_id" class="form-control" required>
                                    <option value="">-- Pilih --</option>
                                    <?php 
                                    $qket = $conn->query("SELECT * FROM ket_bayar");
                                    while($row = $qket->fetch_assoc()){ 
                                        echo "<option value='".$row['id_ket']."'>".$row['uraian']."</option>"; 
                                    } 
                                    ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="ket_barang_id">Keterangan Barang (Opsional)</label>
                                <input type="text" id="ket_barang_id" name="ket_barang_id" class="form-control">
                            </div>
                        </div>

                        <!-- Tombol Simpan -->
                        <div style="margin-top: 20px;">
                            <button type="submit" name="simpan" class="btn btn-success">
                                <i class="fas fa-save"></i> Simpan Pembelian
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Daftar Pembelian -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-list"></i> Riwayat Pembelian</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>No Faktur</th>
                                    <th>Supplier</th>
                                    <th>Toko</th>
                                    <th class="text-right">Total</th>
                                    <th class="text-right">Bayar</th>
                                    <th class="text-right">Sisa</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $no = 1;
                                $qpembelian = $conn->query("
                                    SELECT p.*, t.nama_toko 
                                    FROM pembelian p
                                    LEFT JOIN toko t ON p.id_toko = t.id_toko
                                    LEFT JOIN supplier s ON p.id_supplier = s.suplier_id
                                    WHERE p.id_toko = $id_toko
                                    ORDER BY p.id_beli DESC
                                ");
                                while($row = $qpembelian->fetch_assoc()){
                                    echo "<tr>
                                        <td>".$no++."</td>
                                        <td>".$row['no_faktur']."</td>
                                        <td>".$row['nama_supplier']."</td>
                                        <td>".$row['nama_toko']."</td>
                                        <td class='text-right'>Rp ".number_format($row['total'], 0, ',', '.')."</td>
                                        <td class='text-right'>Rp ".number_format($row['bayar'], 0, ',', '.')."</td>
                                        <td class='text-right'>Rp ".number_format($row['sisa'], 0, ',', '.')."</td>
                                        <td>
                                            <div class='action-buttons'>
                                                <a href='detail_pembelian.php?id=".$row['id_beli']."' class='btn btn-primary btn-sm'>
                                                    <i class='fas fa-eye'></i> Detail
                                                </a>
                                            </div>
                                        </td>
                                    </tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
    document.addEventListener("DOMContentLoaded", function(){
        // Ambil id_toko dari session PHP
        const id_toko = <?= (int)$_SESSION['id_toko']; ?>;

        const supplierSelect = document.getElementById("id_supplier");
        supplierSelect.addEventListener("change", function(){
            const barangSelects = document.querySelectorAll("select[name='id_barang[]']");

            if(id_toko){
                // Ambil barang berdasarkan toko (bukan supplier)
                fetch(`get_barang_by_toko.php?id_toko=${id_toko}`)
                .then(response => response.text())
                .then(data => {
                    barangSelects.forEach(sel => {
                        sel.innerHTML = data;
                    });
                });
            } else {
                // Jika tidak ada id_toko, kosongkan dropdown barang
                barangSelects.forEach(sel => {
                    sel.innerHTML = "<option value=''>-- Pilih Barang --</option>";
                });
            }
        });
    });
    </script>

</body>
</html>