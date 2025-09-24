<?php
session_start();
require_once 'koneksi.php';

// Ambil parameter filter
$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-d');

// Query untuk mendapatkan daftar penjualan
$stmt = $conn->prepare("SELECT s.id, s.invoice_no, s.total_amount, s.total_items, s.pembayaran_method, s.created_at, c.nama as customer_nama 
                        FROM sales s 
                        LEFT JOIN customers c ON s.customer_id = c.id 
                        WHERE DATE(s.created_at) BETWEEN ? AND ?
                        ORDER BY s.created_at DESC");
$stmt->bind_param("ss", $date_from, $date_to);
$stmt->execute();
$result = $stmt->get_result();
$sales = $result->fetch_all(MYSQLI_ASSOC);

// Cek apakah ada request untuk export CSV
if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    // Set header untuk download CSV
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=penjualan_' . $date_from . '_to_' . $date_to . '.csv');
    
    // Buat file CSV
    $output = fopen('php://output', 'w');
    
    // Header CSV
    fputcsv($output, ['No. Invoice', 'Pelanggan', 'Total Item', 'Total Amount', 'Metode Pembayaran', 'Tanggal']);
    
    // Data CSV
    foreach ($sales as $sale) {
        fputcsv($output, [
            $sale['invoice_no'],
            $sale['customer_nama'] ?? 'Umum',
            $sale['total_items'],
            $sale['total_amount'],
            $sale['pembayaran_method'],
            date('d/m/Y H:i', strtotime($sale['created_at']))
        ]);
    }
    
    fclose($output);
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Penjualan</title>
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
        .filter-form {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .table-responsive {
            border-radius: 5px;
        }
        @media (max-width: 768px) {
            .filter-form .row > div {
                margin-bottom: 10px;
            }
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
                    <p class="text-muted">Selamat datang, <?php echo $_SESSION['admin_nama'] ?? 'Admin'; ?></p>
                </div>
                <nav class="nav flex-column">
                    <a class="nav-link" href="admin_dashboard.php">
                        <i class="bi bi-speedometer2 me-2"></i> Dashboard
                    </a>
                    <a class="nav-link" href="products.php">
                        <i class="bi bi-box-seam me-2"></i> Produk
                    </a>
                    <a class="nav-link" href="pos.php">
                        <i class="bi bi-cart me-2"></i> Kasir/POS
                    </a>
                    <a class="nav-link active" href="sales_list.php">
                        <i class="bi bi-receipt me-2"></i> Daftar Penjualan
                    </a>
                    <?php if (isset($_SESSION['admin_id'])): ?>
                        <a class="nav-link" href="logout.php">
                            <i class="bi bi-box-arrow-right me-2"></i> Logout
                        </a>
                    <?php else: ?>
                        <a class="nav-link" href="index.php">
                            <i class="bi bi-box-arrow-in-right me-2"></i> Login Admin
                        </a>
                    <?php endif; ?>
                </nav>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Daftar Penjualan</h2>
                    <a href="pos.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle me-1"></i> Transaksi Baru
                    </a>
                </div>
                
                <!-- Filter Form -->
                <div class="filter-form">
                    <form method="get" action="">
                        <div class="row">
                            <div class="col-md-4">
                                <label for="date_from" class="form-label">Dari Tanggal</label>
                                <input type="date" class="form-control" id="date_from" name="date_from" value="<?php echo $date_from; ?>">
                            </div>
                            <div class="col-md-4">
                                <label for="date_to" class="form-label">Sampai Tanggal</label>
                                <input type="date" class="form-control" id="date_to" name="date_to" value="<?php echo $date_to; ?>">
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">Filter</button>
                                <a href="?export=csv&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>" class="btn btn-success">
                                    <i class="bi bi-download me-1"></i> Export CSV
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- Sales Table -->
                <div class="card">
                    <div class="card-header">
                        Daftar Penjualan
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>No. Invoice</th>
                                        <th>Pelanggan</th>
                                        <th>Total Item</th>
                                        <th>Total Amount</th>
                                        <th>Metode Pembayaran</th>
                                        <th>Tanggal</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($sales) > 0): ?>
                                        <?php foreach ($sales as $sale): ?>
                                            <tr>
                                                <td><?php echo $sale['invoice_no']; ?></td>
                                                <td><?php echo $sale['customer_nama'] ?? 'Umum'; ?></td>
                                                <td><?php echo $sale['total_items']; ?></td>
                                                <td>Rp <?php echo number_format($sale['total_amount'], 0, ',', '.'); ?></td>
                                                <td><?php echo ucfirst($sale['pembayaran_method']); ?></td>
                                                <td><?php echo date('d/m/Y H:i', strtotime($sale['created_at'])); ?></td>
                                                <td>
                                                    <a href="sale_detail.php?id=<?php echo $sale['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-eye"></i> Detail
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center">Tidak ada data penjualan untuk periode ini</td>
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