<?php
session_start();
include "../config/koneksi.php"; // koneksi database

// Cek apakah user sudah login
if (!isset($_SESSION['id_user']) || $_SESSION['id_user'] <= 0) {
    header("Location: ../login/index.php"); // arahkan ke halaman login
    exit; // hentikan eksekusi script
}

// Ambil data session kalau sudah login
$id_user = (int) $_SESSION['id_user'];
$nama_user = $_SESSION['nama_user'] ?? 'Super Admin';

if ($id_user) {
    $q = $conn->query("SELECT nama_user FROM users WHERE id_user='$id_user'");
    if ($q && $q->num_rows > 0) {
        $row = $q->fetch_assoc();
        $nama_user = $row['nama_user'];
        // optional: update session juga
        $_SESSION['nama_user'] = $nama_user;
    }
}

// Hitung total perusahaan
$q_perusahaan = $conn->query("SELECT COUNT(*) AS total FROM perusahaan");
$row_perusahaan = $q_perusahaan->fetch_assoc();
$total_perusahaan = $row_perusahaan['total'];

$q_toko = $conn->query("SELECT COUNT(*) AS total FROM toko");
$row_toko = $q_toko->fetch_assoc();
$total_toko = $row_toko['total'];

$q_user = $conn->query("SELECT COUNT(*) AS total FROM users");
$row_user = $q_user->fetch_assoc();
$total_user = $row_user['total'];

// Data statistik harian (7 hari terakhir)
$data_harian = ['labels' => [], 'perusahaan' => [], 'toko' => [], 'user' => []];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $day_name = date('D', strtotime($date));
    
    // Query untuk perusahaan
    $q_perusahaan_harian = $conn->query("SELECT COUNT(*) AS total FROM perusahaan WHERE DATE(tanggal_dibuat) = '$date'");
    $perusahaan_harian = $q_perusahaan_harian->fetch_assoc();
    
    // Query untuk toko
    $q_toko_harian = $conn->query("SELECT COUNT(*) AS total FROM toko WHERE DATE(tgl_input) = '$date'");
    $toko_harian = $q_toko_harian->fetch_assoc();
    
    // Query untuk user
    $q_user_harian = $conn->query("SELECT COUNT(*) AS total FROM users WHERE DATE(tanggal_daftar) = '$date'");
    $user_harian = $q_user_harian->fetch_assoc();
    
    $data_harian['labels'][] = $day_name;
    $data_harian['perusahaan'][] = (int)$perusahaan_harian['total'];
    $data_harian['toko'][] = (int)$toko_harian['total'];
    $data_harian['user'][] = (int)$user_harian['total'];
}

// Data statistik mingguan (4 minggu terakhir)
$data_mingguan = ['labels' => [], 'perusahaan' => [], 'toko' => [], 'user' => []];
for ($i = 3; $i >= 0; $i--) {
    $start_date = date('Y-m-d', strtotime("-$i weeks monday this week"));
    $end_date = date('Y-m-d', strtotime("$start_date +6 days"));
    $week_label = "Minggu " . (4 - $i);
    
    // Query untuk perusahaan
    $q_perusahaan_mingguan = $conn->query("SELECT COUNT(*) AS total FROM perusahaan WHERE tanggal_dibuat BETWEEN '$start_date' AND '$end_date'");
    $perusahaan_mingguan = $q_perusahaan_mingguan->fetch_assoc();
    
    // Query untuk toko
    $q_toko_mingguan = $conn->query("SELECT COUNT(*) AS total FROM toko WHERE tgl_input BETWEEN '$start_date' AND '$end_date'");
    $toko_mingguan = $q_toko_mingguan->fetch_assoc();
    
    // Query untuk user
    $q_user_mingguan = $conn->query("SELECT COUNT(*) AS total FROM users WHERE tanggal_daftar BETWEEN '$start_date' AND '$end_date'");
    $user_mingguan = $q_user_mingguan->fetch_assoc();
    
    $data_mingguan['labels'][] = $week_label;
    $data_mingguan['perusahaan'][] = (int)$perusahaan_mingguan['total'];
    $data_mingguan['toko'][] = (int)$toko_mingguan['total'];
    $data_mingguan['user'][] = (int)$user_mingguan['total'];
}

// Data statistik bulanan (12 bulan terakhir)
$data_bulanan = ['labels' => [], 'perusahaan' => [], 'toko' => [], 'user' => []];
for ($i = 11; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $month_name = date('M', strtotime($month . '-01'));
    
    // Query untuk perusahaan
    $q_perusahaan_bulanan = $conn->query("SELECT COUNT(*) AS total FROM perusahaan WHERE DATE_FORMAT(tanggal_dibuat, '%Y-%m') = '$month'");
    $perusahaan_bulanan = $q_perusahaan_bulanan->fetch_assoc();
    
    // Query untuk toko
    $q_toko_bulanan = $conn->query("SELECT COUNT(*) AS total FROM toko WHERE DATE_FORMAT(tgl_input, '%Y-%m') = '$month'");
    $toko_bulanan = $q_toko_bulanan->fetch_assoc();
    
    // Query untuk user
    $q_user_bulanan = $conn->query("SELECT COUNT(*) AS total FROM users WHERE DATE_FORMAT(tanggal_daftar, '%Y-%m') = '$month'");
    $user_bulanan = $q_user_bulanan->fetch_assoc();
    
    $data_bulanan['labels'][] = $month_name;
    $data_bulanan['perusahaan'][] = (int)$perusahaan_bulanan['total'];
    $data_bulanan['toko'][] = (int)$toko_bulanan['total'];
    $data_bulanan['user'][] = (int)$user_bulanan['total'];
}

// Data statistik tahunan (5 tahun terakhir)
$data_tahunan = ['labels' => [], 'perusahaan' => [], 'toko' => [], 'user' => []];
for ($i = 4; $i >= 0; $i--) {
    $year = date('Y', strtotime("-$i years"));
    
    // Query untuk perusahaan
    $q_perusahaan_tahunan = $conn->query("SELECT COUNT(*) AS total FROM perusahaan WHERE YEAR(tanggal_dibuat) = '$year'");
    $perusahaan_tahunan = $q_perusahaan_tahunan->fetch_assoc();
    
    // Query untuk toko
    $q_toko_tahunan = $conn->query("SELECT COUNT(*) AS total FROM toko WHERE YEAR(tgl_input) = '$year'");
    $toko_tahunan = $q_toko_tahunan->fetch_assoc();
    
    // Query untuk user
    $q_user_tahunan = $conn->query("SELECT COUNT(*) AS total FROM users WHERE YEAR(tanggal_daftar) = '$year'");
    $user_tahunan = $q_user_tahunan->fetch_assoc();
    
    $data_tahunan['labels'][] = $year;
    $data_tahunan['perusahaan'][] = (int)$perusahaan_tahunan['total'];
    $data_tahunan['toko'][] = (int)$toko_tahunan['total'];
    $data_tahunan['user'][] = (int)$user_tahunan['total'];
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">  
    <title>SuperAdmin Dashboard - <?= htmlspecialchars($nama_user); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            margin: 100px auto 24px;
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

        /* Charts Section */
        .charts-section {
            margin-bottom: 32px;
        }

        .charts-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .charts-title {
            font-size: 20px;
            font-weight: 600;
            color: #333;
        }

        .chart-tabs {
            display: flex;
            background: #f5f5f5;
            border-radius: 8px;
            padding: 4px;
        }

        .chart-tab {
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s;
            border: none;
            background: transparent;
        }

        .chart-tab.active {
            background: white;
            color: #ee4d2d;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .chart-container {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            border: 1px solid #f0f0f0;
            margin-bottom: 20px;
        }

        .chart-wrapper {
            position: relative;
            height: 300px;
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
            
            .charts-header {
                flex-direction: column;
                gap: 16px;
                align-items: flex-start;
            }
            
            .chart-tabs {
                width: 100%;
                justify-content: space-between;
            }
            
            .chart-wrapper {
                height: 250px;
            }
        }

        /* Animation */
        .stat-card, .menu-section, .chart-container {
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
                    <a href="../login/index.php" style="color: white; text-decoration: none;">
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
                         <i class="fas fa-building"></i>
                    </div>
                    <div>
                        <div class="stat-title">Total Perusahaan</div>
                        <div class="stat-value"><?= $total_perusahaan ?></div>
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon green">
                        <i class="fas fa-store"></i>
                    </div>
                    <div>
                        <div class="stat-title">Total Toko Keseluruhan</div>
                        <div class="stat-value"><?= $total_toko ?></div>
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon blue">
                        <i class="fas fa-users"></i>
                    </div>
                    <div>
                        <div class="stat-title">Total User Keseluruhan</div>
                        <div class="stat-value"><?= $total_user ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Section -->
        <div class="charts-section">
            <div class="charts-header">
                <h2 class="charts-title">Statistik Pertumbuhan</h2>
                <div class="chart-tabs">
                    <button class="chart-tab active" data-period="harian">Harian</button>
                    <button class="chart-tab" data-period="mingguan">Mingguan</button>
                    <button class="chart-tab" data-period="bulanan">Bulanan</button>
                    <button class="chart-tab" data-period="tahunan">Tahunan</button>
                </div>
            </div>

            <div class="chart-container">
                <div class="chart-wrapper">
                    <canvas id="statsChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Menu Section -->
        <div class="menu-section">
            <div class="menu-header">
                <h2 class="menu-title">Menu Utama</h2>
            </div>
            <div class="menu-grid">
                <a href="kelola_perusahaan.php" class="menu-item">
                    <div class="menu-icon">
                        <i class="fas fa-building"></i>
                    </div>
                    <div class="menu-text">
                        <h4>Manajemen Perusahaan</h4>
                        <p>Kelola data perusahaan</p>
                    </div>
                </a>

                <a href="kelola_toko.php" class="menu-item">
                    <div class="menu-icon">
                        <i class="fas fa-store"></i>
                    </div>
                    <div class="menu-text">
                        <h4>Daftar Toko</h4>
                        <p>Lihat daftar toko</p>
                    </div>
                </a>
                
                <a href="kelola_user.php" class="menu-item">
                    <div class="menu-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="menu-text">
                        <h4>Manajemen User</h4>
                        <p>Kelola pengguna sistem</p>
                    </div>
                </a>
                
                <a href="setting_sistem.php" class="menu-item">
                    <div class="menu-icon">
                        <i class="fas fa-cogs"></i>
                    </div>
                    <div class="menu-text">
                        <h4>Pengaturan</h4>
                        <p>Keterangan Sistem</p>
                    </div>
                </a>

                <a href="monitoring_tenant.php" class="menu-item">
                    <div class="menu-icon">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                    <div class="menu-text">
                        <h4>Monitoring</h4>
                        <p>Monitoring semua tenant</p>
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
            <p>© <span id="year"></span> <i class="fas fa-shield-alt"></i> Hak Akses: Super Administrator</p>
            <script>
                const year = new Date().getFullYear();
                document.getElementById("year").textContent = year;
            </script>
        </div>
    </div>

    <script>
        // Data dari PHP
        const chartData = {
            harian: {
                labels: <?= json_encode($data_harian['labels']) ?>,
                datasets: [
                    {
                        label: 'Perusahaan',
                        data: <?= json_encode($data_harian['perusahaan']) ?>,
                        borderColor: '#ff8800',
                        backgroundColor: 'rgba(255, 136, 0, 0.1)',
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: 'Toko',
                        data: <?= json_encode($data_harian['toko']) ?>,
                        borderColor: '#52c41a',
                        backgroundColor: 'rgba(82, 196, 26, 0.1)',
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: 'User',
                        data: <?= json_encode($data_harian['user']) ?>,
                        borderColor: '#1890ff',
                        backgroundColor: 'rgba(24, 144, 255, 0.1)',
                        tension: 0.4,
                        fill: true
                    }
                ]
            },
            mingguan: {
                labels: <?= json_encode($data_mingguan['labels']) ?>,
                datasets: [
                    {
                        label: 'Perusahaan',
                        data: <?= json_encode($data_mingguan['perusahaan']) ?>,
                        borderColor: '#ff8800',
                        backgroundColor: 'rgba(255, 136, 0, 0.1)',
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: 'Toko',
                        data: <?= json_encode($data_mingguan['toko']) ?>,
                        borderColor: '#52c41a',
                        backgroundColor: 'rgba(82, 196, 26, 0.1)',
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: 'User',
                        data: <?= json_encode($data_mingguan['user']) ?>,
                        borderColor: '#1890ff',
                        backgroundColor: 'rgba(24, 144, 255, 0.1)',
                        tension: 0.4,
                        fill: true
                    }
                ]
            },
            bulanan: {
                labels: <?= json_encode($data_bulanan['labels']) ?>,
                datasets: [
                    {
                        label: 'Perusahaan',
                        data: <?= json_encode($data_bulanan['perusahaan']) ?>,
                        borderColor: '#ff8800',
                        backgroundColor: 'rgba(255, 136, 0, 0.1)',
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: 'Toko',
                        data: <?= json_encode($data_bulanan['toko']) ?>,
                        borderColor: '#52c41a',
                        backgroundColor: 'rgba(82, 196, 26, 0.1)',
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: 'User',
                        data: <?= json_encode($data_bulanan['user']) ?>,
                        borderColor: '#1890ff',
                        backgroundColor: 'rgba(24, 144, 255, 0.1)',
                        tension: 0.4,
                        fill: true
                    }
                ]
            },
            tahunan: {
                labels: <?= json_encode($data_tahunan['labels']) ?>,
                datasets: [
                    {
                        label: 'Perusahaan',
                        data: <?= json_encode($data_tahunan['perusahaan']) ?>,
                        borderColor: '#ff8800',
                        backgroundColor: 'rgba(255, 136, 0, 0.1)',
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: 'Toko',
                        data: <?= json_encode($data_tahunan['toko']) ?>,
                        borderColor: '#52c41a',
                        backgroundColor: 'rgba(82, 196, 26, 0.1)',
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: 'User',
                        data: <?= json_encode($data_tahunan['user']) ?>,
                        borderColor: '#1890ff',
                        backgroundColor: 'rgba(24, 144, 255, 0.1)',
                        tension: 0.4,
                        fill: true
                    }
                ]
            }
        };

        // Inisialisasi chart
        let statsChart = null;

        function initChart(period) {
            const ctx = document.getElementById('statsChart').getContext('2d');
            
            if (statsChart) {
                statsChart.destroy();
            }

            statsChart = new Chart(ctx, {
                type: 'line',
                data: chartData[period],
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                usePointStyle: true,
                                padding: 20
                            }
                        },
                        tooltip: {
                            mode: 'index',
                            intersect: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                drawBorder: false
                            },
                            ticks: {
                                precision: 0
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    },
                    interaction: {
                        mode: 'nearest',
                        axis: 'x',
                        intersect: false
                    }
                }
            });
        }

        // Tab functionality
        document.querySelectorAll('.chart-tab').forEach(tab => {
            tab.addEventListener('click', function() {
                // Update active tab
                document.querySelectorAll('.chart-tab').forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                
                // Update chart
                const period = this.getAttribute('data-period');
                initChart(period);
            });
        });

        // Initialize with daily data
        document.addEventListener('DOMContentLoaded', function() {
            initChart('harian');
        });
    </script>
</body>
</html>