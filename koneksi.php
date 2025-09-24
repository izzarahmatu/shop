<?php
// Koneksi ke database MySQL di XAMPP
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "penjualan_db";

// Buat koneksi
$conn = new mysqli($host, $user, $pass, $dbname);

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Set charset ke utf8mb4
$conn->set_charset("utf8mb4");

// Fungsi untuk membersihkan input
function clean_input($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $conn->real_escape_string($data);
}

// Fungsi untuk membuat nomor invoice unik
function generate_invoice_no() {
    $date = date('Ymd');
    $random = mt_rand(1000, 9999);
    return "INV-" . $date . "-" . $random;
}
?>