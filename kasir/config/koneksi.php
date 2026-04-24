<?php
$host = "localhost";   // biasanya default di XAMPP
$user = "root";        // username MySQL bawaan XAMPP
$pass = "";            // password default kosong, isi kalau kamu set
$db   = "db_kasir";    // pastikan nama database sesuai dengan yang kamu buat di phpMyAdmin

// buat koneksi
$conn = mysqli_connect($host, $user, $pass, $db);

// cek koneksi
if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>
