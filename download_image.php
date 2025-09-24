<?php
require_once 'koneksi.php';

// Ambil parameter gambar
$image_path = $_GET['path'] ?? '';

// Validasi path gambar
if (empty($image_path) || !file_exists($image_path)) {
    header("HTTP/1.0 404 Not Found");
    exit;
}

// Cek apakah path dimulai dengan 'uploads/' untuk keamanan
if (strpos($image_path, 'uploads/') !== 0) {
    header("HTTP/1.0 403 Forbidden");
    exit;
}

// Ambil info file
$image_info = getimagesize($image_path);
if (!$image_info) {
    header("HTTP/1.0 404 Not Found");
    exit;
}

// Set header untuk menampilkan gambar
header('Content-Type: ' . $image_info['mime']);
header('Content-Length: ' . filesize($image_path));
header('Cache-Control: public, max-age=86400');

// Tampilkan gambar
readfile($image_path);
exit;
?>