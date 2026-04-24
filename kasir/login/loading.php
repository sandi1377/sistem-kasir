<?php
session_start();
include "../config/koneksi.php";

// Cek apakah user sudah login
if (!isset($_SESSION['id_user']) || $_SESSION['id_user'] <= 0) {
    header("Location: index.php");
    exit;
}

// Ambil level user dari database
$id_user = $_SESSION['id_user'];
$query = "
    SELECT l.nama_level 
    FROM users u
    JOIN level l ON u.id_level = l.id_level
    WHERE u.id_user = '$id_user'
";
$result = mysqli_query($conn, $query);
$row = mysqli_fetch_assoc($result);

// Jika tidak ketemu, beri nilai default
$nama_level = $row ? $row['nama_level'] : 'User';

// Simpan level ke session (supaya bisa dipakai di auth.php)
$_SESSION['nama_level'] = $nama_level;

// Set waktu loading (2,5 detik)
$loading_duration = 2500; // dalam milidetik

function getRedirectUrl($levelId) {
    switch ($levelId) {
        case 1:
            return "../master_admin/dashboard_Admin.php";
        case 2:
            return "../kasir/dashboard_kasir.php";
        case 3:
            return "../admin_perusahaan/dashboard_admin_perusahaan.php";
        case 4:
            return "../admin_cabang/dashboard_admin_cabang.php";
        default:
            return "index.php";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loading | Dashboard</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Roboto', sans-serif;
            background: linear-gradient(135deg, #ee4d2d, #ff6633);
            color: white;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            overflow: hidden;
        }

        .loading-container {
            text-align: center;
            animation: fadeInUp 0.8s ease-out;
        }

        .loading-logo {
            margin-bottom: 30px;
        }

        .logo-icon {
            background: white;
            color: #ee4d2d;
            width: 80px;
            height: 80px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 36px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            animation: bounce 2s infinite;
        }

        .logo-text {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 10px;
            text-shadow: 0 2px 8px rgba(0,0,0,0.2);
        }

        .logo-subtext {
            font-size: 16px;
            opacity: 0.9;
            margin-bottom: 40px;
        }

        /* Loading Animation */
        .loading-bar-container {
            width: 300px;
            height: 6px;
            background: rgba(255,255,255,0.3);
            border-radius: 10px;
            margin: 0 auto;
            overflow: hidden;
            position: relative;
        }

        .loading-bar {
            width: 0%;
            height: 100%;
            background: white;
            border-radius: 10px;
            animation: loading 3s ease-in-out forwards;
            box-shadow: 0 0 10px rgba(255,255,255,0.5);
        }

        .loading-text {
            margin-top: 20px;
            font-size: 14px;
            opacity: 0.8;
            animation: pulse 1.5s infinite;
        }

        .loading-dots {
            display: inline-block;
            animation: dots 1.5s infinite;
        }

        .user-info {
            margin-top: 30px;
            padding: 15px;
            background: rgba(255,255,255,0.1);
            border-radius: 15px;
            backdrop-filter: blur(10px);
            display: inline-block;
        }

        .user-avatar {
            background: white;
            color: #ee4d2d;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-weight: 600;
            font-size: 16px;
        }

        /* Animations */
        @keyframes loading {
            0% { width: 0%; }
            20% { width: 25%; }
            40% { width: 50%; }
            60% { width: 75%; }
            80% { width: 90%; }
            100% { width: 100%; }
        }

        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {
                transform: translateY(0);
            }
            40% {
                transform: translateY(-10px);
            }
            60% {
                transform: translateY(-5px);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes pulse {
            0%, 100% { opacity: 0.6; }
            50% { opacity: 1; }
        }

        @keyframes dots {
            0%, 20% { content: "."; }
            40% { content: ".."; }
            60%, 100% { content: "..."; }
        }

        /* Progress Percentage */
        .progress-text {
            position: absolute;
            top: -25px;
            right: 0;
            font-size: 12px;
            font-weight: 600;
        }

        /* Responsive */
        @media (max-width: 480px) {
            .loading-container {
                padding: 0 20px;
            }
            
            .logo-icon {
                width: 60px;
                height: 60px;
                font-size: 28px;
            }
            
            .logo-text {
                font-size: 24px;
            }
            
            .loading-bar-container {
                width: 250px;
            }
        }
    </style>
</head>
<body>
    <div class="loading-container">
        <div class="loading-logo">
            <div class="logo-icon">
                <i class="fas fa-user-shield"></i>
            </div>
            <!-- tampilkan nama level -->
            <div class="logo-text"><?= htmlspecialchars($nama_level); ?></div>
            <div class="logo-subtext">Memuat Dashboard...</div>
        </div>

        <div class="loading-bar-container">
            <div class="loading-bar" id="loadingBar">
                <div class="progress-text" id="progressText">0%</div>
            </div>
        </div>

        <div class="loading-text">
            Menyiapkan sistem<span class="loading-dots">...</span>
        </div>

        <?php if(isset($_SESSION['nama_user'])): ?>
        <div class="user-info">
            <div class="user-avatar">
                <?= strtoupper(substr($_SESSION['nama_user'], 0, 1)); ?>
            </div>
            <div>Halo, <?= htmlspecialchars($_SESSION['nama_user']); ?>!</div>
        </div>
        <?php endif; ?>
    </div>

    <script>
        // Update progress bar
        const loadingBar = document.getElementById('loadingBar');
        const progressText = document.getElementById('progressText');
        let progress = 0;
        
        const interval = setInterval(() => {
            progress += 1;
            loadingBar.style.width = progress + '%';
            progressText.textContent = progress + '%';
            
            if (progress >= 100) {
                clearInterval(interval);
                // Redirect setelah loading selesai
                setTimeout(() => {
                    window.location.href = "<?= getRedirectUrl($_SESSION['id_level']); ?>";
                }, 500);
            }
        }, 30);

        // Fallback redirect setelah 3 detik
        setTimeout(() => {
            window.location.href = "<?= getRedirectUrl($_SESSION['id_level']); ?>";
        }, 3000);
    </script>
</body>
</html>