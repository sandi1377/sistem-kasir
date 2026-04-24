<?php
session_start();
include "../config/koneksi.php";

// Pastikan hanya admin cabang yang bisa akses
if (!isset($_SESSION['id_user']) || $_SESSION['id_level'] != 4) {
    header("Location: ../login/index.php");
    exit;
}

$id_toko = (int)$_SESSION['id_toko'];
$id_perusahaan = (int)$_SESSION['id_perusahaan'];

// ===============================
// Ambil setting cabang jika ada, kalau tidak ambil dari pusat
// ===============================
$qCabang = $conn->query("SELECT * FROM setting_profit_toko WHERE id_toko = $id_toko");
if ($qCabang->num_rows > 0) {
    $setting = $qCabang->fetch_assoc();
    $margin = $setting['margin_persen'];
    $laba   = $setting['laba_persen'];
    $sumber = "Cabang (Override)";
} else {
    $setting_global = $conn->query("SELECT * FROM setting_profit LIMIT 1")->fetch_assoc();
    $margin = $setting_global['margin_persen'];
    $laba   = $setting_global['laba_persen'];
    $sumber = "Global (Pusat)";
}

// ===============================
// Simpan perubahan setting cabang
// ===============================
if (isset($_POST['simpan'])) {
    $margin_baru = (float) $_POST['margin_persen'];
    $laba_baru   = (float) $_POST['laba_persen'];

    // Cek apakah cabang sudah punya data sendiri
    $cek = $conn->query("SELECT id FROM setting_profit_toko WHERE id_toko = $id_toko");
    if ($cek->num_rows > 0) {
        $conn->query("UPDATE setting_profit_toko 
                      SET margin_persen = $margin_baru, laba_persen = $laba_baru, tanggal_update = NOW()
                      WHERE id_toko = $id_toko");
    } else {
        $conn->query("INSERT INTO setting_profit_toko (id_toko, margin_persen, laba_persen) 
                      VALUES ($id_toko, $margin_baru, $laba_baru)");
    }

    // Update harga barang di toko ini sesuai setting barunya
    $conn->query("
        UPDATE barang 
        SET 
            harga_jual = harga_beli + (harga_beli * ($margin_baru / 100)),
            selisih = (harga_beli * ($margin_baru / 100)),
            laba_bersih = (harga_beli * ($margin_baru / 100)) * ($laba_baru / 100)
        WHERE id_toko = $id_toko
    ");

    echo "<script>alert('Profit cabang berhasil disimpan dan harga barang diperbarui!');window.location='kelola_profit_toko.php';</script>";
    exit;
}

// ===============================
// Reset ke setting pusat (hapus override)
// ===============================
if (isset($_POST['reset'])) {
    $conn->query("DELETE FROM setting_profit_toko WHERE id_toko = $id_toko");

    // Ambil kembali setting pusat
    $setting_global = $conn->query("SELECT * FROM setting_profit LIMIT 1")->fetch_assoc();
    $margin_pusat = $setting_global['margin_persen'];
    $laba_pusat   = $setting_global['laba_persen'];

    // Update ulang barang toko ini ke setting pusat
    $conn->query("
        UPDATE barang 
        SET 
            harga_jual = harga_beli + (harga_beli * ($margin_pusat / 100)),
            selisih = (harga_beli * ($margin_pusat / 100)),
            laba_bersih = (harga_beli * ($margin_pusat / 100)) * ($laba_pusat / 100)
        WHERE id_toko = $id_toko
    ");

    echo "<script>alert('Berhasil di-reset ke setting pusat!');window.location='kelola_profit_toko.php';</script>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Kelola Margin Cabang</title>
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
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
    margin-bottom: 25px;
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

.badge-success {
    background-color: #e8f5e9;
    color: #388e3c;
}

.badge-warning {
    background-color: #fff3e0;
    color: #f57c00;
}

.badge-info {
    background-color: #e3f2fd;
    color: #1976d2;
}

.badge-secondary {
    background-color: #f5f5f5;
    color: #666;
}

/* Info Box */
.info-box {
    background: #f8f9fa;
    border-radius: 6px;
    padding: 20px;
    margin-top: 20px;
    border-left: 4px solid var(--info);
}

.info-box h4 {
    color: var(--secondary);
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.info-box ul {
    padding-left: 20px;
    color: var(--text-secondary);
}

.info-box li {
    margin-bottom: 8px;
}

/* Source Indicator */
.source-indicator {
    background: #e8f5e9;
    border-radius: 6px;
    padding: 15px 20px;
    margin-bottom: 20px;
    border-left: 4px solid var(--success);
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.source-label {
    font-weight: 600;
    color: var(--secondary);
}

.source-value {
    font-weight: 500;
    color: var(--success);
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
    
    .source-indicator {
        flex-direction: column;
        gap: 10px;
        align-items: flex-start;
    }
}

@media (max-width: 576px) {
    .card-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }
    
    .btn-group {
        flex-direction: column;
    }
}

.text-right {
    text-align: right;
}

.text-center {
    text-align: center;
}

.btn-group {
    display: flex;
    gap: 10px;
    margin-top: 20px;
}

.form-row {
    display: flex;
    gap: 15px;
    align-items: end;
    flex-wrap: wrap;
    margin-bottom: 15px;
}

.input-group {
    flex: 1;
    min-width: 200px;
}

.input-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: 500;
    color: var(--text-secondary);
}
</style>
</head>

<body>
    <header class="admin-header">
        <div class="container admin-header-content">
            <h1><i class="fas fa-warehouse"></i> Kelola Margin</h1>
            <nav class="admin-nav">
                <a href="dashboard_admin_cabang.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <h1 class="page-title"><i class="fas fa-store"></i> Kelola Margin - <?= htmlspecialchars($_SESSION['nama_toko'] ?? 'Toko'); ?></h1>

            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-cogs"></i> Konfigurasi Margin</h3>
                </div>
                <div class="card-body">
                    <!-- Source Indicator -->
                    <div class="source-indicator">
                        <div>
                            <span class="source-label">Sumber Setting Saat Ini:</span>
                            <span class="source-value"><?= $sumber; ?></span>
                        </div>
                        <?php if ($sumber == "Cabang (Override)"): ?>
                        <span class="badge badge-success">Custom Setting</span>
                        <?php else: ?>
                        <span class="badge badge-info">Default Setting</span>
                        <?php endif; ?>
                    </div>

                    <!-- Settings Form -->
                    <form method="POST">
                        <div class="form-grid">
                            <div>
                                <div class="form-group">
                                    <label for="margin_persen">
                                        <i class="fas fa-percentage"></i> Margin (% dari harga beli)
                                    </label>
                                    <input type="number" step="0.01" id="margin_persen" name="margin_persen" 
                                           class="form-control" value="<?= htmlspecialchars($margin); ?>" 
                                           placeholder="Masukkan persentase margin" required>
                                    <small style="color: var(--text-secondary); margin-top: 5px; display: block;">
                                        Selisih antara harga jual dan harga beli
                                    </small>
                                </div>

                                <div class="form-group">
                                    <label for="laba_persen">
                                        <i class="fas fa-chart-pie"></i> Laba Bersih (% dari selisih)
                                    </label>
                                    <input type="number" step="0.01" id="laba_persen" name="laba_persen" 
                                           class="form-control" value="<?= htmlspecialchars($laba); ?>" 
                                           placeholder="Masukkan persentase laba bersih" required>
                                    <small style="color: var(--text-secondary); margin-top: 5px; display: block;">
                                        Persentase laba dari total selisih
                                    </small>
                                </div>
                            </div>
                        </div>

                        <div class="btn-group">
                            <button type="submit" name="simpan" class="btn btn-primary">
                                <i class="fas fa-save"></i> Simpan
                            </button>

                            <?php if ($sumber == "Cabang (Override)"): ?>
                            <button type="submit" name="reset" class="btn btn-danger" onclick="return confirm('Yakin ingin mengembalikan ke setting pusat? Semua perubahan akan dihapus.')">
                                <i class="fas fa-undo"></i> Reset ke Setting Pusat
                            </button>
                            <?php endif; ?>
                        </div>
                    </form>

                    <!-- Information Box -->
                    <div class="info-box">
                        <h4><i class="fas fa-info-circle"></i> Informasi Pengaturan Margin</h4>
                        <ul>
                            <li><strong>Setting margin ini hanya berlaku untuk toko cabang ini saja</strong></li>
                            <li>Jika di-reset ke pusat, nilai akan mengikuti pengaturan global dari perusahaan</li>
                            <li>Harga jual dihitung otomatis: <code>Harga Beli + (Margin% × Harga Beli)</code></li>
                            <li>Laba bersih dihitung dari selisih sesuai persentase yang diatur</li>
                            <li>Perubahan akan mempengaruhi semua barang di toko ini</li>
                        </ul>
                    </div>

                    <!-- Calculation Example -->
                    <div class="info-box">
                        <h4><i class="fas fa-calculator"></i> Contoh Perhitungan</h4>
                        <div class="form-row">
                            <div class="input-group">
                                <label>Harga Beli Contoh</label>
                                <input type="number" id="contoh_harga_beli" class="form-control" value="100000" min="0">
                            </div>
                            <div class="input-group">
                                <label>Harga Jual</label>
                                <input type="text" id="contoh_harga_jual" class="form-control" readonly style="background: #f8f9fa;">
                            </div>
                            <div class="input-group">
                                <label>Laba Bersih</label>
                                <input type="text" id="contoh_laba_bersih" class="form-control" readonly style="background: #f8f9fa;">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
    // Real-time calculation example
    function updateContohPerhitungan() {
        const hargaBeli = parseFloat(document.getElementById('contoh_harga_beli').value) || 0;
        const margin = parseFloat(document.getElementById('margin_persen').value) || 0;
        const laba = parseFloat(document.getElementById('laba_persen').value) || 0;
        
        const selisih = hargaBeli * (margin / 100);
        const hargaJual = hargaBeli + selisih;
        const labaBersih = selisih * (laba / 100);
        
        document.getElementById('contoh_harga_jual').value = 'Rp ' + hargaJual.toLocaleString('id-ID');
        document.getElementById('contoh_laba_bersih').value = 'Rp ' + labaBersih.toLocaleString('id-ID');
    }

    // Update contoh when inputs change
    document.getElementById('contoh_harga_beli').addEventListener('input', updateContohPerhitungan);
    document.getElementById('margin_persen').addEventListener('input', updateContohPerhitungan);
    document.getElementById('laba_persen').addEventListener('input', updateContohPerhitungan);

    // Initial calculation
    updateContohPerhitungan();
    </script>
</body>
</html>