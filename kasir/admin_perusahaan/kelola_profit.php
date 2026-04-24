<?php
session_start();
include "../config/koneksi.php";

// Ambil level & id user yang login
$login_level = (int)($_SESSION['id_level'] ?? 0);
$login_id    = (int)($_SESSION['id_user'] ?? 0);
$id_perusahaan_owner = (int)($_SESSION['id_perusahaan'] ?? 0);

// Pastikan hanya admin perusahaan yang bisa
if (!isset($_SESSION['id_user']) || $_SESSION['id_level'] != 3) {
    header("Location: ../login/index.php");
    exit;
}
 
// Ambil data setting milik perusahaan ini
$setting = $conn->query("
    SELECT * FROM setting_profit 
    WHERE id_perusahaan = $id_perusahaan_owner 
    LIMIT 1
")->fetch_assoc();

// Jika belum ada, buat default setting untuk perusahaan baru
if (!$setting) {
    $conn->query("
        INSERT INTO setting_profit (id_perusahaan, margin_persen, laba_persen) 
        VALUES ($id_perusahaan_owner, 10, 50)
    ");
    $setting = $conn->query("
        SELECT * FROM setting_profit 
        WHERE id_perusahaan = $id_perusahaan_owner 
        LIMIT 1
    ")->fetch_assoc();
}

// Saat tombol Simpan ditekan
if (isset($_POST['simpan'])) {
    $margin = (float) $_POST['margin_persen'];
    $laba   = (float) $_POST['laba_persen'];

    // Update setting perusahaan ini saja
    $conn->query("
        UPDATE setting_profit 
        SET margin_persen = $margin, laba_persen = $laba 
        WHERE id_perusahaan = $id_perusahaan_owner
    ");

    // Ambil semua toko milik perusahaan ini
    $toko_res = $conn->query("
        SELECT id_toko, nama_toko 
        FROM toko 
        WHERE id_perusahaan = $id_perusahaan_owner
    ");

    $updated_count = 0;

    // Loop setiap toko dan update harga jika belum punya setting khusus
    while ($toko = $toko_res->fetch_assoc()) {
        $id_toko = (int)$toko['id_toko'];

        // Cek apakah toko ini punya setting override sendiri
        $cek = $conn->query("
            SELECT id 
            FROM setting_profit_toko 
            WHERE id_toko = $id_toko
        ");
        if ($cek->num_rows > 0) {
            continue; // lewati toko yang override
        }

        // Update semua barang toko ini sesuai formula global
        $update = $conn->query("
            UPDATE barang 
            SET 
                harga_jual = harga_beli + (harga_beli * ($margin / 100)),
                selisih = (harga_beli * ($margin / 100)),
                laba_bersih = (harga_beli * ($margin / 100)) * ($laba / 100)
            WHERE id_toko = $id_toko AND id_perusahaan = $id_perusahaan_owner
        ");

        if ($update) $updated_count++;
    }

    echo "<script>
        alert('Profit global perusahaan diperbarui. Data barang pada $updated_count toko disinkronkan (kecuali yang override).');
        window.location='kelola_profit.php';
    </script>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Margin Global (Perusahaan)</title>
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
        --info: #6c757d;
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
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 20px;
        margin-bottom: 25px;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 500;
        color: var(--text-secondary);
    }

    .form-control {
        width: 100%;
        padding: 12px 15px;
        border: 1px solid var(--border-color);
        border-radius: 6px;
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
        padding: 12px 20px;
        border: none;
        border-radius: 6px;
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

    .btn-secondary {
        background-color: #6c757d;
        color: white;
    }

    .btn-secondary:hover {
        background-color: #5a6268;
    }

    /* Info Box Styles */
    .info-box {
        background: rgba(240, 240, 240, 0.90);
        border-left: 4px solid var(--info);
        padding: 15px 20px;
        border-radius: 6px;
        margin-top: 20px;
    }

    .info-box h4 {
        color: var(--secondary);
        margin-bottom: 10px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .info-box ul {
        margin-left: 20px;
        color: var(--text-secondary);
    }

    .info-box li {
        margin-bottom: 5px;
    }

    .info-box code {
        background: #f5f5f5;
        padding: 2px 6px;
        border-radius: 3px;
        font-family: monospace;
        color: var(--primary);
    }

    /* Calculation Preview */
    .calculation-preview {
        background: #f8f9fa;
        border: 1px solid var(--border-color);
        border-radius: 8px;
        padding: 15px;
        margin-top: 15px;
    }

    .calculation-preview h4 {
        color: var(--secondary);
        margin-bottom: 10px;
        font-size: 14px;
    }

    .calculation-item {
        display: flex;
        justify-content: space-between;
        padding: 5px 0;
        border-bottom: 1px solid #eee;
    }

    .calculation-item:last-child {
        border-bottom: none;
    }

    .calculation-label {
        color: var(--text-secondary);
    }

    .calculation-value {
        font-weight: 500;
        color: var(--primary);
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
    }

    @media (max-width: 576px) {
        .card-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
        }
    }

    .text-right {
        text-align: right;
    }

    .text-center {
        text-align: center;
    }

    .back-link {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: var(--primary);
        text-decoration: none;
        margin-bottom: 20px;
        font-weight: 500;
    }

    .back-link:hover {
        color: var(--primary-hover);
    }
    </style>
</head>
<body>
    <header class="admin-header">
        <div class="container admin-header-content">
            <h1><i class="fas fa-percent"></i> Kelola Margin</h1>
            <nav class="admin-nav">
                <a href="dashboard_admin_perusahaan.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <h1 class="page-title"><i class="fas fa-percent"></i> Pengaturan Margin Global Perusahaan</h1>

            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-sliders-h"></i> Konfigurasi Margin Global</h3>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="margin_persen">
                                    <i class="fas fa-arrow-up"></i> Margin (% dari harga beli)
                                </label>
                                <input type="number" step="0.01" id="margin_persen" name="margin_persen" 
                                       class="form-control" placeholder="Masukkan persentase margin"
                                       value="<?= htmlspecialchars($setting['margin_persen']); ?>" required>
                                <small style="color: var(--text-secondary);">Persentase selisih dari harga beli untuk menentukan harga jual</small>
                            </div>

                            <div class="form-group">
                                <label for="laba_persen">
                                    <i class="fas fa-money-bill-wave"></i> Laba Bersih (% dari selisih)
                                </label>
                                <input type="number" step="0.01" id="laba_persen" name="laba_persen" 
                                       class="form-control" placeholder="Masukkan persentase laba bersih"
                                       value="<?= htmlspecialchars($setting['laba_persen']); ?>" required>
                                <small style="color: var(--text-secondary);">Persentase laba bersih dari selisih harga jual dan beli</small>
                            </div>
                        </div>

                        <button type="submit" name="simpan" class="btn btn-success">
                            <i class="fas fa-save"></i> Simpan & Sinkronkan Profit Global
                        </button>
                    </form>
                </div>
            </div>

            <div class="info-box">
                <h4><i class="fas fa-info-circle"></i> Informasi Pengaturan Profit Global</h4>
                <ul>
                    <li>Profit global ini berlaku hanya untuk toko milik perusahaan Anda (<code>id perusahaan = <?= $id_perusahaan_owner ?></code>)</li>
                    <li>Toko yang sudah memiliki setting khusus di <code>tokonya</code> tidak akan ikut berubah</li>
                    <li>Harga jual akan dihitung ulang otomatis sesuai formula baru untuk semua toko yang tidak memiliki setting khusus</li>
                    <li>Perubahan akan diterapkan pada semua barang di toko yang memenuhi kriteria di atas</li>
                </ul>
            </div>
        </div>
    </main>

    <script>
    // Real-time calculation preview
    document.addEventListener('DOMContentLoaded', function() {
        const marginInput = document.getElementById('margin_persen');
        const labaInput = document.getElementById('laba_persen');
        
        function updateCalculation() {
            const margin = parseFloat(marginInput.value) || 0;
            const laba = parseFloat(labaInput.value) || 0;
            const hargaBeli = 100000; // Contoh harga beli
            
            // Update margin calculation
            const marginValue = hargaBeli * (margin / 100);
            const hargaJual = hargaBeli + marginValue;
            
            // Update laba calculation
            const labaValue = marginValue * (laba / 100);
            
            // Update display
            document.querySelectorAll('.calculation-preview').forEach(preview => {
                const marginEl = preview.querySelector('.calculation-item:nth-child(2) .calculation-value');
                const hargaJualEl = preview.querySelector('.calculation-item:nth-child(3) .calculation-value');
                const labaEl = preview.querySelector('.calculation-item:nth-child(2) .calculation-value:last-child');
                
                if (marginEl) {
                    marginEl.textContent = 'Rp ' + Math.round(marginValue).toLocaleString('id-ID');
                    marginEl.parentElement.querySelector('.calculation-label').textContent = 'Margin ' + margin + '%:';
                }
                
                if (hargaJualEl) {
                    hargaJualEl.textContent = 'Rp ' + Math.round(hargaJual).toLocaleString('id-ID');
                }
                
                if (labaEl && preview.querySelector('h4').textContent.includes('Laba')) {
                    labaEl.textContent = 'Rp ' + Math.round(labaValue).toLocaleString('id-ID');
                    labaEl.parentElement.querySelector('.calculation-label').textContent = 'Laba ' + laba + '%:';
                }
            });
        }
        
        marginInput.addEventListener('input', updateCalculation);
        labaInput.addEventListener('input', updateCalculation);
        
        // Initial calculation
        updateCalculation();
    });
    </script>
</body>
</html>