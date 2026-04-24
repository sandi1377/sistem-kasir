<?php
session_start();
require_once "../config/koneksi.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim(mysqli_real_escape_string($conn, $_POST['username']));
    $password = $_POST['password'];

    // Ambil data user
    $sql  = "SELECT * FROM users WHERE username = '$username' LIMIT 1";
    $q    = mysqli_query($conn, $sql);
    $data = mysqli_fetch_assoc($q);

    if ($data) {
        if (password_verify($password, $data['pass'])) {
            $id_level      = (int)$data['id_level'];
            $id_toko       = (int)$data['id_toko'];
            $id_perusahaan = (int)$data['id_perusahaan'];

            // ==== Hanya lakukan pengecekan status jika BUKAN Superadmin ====
            if ($id_level !== 1) {

                // ==== CEK STATUS PERUSAHAAN ====
                $cekPerusahaan = mysqli_query($conn, "SELECT status FROM perusahaan WHERE id_perusahaan = '$id_perusahaan'");
                $statusPerusahaan = mysqli_fetch_assoc($cekPerusahaan)['status'] ?? 'nonaktif';
                if ($statusPerusahaan === 'nonaktif') {
                    $_SESSION['error'] = "Login gagal! Perusahaan Anda telah dinonaktifkan.";
                    header("Location: index.php");
                    exit;
                }

                // ==== CEK STATUS TOKO ====
                if (in_array($id_level, [2, 4])) { // Kasir dan Admin Cabang
                    $cekToko = mysqli_query($conn, "SELECT status FROM toko WHERE id_toko = '$id_toko'");
                    $statusToko = mysqli_fetch_assoc($cekToko)['status'] ?? 'nonaktif';
                    if ($statusToko === 'nonaktif') {
                        $_SESSION['error'] = "Login gagal! Toko Anda telah dinonaktifkan.";
                        header("Location: index.php");
                        exit;
                    }
                }

                // ==== CEK STATUS AKUN ADMIN PERUSAHAAN ====
                if (in_array($id_level, [2, 3, 4])) { // Kasir, Admin Perusahaan, Admin Cabang
                    $cekOwner = mysqli_query($conn, "
                        SELECT status 
                        FROM users 
                        WHERE id_perusahaan = '$id_perusahaan' AND id_level = 3 
                        LIMIT 1
                    ");
                    $statusOwner = mysqli_fetch_assoc($cekOwner)['status'] ?? 'nonaktif';
                    if ($statusOwner === 'nonaktif') {
                        $_SESSION['error'] = "Login gagal! Akun admin perusahaan Anda telah dinonaktifkan.";
                        header("Location: index.php");
                        exit;
                    }
                }

                // ==== CEK STATUS AKUN ADMIN CABANG ====
                if (in_array($id_level, [2, 4])) { // Kasir dan Admin Cabang
                    $cekAdminCabang = mysqli_query($conn, "
                        SELECT status 
                        FROM users 
                        WHERE id_toko = '$id_toko' AND id_level = 4 
                        LIMIT 1
                    ");
                    $statusAdminCabang = mysqli_fetch_assoc($cekAdminCabang)['status'] ?? 'nonaktif';
                    if ($statusAdminCabang === 'nonaktif') {
                        $_SESSION['error'] = "Login gagal! Akun admin cabang Anda telah dinonaktifkan.";
                        header("Location: index.php");
                        exit;
                    }
                }

                // ==== CEK STATUS AKUN KASIR ====
                if ($id_level === 2 && $data['status'] === 'nonaktif') {
                    $_SESSION['error'] = "Login gagal! Akun kasir Anda telah dinonaktifkan.";
                    header("Location: index.php");
                    exit;
                }
            }

            // ==== LOGIN BERHASIL (semua level, termasuk superadmin) ====
            $_SESSION['id_user']       = $data['id_user'];
            $_SESSION['nama_user']     = $data['nama_user'];
            $_SESSION['username']      = $data['username'];
            $_SESSION['id_level']      = $data['id_level'];
            $_SESSION['id_toko']       = $data['id_toko'];
            $_SESSION['id_perusahaan'] = $data['id_perusahaan'];

            header("Location: ../login/loading.php");
            exit;

        } else {
            $_SESSION['error'] = "Password salah!";
            header("Location: index.php");
            exit;
        }
    } else {
        $_SESSION['error'] = "Username tidak ditemukan!";
        header("Location: index.php");
        exit;
    }
} else {
    $_SESSION['error'] = "Akses tidak sah!";
    header("Location: index.php");
    exit;
}
