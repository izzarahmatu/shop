<?php
session_start();
require_once 'koneksi.php';

// Ambil semua produk
$stmt = $conn->prepare("SELECT p.*, c.nama as category_nama FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.nama");
$stmt->execute();
$result = $stmt->get_result();
$products = $result->fetch_all(MYSQLI_ASSOC);

// Ambil semua pelanggan
$stmt = $conn->prepare("SELECT * FROM customers ORDER BY nama");
$stmt->execute();
$result = $stmt->get_result();
$customers = $result->fetch_all(MYSQLI_ASSOC);

// Generate invoice number
$invoice_no = generate_invoice_no();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kasir/POS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .navbar {
            background-color: #343a40;
        }
        .card {
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
        }
        .card-header {
            background-color: #f8f9fa;
            border-bottom: 1px solid rgba(0, 0, 0, 0.125);
            font-weight: 600;
        }
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
        }
        .product-card {
            background-color: white;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 10px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .product-card:hover {
            border-color: #0d6efd;
            box-shadow: 0 0 5px rgba(13, 110, 253, 0.25);
        }
        .product-img {
            width: 100%;
            height: 100px;
            object-fit: cover;
            border-radius: 5px;
            margin-bottom: 8px;
        }
        .product-name {
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .product-price {
            font-size: 0.85rem;
            color: #dc3545;
            font-weight: 500;
        }
        .product-stock {
            font-size: 0.75rem;
            color: #6c757d;
        }
        .cart-table {
            font-size: 0.9rem;
        }
        .cart-table th, .cart-table td {
            padding: 0.75rem 0.5rem;
        }
        .search-box {
            position: relative;
        }
        .search-box .search-results {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #ced4da;
            border-top: none;
            border-radius: 0 0 5px 5px;
            max-height: 200px;
            overflow-y: auto;
            z-index: 10;
            display: none;
        }
        .search-result-item {
            padding: 8px 12px;
            cursor: pointer;
            border-bottom: 1px solid #f1f1f1;
        }
        .search-result-item:hover {
            background-color: #f8f9fa;
        }
        .search-result-item:last-child {
            border-bottom: none;
        }
        .empty-cart {
            text-align: center;
            padding: 40px 20px;
            color: #6c757d;
        }
        .empty-cart i {
            font-size: 3rem;
            margin-bottom: 15px;
        }
        .summary-card {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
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
        .btn-checkout {
            width: 100%;
            padding: 12px;
            font-weight: 600;
        }
        @media (max-width: 768px) {
            .product-grid {
                grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            }
            .cart-table {
                font-size: 0.8rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-dark">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h1">
                <i class="bi bi-cart3 me-2"></i> Kasir/POS
            </span>
            <div>
                <?php if (isset($_SESSION['admin_id'])): ?>
                    <a href="admin_dashboard.php" class="btn btn-outline-light btn-sm">
                        <i class="bi bi-speedometer2 me-1"></i> Dashboard
                    </a>
                    <a href="logout.php" class="btn btn-outline-light btn-sm ms-2">
                        <i class="bi bi-box-arrow-right me-1"></i> Logout
                    </a>
                <?php else: ?>
                    <a href="index.php" class="btn btn-outline-light btn-sm">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Login Admin
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <div class="row">
            <!-- Produk Katalog -->
            <div class="col-lg-8 mb-4">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>Daftar Produk</span>
                        <div class="search-box">
                            <input type="text" class="form-control form-control-sm" id="product-search" placeholder="Cari produk...">
                            <div class="search-results" id="search-results"></div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="product-grid" id="product-grid">
                            <?php foreach ($products as $product): ?>
                                <div class="product-card" data-id="<?php echo $product['id']; ?>" data-name="<?php echo $product['nama']; ?>" data-price="<?php echo $product['harga_jual']; ?>" data-stock="<?php echo $product['stok']; ?>">
                                    <?php if ($product['gambar_path']): ?>
                                        <img src="<?php echo $product['gambar_path']; ?>" alt="<?php echo $product['nama']; ?>" class="product-img">
                                    <?php else: ?>
                                        <div class="product-img bg-light d-flex align-items-center justify-content-center">
                                            <i class="bi bi-image text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div class="product-name"><?php echo $product['nama']; ?></div>
                                    <div class="product-price">Rp <?php echo number_format($product['harga_jual'], 0, ',', '.'); ?></div>
                                    <div class="product-stock">Stok: <?php echo $product['stok']; ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Keranjang Belanja -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        Keranjang Belanja
                    </div>
                    <div class="card-body">
                        <div id="cart-container">
                            <div class="empty-cart">
                                <i class="bi bi-cart-x"></i>
                                <p>Keranjang masih kosong</p>
                                <p class="small">Klik produk untuk menambahkan</p>
                            </div>
                        </div>
                        
                        <div id="cart-summary" style="display: none;">
                            <div class="summary-card">
                                <div class="summary-row">
                                    <span>Subtotal:</span>
                                    <span id="subtotal">Rp 0</span>
                                </div>
                                <div class="summary-row total">
                                    <span>Total:</span>
                                    <span id="total">Rp 0</span>
                                </div>
                            </div>
                            
                            <form id="checkout-form" method="post" action="process_sale.php">
                                <input type="hidden" id="invoice_no" name="invoice_no" value="<?php echo $invoice_no; ?>">
                                <input type="hidden" id="cart_data" name="cart_data" value="">
                                
                                <div class="mb-3 mt-3">
                                    <label for="customer_id" class="form-label">Pelanggan (Opsional)</label>
                                    <select class="form-select" id="customer_id" name="customer_id">
                                        <option value="">-- Umum --</option>
                                        <?php foreach ($customers as $customer): ?>
                                            <option value="<?php echo $customer['id']; ?>"><?php echo $customer['nama']; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="pembayaran_method" class="form-label">Metode Pembayaran</label>
                                    <select class="form-select" id="pembayaran_method" name="pembayaran_method">
                                        <option value="cash">Tunai</option>
                                        <option value="transfer">Transfer</option>
                                        <option value="card">Kartu Kredit/Debit</option>
                                        <option value="e-wallet">E-Wallet</option>
                                    </select>
                                </div>
                                
                                <button type="submit" class="btn btn-primary btn-checkout">
                                    <i class="bi bi-check-circle me-1"></i> Proses Pembayaran
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Data keranjang
            let cart = [];
            
            // Format mata uang
            function formatCurrency(amount) {
                return 'Rp ' + parseFloat(amount).toFixed(0).replace(/\B(?=(\d{3})+(?!\d))/g, ".");
            }
            
            // Update tampilan keranjang
            function updateCart() {
                const cartContainer = $('#cart-container');
                const cartSummary = $('#cart-summary');
                
                if (cart.length === 0) {
                    cartContainer.html(`
                        <div class="empty-cart">
                            <i class="bi bi-cart-x"></i>
                            <p>Keranjang masih kosong</p>
                            <p class="small">Klik produk untuk menambahkan</p>
                        </div>
                    `);
                    cartSummary.hide();
                } else {
                    let cartHtml = '<table class="table table-sm cart-table"><thead><tr><th>Produk</th><th>Harga</th><th>Qty</th><th>Subtotal</th><th></th></tr></thead><tbody>';
                    
                    let subtotal = 0;
                    
                    cart.forEach((item, index) => {
                        const itemSubtotal = item.price * item.qty;
                        subtotal += itemSubtotal;
                        
                        cartHtml += `
                            <tr>
                                <td>${item.name}</td>
                                <td>${formatCurrency(item.price)}</td>
                                <td>
                                    <div class="input-group input-group-sm">
                                        <button class="btn btn-outline-secondary decrease-qty" data-index="${index}">-</button>
                                        <input type="text" class="form-control text-center item-qty" data-index="${index}" value="${item.qty}" readonly>
                                        <button class="btn btn-outline-secondary increase-qty" data-index="${index}">+</button>
                                    </div>
                                </td>
                                <td>${formatCurrency(itemSubtotal)}</td>
                                <td>
                                    <button class="btn btn-sm btn-outline-danger remove-item" data-index="${index}">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        `;
                    });
                    
                    cartHtml += '</tbody></table>';
                    cartContainer.html(cartHtml);
                    
                    // Update ringkasan
                    $('#subtotal').text(formatCurrency(subtotal));
                    $('#total').text(formatCurrency(subtotal));
                    
                    // Update cart data untuk form
                    $('#cart_data').val(JSON.stringify(cart));
                    
                    cartSummary.show();
                }
            }
            
            // Tambah produk ke keranjang
            $('.product-card').click(function() {
                const productId = $(this).data('id');
                const productName = $(this).data('name');
                const productPrice = parseFloat($(this).data('price'));
                const productStock = parseInt($(this).data('stock'));
                
                if (productStock <= 0) {
                    alert('Stok produk habis!');
                    return;
                }
                
                // Cek apakah produk sudah ada di keranjang
                const existingItemIndex = cart.findIndex(item => item.id === productId);
                
                if (existingItemIndex !== -1) {
                    // Jika sudah ada, tambahkan quantity
                    if (cart[existingItemIndex].qty < productStock) {
                        cart[existingItemIndex].qty += 1;
                    } else {
                        alert('Stok tidak mencukupi!');
                    }
                } else {
                    // Jika belum ada, tambahkan item baru
                    cart.push({
                        id: productId,
                        name: productName,
                        price: productPrice,
                        stock: productStock,
                        qty: 1
                    });
                }
                
                updateCart();
            });
            
            // Event handler untuk tombol di keranjang
            $(document).on('click', '.increase-qty', function() {
                const index = $(this).data('index');
                if (cart[index].qty < cart[index].stock) {
                    cart[index].qty += 1;
                    updateCart();
                } else {
                    alert('Stok tidak mencukupi!');
                }
            });
            
            $(document).on('click', '.decrease-qty', function() {
                const index = $(this).data('index');
                if (cart[index].qty > 1) {
                    cart[index].qty -= 1;
                    updateCart();
                }
            });
            
            $(document).on('click', '.remove-item', function() {
                const index = $(this).data('index');
                cart.splice(index, 1);
                updateCart();
            });
            
            // Pencarian produk
            $('#product-search').on('input', function() {
                const searchTerm = $(this).val().toLowerCase();
                const searchResults = $('#search-results');
                
                if (searchTerm.length > 0) {
                    const filteredProducts = <?php echo json_encode($products); ?>.filter(product => 
                        product.nama.toLowerCase().includes(searchTerm) || 
                        product.sku.toLowerCase().includes(searchTerm)
                    );
                    
                    if (filteredProducts.length > 0) {
                        let resultsHtml = '';
                        filteredProducts.forEach(product => {
                            resultsHtml += `
                                <div class="search-result-item" data-id="${product.id}" data-name="${product.nama}" data-price="${product.harga_jual}" data-stock="${product.stok}">
                                    ${product.nama} - ${product.sku}
                                </div>
                            `;
                        });
                        searchResults.html(resultsHtml).show();
                    } else {
                        searchResults.html('<div class="search-result-item">Tidak ada hasil</div>').show();
                    }
                } else {
                    searchResults.hide();
                }
            });
            
            // Klik hasil pencarian
            $(document).on('click', '.search-result-item', function() {
                const productId = $(this).data('id');
                const productName = $(this).data('name');
                const productPrice = parseFloat($(this).data('price'));
                const productStock = parseInt($(this).data('stock'));
                
                if (productStock <= 0) {
                    alert('Stok produk habis!');
                    return;
                }
                
                // Cek apakah produk sudah ada di keranjang
                const existingItemIndex = cart.findIndex(item => item.id === productId);
                
                if (existingItemIndex !== -1) {
                    // Jika sudah ada, tambahkan quantity
                    if (cart[existingItemIndex].qty < productStock) {
                        cart[existingItemIndex].qty += 1;
                    } else {
                        alert('Stok tidak mencukupi!');
                    }
                } else {
                    // Jika belum ada, tambahkan item baru
                    cart.push({
                        id: productId,
                        name: productName,
                        price: productPrice,
                        stock: productStock,
                        qty: 1
                    });
                }
                
                updateCart();
                $('#product-search').val('');
                $('#search-results').hide();
            });
            
            // Klik di luar hasil pencarian untuk menyembunyikan
            $(document).on('click', function(e) {
                if (!$(e.target).closest('.search-box').length) {
                    $('#search-results').hide();
                }
            });
            
            // Submit form checkout
            $('#checkout-form').on('submit', function(e) {
                if (cart.length === 0) {
                    alert('Keranjang belanja masih kosong!');
                    e.preventDefault();
                }
            });
        });
    </script>
</body>
</html>