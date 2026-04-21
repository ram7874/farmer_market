<?php
session_start();
include 'config/database.php';

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];

// Get order ID from URL
$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch order details
$order = $conn->query("SELECT * FROM orders WHERE id = $order_id")->fetch_assoc();

// Check if order exists and user has permission to view it
if (!$order) {
    header("Location: dashboard.php");
    exit();
}

// For farmers, check if the order contains their products
if ($user_type == 'farmer') {
    $product_check = $conn->query("
        SELECT COUNT(*) as count
        FROM order_items oi
        JOIN products p ON oi.product_id = p.id
        WHERE oi.order_id = $order_id AND p.user_id = $user_id
    ")->fetch_assoc();

    if ($product_check['count'] == 0) {
        header("Location: dashboard.php");
        exit();
    }
} elseif ($user_type == 'vendor') {
    // Vendors can view their own orders
    if ($order['user_id'] != $user_id) {
        header("Location: dashboard.php");
        exit();
    }
} else {
    // Customers can view their own orders
    if ($order['user_id'] != $user_id) {
        header("Location: dashboard.php");
        exit();
    }
}

// Fetch order items
$order_items = $conn->query("
    SELECT oi.*, p.name as product_name
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = $order_id
");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details - Farmers Market</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/navigation.php'; ?>

    <section class="py-5">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1>Order #<?php echo htmlspecialchars($order['order_number']); ?></h1>
                    <p class="text-muted">Order Details</p>
                </div>
                <a href="<?php echo $user_type == 'farmer' ? 'farmer-orders.php' : 'dashboard.php'; ?>" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back
                </a>
            </div>

            <div class="row">
                <div class="col-md-8">
                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5><i class="fas fa-shopping-cart"></i> Order Items</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Product</th>
                                            <th>Quantity</th>
                                            <th>Price</th>
                                            <th>Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($item = $order_items->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                                            <td><?php echo $item['quantity']; ?></td>
                                            <td>Rs. <?php echo number_format($item['price'], 2); ?></td>
                                            <td>Rs. <?php echo number_format($item['subtotal'], 2); ?></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card mb-4">
                        <div class="card-header bg-success text-white">
                            <h5><i class="fas fa-info-circle"></i> Order Summary</h5>
                        </div>
                        <div class="card-body">
                            <p><strong>Order Number:</strong> <?php echo htmlspecialchars($order['order_number']); ?></p>
                            <p><strong>Status:</strong>
                                <span class="badge bg-<?php echo $order['status'] == 'pending' ? 'warning' : ($order['status'] == 'completed' ? 'success' : 'danger'); ?>">
                                    <?php echo ucfirst($order['status']); ?>
                                </span>
                            </p>
                            <p><strong>Subtotal:</strong> Rs. <?php echo number_format($order['SUBTOTAL'], 2); ?></p>
                            <p><strong>Shipping:</strong> Rs. <?php echo number_format($order['shipping'], 2); ?></p>
                            <p><strong>Total:</strong> Rs. <?php echo number_format($order['total'], 2); ?></p>
                            <p><strong>Order Date:</strong> <?php echo date('M j, Y H:i', strtotime($order['created_at'])); ?></p>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header bg-info text-white">
                            <h5><i class="fas fa-user"></i> Customer Details</h5>
                        </div>
                        <div class="card-body">
                            <p><strong>Name:</strong> <?php echo htmlspecialchars($order['NAME']); ?></p>
                            <p><strong>Email:</strong> <?php echo htmlspecialchars($order['EMAIL']); ?></p>
                            <p><strong>Phone:</strong> <?php echo htmlspecialchars($order['PHONE']); ?></p>
                            <p><strong>Address:</strong> <?php echo htmlspecialchars($order['address']); ?></p>
                            <p><strong>City:</strong> <?php echo htmlspecialchars($order['CITY']); ?></p>
                            <p><strong>State:</strong> <?php echo htmlspecialchars($order['state']); ?></p>
                            <p><strong>ZIP:</strong> <?php echo htmlspecialchars($order['ZIP']); ?></p>
                            <p><strong>Payment Method:</strong> <?php echo $order['payment_method'] == 'cod' ? 'Cash on Delivery' : htmlspecialchars($order['payment_method']); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
