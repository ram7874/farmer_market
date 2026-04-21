<?php
session_start();
include 'config/database.php';
include 'includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

// Get order details
$sql = "SELECT * FROM orders WHERE id = ? AND user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    header('Location: cart.php');
    exit;
}

// Get order items
$sql = "SELECT oi.*, p.name, p.image FROM order_items oi 
        JOIN products p ON oi.product_id = p.id 
        WHERE oi.order_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order_items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Determine status badge
$status = $order['status'];
$status_class = 'bg-warning';
$status_text = 'Pending';

if ($status === 'confirmed') {
    $status_class = 'bg-success';
    $status_text = 'Confirmed';
} elseif ($status === 'delivered') {
    $status_class = 'bg-info';
    $status_text = 'Delivered';
} elseif ($status === 'cancelled') {
    $status_class = 'bg-danger';
    $status_text = 'Cancelled';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Success - Farmers Market</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-success">
        <div class="container">
            <a class="navbar-brand" href="index.php">🌾 Farmers Market</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="products.php">Products</a>
                    </li>
                    
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="cart.php">
                            <i class="fas fa-shopping-cart"></i>
                            <span class="badge bg-danger cart-count">0</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Order Success -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row">
                <div class="col-md-12 text-center">
                    <i class="fas fa-check-circle text-success" style="font-size: 5rem;"></i>
                    <h2 class="mt-3">Order Placed Successfully!</h2>
                    <p class="text-muted">Thank you for your purchase</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Order Details -->
    <section class="py-4">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Order Details</h5>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <strong>Order Number:</strong> <?php echo htmlspecialchars($order['order_number']); ?>
                                </div>
                                <div class="col-md-6">
                                    <strong>Order Date:</strong> <?php echo date('M j, Y', strtotime($order['created_at'])); ?>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <strong>Payment Method:</strong> <?php echo ucfirst($order['payment_method']); ?>
                                </div>
                                <div class="col-md-6">
                                    <strong>Status:</strong> 
                                    <span class="badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                                </div>
                            </div>

                            <h6 class="mt-4 mb-3">Shipping Address</h6>
                            <address>
                                <?php echo isset($order['name']) ? htmlspecialchars($order['name']) : ''; ?><br>
                                <?php echo isset($order['address']) ? htmlspecialchars($order['address']) : ''; ?><br>
                                <?php echo isset($order['city']) ? htmlspecialchars($order['city']) : ''; ?>, <?php echo isset($order['state']) ? htmlspecialchars($order['state']) : ''; ?> <?php echo isset($order['zip']) ? htmlspecialchars($order['zip']) : ''; ?><br>
                                Phone: <?php echo isset($order['phone']) ? htmlspecialchars($order['phone']) : ''; ?><br>
                                Email: <?php echo isset($order['email']) ? htmlspecialchars($order['email']) : ''; ?>
                            </address>

                            <h6 class="mt-4 mb-3">Order Items</h6>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th>Quantity</th>
                                            <th>Price</th>
                                            <th>Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($order_items as $item): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($item['name']); ?></td>
                                                <td><?php echo $item['quantity']; ?></td>
                                                <td>₹<?php echo number_format($item['price'], 2); ?></td>
                                                <td>₹<?php echo number_format($item['subtotal'], 2); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <div class="text-end">
                                <h5>Total: ₹<?php echo number_format($order['total'], 2); ?></h5>
                            </div>

                            <div class="text-center mt-4">
                                <a href="products.php" class="btn btn-success">
                                    <i class="fas fa-shopping-bag"></i> Continue Shopping
                                </a>
                                <a href="my-orders.php" class="btn btn-outline-success">
                                    <i class="fas fa-list"></i> My Orders
                                </a>
                                <a href="invoice.php?order_id=<?php echo $order_id; ?>" class="btn btn-primary">
                                    <i class="fas fa-file-invoice"></i> Download Invoice
                                </a>
                            </div>

                        </div>
                    </div>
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
                    <p>Connecting farmers directly with customers for fresh, quality produce.</p>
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
