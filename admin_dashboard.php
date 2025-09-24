<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

require_once 'koneksi.php';

// Hitung total penjualan hari ini
$tanggal_hari_ini = date('Y-m-d');
$stmt = $conn->prepare("SELECT COUNT(*) as total_transaksi, SUM(total_amount) as total_pendapatan FROM sales WHERE DATE(created_at) = ?");
$stmt->bind_param("s", $tanggal_hari_ini);
$stmt->execute();
$result = $stmt->get_result();
$penjualan_hari_ini = $result->fetch_assoc();

// Hitung jumlah produk dengan stok rendah
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM products WHERE stok <= 5");
$stmt->execute();
$result = $stmt->get_result();
$stok_rendah = $result->fetch_assoc();

// Ambil 5 transaksi terakhir
$stmt = $conn->prepare("SELECT s.id, s.invoice_no, s.total_amount, s.created_at, c.nama as customer_nama 
                        FROM sales s 
                        LEFT JOIN customers c ON s.customer_id = c.id 
                        ORDER BY s.created_at DESC LIMIT 5");
$stmt->execute();
$result = $stmt->get_result();
$transaksi_terakhir = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .sidebar {
            min-height: 100vh;
            background-color: #343a40;
            color: white;
        }
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 5px;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            color: white;
            background-color: rgba(255, 255, 255, 0.1);
        }
        .content {
            padding: 20px;
        }
        .card {
            margin-bottom: 20px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.05);
        }
        .card-header {
            background-color: #f8f9fa;
            border-bottom: 1px solid rgba(0, 0, 0, 0.125);
            font-weight: 600;
        }
        .stat-card {
            border-left: 4px solid;
        }
        .stat-card.primary {
            border-left-color: #0d6efd;
        }
        .stat-card.success {
            border-left-color: #198754;
        }
        .stat-card.warning {
            border-left-color: #ffc107;
        }
        .stat-card.info {
            border-left-color: #0dcaf0;
        }
        .table-responsive {
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar p-0">
                <div class="p-3">
                    <h4>Dashboard</h4>
                    <p class="text-muted">Selamat datang, <?php echo $_SESSION['admin_nama']; ?></p>
                </div>
                <nav class="nav flex-column">
                    <a class="nav-link active" href="admin_dashboard.php">
                        <i class="bi bi-speedometer2 me-2"></i> Dashboard
                    </a>
                    <a class="nav-link" href="products.php">
                        <i class="bi bi-box-seam me-2"></i> Produk
                    </a>
                    <a class="nav-link" href="pos.php">
                        <i class="bi bi-cart me-2"></i> Kasir/POS
                    </a>
                    <a class="nav-link" href="sales_list.php">
                        <i class="bi bi-receipt me-2"></i> Daftar Penjualan
                    </a>
                    <a class="nav-link" href="logout.php">
                        <i class="bi bi-box-arrow-right me-2"></i> Logout
                    </a>
                </nav>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 content">
                <h2 class="mb-4">Dashboard</h2>
                
                <!-- Stat Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card stat-card primary">
                            <div class="card-body">
                                <h5 class="card-title">Transaksi Hari Ini</h5>
                                <h2><?php echo $penjualan_hari_ini['total_transaksi'] ?? 0; ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card success">
                            <div class="card-body">
                                <h5 class="card-title">Pendapatan Hari Ini</h5>
                                <h2>Rp <?php echo number_format($penjualan_hari_ini['total_pendapatan'] ?? 0, 0, ',', '.'); ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card warning">
                            <div class="card-body">
                                <h5 class="card-title">Stok Rendah</h5>
                                <h2><?php echo $stok_rendah['total']; ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card info">
                            <div class="card-body">
                                <h5 class="card-title">Total Produk</h5>
                                <h2>
                                    <?php 
                                    $result = $conn->query("SELECT COUNT(*) as total FROM products");
                                    $total_produk = $result->fetch_assoc();
                                    echo $total_produk['total'];
                                    ?>
                                </h2>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Transaksi Terakhir -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>Transaksi Terakhir</span>
                        <a href="sales_list.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>No. Invoice</th>
                                        <th>Pelanggan</th>
                                        <th>Total</th>
                                        <th>Tanggal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($transaksi_terakhir) > 0): ?>
                                        <?php foreach ($transaksi_terakhir as $transaksi): ?>
                                            <tr>
                                                <td><?php echo $transaksi['invoice_no']; ?></td>
                                                <td><?php echo $transaksi['customer_nama'] ?? 'Umum'; ?></td>
                                                <td>Rp <?php echo number_format($transaksi['total_amount'], 0, ',', '.'); ?></td>
                                                <td><?php echo date('d/m/Y H:i', strtotime($transaksi['created_at'])); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="text-center">Belum ada transaksi</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>