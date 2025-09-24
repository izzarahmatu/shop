<?php
session_start();
require_once 'koneksi.php';

// Cek jika form disubmit
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Ambil data dari form
    $invoice_no = clean_input($_POST['invoice_no']);
    $customer_id = !empty($_POST['customer_id']) ? (int)$_POST['customer_id'] : null;
    $pembayaran_method = clean_input($_POST['pembayaran_method']);
    $cart_data = json_decode($_POST['cart_data'], true);
    
    // Validasi data
    if (empty($cart_data) || !is_array($cart_data)) {
        $_SESSION['error'] = "Data keranjang tidak valid";
        header("Location: pos.php");
        exit();
    }
    
    // Mulai transaksi
    $conn->begin_transaction();
    
    try {
        // Hitung total amount dan items
        $total_amount = 0;
        $total_items = 0;
        
        foreach ($cart_data as $item) {
            $subtotal = $item['price'] * $item['qty'];
            $total_amount += $subtotal;
            $total_items += $item['qty'];
        }
        
        // Insert ke tabel sales
        $stmt = $conn->prepare("INSERT INTO sales (invoice_no, customer_id, total_amount, total_items, pembayaran_method) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sidis", $invoice_no, $customer_id, $total_amount, $total_items, $pembayaran_method);
        $stmt->execute();
        
        // Ambil ID penjualan yang baru dimasukkan
        $sale_id = $conn->insert_id;
        
        // Insert ke tabel sale_items dan update stok produk
        foreach ($cart_data as $item) {
            $product_id = $item['id'];
            $qty = $item['qty'];
            $price = $item['price'];
            $subtotal = $price * $qty;
            
            // Insert ke sale_items
            $stmt = $conn->prepare("INSERT INTO sale_items (sale_id, product_id, qty, price, subtotal) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iiidd", $sale_id, $product_id, $qty, $price, $subtotal);
            $stmt->execute();
            
            // Update stok produk
            $stmt = $conn->prepare("UPDATE products SET stok = stok - ? WHERE id = ? AND stok >= ?");
            $stmt->bind_param("iii", $qty, $product_id, $qty);
            $stmt->execute();
            
            // Cek apakah update stok berhasil
            if ($stmt->affected_rows == 0) {
                throw new Exception("Stok tidak mencukupi untuk produk ID: $product_id");
            }
        }
        
        // Commit transaksi
        $conn->commit();
        
        // Set session success
        $_SESSION['success'] = "Transaksi berhasil diproses dengan invoice: $invoice_no";
        
        // Redirect ke halaman daftar penjualan
        header("Location: sales_list.php");
        exit();
        
    } catch (Exception $e) {
        // Rollback transaksi jika ada error
        $conn->rollback();
        
        // Set session error
        $_SESSION['error'] = "Gagal memproses transaksi: " . $e->getMessage();
        
        // Redirect kembali ke halaman kasir
        header("Location: pos.php");
        exit();
    }
} else {
    // Jika bukan POST request
    header("Location: pos.php");
    exit();
}
?>