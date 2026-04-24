<?php
session_start();
include "../config/koneksi.php";

if(!isset($_GET['id'])){
    echo "ID pembelian tidak ditemukan!";
    exit;
}

$id_beli = (int)$_GET['id'];

// Ambil data pembelian
$pembelian = $conn->query("SELECT * FROM pembelian WHERE id_beli='$id_beli'")->fetch_assoc();
if(!$pembelian){
    echo "Data pembelian tidak ditemukan!";
    exit;
}

// Ambil semua detail barang dari pembelian
$detail = $conn->query("
    SELECT pd.*, b.nama_barang, b.barcode 
    FROM pembelian_det pd
    JOIN barang b ON pd.id_barang=b.id_barang
    WHERE pd.id_beli='$id_beli'
");

// Proses update
if(isset($_POST['simpan'])){
    $tgl_beli    = $_POST['tgl_beli'];
    $id_supplier = isset($_POST['id_supplier']) && $_POST['id_supplier'] != ''
        ? (int)$_POST['id_supplier']
        : $pembelian['id_supplier'];
    $no_faktur   = $_POST['no_faktur'];
    $pengirim    = $_POST['pengirim'];
    $bayar       = $_POST['bayar'];

    $conn->query("UPDATE pembelian 
        SET tgl_beli='$tgl_beli',
            id_supplier='$id_supplier',
            no_faktur='$no_faktur',
            pengirim='$pengirim',
            bayar='$bayar'
        WHERE id_beli='$id_beli'");

        if(isset($_POST['qty'])){
            foreach($_POST['qty'] as $id_detail => $qty_baru){
                $harga_beli_baru = $_POST['harga_beli_baru'][$id_detail];

                // Ambil qty lama dan id_barang dari pembelian_det
                $det = $conn->query("SELECT qty, id_barang FROM pembelian_det WHERE idpembelian_det='$id_detail'")->fetch_assoc();
                $qty_lama = $det['qty'];
                $id_barang = $det['id_barang'];

                // Hitung selisih dan update stok_barang
                $selisih = $qty_baru - $qty_lama;
                $conn->query("UPDATE stok_barang 
                    SET jumlah = jumlah + $selisih
                    WHERE id_barang='$id_barang'");

                // Update pembelian_det
                $conn->query("UPDATE pembelian_det 
                    SET qty='$qty_baru', harga_beli_baru='$harga_beli_baru'
                    WHERE idpembelian_det='$id_detail'");

                // Ambil id_toko & id_perusahaan dari pembelian
                $id_toko = $pembelian['id_toko'];
                $id_perusahaan = $pembelian['id_perusahaan'];

                // Cek apakah toko punya setting profit khusus
                $setting_toko = $conn->query("SELECT margin_persen, laba_persen FROM setting_profit_toko WHERE id_toko='$id_toko'")->fetch_assoc();

                if ($setting_toko) {
                    $margin_persen = (float)$setting_toko['margin_persen'];
                    $laba_persen   = (float)$setting_toko['laba_persen'];
                } else {
                    // Jika tidak ada setting cabang, ambil dari pusat
                    $setting_global = $conn->query("SELECT margin_persen, laba_persen FROM setting_profit WHERE id_perusahaan='$id_perusahaan'")->fetch_assoc();
                    $margin_persen = (float)$setting_global['margin_persen'];
                    $laba_persen   = (float)$setting_global['laba_persen'];
                }

                // Hitung ulang harga jual, selisih, dan laba bersih
                $harga_jual_baru = $harga_beli_baru + ($harga_beli_baru * ($margin_persen / 100));
                $selisih_baru = $harga_beli_baru * ($margin_persen / 100);
                $laba_bersih_baru = $selisih_baru * ($laba_persen / 100);

                // Update ke tabel barang
                $conn->query("
                    UPDATE barang 
                    SET 
                        harga_beli='$harga_beli_baru',
                        harga_jual='$harga_jual_baru',
                        selisih='$selisih_baru',
                        laba_bersih='$laba_bersih_baru'
                    WHERE id_barang='$id_barang'
                ");
            }
        }

        // Setelah update pembelian_det selesai
        $conn->query("
        UPDATE barang 
        SET stok = (
            SELECT IFNULL(SUM(jumlah),0) 
            FROM stok_barang 
            WHERE stok_barang.id_barang = barang.id_barang
        )
        WHERE id_barang IN (
            SELECT id_barang FROM pembelian_det WHERE id_beli='$id_beli'
        )
        ");

    $result = $conn->query("SELECT SUM(qty * harga_beli_baru) AS total FROM pembelian_det WHERE id_beli='$id_beli'");
    $row = $result->fetch_assoc();
    $total = $row['total'] ?? 0;
    $sisa = $total - $bayar;

    $conn->query("UPDATE pembelian SET total='$total', sisa='$sisa' WHERE id_beli='$id_beli'");

    echo "<script>alert('Data pembelian berhasil diperbarui!');
    window.location.href='detail_pembelian.php?id=$id_beli';</script>";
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
    <title>Edit Pembelian #<?= $id_beli ?> - <?= htmlspecialchars($nama_toko); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Roboto', sans-serif;
            background: #f8f9fa;
            color: #333;
            padding-top: 80px;
        }

        /* Header */
        .header {
            background: linear-gradient(135deg, #ee4d2d, #ff6633);
            color: white;
            padding: 20px 0;
            box-shadow: 0 2px 8px rgba(238, 77, 45, 0.15);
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
            font-size: 18px;
            font-weight: 600;
        }

        .header-nav a {
            background: rgba(255,255,255,0.1);
            color: white;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            transition: background 0.2s;
        }

        .header-nav a:hover {
            background: rgba(255,255,255,0.2);
            color: white;
        }

        /* Container */
        .container {
            max-width: 1200px;
            margin: 24px auto;
            padding: 0 20px;
        }

        /* Page Header */
        .page-header {
            margin-bottom: 24px;
        }

        .page-title {
            font-size: 24px;
            font-weight: 600;
            color: #333;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Form Container */
        .form-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            border: 1px solid #f0f0f0;
            overflow: hidden;
        }

        .form-header {
            padding: 20px;
            background: #fafafa;
            border-bottom: 1px solid #f0f0f0;
        }

        .form-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-body {
            padding: 24px;
        }

        /* Form Layout */
        .form-section {
            margin-bottom: 32px;
        }

        .section-title {
            font-size: 16px;
            font-weight: 600;
            color: #333;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
            padding-bottom: 8px;
            border-bottom: 2px solid #f0f0f0;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-label {
            font-size: 14px;
            font-weight: 500;
            color: #555;
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .form-input,
        .form-select {
            padding: 12px 16px;
            border: 2px solid #f0f0f0;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.2s;
            width: 100%;
        }

        .form-input:focus,
        .form-select:focus {
            outline: none;
            border-color: #ee4d2d;
        }

        .form-input:disabled,
        .form-select:disabled {
            background: #f8f9fa;
            color: #6c757d;
            cursor: not-allowed;
        }

        /* Table Styles */
        .table-container {
            overflow-x: auto;
            margin-top: 16px;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #555;
            border-bottom: 2px solid #f0f0f0;
            font-size: 13px;
            white-space: nowrap;
        }

        .data-table td {
            padding: 12px;
            border-bottom: 1px solid #f0f0f0;
            font-size: 14px;
        }

        .data-table tr:hover {
            background: #f8f9fa;
        }

        .table-input {
            padding: 8px 12px;
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            font-size: 13px;
            width: 100%;
            min-width: 80px;
        }

        .table-input:focus {
            outline: none;
            border-color: #ee4d2d;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        /* Summary Section */
        .summary-section {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            border-left: 4px solid #ee4d2d;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 12px;
            padding: 20px;
            background: #f8f9fa;
            border-top: 1px solid #f0f0f0;
            justify-content: flex-end;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-primary {
            background: #ee4d2d;
            color: white;
        }

        .btn-primary:hover {
            background: #d63916;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #545b62;
            color: white;
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-success:hover {
            background: #218838;
        }

        /* Currency Input */
        .currency-display {
            background: #f8f9fa;
            color: #6c757d;
            padding: 12px 16px;
            border: 2px solid #f0f0f0;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 12px;
            }

            .container {
                padding: 0 16px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .data-table {
                font-size: 12px;
            }

            .data-table th,
            .data-table td {
                padding: 8px 6px;
            }

            .table-input {
                font-size: 12px;
                min-width: 60px;
            }

            .action-buttons {
                flex-direction: column;
            }

            .btn {
                justify-content: center;
            }

            .summary-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .form-body {
                padding: 20px 16px;
            }

            .section-title {
                font-size: 14px;
            }

            .page-title {
                font-size: 20px;
                text-align: center;
            }
        }

        /* Animation */
        .form-container {
            animation: fadeInUp 0.3s ease-out;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-content">
            <div class="logo">
                <i class="fas fa-edit"></i>
                Edit Pembelian
            </div>
            <nav class="header-nav">
                <a href="detail_pembelian.php?id=<?= $id_beli ?>">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">
                <i class="fas fa-shopping-cart"></i>
                Edit Data Pembelian #<?= $id_beli ?>
            </h1>
        </div>

        <!-- Form Container -->
        <div class="form-container">
            <div class="form-header">
                <h2 class="form-title">
                    <i class="fas fa-file-invoice"></i>
                    Form Edit Pembelian
                </h2>
            </div>

            <form method="post" class="form-body">
                <!-- Info Pembelian -->
                <div class="form-section">
                    <h3 class="section-title">
                        <i class="fas fa-info-circle"></i>
                        Informasi Pembelian
                    </h3>
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-calendar"></i>
                                Tanggal Pembelian
                            </label>
                            <input type="date" name="tgl_beli" class="form-input" value="<?= $pembelian['tgl_beli'] ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-truck"></i>
                                Supplier
                            </label>
                            <select name="id_supplier" class="form-select">
                            <?php
                                $sup = $conn->query("SELECT * FROM supplier WHERE id_toko='$id_toko'");
                                while($s = $sup->fetch_assoc()){
                                    $sel = ($s['suplier_id'] == $pembelian['id_supplier']) ? "selected" : "";
                                    echo "<option value='{$s['suplier_id']}' $sel>{$s['nama_supplier']}</option>";
                                }
                            ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-building"></i>
                                Perusahaan
                            </label>
                            <input type="text" class="form-input" 
                                value="<?= htmlspecialchars($nama_perusahaan); ?>" disabled>
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-store"></i>
                                Toko
                            </label>
                            <input type="text" class="form-input" 
                                value="<?= htmlspecialchars($data['nama_toko'] ?? '') ?>" disabled>
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-receipt"></i>
                                No Faktur
                            </label>
                            <input type="text" name="no_faktur" class="form-input" value="<?= htmlspecialchars($pembelian['no_faktur']) ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-user"></i>
                                Pengirim
                            </label>
                            <input type="text" name="pengirim" class="form-input" value="<?= htmlspecialchars($pembelian['pengirim']) ?>">
                        </div>
                    </div>
                </div>

                <!-- Detail Barang -->
                <div class="form-section">
                    <h3 class="section-title">
                        <i class="fas fa-boxes"></i>
                        Detail Barang
                    </h3>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Barcode</th>
                                    <th>Nama Barang</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-right">Harga Lama</th>
                                    <th class="text-right">Harga Baru</th>
                                    <th class="text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                mysqli_data_seek($detail, 0);
                                while($d = $detail->fetch_assoc()): 
                                    $subtotal = $d['qty'] * $d['harga_beli_baru']; 
                                ?>
                                <tr>
                                    <td><?= $d['barcode'] ?></td>
                                    <td><?= $d['nama_barang'] ?></td>
                                    <td class="text-center">
                                        <input 
                                            type="number" 
                                            name="qty[<?= $d['idpembelian_det'] ?>]" 
                                            class="table-input" 
                                            value="<?= $d['qty'] ?>"
                                            min="1"
                                            required
                                        >
                                    </td>
                                    <td class="text-right">Rp <?= number_format($d['harga_beli_lama'],0,',','.') ?></td>
                                    <td class="text-right">
                                        <input 
                                            type="number" 
                                            name="harga_beli_baru[<?= $d['idpembelian_det'] ?>]" 
                                            class="table-input" 
                                            value="<?= $d['harga_beli_baru'] ?>"
                                            min="0"
                                            required
                                        >
                                    </td>
                                    <td class="text-right">Rp <?= number_format($subtotal,0,',','.') ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Ringkasan -->
                <div class="form-section">
                    <h3 class="section-title">
                        <i class="fas fa-calculator"></i>
                        Ringkasan Pembayaran
                    </h3>
                    <div class="summary-section">
                        <div class="summary-grid">
                            <div class="form-group">
                                <label class="form-label">Total Pembelian</label>
                                <div class="currency-display">
                                    Rp <?= number_format($pembelian['total'],0,',','.') ?>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-money-bill-wave"></i>
                                    Total Bayar
                                </label>
                                <input 
                                    type="number" 
                                    name="bayar" 
                                    class="form-input" 
                                    value="<?= $pembelian['bayar'] ?>" 
                                    min="0"
                                    required
                                >
                            </div>

                            <div class="form-group">
                                <label class="form-label">Sisa Hutang</label>
                                <div class="currency-display">
                                    Rp <?= number_format($pembelian['sisa'],0,',','.') ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="action-buttons">
                    <a href="detail_pembelian.php?id=<?= $id_beli ?>" class="btn btn-secondary">
                        <i class="fas fa-times"></i>
                        Batal
                    </a>
                    <button type="submit" name="simpan" class="btn btn-success">
                        <i class="fas fa-save"></i>
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Auto calculate subtotals when qty or price changes
        document.addEventListener('DOMContentLoaded', function() {
            const qtyInputs = document.querySelectorAll('input[name^="qty"]');
            const priceInputs = document.querySelectorAll('input[name^="harga_beli_baru"]');
            
            function updateSubtotal(row) {
                const qtyInput = row.querySelector('input[name^="qty"]');
                const priceInput = row.querySelector('input[name^="harga_beli_baru"]');
                const subtotalCell = row.querySelector('.text-right:last-child');
                
                if (qtyInput && priceInput && subtotalCell) {
                    const qty = parseFloat(qtyInput.value) || 0;
                    const price = parseFloat(priceInput.value) || 0;
                    const subtotal = qty * price;
                    
                    subtotalCell.textContent = 'Rp ' + subtotal.toLocaleString('id-ID');
                }
            }
            
            // Add event listeners to all quantity and price inputs
            [...qtyInputs, ...priceInputs].forEach(input => {
                input.addEventListener('input', function() {
                    const row = this.closest('tr');
                    updateSubtotal(row);
                });
            });
        });

        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const requiredFields = this.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.style.borderColor = '#dc3545';
                } else {
                    field.style.borderColor = '#f0f0f0';
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                alert('Mohon lengkapi semua field yang wajib diisi!');
            }
        });

        // Number format for currency inputs
        const numberInputs = document.querySelectorAll('input[type="number"]');
        numberInputs.forEach(input => {
            input.addEventListener('blur', function() {
                if (this.value && this.name === 'bayar') {
                    // Format currency display if needed
                    const value = parseFloat(this.value);
                    if (!isNaN(value)) {
                        console.log('Formatted value: Rp ' + value.toLocaleString('id-ID'));
                    }
                }
            });
        });
    </script>
</body>
</html>