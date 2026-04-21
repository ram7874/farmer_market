<?php
session_start();
include 'config/database.php';
include 'includes/delivery_functions.php';

// ✅ Only normal users allowed
if (!isset($_SESSION['user_id']) || ($_SESSION['user_type'] != 'customer' && $_SESSION['user_type'] != 'vendor')) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$orders = getUserOrders($conn, $user_id);
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Orders</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<div class="container py-5">
    <h2 class="mb-4">Track My Orders</h2>

    <div class="row">
        <?php while($order = $orders->fetch_assoc()): ?>
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm">

                <div class="card-header bg-dark text-white">
                    Order #<?= $order['order_number'] ?>
                </div>

                <div class="card-body">

                    <p><strong>Status:</strong>
                        <span class="badge <?= getStatusBadge($order['status']) ?>">
                            <?= $order['status'] ?>
                        </span>
                    </p>

                    <?php if($order['partner_name']): ?>
                        <div class="alert alert-info mb-2">
                            <strong>Partner:</strong> <span class="badge bg-primary"><?= $order['partner_name'] ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if($order['delivery_boy_name']): ?>
                        <p><strong>Agent:</strong> <?= $order['delivery_boy_name'] ?> <br>
                           <small class="text-muted">📞 <?= $order['contact'] ?></small>
                        </p>
                    <?php endif; ?>

                    <p><strong>Total:</strong> ₹<?= $order['total'] ?></p>
                    <p><strong>Date:</strong> <?= date('d M Y', strtotime($order['created_at'])) ?></p>

                    <!-- 🔥 Simple Tracking -->
                    <div class="mt-3">
                        <small class="text-muted">Tracking:</small><br>

                        <?php
                        $status = $order['status'];

                        echo ($status == 'Pending') ? "🟡 Order Placed<br>" : "✅ Order Placed<br>";
                        echo ($status == 'Accepted') ? "🟡 Accepted<br>" : (($status != 'Pending') ? "✅ Accepted<br>" : "⬜ Accepted<br>");
                        echo ($status == 'Out for Delivery') ? "🟡 Out for Delivery<br>" : (($status == 'Delivered') ? "✅ Out for Delivery<br>" : "⬜ Out for Delivery<br>");
                        echo ($status == 'Delivered') ? "✅ Delivered" : "⬜ Delivered";
                        ?>
                    </div>

                </div>

                <div class="card-footer">
                    <a href="view-order.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-primary">View</a>
                </div>

            </div>
        </div>
        <?php endwhile; ?>
    </div>

</div>

</body>
</html>