<?php
session_start();
include 'config/database.php';
include 'includes/functions.php';
include 'includes/wallet_functions.php';

// Check if admin is logged in with restricted access
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['is_admin'])) {
    header("Location: admin-login.php");
    exit();
}

// Verify admin email is in allowed list
$allowed_emails = [
    'ravi@gmail.com',
    'ram@gmail.com',
    'jay@gmail.com',
    'karan@gmail.com'
];

if (!in_array($_SESSION['admin_email'], $allowed_emails)) {
    session_destroy();
    header("Location: admin-login.php");
    exit();
}

// Get order ID from URL
$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch order details
$order = $conn->query("SELECT * FROM orders WHERE id = $order_id")->fetch_assoc();

// Fetch order items
$order_items = $conn->query("
    SELECT oi.*, p.name as product_name, p.user_id as farmer_id
    FROM order_items oi 
    JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = $order_id
");

// Fetch delivery details
$delivery = $conn->query("SELECT * FROM deliveries WHERE order_id = $order_id")->fetch_assoc();

// Ensure status column supports our new delivery statuses (removes ENUM restriction)
$conn->query("ALTER TABLE orders MODIFY COLUMN status VARCHAR(50) DEFAULT 'pending'");

// Update delivery details if form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_delivery'])) {
    $partner = $_POST['partner_name'] ?? '';
    $agent = $_POST['delivery_boy_name'] ?? '';
    $contact = $_POST['contact'] ?? '';
    
    if ($delivery) {
        $stmt = $conn->prepare("UPDATE deliveries SET partner_name=?, delivery_boy_name=?, contact=? WHERE order_id=?");
        $stmt->bind_param("sssi", $partner, $agent, $contact, $order_id);
        $stmt->execute();
    } else {
        $stmt = $conn->prepare("INSERT INTO deliveries (order_id, partner_name, delivery_boy_name, contact, status) VALUES (?, ?, ?, ?, 'assigned')");
        $stmt->bind_param("isss", $order_id, $partner, $agent, $contact);
        $stmt->execute();
        $conn->query("UPDATE orders SET status='Out for Delivery' WHERE id=$order_id AND status='Accepted'");
    }
    header("Location: edit-order.php?id=$order_id&msg=delivery_updated");
    exit();
}

// Update order status if form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $new_status = $_POST['status'];
    $old_status = $order['status'];
    
    // Update order status
    $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $new_status, $order_id);
    if ($stmt->execute()) {
    
    // If status changed to 'completed', add earnings to farmer's wallet
    if ($new_status == 'completed' && $old_status != 'completed') {
        // Get order items and calculate earnings for each farmer
        $order_items_result = $conn->query("
            SELECT oi.subtotal, p.user_id as farmer_id, p.name as product_name
            FROM order_items oi 
            JOIN products p ON oi.product_id = p.id 
            WHERE oi.order_id = $order_id
        ");
        
        $farmers_earnings = [];
        
        while ($item = $order_items_result->fetch_assoc()) {
            $farmer_id = $item['farmer_id'];
            // Calculate earnings (90% to farmer, 10% commission)
            $earnings = floatval($item['subtotal']) * 0.90;
            
            if (!isset($farmers_earnings[$farmer_id])) {
                $farmers_earnings[$farmer_id] = 0;
            }
            $farmers_earnings[$farmer_id] += $earnings;
        }
        
        // Credit each farmer's wallet
        foreach ($farmers_earnings as $farmer_id => $amount) {
            // Check if already credited
            $check = $conn->query("SELECT id FROM wallet_transactions WHERE reference_id = $order_id AND reference_type = 'order' AND user_id = $farmer_id");
            if ($check->num_rows == 0) {
                credit_wallet($conn, $farmer_id, $amount, "Order #$order_id earnings (90%)", $order_id, 'order');
            }
        }
    }
    
    header("Location: edit-order.php?id=$order_id&msg=status_updated");
    } else {
        $err = urlencode($conn->error);
        header("Location: edit-order.php?id=$order_id&msg=error&err=$err");
    }
    exit();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Order - Farmers Market</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Edit Order #<?php echo htmlspecialchars($order['order_number']); ?></h1>
            <a href="admin-orders.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Orders</a>
        </div>
        
        <?php if (isset($_GET['msg'])): ?>
            <?php if ($_GET['msg'] == 'delivery_updated'): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="fas fa-check-circle"></i> Delivery details updated successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php elseif ($_GET['msg'] == 'status_updated'): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="fas fa-check-circle"></i> Order status updated successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if ($_GET['msg'] == 'error'): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-circle"></i> Error updating: <?php echo htmlspecialchars($_GET['err'] ?? 'Unknown error'); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-7">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Order Details</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Customer Name:</strong> <?php echo htmlspecialchars($order['NAME']); ?></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($order['EMAIL']); ?></p>
                        <p><strong>Phone:</strong> <?php echo htmlspecialchars($order['PHONE']); ?></p>
                        <p><strong>Address:</strong> <?php echo htmlspecialchars($order['address']); ?></p>
                        <p><strong>City:</strong> <?php echo htmlspecialchars($order['CITY']); ?></p>
                        <p><strong>State:</strong> <?php echo htmlspecialchars($order['state']); ?></p>
                        <p><strong>ZIP:</strong> <?php echo htmlspecialchars($order['ZIP']); ?></p>
                        <p><strong>Total:</strong> ₹<?php echo number_format($order['total'], 2); ?></p>
                        <p><strong>Status:</strong> <?php echo htmlspecialchars($order['status']); ?></p>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Order Items</h5>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Product</th>
                                    <th>Qty</th>
                                    <th>Price</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($item = $order_items->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                                    <td><?php echo $item['quantity']; ?></td>
                                    <td>₹<?php echo number_format($item['price'], 2); ?></td>
                                    <td>₹<?php echo number_format($item['subtotal'], 2); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="col-md-5">
                <!-- Update Order Status -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Update Order Status</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="update_status" value="1">
                            <div class="mb-3">
                                <label for="status" class="form-label">Order Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="Pending" <?php echo strtolower($order['status']) == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="Accepted" <?php echo strtolower($order['status']) == 'accepted' ? 'selected' : ''; ?>>Accepted</option>
                                    <option value="Out for Delivery" <?php echo strtolower($order['status']) == 'out for delivery' ? 'selected' : ''; ?>>Out for Delivery</option>
                                    <option value="Delivered" <?php echo strtolower($order['status']) == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                    <option value="completed" <?php echo strtolower($order['status']) == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                    <option value="cancelled" <?php echo strtolower($order['status']) == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Save Status</button>
                        </form>
                    </div>
                </div>

                <!-- Manage Delivery Agent -->
                <div class="card mb-4">
                    <div class="card-header bg-info text-dark">
                        <h5 class="mb-0">Delivery Details</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="update_delivery" value="1">
                            <div class="mb-3">
                                <label class="form-label">Delivery Partner</label>
                                <select name="partner_name" class="form-select">
                                    <option value="">Select Partner</option>
                                    <option value="Dunzo" <?php echo ($delivery['partner_name'] ?? '') == 'Dunzo' ? 'selected' : ''; ?>>🚚 Dunzo</option>
                                    <option value="Shadowfax" <?php echo ($delivery['partner_name'] ?? '') == 'Shadowfax' ? 'selected' : ''; ?>>📦 Shadowfax</option>
                                    <option value="Delhivery" <?php echo ($delivery['partner_name'] ?? '') == 'Delhivery' ? 'selected' : ''; ?>>✈️ Delhivery</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Delivery Agent Name</label>
                                <input type="text" name="delivery_boy_name" class="form-control" value="<?php echo htmlspecialchars($delivery['delivery_boy_name'] ?? ''); ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Contact Number</label>
                                <input type="tel" name="contact" class="form-control" value="<?php echo htmlspecialchars($delivery['contact'] ?? ''); ?>">
                            </div>
                            <button type="submit" class="btn btn-warning w-100">
                                <?php echo $delivery ? 'Update Delivery Agent' : 'Assign Delivery Agent'; ?>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
