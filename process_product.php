<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

require_once 'koneksi.php';

// Cek aksi yang diminta
$action = $_GET['action'] ?? 'save';

if ($action == 'delete') {
    // Hapus produk
    $id = $_GET['id'];
    
    // Ambil data produk untuk mendapatkan path gambar
    $stmt = $conn->prepare("SELECT gambar_path FROM products WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $product = $result->fetch_assoc();
        
        // Hapus file gambar jika ada
        if (!empty($product['gambar_path']) && file_exists($product['gambar_path'])) {
            unlink($product['gambar_path']);
        }
        
        // Hapus produk dari database
        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "Produk berhasil dihapus";
        } else {
            $_SESSION['error'] = "Gagal menghapus produk";
        }
    }
    
    header("Location: products.php");
    exit();
} else {
    // Simpan atau update produk
    $id = $_POST['id'] ?? null;
    $sku = clean_input($_POST['sku']);
    $nama = clean_input($_POST['nama']);
    $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $deskripsi = clean_input($_POST['deskripsi']);
    $harga_jual = (float)$_POST['harga_jual'];
    $harga_beli = !empty($_POST['harga_beli']) ? (float)$_POST['harga_beli'] : null;
    $stok = (int)$_POST['stok'];
    
    // Proses upload gambar
    $gambar_path = '';
    $upload_error = '';
    
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        // Cek tipe file
        if (!in_array($_FILES['gambar']['type'], $allowed_types)) {
            $upload_error = "Hanya file JPG/PNG yang diperbolehkan";
        }
        
        // Cek ukuran file
        if ($_FILES['gambar']['size'] > $max_size) {
            $upload_error = "Ukuran file maksimal 2MB";
        }
        
        if (empty($upload_error)) {
            // Buat folder uploads jika belum ada
            $upload_dir = 'uploads/products/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Generate nama file unik
            $file_ext = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
            $file_name = uniqid() . '.' . $file_ext;
            $file_path = $upload_dir . $file_name;
            
            // Upload file
            if (move_uploaded_file($_FILES['gambar']['tmp_name'], $file_path)) {
                $gambar_path = $file_path;
            } else {
                $upload_error = "Gagal mengupload gambar";
            }
        }
    }
    
    if (!empty($upload_error)) {
        $_SESSION['error'] = $upload_error;
        header("Location: product_form.php" . ($id ? "?id=$id" : ""));
        exit();
    }
    
    if ($id) {
        // Update produk
        $sql = "UPDATE products SET sku = ?, nama = ?, category_id = ?, deskripsi = ?, harga_jual = ?, harga_beli = ?, stok = ?";
        $params = [$sku, $nama, $category_id, $deskripsi, $harga_jual, $harga_beli, $stok];
        $types = "ssisdii";
        
        // Jika ada gambar baru
        if (!empty($gambar_path)) {
            $sql .= ", gambar_path = ?";
            $params[] = $gambar_path;
            $types .= "s";
        }
        
        $sql .= " WHERE id = ?";
        $params[] = $id;
        $types .= "i";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "Produk berhasil diperbarui";
        } else {
            $_SESSION['error'] = "Gagal memperbarui produk";
        }
    } else {
        // Cek SKU unik
        $stmt = $conn->prepare("SELECT id FROM products WHERE sku = ?");
        $stmt->bind_param("s", $sku);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $_SESSION['error'] = "SKU sudah digunakan";
            header("Location: product_form.php");
            exit();
        }
        
        // Tambah produk baru
        $stmt = $conn->prepare("INSERT INTO products (sku, nama, category_id, deskripsi, harga_jual, harga_beli, stok, gambar_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssisdids", $sku, $nama, $category_id, $deskripsi, $harga_jual, $harga_beli, $stok, $gambar_path);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = "Produk berhasil ditambahkan";
        } else {
            $_SESSION['error'] = "Gagal menambah produk";
        }
    }
    
    header("Location: products.php");
    exit();
}
?>