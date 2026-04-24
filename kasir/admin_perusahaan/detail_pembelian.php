<?php
session_start();
include "../config/koneksi.php";

if(!isset($_GET['id'])) {
    echo "ID pembelian tidak ditemukan!";
    exit;
}

$id_beli = (int)$_GET['id'];

// Ambil data pembelian beserta toko dan perusahaan
$pembelian = $conn->query("
    SELECT p.*, s.nama_supplier AS supplier_nama, t.nama_toko, pr.nama_perusahaan
    FROM pembelian p
    LEFT JOIN supplier s ON p.id_supplier = s.suplier_id
    LEFT JOIN toko t ON p.id_toko = t.id_toko
    LEFT JOIN perusahaan pr ON p.id_perusahaan = pr.id_perusahaan
    WHERE p.id_beli='$id_beli'
")->fetch_assoc();


if(!$pembelian){
    echo "Data pembelian tidak ditemukan!";
    exit;
}

// Ambil detail barang
$det = $conn->query("
    SELECT 
        ANY_VALUE(nama_barang) AS nama_barang,
        ANY_VALUE(barcode) AS barcode,
        SUM(qty) AS qty,
        MIN(harga_beli_lama) AS harga_beli_lama,
        MAX(harga_beli_baru) AS harga_beli_baru
    FROM pembelian_det
    WHERE id_beli = '$id_beli'
    GROUP BY id_barang
    ORDER BY nama_barang ASC
");

// Proses Hapus Pembelian
if(isset($_GET['hapus'])) {
    // Mulai transaksi
    $conn->begin_transaction();
try {
    // Kembalikan stok barang
    $detail_items = $conn->query("SELECT * FROM pembelian_det WHERE id_beli='$id_beli'");
    while($item = $detail_items->fetch_assoc()) {
        $conn->query("
            UPDATE barang b
            JOIN stok_barang sb ON b.id_barang = sb.id_barang
            SET b.stok = b.stok + {$item['qty']},
                sb.jumlah = sb.jumlah + {$item['qty']}
            WHERE b.id_barang = {$item['id_barang']}
        ");

    }

    // Hapus detail pembelian
    $conn->query("DELETE FROM pembelian_det WHERE id_beli='$id_beli'");

    // Hapus pembelian
    $conn->query("DELETE FROM pembelian WHERE id_beli='$id_beli'");

    $conn->commit();
    echo "<script>
        alert('Pembelian berhasil dihapus!');
        window.location.href = 'kelola_pembelian.php';
    </script>";
    exit;

} catch (Exception $e) {
    $conn->rollback();
    echo "<script>
        alert('Gagal menghapus pembelian: " . $e->getMessage() . "');
        window.location.href = 'detail_pembelian.php?id=$id_beli';
    </script>";
    exit;
}

}

$total = $pembelian['total'];
$bayar = $pembelian['bayar'];
$sisa = $total - $bayar;

if ($sisa > 0) {
    $keterangan = "Rp " . number_format($sisa, 0, ',', '.');
    $status = "BELUM LUNAS";
} elseif ($sisa < 0) {
    $keterangan = "Rp -" . number_format(abs($sisa), 0, ',', '.');
    $status = "LUNAS";
} else {
    $keterangan = "Rp 0";
    $status = "LUNAS";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pembelian #<?= $id_beli ?></title>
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
            color: white;
            text-decoration: none;
            background: rgba(255,255,255,0.1);
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            transition: background 0.2s;
        }

        .header-nav a:hover {
            background: rgba(255,255,255,0.2);
        }

        /* Container */
        .container {
            max-width: 1200px;
            margin: 24px auto;
            padding: 0 20px;
        }

        /* Page Header */
        .page-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 24px;
            gap: 20px;
        }

        .page-title {
            font-size: 24px;
            font-weight: 600;
            color: #333;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
        }

        /* Cards */
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            border: 1px solid #f0f0f0;
            margin-bottom: 20px;
            overflow: hidden;
        }

        .card-header {
            padding: 20px;
            border-bottom: 1px solid #f0f0f0;
            background: #fafafa;
            display: flex;
            justify-content: between;
            align-items: center;
        }

        .card-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .card-body {
            padding: 20px;
        }

        /* Info Grid */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 16px;
        }

        .info-item {
            background: #f8f9fa;
            padding: 16px;
            border-radius: 8px;
            border-left: 4px solid #ee4d2d;
        }

        .info-label {
            font-size: 13px;
            color: #666;
            margin-bottom: 4px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .info-value {
            font-size: 16px;
            font-weight: 500;
            color: #333;
        }

        /* Table */
        .table-container {
            overflow-x: auto;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #555;
            border-bottom: 2px solid #f0f0f0;
            white-space: nowrap;
        }

        .table td {
            padding: 12px;
            border-bottom: 1px solid #f0f0f0;
        }

        .table tr:hover {
            background: #f8f9fa;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        /* Summary */
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-top: 20px;
        }

        .summary-item {
            background: white;
            padding: 16px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            border: 1px solid #f0f0f0;
        }

        .summary-label {
            font-size: 13px;
            color: #666;
            margin-bottom: 6px;
        }

        .summary-value {
            font-size: 20px;
            font-weight: 600;
            color: #ee4d2d;
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 10px 16px;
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
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-success:hover {
            background: #218838;
        }

        .btn-danger {
            background: #dc3545;
            color: white;
        }

        .btn-danger:hover {
            background: #c82333;
        }

        .btn-sm {
            padding: 8px 12px;
            font-size: 13px;
        }

        /* Badge */
        .badge {
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
        }

        .badge-success {
            background: #d4edda;
            color: #155724;
        }

        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
        }

        .modal-content {
            background: white;
            margin: 10% auto;
            padding: 0;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.2);
        }

        .modal-header {
            padding: 20px;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-title {
            font-size: 18px;
            font-weight: 600;
            color: #dc3545;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .close {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #aaa;
            padding: 0;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .close:hover {
            background: #f8f9fa;
            color: #dc3545;
        }

        .modal-body {
            padding: 20px;
        }

        .modal-body p {
            margin-bottom: 12px;
            line-height: 1.5;
        }

        .modal-footer {
            padding: 20px;
            border-top: 1px solid #f0f0f0;
            display: flex;
            gap: 12px;
            justify-content: flex-end;
        }

        .alert-text {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 6px;
            margin-top: 16px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 12px;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }

            .summary-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .action-buttons {
                width: 100%;
                justify-content: stretch;
            }

            .btn {
                flex: 1;
                justify-content: center;
            }

            .table-container {
                font-size: 14px;
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 0 16px;
            }

            .summary-grid {
                grid-template-columns: 1fr;
            }

            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-content">
            <div class="logo">
                <i class="fas fa-file-invoice-dollar"></i>
                Detail Pembelian
            </div>
            <nav class="header-nav">
                <a href="dashboard_admin_perusahaan.php">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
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
                Pembelian #<?= $id_beli ?>
            </h1>
            <div class="action-buttons">
                <a href="edit_pembelian.php?id=<?= $id_beli ?>" class="btn btn-success btn-sm">
                    <i class="fas fa-edit"></i> Edit
                </a>
                <button onclick="showDeleteModal()" class="btn btn-danger btn-sm">
                    <i class="fas fa-trash"></i> Hapus
                </button>
            </div>
        </div>

        <!-- Info Pembelian -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="fas fa-info-circle"></i>
                    Informasi Pembelian
                </h2>
            </div>
            <div class="card-body">
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fas fa-calendar"></i> Tanggal
                        </div>
                        <div class="info-value"><?= date('d/m/Y', strtotime($pembelian['tgl_beli'])) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fas fa-truck"></i> Supplier
                        </div>
                        <div class="info-value"><?= $pembelian['nama_supplier'] ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fas fa-building"></i> Perusahaan
                        </div>
                        <div class="info-value"><?= $pembelian['nama_perusahaan'] ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fas fa-store"></i> Toko
                        </div>
                        <div class="info-value"><?= $pembelian['nama_toko'] ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fas fa-receipt"></i> No Faktur
                        </div>
                        <div class="info-value"><?= $pembelian['no_faktur'] ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fas fa-truck-loading"></i> Pengirim
                        </div>
                        <div class="info-value"><?= $pembelian['pengirim'] ?: '-' ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Detail Barang -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="fas fa-boxes"></i>
                    Detail Barang
                </h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table class="table">
                        <thead>
                        <tr>
                        <th>No</th>
                        <th>Nama Barang</th>
                        <th>Barcode</th>
                        <th class="text-center">Qty Beli</th>
                        <th class="text-right">Harga Lama</th>
                        <th class="text-right">Harga Baru</th>
                        <th class="text-right">Subtotal</th>
                    </tr>

                                            </thead>
                                            <tbody>
                                                <?php
                                                $no = 1;
                                                $total_calc = 0;
                                                mysqli_data_seek($det, 0);
                                                while($b = $det->fetch_assoc()){
                                                    $subtotal = $b['qty'] * $b['harga_beli_baru'];
                                                    $total_calc += $subtotal;
                                                    echo "<tr>
                        <td>".$no++."</td>
                        <td>".$b['nama_barang']."</td>
                        <td>".$b['barcode']."</td>
                        <td class='text-center'>".number_format($b['qty'])."</td>
                        <td class='text-right'>Rp ".number_format($b['harga_beli_lama'], 0, ',', '.')."</td>
                        <td class='text-right'>Rp ".number_format($b['harga_beli_baru'], 0, ',', '.')."</td>
                        <td class='text-right'>Rp ".number_format($subtotal, 0, ',', '.')."</td>
                    </tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Summary -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="fas fa-calculator"></i>
                    Ringkasan Pembayaran
                </h2>
            </div>
            <div class="card-body">
                <div class="summary-grid">
                    <div class="summary-item">
                        <div class="summary-label">Total Pembelian</div>
                        <div class="summary-value">Rp <?= number_format($total_calc, 0, ',', '.') ?></div>
                    </div>
                    <div class="summary-item">
                        <div class="summary-label">Total Bayar</div>
                        <div class="summary-value">Rp <?= number_format($pembelian['bayar'], 0, ',', '.') ?></div>
                    </div>
                    <div class="summary-item">
                        <div class="summary-label">Sisa</div>
                        <div class="summary-value"><?= $keterangan ?></div>
                    </div>
                    <div class="summary-item">
                        <div class="summary-label">Status</div>
                        <div class="summary-value">
                            <?php if($status == "LUNAS"): ?>
                                <span class="badge badge-success"><?= $status ?></span>
                            <?php else: ?>
                                <span class="badge badge-warning"><?= $status ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="action-buttons" style="margin-bottom: 40px;">
            <a href="kelola_pembelian.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
            <button onclick="window.print()" class="btn btn-primary">
                <i class="fas fa-print"></i> Cetak
            </button>
        </div>
    </div>

    <!-- Delete Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">
                    <i class="fas fa-exclamation-triangle"></i>
                    Konfirmasi Hapus
                </h3>
                <button class="close" onclick="closeDeleteModal()">×</button>
            </div>
            <div class="modal-body">
                <p>Apakah Anda yakin ingin menghapus pembelian ini?</p>
                <p><strong>No Faktur:</strong> <?= $pembelian['no_faktur'] ?></p>
                <p><strong>Tanggal:</strong> <?= date('d/m/Y', strtotime($pembelian['tgl_beli'])) ?></p>
                <p><strong>Total:</strong> Rp <?= number_format($total_calc, 0, ',', '.') ?></p>
                
                <div class="alert-text">
                    <i class="fas fa-exclamation-circle"></i>
                    Tindakan ini akan mengembalikan stok barang dan tidak dapat dibatalkan!
                </div>
            </div>
            <div class="modal-footer">
                <button onclick="closeDeleteModal()" class="btn btn-secondary">Batal</button>
                <a href="detail_pembelian.php?id=<?= $id_beli ?>&hapus=true" class="btn btn-danger">Hapus</a>
            </div>
        </div>
    </div>

    <script>
        function showDeleteModal() {
            document.getElementById('deleteModal').style.display = 'block';
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('deleteModal');
            if (event.target == modal) {
                closeDeleteModal();
            }
        }

        // Keyboard escape to close modal
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeDeleteModal();
            }
        });
    </script>
</body>
</html>