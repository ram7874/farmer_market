<?php
session_start();
include 'config/database.php';

// Check if farmer is logged in
if(!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'farmer') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Pending Orders count for stats
$pending_count_result = $conn->query("SELECT COUNT(*) as count FROM orders WHERE farmer_id = $user_id AND status = 'Pending'");
$pending_count = $pending_count_result->fetch_assoc()['count'] ?? 0;

// ✅ Pending Orders
$pending_orders = $conn->query("
    SELECT o.*, u.name as buyer_name
    FROM orders o
    JOIN users u ON o.user_id = u.id
    WHERE o.farmer_id = $user_id AND o.status = 'Pending'
    ORDER BY o.created_at DESC
");

// ✅ All Orders
$all_orders = $conn->query("
    SELECT o.*, u.name as buyer_name, d.delivery_boy_name, d.contact as delivery_contact, d.partner_name, d.status as delivery_status
    FROM orders o
    JOIN users u ON o.user_id = u.id
    LEFT JOIN deliveries d ON d.order_id = o.id
    WHERE o.farmer_id = $user_id
    ORDER BY o.created_at DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - Farmers Market</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body>
    <?php include 'includes/navigation.php'; ?>

    <!-- Page Header -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="d-flex align-items-center">
                <i class="fas fa-boxes-stacked fs-1 text-success me-3"></i>
                <div>
                    <h1 class="mb-1">My Orders</h1>
                    <p class="text-muted mb-0">Manage your orders from vendors</p>
                </div>
            </div>
        </div>
    </section>

    <section class="py-4">
        <div class="container">
            <!-- Stats Cards -->
            <div class="row mb-5">
                <div class="col-md-3 mb-3">
                    <div class="card stats-card text-center">
                        <i class="fas fa-clock fa-2x text-warning mb-3"></i>
                        <h3 class="text-warning"><?php echo $pending_count; ?></h3>
                        <p class="mb-0">Pending Orders</p>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card stats-card text-center">
                        <i class="fas fa-check-circle fa-2x text-success mb-3"></i>
                        <h3 class="text-success"><?php 
                            $completed_count_result = $conn->query("SELECT COUNT(*) as count FROM orders WHERE farmer_id = $user_id AND status != 'Pending'");
                            echo $completed_count_result->fetch_assoc()['count'] ?? 0;
                        ?></h3>
                        <p class="mb-0">Completed</p>
                    </div>
                </div>
            </div>

            <!-- Orders Table -->
            <div class="card user-table shadow-sm">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="fas fa-list me-2"></i>All Orders</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Order No</th>
                                    <th>Buyer</th>
                                    <th>Status</th>
                                    <th>Delivery Info</th>
                                    <th>Total</th>
                                    <th>Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Pending Orders -->
                                <?php while($order = $pending_orders->fetch_assoc()): ?>
                                <tr class="table-warning">
                                    <td><strong>#<?php echo htmlspecialchars($order['order_number']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($order['buyer_name']); ?></td>
                                    <td><span class="badge bg-warning text-dark fs-6"><?php echo $order['status']; ?></span></td>
                                    <td><span class="text-muted small">-</span></td>
                                    <td><strong>₹<?php echo number_format($order['total'], 2); ?></strong></td>
                                    <td><?php echo date('d M Y', strtotime($order['created_at'])); ?></td>
                                    <td>
                                        <button onclick="handleOrder(<?php echo $order['id']; ?>, 'accept')" class="btn btn-success btn-sm me-1">
                                            <i class="fas fa-check"></i> Accept
                                        </button>
                                        <button onclick="handleOrder(<?php echo $order['id']; ?>, 'reject')" class="btn btn-danger btn-sm">
                                            <i class="fas fa-times"></i> Reject
                                        </button>
                                    </td>
                                </tr>
                                <?php endwhile; ?>

                                <!-- Completed Orders -->
                                <?php 
                                $all_orders->data_seek(0); // Reset pointer
                                while($order = $all_orders->fetch_assoc()): 
                                    if($order['status'] == 'Pending') continue; 
                                ?>
                                <tr>
                                    <td><strong>#<?php echo htmlspecialchars($order['order_number']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($order['buyer_name']); ?></td>
                                    <td><span class="badge bg-<?php echo $order['status'] == 'completed' ? 'success' : 'info'; ?> fs-6"><?php echo $order['status']; ?></span></td>
                                    <td>
                                        <?php if(!empty($order['delivery_boy_name'])): ?>
                                            <span class="badge bg-primary mb-1"><?php echo htmlspecialchars($order['partner_name']); ?></span><br>
                                            <small>👦 <?php echo htmlspecialchars($order['delivery_boy_name']); ?></small><br>
                                            <small>📞 <a href="tel:<?php echo htmlspecialchars($order['delivery_contact']); ?>" class="text-decoration-none"><?php echo htmlspecialchars($order['delivery_contact']); ?></a></small>
                                        <?php else: ?>
                                            <span class="text-muted small"><i class="fas fa-clock"></i> Pending Assignment</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong>₹<?php echo number_format($order['total'], 2); ?></strong></td>
                                    <td><?php echo date('d M Y', strtotime($order['created_at'])); ?></td>
                                    <td>
                                        <a href="view-order.php?id=<?php echo $order['id']; ?>" class="btn btn-primary btn-sm">
                                            <i class="fas fa-eye"></i> View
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
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-light py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>Farmers Market</h5>
                    <p>Connecting farmers directly with vendors for fresh produce.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p>&copy; 2024 Farmers Market. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function handleOrder(orderId, action) {
        if (!confirm(`Confirm ${action}?`)) return;

        const btn = event.target.closest('button');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
        btn.disabled = true;

        fetch('process_order_delivery.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `action=${action}&order_id=${orderId}`
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || 'Error occurred');
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        })
        .catch(() => {
            alert('Network error');
            btn.innerHTML = originalText;
            btn.disabled = false;
        });
    }
    </script>
</body>
</html>
