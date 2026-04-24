<?php
session_start();
include "../config/koneksi.php";

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Pembelian</title>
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
            margin: 40px auto;
            padding: 0 20px;
            text-align: center;
        }

        /* Page Title */
        .page-title {
            font-size: 32px;
            font-weight: 600;
            color: #333;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }

        .page-subtitle {
            font-size: 16px;
            color: #666;
            margin-bottom: 40px;
        }

        /* Menu Cards */
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 24px;
            margin-bottom: 40px;
        }

        .menu-card {
            background: white;
            border-radius: 16px;
            padding: 32px 24px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            border: 1px solid #f0f0f0;
            text-decoration: none;
            color: #333;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .menu-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, #ee4d2d, #ff6633);
        }

        .menu-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(0,0,0,0.15);
            color: #333;
        }

        .menu-card:hover .menu-icon {
            background: #ee4d2d;
            color: white;
            transform: scale(1.1);
        }

        .menu-icon {
            width: 72px;
            height: 72px;
            background: #f8f9fa;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: #ee4d2d;
            margin: 0 auto 20px;
            transition: all 0.3s;
        }

        .menu-title {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
        }

        .menu-description {
            font-size: 14px;
            color: #666;
            line-height: 1.5;
        }

        /* Back Button */
        .back-section {
            margin-top: 40px;
        }

        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            background: #6c757d;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s;
        }

        .btn-back:hover {
            background: #5a6268;
            color: white;
            transform: translateY(-1px);
        }

        /* Stats Section */
        .stats-section {
            margin-bottom: 40px;
        }

        .stats-grid {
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
        }

        .stat-value {
            font-size: 24px;
            font-weight: 600;
            color: #ee4d2d;
            margin-bottom: 4px;
        }

        .stat-label {
            font-size: 13px;
            color: #666;
            font-weight: 500;
        }

        /* Features Section */
        .features-section {
            background: white;
            border-radius: 16px;
            padding: 32px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            border: 1px solid #f0f0f0;
            margin-bottom: 32px;
        }

        .features-title {
            font-size: 20px;
            font-weight: 600;
            color: #333;
            margin-bottom: 20px;
            text-align: left;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 16px;
            text-align: left;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 0;
        }

        .feature-icon {
            width: 32px;
            height: 32px;
            background: #e8f5e9;
            color: #28a745;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
        }

        .feature-text {
            font-size: 14px;
            color: #555;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 12px;
            }

            .container {
                margin: 24px auto;
                padding: 0 16px;
            }

            .page-title {
                font-size: 24px;
                text-align: center;
            }

            .menu-grid {
                grid-template-columns: 1fr;
                gap: 16px;
            }

            .menu-card {
                padding: 24px 20px;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .features-section {
                padding: 24px 20px;
            }

            .features-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Animation */
        .menu-card {
            animation: fadeInUp 0.5s ease-out;
        }

        .menu-card:nth-child(2) {
            animation-delay: 0.1s;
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
                <i class="fas fa-chart-line"></i>
                Laporan Pembelian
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
        <h1 class="page-title">
            <i class="fas fa-file-alt"></i>
            Laporan Pembelian
        </h1>
        <p class="page-subtitle">Pilih jenis laporan pembelian yang ingin Anda lihat</p>

        <!-- Quick Stats -->
        <div class="stats-section">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value">2</div>
                    <div class="stat-label">Jenis Laporan</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">Real-time</div>
                    <div class="stat-label">Data Update</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">Cetak</div>
                    <div class="stat-label">Cetak Laporan</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">Lengkap</div>
                    <div class="stat-label">Detail Data</div>
                </div>
            </div>
        </div>

        <!-- Menu Options -->
        <div class="menu-grid">
            <a href="laporan_pembelian_global.php" class="menu-card">
                <div class="menu-icon">
                    <i class="fas fa-globe"></i>
                </div>
                <h3 class="menu-title">Laporan Global</h3>
                <p class="menu-description">
                    Lihat laporan pembelian dari seluruh toko dalam satu tampilan komprehensif
                </p>
            </a>

            <a href="laporan_pembelian_per_cabang.php" class="menu-card">
                <div class="menu-icon">
                    <i class="fas fa-store"></i>
                </div>
                <h3 class="menu-title">Laporan Per Cabang</h3>
                <p class="menu-description">
                    Analisis detail pembelian untuk masing-masing toko tertentu
                </p>
            </a>
        </div>

    </div>
</body>
</html>