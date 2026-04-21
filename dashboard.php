<?php
session_start();
include 'config/database.php';
include 'includes/functions.php';
include 'includes/wallet_functions.php'; // Wallet system ko include kiya
include 'includes/delivery_functions.php';

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_type = $_SESSION['user_type'];

// Check if user is blocked
$stmt = $conn->prepare("SELECT is_blocked FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user_blocked = $result->fetch_assoc()['is_blocked'] ?? 0;
$user = get_user_by_id($conn, $user_id);

$products = [];
$vendor_orders_count = 0;
if($user_type == 'farmer' || $user_type == 'vendor') {
$products = get_user_products($conn, $user_id);

    // Get count of orders placed by vendor
    $sql = "SELECT COUNT(*) as order_count FROM orders WHERE user_id = $user_id";
    $orders_result = $conn->query($sql);
    $vendor_orders_count = $orders_result->fetch_assoc()['order_count'];
}

// Get all products for customers and vendors
$all_products = [];
if($user_type != 'farmer') { // Show products to customers and vendors
    $sql = "SELECT p.*, u.name as seller_name, u.user_type as seller_type
            FROM products p
            JOIN users u ON p.user_id = u.id
                WHERE p.status = 'active' AND u.is_blocked = 0
            ORDER BY p.created_at DESC
            LIMIT 6";
    $all_result = $conn->query($sql);
    $all_products = $all_result->fetch_all(MYSQLI_ASSOC);
}

// Get orders for farmers
$farmer_orders = [];
if($user_type == 'farmer') {
    $sql = "SELECT o.id, o.order_number, o.status, o.created_at, o.total, u.name as buyer_name,
                   GROUP_CONCAT(p.name SEPARATOR ', ') as product_names
            FROM orders o
            JOIN users u ON o.user_id = u.id
            JOIN order_items oi ON o.id = oi.order_id
            JOIN products p ON oi.product_id = p.id
            WHERE p.user_id = $user_id AND u.user_type = 'vendor'
            GROUP BY o.id
            ORDER BY o.created_at DESC
            LIMIT 6";
    $farmer_orders_result = $conn->query($sql);
    $farmer_orders = $farmer_orders_result->fetch_all(MYSQLI_ASSOC);
}

// Get orders for vendors
$vendor_orders = [];
if($user_type == 'vendor') {
    $orders_result = getUserOrders($conn, $user_id);
    $vendor_orders = $orders_result->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Farmers Market</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/navigation.php'; ?>

    <!-- Welcome Section -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row">
                <div class="col-md-8">
                    <h2>Welcome back, <?php echo htmlspecialchars($user_name); ?>! 👋</h2>
                    <p class="text-muted">You are logged in as <span class="badge bg-<?php echo $user_type == 'admin' ? 'danger' : ($user_type == 'farmer' ? 'primary' : 'warning'); ?>"><?php echo ucfirst($user_type); ?></span></p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="logout.php" class="btn btn-outline-danger">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Dashboard Content -->
    <section class="py-4">
        <div class="container">
            
            <?php if($user_blocked == 1): ?>
                <div class="alert alert-danger d-flex align-items-center mb-4" role="alert">
                    <i class="fas fa-ban me-2"></i> <div>Your account has been blocked by the admin. Please contact support.</div>
                </div>
            <?php endif; ?>

            <div class="row">
                <!-- User Info Card -->
                <div class="col-md-4 mb-4">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h5><i class="fas fa-user-circle"></i> Your Profile</h5>
                        </div>
                        <div class="card-body">
                            <p><strong>Name:</strong> <?php echo htmlspecialchars($user['name']); ?></p>
                            <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                            <p><strong>Type:</strong> <?php echo ucfirst($user['user_type']); ?></p>
                            <div class="d-grid gap-2 mb-2">
                                <a href="profile.php" class="btn btn-success btn-sm">
                                    <i class="fas fa-edit"></i> Edit Profile
                                </a>
                                <a href="user-profile.php?id=<?php echo $user_id; ?>" class="btn btn-primary btn-sm">View Profile</a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Stats Card -->
                <div class="col-md-4 mb-4">
                    <div class="card">
                        <div class="card-header bg-success text-white">
                            <h5><i class="fas fa-chart-bar"></i> Quick Stats</h5>
                        </div>
                        <div class="card-body">
                            <?php if($user_type == 'farmer' || $user_type == 'vendor'): ?>
                                <?php if($user_type == 'farmer'): ?>
                                    
                                <?php endif; ?>
                                <?php if($user_type == 'vendor'): ?>
                                    <p><strong>Your Orders:</strong> <?php echo $vendor_orders_count; ?></p>
                                    <a href="my-orders.php" class="btn btn-info btn-sm">View My Orders</a>
                                <?php endif; ?>
                                <?php if($user_type == 'farmer'): ?>
                                    <?php
                                    // Get wallet details
                                    $wallet = get_wallet($conn, $user_id);
                                    $available_balance = calculate_available_balance($conn, $user_id);
                                    
                                    // Calculate pending earnings properly (only farmer's products)
                                    $pending_earnings = 0;
                                    $pending_orders = $conn->query("
                                        SELECT SUM(oi.subtotal) as total_pending
                                        FROM order_items oi
                                        JOIN orders o ON oi.order_id = o.id
                                        JOIN products p ON oi.product_id = p.id
                                        WHERE p.user_id = $user_id AND o.status NOT IN ('completed', 'cancelled')
                                    ");
                                    if($row = $pending_orders->fetch_assoc()) {
                                        $pending_earnings = floatval($row['total_pending']) * 0.90; // 10% commission removed
                                    }
                                    ?>
                                    <hr>
                                    <p class="mb-1"><strong>Available Balance:</strong> ₹<span class="text-success fw-bold"><?php echo number_format($available_balance, 2); ?></span></p>
                                    <p class="mb-1"><strong>Total Earnings:</strong> ₹<?php echo number_format($wallet['total_earnings'], 2); ?></p>
                                    <p class="mb-3"><strong>Pending Earnings:</strong> ₹<?php echo number_format($pending_earnings, 2); ?> <small class="text-muted">(In progress)</small></p>
                                    <div class="d-grid gap-2">
                                        <a href="wallet.php" class="btn btn-primary btn-sm"><i class="fas fa-wallet"></i> My Wallet</a>
                                        <?php if($user_blocked == 0): ?>
                                            <a href="withdrawal-request.php" class="btn btn-warning btn-sm">Request Withdrawal</a>
                                        <?php else: ?>
                                            <button class="btn btn-warning btn-sm" disabled>Request Withdrawal (Blocked)</button>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <p><strong>Account Type:</strong> Customer</p>
                                <a href="products.php" class="btn btn-success btn-sm">Browse Products</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Actions Card -->
                <div class="col-md-4 mb-4">
                    <div class="card">
                        <div class="card-header bg-warning text-dark">
                            <h5><i class="fas fa-bolt"></i> Quick Actions</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <?php if ($user_type == 'farmer'): ?>
                                <a href="farmer-orders.php" class="btn btn-primary btn-lg">
                                    <i class="fas fa-list me-2"></i>📦 My Orders
                                </a>
                                <?php endif; ?>
                                
                                <?php if ($user_type != 'farmer'): ?>
                                <a href="cart.php" class="btn btn-warning">
                                    <i class="fas fa-shopping-cart"></i> View Cart
                                </a>
                                <?php endif; ?>
                                
                                <?php if($user_type == 'farmer' || $user_type == 'vendor'): ?>
                                <?php if ($_SESSION['user_type'] != 'customer' && $_SESSION['user_type'] != 'vendor'): ?>
                                    <a href="my-products.php" class="btn btn-success">
                                        <i class="fas fa-boxes"></i> Manage Products
                                    </a>
                                    <?php if($user_blocked == 0): ?>
                                        <a href="add-product.php" class="btn btn-outline-success">
                                            <i class="fas fa-plus"></i> Add Product
                                        </a>
                                    <?php else: ?>
                                        <button class="btn btn-outline-success" disabled title="Account Blocked">
                                            <i class="fas fa-plus"></i> Add Product
                                        </button>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Products/Orders Section -->
            <div class="row mt-4">
                <div class="col-12">
                    <?php if($user_type == 'farmer'): ?>
                        <h3>Recent Orders from Vendors</h3>
                        <?php if(empty($farmer_orders)): ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i> No orders from vendors yet.
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach($farmer_orders as $order): ?>
                                    <div class="col-md-4 mb-4">
                                        <div class="card h-100">
                                            <div class="card-body">
                                                <h5 class="card-title">Order #<?php echo htmlspecialchars($order['order_number']); ?></h5>
                                                <p class="card-text">
                                                    <span class="badge bg-<?php echo $order['status'] == 'pending' ? 'warning' : ($order['status'] == 'completed' ? 'success' : 'danger'); ?>">
                                                        <?php echo ucfirst($order['status']); ?>
                                                    </span>
                                                </p>
                                                <p class="card-text">
                                                    <strong>₹<?php echo number_format($order['total'], 2); ?></strong>
                                                    <small class="text-muted">by <?php echo htmlspecialchars($order['buyer_name']); ?></small>
                                                </p>
                                                <p class="card-text">
                                                    <small class="text-muted">Products: <?php echo htmlspecialchars($order['product_names']); ?></small>
                                                </p>
                                                <a href="view-order.php?id=<?php echo $order['id']; ?>" class="btn btn-outline-primary btn-sm">View Details</a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="text-center mt-4">
                                <a href="farmer-orders.php" class="btn btn-primary btn-lg shadow-success">
                                    <i class="fas fa-arrow-right me-2"></i>View All Orders
                                </a>
                            </div>
                        <?php endif; ?>
                    <?php elseif($user_type == 'vendor'): ?>
                        <h3>Your Recent Orders</h3>
                        <?php if(empty($vendor_orders)): ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i> You have not placed any orders yet.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Order Number</th>
                                            <th>Date</th>
                                            <th>Total</th>
                                            <th>Status</th>
                                            <th>Delivery Details</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach(array_slice($vendor_orders, 0, 5) as $order): // Show recent 5 ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($order['order_number']); ?></td>
                                                <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                                                <td>₹<?php echo number_format($order['total'], 2); ?></td>
                                                <td>
                                                    <span class="badge <?php echo getStatusBadge($order['status']); ?>">
                                                        <?php echo htmlspecialchars($order['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if (!empty($order['delivery_boy_name'])): ?>
                                                        <strong><?php echo htmlspecialchars($order['partner_name'] ?? ''); ?>:</strong>
                                                        <?php echo htmlspecialchars($order['delivery_boy_name']); ?><br>
                                                        <small><i class="fas fa-phone"></i> <?php echo htmlspecialchars($order['contact'] ?? ''); ?></small>
                                                    <?php else: ?>
                                                        <span class="text-muted">Not Assigned</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <a href="view-order.php?id=<?php echo $order['id']; ?>" class="btn btn-primary btn-sm">
                                                        <i class="fas fa-eye"></i> View
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php if(count($vendor_orders) > 5): ?>
                            <div class="text-center mt-3">
                                <a href="my-orders.php" class="btn btn-primary">View All My Orders</a>
                            </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    <?php else: ?>
                        <h3>Recent Products</h3>
                        <?php if(empty($all_products)): ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i> No products available at the moment.
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach($all_products as $product): ?>
                                    <div class="col-md-4 mb-4">
                                        <div class="card h-100">
                                            <img src="<?php echo htmlspecialchars($product['image']); ?>"
                                                 class="card-img-top" alt="<?php echo htmlspecialchars($product['name']); ?>"
                                                 style="height: 200px; object-fit: cover;">
                                            <div class="card-body">
                                                <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                                                <p class="card-text">
                                                    <span class="badge bg-<?php echo $product['category'] == 'vegetables' ? 'success' : 'warning'; ?>">
                                                        <?php echo ucfirst($product['category']); ?>
                                                    </span>
                                                </p>
                                                <p class="card-text">
                                                    <strong>₹<?php echo number_format($product['price'], 2); ?></strong>
                                                    <small class="text-muted">by <?php echo htmlspecialchars($product['seller_name']); ?></small>
                                                </p>
                                                <a href="products.php" class="btn btn-outline-primary btn-sm">View Details</a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="text-center">
                                <a href="products.php" class="btn btn-primary">View All Products</a>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-light py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>Farmers Market</h5>
                    <p>Connecting farmers directly with Vender for fresh, quality produce.</p>
                </div>
                <div class="col-md-6">
                    <h5>Contact Us</h5>
                    <p>Email: info@farmersmarket.com<br>
                    Phone: +91 9876543210</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
