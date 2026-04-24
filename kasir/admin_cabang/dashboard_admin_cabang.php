<?php
session_start();
include "../config/koneksi.php"; // koneksi database

$nama_perusahaan = $_SESSION['nama_perusahaan'] ?? '';
$nama_toko = $_SESSION['nama_toko'] ?? '';

if (!$nama_toko) {
    // Ambil dari database jika session belum tersedia
    $id_toko = $_SESSION['id_toko'] ?? 0;
    if ($id_toko) {
        $data = $conn->query("SELECT nama_toko FROM toko WHERE id_toko=$id_toko")->fetch_assoc();
        $nama_toko = $data['nama_toko'] ?? '';
    }
}

// Hitung total toko milik cabang ini
$q_toko = $conn->query("SELECT COUNT(*) AS total FROM toko WHERE id_toko='$id_toko'");
$d_toko = $q_toko->fetch_assoc();
$total_toko = $d_toko['total'] ?? 0;

// Hitung produk aktif (stok > 0)
$q_barang = $conn->query("
    SELECT COUNT(*) AS total 
    FROM barang 
    WHERE id_toko='$id_toko' 
      AND stok > 0
");
$d_barang = $q_barang->fetch_assoc();
$total_barang = $d_barang['total'] ?? 0;

// Hitung semua user milik admin cabang (termasuk admin cabang)
$q_user = $conn->query("
    SELECT COUNT(*) AS total 
    FROM users
    WHERE id_toko='$id_toko'
");
$d_user = $q_user->fetch_assoc();
$total_user = $d_user['total'] ?? 0;

// Hitung supplier aktif
$q_supplier = $conn->query("
    SELECT COUNT(*) AS total 
    FROM supplier 
    WHERE id_toko='$id_toko'
      AND status='aktif'
");
$d_supplier = $q_supplier->fetch_assoc();
$total_supplier = $d_supplier['total'] ?? 0;

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?= htmlspecialchars($nama_toko); ?></title>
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
            padding: 16px 0;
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

        .user-info {
            display: flex;
            align-items: center;
            gap: 8px;
            background: rgba(255,255,255,0.1);
            padding: 8px 16px;
            border-radius: 20px;
        }

        .user-avatar {
            background: white;
            color: #ee4d2d;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 600;
        }

        /* Container */
        .container {
            max-width: 1200px;
            margin: 24px auto;
            padding: 0 20px;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 16px;
            margin-bottom: 32px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            border: 1px solid #f0f0f0;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }

        .stat-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 8px;
        }

        .stat-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }

        .stat-icon.orange { background: #fff4e6; color: #ff8800; }
        .stat-icon.blue { background: #e6f3ff; color: #1890ff; }
        .stat-icon.green { background: #f0f9f0; color: #52c41a; }
        .stat-icon.red { background: #fff1f0; color: #f5222d; }

        .stat-title {
            font-size: 14px;
            color: #666;
            margin-bottom: 4px;
        }

        .stat-value {
            font-size: 24px;
            font-weight: 600;
            color: #333;
        }

        /* Menu Section */
        .menu-section {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            border: 1px solid #f0f0f0;
            overflow: hidden;
        }

        .menu-header {
            padding: 20px;
            border-bottom: 1px solid #f0f0f0;
            background: #fafafa;
        }

        .menu-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
        }

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        }

        .menu-item {
            display: flex;
            align-items: center;
            padding: 20px;
            text-decoration: none;
            color: #333;
            border-bottom: 1px solid #f0f0f0;
            border-right: 1px solid #f0f0f0;
            transition: all 0.2s;
            position: relative;
        }

        .menu-item:hover {
            background: #f8f9fa;
            color: #ee4d2d;
        }

        .menu-item:hover .menu-icon {
            background: #ee4d2d;
            color: white;
            transform: scale(1.05);
        }

        .menu-icon {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            background: #f5f5f5;
            color: #666;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 16px;
            font-size: 18px;
            transition: all 0.2s;
        }

        .menu-text h4 {
            font-size: 15px;
            font-weight: 500;
            margin-bottom: 4px;
        }

        .menu-text p {
            font-size: 13px;
            color: #888;
        }

        .badge {
            position: absolute;
            top: 12px;
            right: 12px;
            background: #ee4d2d;
            color: white;
            font-size: 10px;
            font-weight: 600;
            padding: 2px 6px;
            border-radius: 8px;
            min-width: 16px;
            text-align: center;
        }

        .badge.new {
            background: #52c41a;
        }

        /* Special Menu Items */
        .menu-item.featured {
            background: linear-gradient(135deg, #fff7e6, #ffecc7);
            border: 2px solid #ffa940;
        }

        .menu-item.featured .menu-icon {
            background: #ffa940;
            color: white;
        }

        .menu-item.danger:hover {
            background: #fff2f0;
            color: #f5222d;
        }

        .menu-item.danger:hover .menu-icon {
            background: #f5222d;
            color: white;
        }

        /* Footer */
        .footer {
            text-align: center;
            padding: 20px;
            color: #888;
            font-size: 14px;
            margin-top: 40px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header-content {
                padding: 0 16px;
            }
            
            .container {
                padding: 0 16px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
                gap: 12px;
            }
            
            .stat-card {
                padding: 16px;
            }
            
            .menu-grid {
                grid-template-columns: 1fr;
            }
            
            .menu-item {
                padding: 16px;
            }
        }

        /* Animation */
        .stat-card, .menu-section {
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
                <i class="fas fa-user-shield"></i>
                Sistem Kasir
            </div>
            
            <div class="user-info">
                <?php if(isset($_SESSION['nama_user'])): ?>
                    <div class="user-avatar">
                        <?= strtoupper(substr($_SESSION['nama_user'], 0, 1)); ?>
                    </div>
                    <span><?= htmlspecialchars($_SESSION['nama_user']); ?></span>
                <?php else: ?>
                    <a href="../login.php" style="color: white; text-decoration: none;">
                        <i class="fas fa-sign-in-alt"></i> Masuk
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <div class="container">
        <!-- Stats Section -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon orange">
                        <i class="fas fa-store"></i>
                    </div>
                    <div>
                        <div class="stat-title">Toko</div>
                        <div class="stat-value"><?= $total_toko ?></div>
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon green">
                        <i class="fas fa-box"></i>
                    </div>
                    <div>
                        <div class="stat-title">Produk Aktif</div>
                        <div class="stat-value"><?= $total_barang ?></div>
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon blue">
                        <i class="fas fa-users"></i>
                    </div>
                    <div>
                        <div class="stat-title">Total User</div>
                        <div class="stat-value"><?= $total_user ?></div>
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon red">
                        <i class="fas fa-truck"></i>
                    </div>
                    <div>
                        <div class="stat-title">Supplier Aktif</div>
                        <div class="stat-value"><?= $total_supplier ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Menu Section -->
        <div class="menu-section">
            <div class="menu-header">
                <h2 class="menu-title">Menu Utama</h2>
            </div>
            <div class="menu-grid">
                <a href="kelola_cabang.php" class="menu-item">
                    <div class="menu-icon">
                        <i class="fas fa-store"></i>
                    </div>
                    <div class="menu-text">
                        <h4>Profil Toko</h4>
                        <p>Kelola data toko Anda</p>
                    </div>
                </a>

                <a href="kelola_users.php" class="menu-item">
                    <div class="menu-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="menu-text">
                        <h4>Manajemen User</h4>
                        <p>Kelola pengguna sistem</p>
                    </div>
                </a>

                <a href="kelola_profit_toko.php" class="menu-item">
                    <div class="menu-icon">
                        <i class="fas fa-warehouse"></i>
                    </div>
                    <div class="menu-text">
                        <h4>Kelola Margin</h4>
                        <p>kelola selisih, laba bersih</p>
                    </div>
                </a>

                <a href="kelola_satuan_kategori_kelompok.php" class="menu-item">
                    <div class="menu-icon">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <div class="menu-text">
                        <h4>Kelola SKK</h4>
                        <p>kelola satuan, kelompok, kategori</p>
                    </div>
                </a>
                
                <a href="kelola_barang.php" class="menu-item">
                    <div class="menu-icon">
                        <i class="fas fa-boxes"></i>
                    </div>
                    <div class="menu-text">
                        <h4>Kelola Barang</h4>
                        <p>Manajemen inventori produk</p>
                    </div>
                </a>
                
                <a href="kelola_supplier.php" class="menu-item">
                    <div class="menu-icon">
                        <i class="fas fa-truck"></i>
                    </div>
                    <div class="menu-text">
                        <h4>Kelola Supplier</h4>
                        <p>Data pemasok barang</p>
                    </div>
                </a>

                <a href="kelola_pembelian.php" class="menu-item">
                    <div class="menu-icon">
                    <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="menu-text">
                        <h4>Pembelian</h4>
                        <p>Proses pembelian harian</p>
                    </div>
                </a>

                <a href="laporan_pembelian.php" class="menu-item">
                    <div class="menu-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="menu-text">
                        <h4>Laporan Pembelian</h4>
                        <p>Analisis performa pembelian</p>
                    </div>
                </a>
                
                <a href="laporan_penjualan.php" class="menu-item">
                    <div class="menu-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="menu-text">
                        <h4>Laporan Penjualan</h4>
                        <p>Analisis performa penjualan</p>
                    </div>
                </a>

                <a href="laporan_stok.php" class="menu-item">
                    <div class="menu-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="menu-text">
                        <h4>Laporan Stok</h4>
                        <p>Analisis performa Stok</p>
                    </div>
                </a>

                <a href="monitoring.php" class="menu-item">
                    <div class="menu-icon">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                    <div class="menu-text">
                        <h4>Monitoring</h4>
                        <p>Monitoring & Reporting</p>
                    </div>
                </a>
                
                <a href="../login/logout.php" class="menu-item danger">
                    <div class="menu-icon">
                        <i class="fas fa-sign-out-alt"></i>
                    </div>
                    <div class="menu-text">
                        <h4>Keluar</h4>
                        <p>Logout dari sistem</p>
                    </div>
                </a>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>© <span id="year"></span> <?= htmlspecialchars($nama_toko); ?> | Hak Akses: Admin Toko</p>
            <script>
                const year = new Date().getFullYear();
                document.getElementById("year").textContent = year;
            </script>
        </div>
    </div>
</body>
</html>