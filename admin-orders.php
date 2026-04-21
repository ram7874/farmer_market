<?php
session_start();
include 'config/database.php';
include 'includes/functions.php';
include 'includes/delivery_functions.php';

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

// Auto-create missing tables/columns to prevent query failures
$conn->query("CREATE TABLE IF NOT EXISTS deliveries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    partner_name VARCHAR(100),
    delivery_boy_name VARCHAR(100),
    contact VARCHAR(20),
    status VARCHAR(50) DEFAULT 'assigned',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$check_partner = $conn->query("SHOW COLUMNS FROM deliveries LIKE 'partner_name'");
if ($check_partner && $check_partner->num_rows == 0) {
    $conn->query("ALTER TABLE deliveries ADD COLUMN partner_name VARCHAR(100) NULL AFTER order_id");
}

$check_farmer = $conn->query("SHOW COLUMNS FROM orders LIKE 'farmer_id'");
if ($check_farmer && $check_farmer->num_rows == 0) {
    $conn->query("ALTER TABLE orders ADD COLUMN farmer_id INT NULL AFTER user_id");
}

// If farmer is logged in, show only orders for his products
if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'farmer') {
    $farmer_id = (int)$_SESSION['user_id'];
    $farmer_id = $conn->real_escape_string($farmer_id);
    $orders = $conn->query("
        SELECT o.*, u.name as customer_name 
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        JOIN order_items oi ON oi.order_id = o.id 
        JOIN products p ON oi.product_id = p.id 
        WHERE p.user_id = '$farmer_id' 
        ORDER BY o.created_at DESC
    ");
} else {
    // Admin: show all orders
    // Safe query - LEFT JOIN handles missing tables
    $orders = $conn->query("
        SELECT o.*, u.name as customer_name, 
               f.name as farmer_name, 
               d.delivery_boy_name, d.contact, d.status as delivery_status, d.partner_name
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        LEFT JOIN users f ON o.farmer_id = f.id
        LEFT JOIN deliveries d ON d.order_id = o.id
        ORDER BY o.created_at DESC
    ") or $orders = $conn->query("
        SELECT o.*, u.name as customer_name, 
               d.delivery_boy_name, d.contact, d.status as delivery_status, d.partner_name
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        LEFT JOIN deliveries d ON d.order_id = o.id
        ORDER BY o.created_at DESC
    ");
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - Farmers Market</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
<?php $active_page = 'orders'; include 'config/admin_sidebar.php'; ?>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10">
                <div class="p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        
                        <div>
                            <h1>Manage Orders</h1>
                            <p class="text-muted">Welcome back, <?php echo $_SESSION['admin_name']; ?></p>
                        </div>
                        <a href="admin-dashboard.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Back
                        </a>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped mt-3">
                            <thead class="table-dark">
                                <tr>
                                    <th>Order Number</th>
                                    <th>Customer</th>
                                    <th>Status</th>
                                    <th>Farmer</th>
                                    <th>Delivery</th>
                                    <th>Total</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($order = $orders->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($order['order_number']); ?></td>
                                    <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                    <td>
                                        <span class="badge <?php echo getStatusBadge($order['status']); ?>">
                                            <?php echo htmlspecialchars($order['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($order['farmer_name'] ?? 'N/A'); ?></td>
                                    <td>
                                        <?php if (!empty($order['delivery_boy_name'])): ?>
                                            <span class="badge bg-info">
                                                <?php echo htmlspecialchars($order['partner_name'] ?? ''); ?> - 
                                                <?php echo htmlspecialchars($order['delivery_boy_name']); ?><br>
                                                <small><?php echo htmlspecialchars($order['contact'] ?? ''); ?></small>
                                            </span>
                                        <?php elseif ($order['status'] === 'Accepted'): ?>
                                            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#assignModal<?php echo $order['id']; ?>">
                                                Assign Delivery
                                            </button>
                                            <!-- Modal -->
                                            <div class="modal fade" id="assignModal<?php echo $order['id']; ?>" tabindex="-1">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5>Assign Third-Party Delivery - Order #<?php echo htmlspecialchars($order['order_number']); ?></h5>
                                                        </div>
                                                        <form onsubmit="submitDeliveryForm(event, this)">
                                                            <div class="modal-body">
                                                                <input type="hidden" name="action" value="assign_delivery">
                                                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                                
                                                                <div class="mb-3">
                                                                    <label class="form-label">Delivery Partner <small>(Required)</small></label>
                                                                    <select name="partner_name" class="form-select" required>
                                                                        <option value="">Select Partner</option>
                                                                        <option value="Dunzo">🚚 Dunzo</option>
                                                                        <option value="Shadowfax">📦 Shadowfax</option>
                                                                        <option value="Delhivery">✈️ Delhivery</option>
                                                                    </select>
                                                                </div>
                                                                
                                                                <div class="mb-3">
                                                                    <label class="form-label">Delivery Agent Name</label>
                                                                    <input type="text" name="delivery_boy_name" class="form-control" required>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label">Contact Number</label>
                                                                    <input type="tel" name="contact" class="form-control" required>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="submit" class="btn btn-primary">Assign Delivery</button>
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <span class="badge bg-secondary"><?php echo $order['status'] === 'Pending' ? 'Pending Acceptance' : 'Not Assigned'; ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>₹<?php echo number_format($order['total'], 2); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                                    <td>
                                        <a href="edit-order.php?id=<?php echo $order['id']; ?>" class="btn btn-primary btn-sm">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function submitDeliveryForm(e, form) {
        e.preventDefault();
        const formData = new FormData(form);
        
        fetch('process_order_delivery.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert(data.message || "Delivery assigned successfully!");
                location.reload();
            } else {
                alert(data.message || "Failed to assign delivery.");
            }
        })
        .catch(err => alert("An error occurred during assignment."));
    }
    </script>
</body>
</html>
