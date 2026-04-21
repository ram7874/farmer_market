<?php
session_start();
include 'config/database.php';
include 'includes/delivery_functions.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['is_admin'])) {
    header("Location: admin-login.php");
    exit();
}

// Get deliveries
$deliveries = $conn->query("
    SELECT d.*, o.order_number, u.name as customer_name, f.name as farmer_name
    FROM deliveries d 
    JOIN orders o ON d.order_id = o.id
    JOIN users u ON o.user_id = u.id
    LEFT JOIN users f ON o.farmer_id = f.id
    ORDER BY d.id DESC
");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Delivery Status</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <?php $active_page = 'delivery'; include 'config/admin_sidebar.php'; ?>
        <div class="col-md-9 col-lg-10">
            <div class="p-4">
                <h2 class="mb-4">Delivery Management</h2>

                <table class="table table-bordered">
        <thead class="table-dark">
            <tr>
                <th>Order</th>
                <th>Customer</th>
                <th>Farmer</th>
                <th>Delivery Boy</th>
                <th>Status</th>
                <th>Contact</th>
                <th>Update</th>
            </tr>
        </thead>

        <tbody>
        <?php while($d = $deliveries->fetch_assoc()): ?>
        <tr>
            <td>#<?= $d['order_number'] ?></td>
            <td><?= $d['customer_name'] ?></td>
            <td><?= $d['farmer_name'] ?? 'N/A' ?></td>
            <td><strong><?= $d['delivery_boy_name'] ?></strong></td>

            <td>
                <span class="badge bg-info"><?= $d['status'] ?></span>
            </td>

            <td><?= $d['contact'] ?></td>

            <td>
                <select onchange="updateStatus(<?= $d['order_id'] ?>, this.value)" class="form-select form-select-sm">

                    <option value="">Select</option>
                    <option value="Picked">Picked</option>
                    <option value="Out for Delivery">Out for Delivery</option>
                    <option value="Delivered">Delivered</option>

                </select>
            </td>
        </tr>
        <?php endwhile; ?>
        </tbody>

                </table>
            </div>
        </div>
    </div>
</div>

<script>
function updateStatus(orderId, status){
    if(!status) return;

    fetch('process_order_delivery.php', {
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:`action=update_status&order_id=${orderId}&status=${status}`
    })
    .then(res=>res.json())
    .then(data=>{
        if(data.success){
            alert("Updated");
            location.reload();
        } else {
            alert("Error");
        }
    });
}
</script>

</body>
</html>