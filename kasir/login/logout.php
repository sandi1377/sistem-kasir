<?php
session_start(); // <--- WAJIB, supaya PHP tahu session mana yang dihapus

session_unset();    // hapus semua variabel di session
session_destroy();  // hancurkan session di server
setcookie(session_name(), '', time() - 3600, '/'); // hapus cookie PHPSESSID di browser

header("Location: ../login/index.php"); // arahkan ke halaman login
exit;
?>