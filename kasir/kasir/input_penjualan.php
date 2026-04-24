<?php
session_start();
include "../config/koneksi.php";

// Pastikan user login dan level admin cabang
if (!isset($_SESSION['id_user']) || $_SESSION['id_level'] != 2) {
    header("Location: ../login.php");
    exit;
}

$id_user       = (int)$_SESSION['id_user'];
$id_toko       = (int)$_SESSION['id_toko'];
$id_perusahaan = (int)$_SESSION['id_perusahaan'];

// Ambil nama toko untuk ditampilkan
$qToko = $conn->query("SELECT nama_toko FROM toko WHERE id_toko = $id_toko LIMIT 1");
$nama_toko = ($qToko && $qToko->num_rows > 0) ? $qToko->fetch_assoc()['nama_toko'] : 'Cabang';

// Ambil total pendapatan
$qPendapatan       = $conn->query("SELECT SUM(Total) AS total_pendapatan FROM penjualan WHERE id_toko=$id_toko");
$rowPendapatan     = $qPendapatan->fetch_assoc();
$total_pendapatan  = $rowPendapatan['total_pendapatan'] ?? 0;

// Ambil statistik tambahan
$qStatistik = $conn->query("
    SELECT 
        COUNT(*) as total_transaksi,
        SUM(Total) as total_penjualan,
        AVG(Total) as rata_rata_transaksi
    FROM penjualan 
    WHERE id_toko=$id_toko
");
$statistik = $qStatistik->fetch_assoc();

// Helper sinkron stok | Pengurangan stok saat penjualan
function sync_stok($conn, $id_barang, $id_toko, $id_perusahaan, $perubahan) {
    // update barang
    $conn->query("UPDATE barang 
                  SET stok = stok + ($perubahan) 
                  WHERE id_barang=$id_barang AND id_toko=$id_toko");

    // cek stok_barang
    $cek = $conn->query("SELECT id_stok FROM stok_barang 
                         WHERE id_barang=$id_barang 
                           AND id_toko=$id_toko 
                           AND id_perusahaan=$id_perusahaan");
    if ($cek->num_rows > 0) {
        $conn->query("UPDATE stok_barang 
                      SET jumlah = jumlah + ($perubahan), tgl_update=NOW() 
                      WHERE id_barang=$id_barang 
                        AND id_toko=$id_toko 
                        AND id_perusahaan=$id_perusahaan");
    } else {
        // kalau belum ada, buat baru sesuai stok di tabel barang
        $stokRow = $conn->query("SELECT stok FROM barang WHERE id_barang=$id_barang AND id_toko=$id_toko")->fetch_assoc();
        $stokNow = $stokRow['stok'] ?? 0;
        $conn->query("INSERT INTO stok_barang (id_barang,id_perusahaan,id_toko,jumlah,tgl_update) 
                      VALUES ($id_barang,$id_perusahaan,$id_toko,$stokNow,NOW())");
    }
}

// Tambah ke keranjang langsung (qty default = 1)
if (isset($_POST['tambah_keranjang'])) {
    $id_barang = (int)$_POST['id_barang'];

    $barang = $conn->query("SELECT id_barang, nama_barang, harga_jual, stok 
                            FROM barang 
                            WHERE id_barang=$id_barang AND id_toko=$id_toko")->fetch_assoc();
    if ($barang && $barang['stok'] > 0) {
        if (!isset($_SESSION['cart'][$id_barang])) {
            $_SESSION['cart'][$id_barang] = [
                'id'     => (int)$barang['id_barang'],
                'nama'   => $barang['nama_barang'],
                'harga'  => (float)$barang['harga_jual'],
                'qty'    => 1
            ];
        } else {
            $_SESSION['cart'][$id_barang]['qty'] += 1;
        }
        // kurangi stok 1
        sync_stok($conn, $id_barang, $id_toko, $id_perusahaan, -1);
        
        // Set session untuk auto focus ke Qty setelah reload
        $_SESSION['focus_to_qty'] = true;
    } else {
        echo "<script>alert('Stok tidak cukup!');</script>";
    }
}

// Update qty via AJAX
if (isset($_POST['update_cart_ajax'])) {
    header('Content-Type: application/json');
    $id_barang = (int)$_POST['id_barang'];
    $qty       = max(0,(int)($_POST['qty'] ?? 0));

    // Jika qty = 0, otomatis set jadi 1 (jangan hapus barang)
    if ($qty === 0) {
        $qty = 1;
    }

    if (isset($_SESSION['cart'][$id_barang])) {
        $qty_lama = $_SESSION['cart'][$id_barang]['qty'] ?? 0;
        $selisih  = $qty - $qty_lama;

        // kalau qty > 0 → update stok sesuai selisih
        if ($selisih > 0) {
            $stokRow = $conn->query("SELECT stok FROM barang WHERE id_barang=$id_barang AND id_toko=$id_toko")->fetch_assoc();
            $stokSisa = $stokRow['stok'] ?? 0;
            if ($stokSisa < $selisih) {
                echo json_encode(['success'=>false, 'message'=>'Stok tidak cukup!']);
                exit;
            }
        }

        $_SESSION['cart'][$id_barang]['qty'] = $qty;

        // Saat Qty di Keranjang Diubah
        if ($selisih != 0) {
            sync_stok($conn, $id_barang, $id_toko, $id_perusahaan, -$selisih);
        }        
    }

    $harga       = (float)$_SESSION['cart'][$id_barang]['harga'];
    $jumlah_item = ($harga * $qty);

    $grand_total = 0;
    foreach ($_SESSION['cart'] as $i) {
        $grand_total += ($i['harga'] * $i['qty']);
    }

    $stokRow = $conn->query("SELECT stok FROM barang WHERE id_barang=$id_barang AND id_toko=$id_toko")->fetch_assoc();
    $stokSisa = $stokRow['stok'] ?? 0;

    echo json_encode([
        'success'=>true,
        'jumlah'=>number_format($jumlah_item,0,",","."),
        'total'=>number_format($grand_total,0,",","."),
        'stok'=>$stokSisa,
        'qty'=>$qty // Kirim kembali qty yang sudah disesuaikan
    ]);
    exit;
}

// Hapus item
if (isset($_POST['hapus_item'])) {
    $id_barang = (int)$_POST['id_barang'];
    if (isset($_SESSION['cart'][$id_barang])) {
        $qty = $_SESSION['cart'][$id_barang]['qty'];
        sync_stok($conn, $id_barang, $id_toko, $id_perusahaan, $qty);
        unset($_SESSION['cart'][$id_barang]);
    }
    header("Location: ".$_SERVER['PHP_SELF']);
    exit;
}

// Simpan transaksi
if (isset($_POST['simpan_transaksi'])) {
    $bayar        = (float)$_POST['bayar'];
    $ket_bayar_id = (int)$_POST['ket_bayar_id'];

    $total = 0;
    foreach ($_SESSION['cart'] as $item) {
        $total += ($item['harga'] * $item['qty']);
    }
    $kembali = $bayar - $total;

    if ($kembali < 0) {
        echo "<script>
            alert('Uang bayar kurang!');
            window.location.href = 'input_penjualan.php';
        </script>";
        exit;
    } else {
        // Tentukan status transaksi berdasarkan nominal bayar
        if ($bayar >= $total) {
            // Lunas
            $ket_trans = $conn->query("SELECT id_ket FROM ket_transaksi WHERE uraian='Lunas' LIMIT 1")->fetch_assoc();
        } else {
            // Belum lunas
            $ket_trans = $conn->query("SELECT id_ket FROM ket_transaksi WHERE uraian='Belum Lunas' LIMIT 1")->fetch_assoc();
        }
        $ket_trans_id = $ket_trans['id_ket'] ?? 0;


        $conn->begin_transaction();
        try {
            $conn->query("INSERT INTO penjualan (tgl_jual, jam, Total, bayar, kembali, id_perusahaan, id_toko, ket_bayar_id, ket_trans_id, id_user) 
                          VALUES (NOW(), NOW(), $total, $bayar, $kembali, $id_perusahaan, $id_toko, $ket_bayar_id, $ket_trans_id, $id_user)");
            $idpenjualan = $conn->insert_id;

            foreach ($_SESSION['cart'] as $item) {
                $id_barang = (int)$item['id'];
                $qty       = (int)$item['qty'];
                $harga     = (float)$item['harga'];
            
                // Ambil data barang SAAT INI dari tabel barang
                $barang = $conn->query("
                    SELECT barcode, nama_barang, harga_beli, harga_jual, selisih, laba_bersih, id_satuan
                    FROM barang 
                    WHERE id_barang = $id_barang
                ")->fetch_assoc();
            
                $barcode     = $barang['barcode'] ?? '';
                $nama_barang = $barang['nama_barang'] ?? $item['nama'];
                $harga_beli  = (float)($barang['harga_beli'] ?? 0);
                $harga_jual  = (float)($barang['harga_jual'] ?? $harga);
                $selisih     = (float)($barang['selisih'] ?? 0);
                $laba_bersih = (float)($barang['laba_bersih'] ?? 0);
                $satuan      = $barang['id_satuan'] ?? '';
            
                // Simpan snapshot lengkap ke tabel penjualan_detail
                $conn->query("
                    INSERT INTO penjualan_detail 
                    (barcode, nama_barang, harga_beli, qty, harga_jual, selisih, laba_bersih, satuan, penjualan_id, barang_id)
                    VALUES 
                    ('$barcode', '{$conn->real_escape_string($nama_barang)}', $harga_beli, $qty, $harga_jual, $selisih, $laba_bersih, '$satuan', $idpenjualan, $id_barang)
                ");
            }            

            $conn->commit();
            $statusMsg = ($bayar >= $total)
                ? "Transaksi berhasil dan LUNAS!"
                : "Transaksi berhasil, tetapi BELUM LUNAS!";
                echo "
                <script>
                    let msg = '$statusMsg\\nKembalian: Rp ".number_format(max($kembali,0),0,',','.')."';
                    if (confirm(msg + '\\n\\nKlik OK untuk cetak struk, atau Cancel untuk kembali ke penjualan.')) {
                        window.location.href = 'struk_print.php?idpenjualan=$idpenjualan';
                    } else {
                        window.location.href = 'input_penjualan.php';
                    }
                </script>
                ";
                unset($_SESSION['cart']);              
        } catch (Exception $e) {
            $conn->rollback();
            echo "<script>alert('Error: ".$e->getMessage()."');</script>";
        }
    }
}

// Cek apakah perlu fokus ke Qty
$focus_to_qty = $_SESSION['focus_to_qty'] ?? false;
if ($focus_to_qty) {
    unset($_SESSION['focus_to_qty']); // Hapus setelah digunakan
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Kasir - <?= htmlspecialchars($nama_toko) ?></title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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
    padding: 100px 0 40px;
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

/* Button Styles */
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
    background-color: #5a6268;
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
    background-color: #c0392b;
}

.btn-sm {
    padding: 6px 10px;
    font-size: 12px;
}

/* Table Styles */
.table-responsive {
    overflow-x: auto;
    width: 100%;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1000px;
}

.data-table th {
    background-color: #f5f7fa;
    padding: 12px 8px;
    text-align: center;
    font-weight: 600;
    color: var(--secondary);
    border-bottom: 1px solid var(--border-color);
    font-size: 13px;
}

.data-table td {
    padding: 10px 8px;
    border-bottom: 1px solid var(--border-color);
    text-align: center;
    font-size: 13px;
}

.data-table tr:hover {
    background-color: #f9f9f9;
}

.data-table .total-row {
    background-color: #e8f5e9;
    font-weight: 600;
}

.data-table .total-row td {
    border-bottom: 2px solid var(--success);
    font-size: 14px;
}

/* Summary Stats */
.summary-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    margin-bottom: 32px;
}

.stat-card {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    border: 1px solid #f0f0f0;
    text-align: center;
    border-left: 4px solid var(--primary);
}

.stat-value {
    font-size: 24px;
    font-weight: 600;
    color: var(--primary);
    margin-bottom: 4px;
}

.stat-label {
    font-size: 13px;
    color: #666;
}

/* Form Styles */
.form-group {
    margin-bottom: 15px;
}

.form-label {
    display: block;
    margin-bottom: 5px;
    font-weight: 500;
    color: var(--text-secondary);
    font-size: 14px;
}

.form-control {
    padding: 10px 12px;
    border: 1px solid var(--border-color);
    border-radius: 4px;
    font-size: 14px;
    transition: border 0.3s;
    width: 100%;
}

.form-control:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 2px rgba(238, 77, 45, 0.2);
}

.form-control-sm {
    padding: 6px 8px;
    font-size: 12px;
    width: auto;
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
    
    .main-content {
        padding: 120px 0 40px;
    }
    
    .summary-stats {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 576px) {
    .card-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }
    
    .data-table {
        font-size: 12px;
    }
    
    .data-table th, 
    .data-table td {
        padding: 6px 4px;
    }
    
    .summary-stats {
        grid-template-columns: 1fr;
    }
}

.text-right {
    text-align: right;
}

.text-center {
    text-align: center;
}

.text-left {
    text-align: left;
}

.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: var(--text-secondary);
}

.empty-state i {
    font-size: 35px;
    margin-bottom: 15px;
    color: #ddd;
}

.quick-links {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-bottom: 25px;
}

.quick-link-card {
    background: white;
    border-radius: 8px;
    padding: 20px;
    text-align: center;
    text-decoration: none;
    color: var(--text-primary);
    box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    transition: all 0.3s;
    border-left: 4px solid var(--primary);
}

.quick-link-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    color: var(--primary);
}

.quick-link-icon {
    font-size: 32px;
    margin-bottom: 10px;
    color: var(--primary);
}

.quick-link-text {
    font-weight: 600;
    font-size: 14px;
}

.cart-badge {
    background: var(--danger);
    color: white;
    border-radius: 50%;
    padding: 2px 6px;
    font-size: 11px;
    margin-left: 5px;
}

.payment-section {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 8px;
    margin-top: 20px;
    border-left: 4px solid var(--success);
}

.payment-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
    margin-bottom: 15px;
}

@media (max-width: 768px) {
    .payment-row {
        grid-template-columns: 1fr;
    }
}

.stok-low {
    background-color: #fff3e0;
    color: #f57c00;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 500;
}

.stok-normal {
    background-color: #e8f5e9;
    color: #388e3c;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 500;
}

.stok-out {
    background-color: #ffebee;
    color: #d32f2f;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 500;
}

.row-flex {
    display: flex;
    align-items: stretch;   /* bikin dua kotak sama tinggi */
    gap: 20px;
    width: 100%;
}

.left-panel {
    flex: 1;
    min-width: 350px;
    display: flex;
    flex-direction: column;
}

.right-panel {
    flex: 2;
    display: flex;
    flex-direction: column;
}

.card {
    height: 100%;
    display: flex;
    flex-direction: column;
}

@media (max-width: 768px) {
    .row-flex {
        flex-direction: column;
    }
}
</style>
</head>
<body>
    <header class="admin-header">
        <div class="container admin-header-content">
            <h1><i class="fas fa-cash-register"></i> Input Penjualan</h1>
            <nav class="admin-nav">
                <a href="dashboard_kasir.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a href="riwayat_transaksi.php"><i class="fas fa-history"></i> Riwayat</a>
                <a href="daftar_barang.php"><i class="fas fa-boxes"></i> Barang</a>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <h1 class="page-title"><i class="fas fa-store"></i> Penjualan - <?= htmlspecialchars($nama_toko) ?></h1>

        <div class="row-flex">
            <div class="left-panel">
                <!-- Cari Barang -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-search"></i> Cari Barang</h3>
                    </div>
                    <div class="card-body">
                        <div class="form-group">
                            <label class="form-label">Ketik kode Barcode / Nama Barang</label>
                            <input type="text" id="barcode" class="form-control" placeholder="Masukkan barcode atau nama barang..." autocomplete="off">
                            <small style="color: var(--text-secondary); margin-top: 5px; display: block;">
                                <i class="fas fa-info-circle"></i>  Tekan ENTER untuk menambahkan ke keranjang
                            </small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="right-panel">
                <!-- Keranjang Belanja -->
                <div class="card">
                    <div class="card-header">
                        <h3>
                            <i class="fas fa-shopping-cart"></i> Keranjang Belanja
                            <?php if (!empty($_SESSION['cart'])): ?>
                                <span class="cart-badge"><?= count($_SESSION['cart']) ?></span>
                            <?php endif; ?>
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Nama Barang</th>
                                        <th>Stok Tersedia</th>
                                        <th>Harga (Rp)</th>
                                        <th>Qty</th>
                                        <th>Jumlah (Rp)</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $grand_total = 0;
                                    if (!empty($_SESSION['cart'])) {
                                        foreach ($_SESSION['cart'] as $item) {
                                            $jumlah = ($item['harga'] * $item['qty']);
                                            $grand_total += $jumlah;

                                            $stokRow = $conn->query("SELECT stok FROM barang WHERE id_barang={$item['id']} AND id_toko=$id_toko")->fetch_assoc();
                                            $stokSisa = $stokRow['stok'] ?? 0;

                                            // Tentukan status stok
                                            $stok_class = '';
                                            if ($stokSisa <= 0) {
                                                $stok_class = 'stok-out';
                                            } elseif ($stokSisa <= 10) {
                                                $stok_class = 'stok-low';
                                            } else {
                                                $stok_class = 'stok-normal';
                                            }

                                            echo "<tr data-id='{$item['id']}'>
                                                <td class='text-left'>".htmlspecialchars($item['nama'])."</td>
                                                <td class='stok-cell'><span class='{$stok_class}'>".number_format($stokSisa, 0, ',', '.')."</span></td>
                                                <td class='text-right'>".number_format($item['harga'],0,",",".")."</td>
                                                <td><input type='number' class='form-control form-control-sm qty-input' value='{$item['qty']}' min='1' style='width:80px; text-align:center'></td>
                                                <td class='text-right jumlah'><strong>".number_format($jumlah,0,",",".")."</strong></td>
                                                <td>
                                                    <form method='post' style='margin:0;'>
                                                        <input type='hidden' name='id_barang' value='{$item['id']}'>
                                                        <button type='submit' name='hapus_item' class='btn btn-danger btn-sm'>
                                                            <i class='fas fa-trash'></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>";
                                        }
                                    } else {
                                        echo "<tr>
                                            <td colspan='7' class='empty-state'>
                                                <i class='fas fa-shopping-cart'></i>
                                                <p>Keranjang belanja kosong</p>
                                            </td>
                                        </tr>";
                                    }
                                    ?>
                                    <?php if (!empty($_SESSION['cart'])): ?>
                                    <tr class="total-row">
                                        <td colspan="5" class="text-right"><strong>Total Belanja</strong></td>
                                        <td colspan="2" id="grand-total" class="text-right"><strong>Rp <?= number_format($grand_total,0,",","."); ?></strong></td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

            <?php if (!empty($_SESSION['cart'])): ?>
            <!-- Form Pembayaran -->
            <div class="payment-section">
                <h3 style="margin-bottom: 20px; color: var(--secondary);">
                    <i class="fas fa-credit-card"></i> Pembayaran
                </h3>
                <form method="post">
                    <div class="payment-row">
                        <div class="form-group">
                            <label class="form-label">Total Belanja</label>
                            <input type="text" id="total-belanja" class="form-control" 
                            value="Rp <?= number_format($grand_total,0,",","."); ?>" 
                            readonly style="background: #f8f9fa; font-weight: bold;">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Bayar (Rp)</label>
                            <input type="number" id="bayar" name="bayar" class="form-control" required min="0" step="1000">
                        </div>
                    </div>
                    <div class="payment-row">
                        <div class="form-group">
                            <label class="form-label">Kembalian</label>
                            <input type="text" id="kembalian" class="form-control" value="Rp 0" readonly style="background: #f8f9fa; font-weight: bold;">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Metode Pembayaran</label>
                            <select name="ket_bayar_id" class="form-control" required>
                                <option value="">-- Pilih Metode --</option>
                                <?php
                                $qket = $conn->query("SELECT * FROM ket_bayar");
                                while($row = $qket->fetch_assoc()){
                                    echo "<option value='{$row['id_ket']}'>".htmlspecialchars($row['uraian'])."</option>";
                                }
                                ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group" style="text-align: center; margin-top: 20px;">
                        <button type="submit" name="simpan_transaksi" class="btn btn-success btn-lg">
                            <i class="fas fa-check-circle"></i> Simpan Transaksi
                        </button>
                    </div>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
    $(function(){
        // Fokus ke barcode saat halaman load (kecuali ada yang perlu fokus ke Qty)
        <?php if(!$focus_to_qty): ?>
            $("#barcode").focus();
        <?php endif; ?>

        // Cari barang → langsung masuk keranjang qty=1
        $("#barcode").on("keyup", function(e){
            var kode = $(this).val().trim();
            if(kode.length>0 && e.keyCode==13){
                var self = this;
                $.post("cari_barang.php",{barcode:kode},function(res){
                    if(res.success){
                        // Submit form untuk tambah ke keranjang
                        $('<form>').attr({
                            method: 'post',
                            action: ''
                        }).append(
                            $('<input>').attr({
                                type: 'hidden',
                                name: 'tambah_keranjang',
                                value: '1'
                            }),
                            $('<input>').attr({
                                type: 'hidden',
                                name: 'id_barang',
                                value: res.id_barang
                            })
                        ).appendTo('body').submit();
                    } else {
                        alert(res.message || "Barang tidak ditemukan");
                        $(self).focus();
                    }
                },"json");
                $(this).val("");
            }
        });

        // Update qty - otomatis set ke 1 jika qty = 0
        $(document).on("change keyup", ".qty-input", function(){
            var row = $(this).closest("tr");
            var id_barang = row.data("id");
            var qty = parseInt(row.find(".qty-input").val()) || 0;

            // Jika qty = 0, otomatis set jadi 1
            if (qty === 0) {
                qty = 1;
                row.find(".qty-input").val(1);
            }

            $.post("", {update_cart_ajax:1, id_barang:id_barang, qty:qty}, function(res){
                if(res.success){
                    // Update nilai qty di input (jika disesuaikan oleh server)
                    row.find(".qty-input").val(res.qty || qty);
                    
                    // Update jumlah per barang
                    row.find(".jumlah").html("<strong>Rp " + res.jumlah + "</strong>");

                    // Update stok dengan warna status
                    var stokCell = row.find(".stok-cell");
                    var stokClass = '';
                    if (res.stok <= 0) stokClass = 'stok-out';
                    else if (res.stok <= 10) stokClass = 'stok-low';
                    else stokClass = 'stok-normal';
                    stokCell.html('<span class="'+stokClass+'">'+res.stok+'</span>');

                    // Update total belanja di tabel & form pembayaran
                    $("#grand-total").html("<strong>Rp " + res.total + "</strong>");
                    $("#total-belanja").val("Rp " + res.total);

                    // Rehitung otomatis kembalian kalau kolom bayar sudah diisi
                    $("#bayar").trigger("keyup");
                } else {
                    alert(res.message || "Gagal update keranjang!");
                    // Jika gagal, reload halaman untuk sinkronisasi data
                    location.reload();
                }
            }, "json");
        });

        // Hitung kembalian
        $("#bayar").on("keyup change", function(){
            var totalText = $("#grand-total").text().replace(/[^\d]/g,"");
            var total = parseFloat(totalText) || 0;
            var bayar = parseFloat($(this).val()) || 0;
            var kembali = bayar - total;
            if(kembali < 0) kembali = 0;
            $("#kembalian").val("Rp " + kembali.toLocaleString("id-ID"));
        });

        // Auto focus ke Qty setelah tambah barang
        <?php if($focus_to_qty): ?>
            $(document).ready(function(){
                setTimeout(function(){
                    var qtyInputs = $(".qty-input");
                    if(qtyInputs.length > 0){
                        qtyInputs.last().focus().select();
                    } else {
                        $("#barcode").focus();
                    }
                }, 100);
            });
        <?php endif; ?>

        // Shortcut keyboard
        $(document).on("keydown", function(e) {
            if (e.key === "F1") { e.preventDefault(); $("#barcode").focus(); }
            if (e.key === "F4") { e.preventDefault(); $("#bayar").focus(); }
            if (e.key === "F5") { e.preventDefault(); $("select[name='ket_bayar_id']").focus(); }
            if (e.key === "F6") { e.preventDefault(); $("button[name='simpan_transaksi']").click(); }
        });

        // Navigasi dengan Enter di Qty
        $(document).on("keyup", ".qty-input", function(e) {
            if (e.keyCode == 13) {
                $(this).trigger("change"); // update qty via AJAX
                
                setTimeout(function(){
                    var rows = $(".qty-input");
                    var currentIndex = rows.index($(e.target));
                    
                    if (currentIndex < rows.length - 1) {
                        rows.eq(currentIndex + 1).focus().select();
                    } else {
                        $("#bayar").focus();
                    }
                }, 200);
            }
        });

        // Enter di bayar → fokus metode pembayaran
        $("#bayar").on("keyup", function(e) {
            if (e.keyCode == 13) {
                $("select[name='ket_bayar_id']").focus();
            }
        });

        // Enter di metode pembayaran → simpan transaksi
        $("select[name='ket_bayar_id']").on("keyup", function(e) {
            if (e.keyCode == 13) {
                $("button[name='simpan_transaksi']").click();
            }
        });
    });
    </script>
</body>
</html>