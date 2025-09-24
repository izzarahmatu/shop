<?php
session_start();
require_once 'koneksi.php';

// Ambil ID penjualan dari URL
if (!isset($_GET['id'])) {
    header("Location: sales_list.php");
    exit();
}

$sale_id = $_GET['id'];

// Ambil data penjualan
$stmt = $conn->prepare("SELECT s.*, c.nama as customer_nama, c.email, c.telepon, c.alamat 
                        FROM sales s 
                        LEFT JOIN customers c ON s.customer_id = c.id 
                        WHERE s.id = ?");
$stmt->bind_param("i", $sale_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows != 1) {
    header("Location: sales_list.php");
    exit();
}

$sale = $result->fetch_assoc();

// Ambil detail item penjualan
$stmt = $conn->prepare("SELECT si.*, p.nama as product_name, p.sku 
                        FROM sale_items si 
                        JOIN products p ON si.product_id = p.id 
                        WHERE si.sale_id = ?");
$stmt->bind_param("i", $sale_id);
$stmt->execute();
$result = $stmt->get_result();
$sale_items = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Penjualan</title>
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
        .invoice-header {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .invoice-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 5px;
        }
        .invoice-info {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
        }
        .invoice-info div {
            margin-bottom: 10px;
        }
        .invoice-info strong {
            display: block;
            margin-bottom: 3px;
        }
        .table-responsive {
            border-radius: 5px;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        .summary-row.total {
            font-weight: 600;
            font-size: 1.1rem;
            border-top: 1px solid #dee2e6;
            padding-top: 8px;
            margin-top: 8px;
        }
        .btn-print {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 100;
        }
        @media print {
            .sidebar, .btn-print, .no-print {
                display: none !important;
            }
            .col-md-9 {
                flex: 0 0 100%;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar p-0 no-print">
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
                <div class="d-flex justify-content-between align-items-center mb-4 no-print">
                    <h2>Detail Penjualan</h2>
                    <a href="sales_list.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1"></i> Kembali
                    </a>
                </div>
                
                <!-- Invoice Header -->
                <div class="invoice-header">
                    <div class="invoice-title">Invoice <?php echo $sale['invoice_no']; ?></div>
                    <div class="invoice-info">
                        <div>
                            <strong>Tanggal</strong>
                            <?php echo date('d/m/Y H:i', strtotime($sale['created_at'])); ?>
                        </div>
                        <div>
                            <strong>Metode Pembayaran</strong>
                            <?php echo ucfirst($sale['pembayaran_method']); ?>
                        </div>
                        <div>
                            <strong>Status</strong>
                            <span class="badge bg-success">Lunas</span>
                        </div>
                    </div>
                </div>
                
                <!-- Customer Info -->
                <div class="card mb-4">
                    <div class="card-header">
                        Informasi Pelanggan
                    </div>
                    <div class="card-body">
                        <?php if ($sale['customer_nama']): ?>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Nama:</strong> <?php echo $sale['customer_nama']; ?></p>
                                    <p><strong>Email:</strong> <?php echo $sale['email'] ?? '-'; ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Telepon:</strong> <?php echo $sale['telepon'] ?? '-'; ?></p>
                                    <p><strong>Alamat:</strong> <?php echo $sale['alamat'] ?? '-'; ?></p>
                                </div>
                            </div>
                        <?php else: ?>
                            <p>Pelanggan Umum</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Sale Items -->
                <div class="card">
                    <div class="card-header">
                        Item Pembelian
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>SKU</th>
                                        <th>Produk</th>
                                        <th>Harga</th>
                                        <th>Qty</th>
                                        <th>Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($sale_items as $item): ?>
                                        <tr>
                                            <td><?php echo $item['sku']; ?></td>
                                            <td><?php echo $item['product_name']; ?></td>
                                            <td>Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></td>
                                            <td><?php echo $item['qty']; ?></td>
                                            <td>Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="mt-4">
                            <div class="summary-row">
                                <span>Total Item:</span>
                                <span><?php echo $sale['total_items']; ?></span>
                            </div>
                            <div class="summary-row total">
                                <span>Total Pembayaran:</span>
                                <span>Rp <?php echo number_format($sale['total_amount'], 0, ',', '.'); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <button class="btn btn-primary btn-print no-print" onclick="window.print()">
        <i class="bi bi-printer me-1"></i> Cetak
    </button>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>