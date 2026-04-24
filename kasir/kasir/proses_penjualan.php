<?php
session_start();
include "../config/koneksi.php";

if(!isset($_SESSION['id_user']) || $_SESSION['id_level'] != 2){
    header("Location: ../login.php");
    exit;
}

if(isset($_POST['id_barang'], $_POST['qty'])){
    $id_user   = $_SESSION['id_user'];
    $id_toko   = $_SESSION['id_toko'];
    $id_barang = (int)$_POST['id_barang'];
    $qty       = (int)$_POST['qty'];

    // Ambil harga dan stok barang
    $barang = $conn->query("SELECT harga_jual, stok FROM barang WHERE id_barang=$id_barang")->fetch_assoc();

    if($barang && $qty <= $barang['stok']){
        // Hitung total harga tanpa diskon
        $total_harga = $barang['harga_jual'] * $qty;

        // Simpan transaksi utama di penjualan
        $conn->query("INSERT INTO penjualan (id_user, id_toko, tgl_jual, jam, Total) 
                      VALUES ($id_user, $id_toko, NOW(), NOW(), $total_harga)");

        // Ambil id transaksi baru
        $idpenjualan = $conn->insert_id;

        // Simpan detail barang di penjualan_detail tanpa kolom diskon
        $conn->query("INSERT INTO penjualan_detail 
            (penjualan_id, barang_id, qty, harga_jual) 
            VALUES ($idpenjualan, $id_barang, $qty, {$barang['harga_jual']})");

        // Kurangi stok barang
        $new_stok = $barang['stok'] - $qty;
        $conn->query("UPDATE barang SET stok=$new_stok WHERE id_barang=$id_barang");

        header("Location: dashboard_kasir.php");
        exit;
    } else {
        echo "Stok tidak cukup!";
    }
} else {
    header("Location: dashboard_kasir.php");
    exit;
}
?>