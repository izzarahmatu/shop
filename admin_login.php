<?php
session_start();
require_once 'koneksi.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = clean_input($_POST['email']);
    $password = $_POST['password'];
    
    // Query untuk mencari admin berdasarkan email
    $stmt = $conn->prepare("SELECT id, nama, password_hash FROM admins WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $admin = $result->fetch_assoc();
        
        // Verifikasi password
        if (password_verify($password, $admin['password_hash'])) {
            // Set session
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_nama'] = $admin['nama'];
            
            // Redirect ke dashboard
            header("Location: admin_dashboard.php");
            exit();
        }
    }
    
    // Jika login gagal
    header("Location: index.php?error=1");
    exit();
}
?>