<?php
session_start();
include "../config/koneksi.php"; // koneksi database

$nama_toko = $_SESSION['nama_toko'] ?? '';
$id_toko   = $_SESSION['id_toko'] ?? 0;

if (!$nama_toko && $id_toko) {
    // Ambil nama toko dari database jika belum ada di session
    $data = $conn->query("SELECT nama_toko FROM toko WHERE id_toko = $id_toko")->fetch_assoc();
    $nama_toko = $data['nama_toko'] ?? '';
}

// Pastikan user login
$id_user   = $_SESSION['id_user'] ?? 0;
$nama_user = 'Kasir';
if ($id_user) {
    $q = $conn->query("SELECT nama_user FROM users WHERE id_user = '$id_user'");
    if ($q && $q->num_rows > 0) {
        $row = $q->fetch_assoc();
        $nama_user = $row['nama_user'];
        $_SESSION['nama_user'] = $nama_user;
    }
}

// ==============================
// Statistik Utama Dashboard
// ==============================

// Total transaksi penjualan (hitung dari tabel penjualan)
$q_penjualan = $conn->query("SELECT COUNT(*) AS total FROM penjualan WHERE id_toko = $id_toko");
$total_penjualan = ($q_penjualan && $q_penjualan->num_rows > 0) ? $q_penjualan->fetch_assoc()['total'] : 0;

// Jumlah laporan penjualan (hitung dari idpenjualan_detail)
$q_laporan_penjualan = $conn->query("SELECT COUNT(idpenjualan_detail) AS total FROM penjualan_detail pd
    JOIN penjualan p ON pd.penjualan_id = p.idpenjualan
    WHERE p.id_toko = $id_toko");
$total_laporan = ($q_laporan_penjualan && $q_laporan_penjualan->num_rows > 0) ? $q_laporan_penjualan->fetch_assoc()['total'] : 0;

// Jumlah laporan stok (hitung dari tabel barang)
$q_laporan_stok = $conn->query("SELECT COUNT(id_barang) AS total FROM barang WHERE id_toko = $id_toko");
$total_stok = ($q_laporan_stok && $q_laporan_stok->num_rows > 0) ? $q_laporan_stok->fetch_assoc()['total'] : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kasir Dashboard - <?= htmlspecialchars($nama_user); ?></title>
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
        }

        /* Header */
        .header {
            background: linear-gradient(135deg, #ee4d2d, #ff6633);
            color: white;
            padding: 16px 0;
            box-shadow: 0 2px 8px rgba(238, 77, 45, 0.15);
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
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div>
                        <div class="stat-title">Total Transaksi Penjualan</div>
                        <div class="stat-value"><?= number_format($total_penjualan, 0, ',', '.'); ?></div>
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon blue">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div>
                        <div class="stat-title">Laporan Penjualan</div>
                        <div class="stat-value"><?= number_format($total_laporan, 0, ',', '.'); ?></div>
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon red">
                        <i class="fas fa-boxes"></i>
                    </div>
                    <div>
                        <div class="stat-title">Laporan Stok</div>
                        <div class="stat-value"><?= number_format($total_stok, 0, ',', '.'); ?></div>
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
                <a href="input_penjualan.php" class="menu-item">
                    <div class="menu-icon">
                        <i class="fas fa-cash-register"></i>
                    </div>
                    <div class="menu-text">
                        <h4>Penjualan</h4>
                        <p>Proses penjualan harian</p>
                    </div>
                </a>
                
                <a href="laporan_penjualan.php" class="menu-item">
                    <div class="menu-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="menu-text">
                        <h4>Laporan Penjualan</h4>
                        <p>Analisis penjualan harian</p>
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
            <p>© <span id="year"></span> <?= htmlspecialchars($nama_toko); ?> | Hak Akses: Kasir</p>
            <script>
                const year = new Date().getFullYear();
                document.getElementById("year").textContent = year;
            </script>
        </div>
    </div>
</body>
</html>