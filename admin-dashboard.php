

<?php
session_start();
include 'config/database.php';
include 'includes/functions.php';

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

// Get dashboard statistics
$stats = [
    'total_users' => $conn->query("SELECT COUNT(*) FROM users WHERE user_type != 'admin'")->fetch_row()[0],
    'total_products' => $conn->query("SELECT COUNT(*) FROM products")->fetch_row()[0],
    'total_farmers' => $conn->query("SELECT COUNT(*) FROM users WHERE user_type = 'farmer'")->fetch_row()[0],
    'total_vendors' => $conn->query("SELECT COUNT(*) FROM users WHERE user_type = 'vendor'")->fetch_row()[0],
    'pending_products' => $conn->query("SELECT COUNT(*) FROM products WHERE status = 'active'")->fetch_row()[0],
    'featured_products' => $conn->query("SELECT COUNT(*) FROM products WHERE featured = 1")->fetch_row()[0],
    'total_orders' => $conn->query("SELECT COUNT(*) FROM orders")->fetch_row()[0],
    'pending_orders' => $conn->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetch_row()[0],
    'completed_orders' => $conn->query("SELECT COUNT(*) FROM orders WHERE status = 'completed'")->fetch_row()[0],
    'cancelled_orders' => $conn->query("SELECT COUNT(*) FROM orders WHERE status = 'cancelled'")->fetch_row()[0]
];

// Get recent users
$recent_users = $conn->query("SELECT * FROM users WHERE user_type != 'admin' ORDER BY created_at DESC LIMIT 5");

// Get recent products
$recent_products = $conn->query("SELECT p.*, u.name as seller_name FROM products p JOIN users u ON p.user_id = u.id ORDER BY p.created_at DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Farmers Market</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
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
<?php $active_page = 'dashboard'; include 'config/admin_sidebar.php'; ?>
            <!-- Main Content -->

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10">
                <div class="p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h1>Dashboard</h1>
                            <p class="text-muted">Welcome back, <?php echo $_SESSION['admin_name']; ?></p>
                        </div>
                    </div>

                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="stat-card text-center">
                                <i class="fas fa-users stat-icon text-primary"></i>
                                <h3><?php echo $stats['total_users']; ?></h3>
                                <p class="text-muted">Total Users</p>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card text-center">
                                <i class="fas fa-seedling stat-icon text-success"></i>
                                <h3><?php echo $stats['total_farmers']; ?></h3>
                                <p class="text-muted">Farmers</p>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card text-center">
                                <i class="fas fa-store stat-icon text-warning"></i>
                                <h3><?php echo $stats['total_vendors']; ?></h3>
                                <p class="text-muted">Vendors</p>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card text-center">
                                <i class="fas fa-box stat-icon text-info"></i>
                                <h3><?php echo $stats['total_products']; ?></h3>
                                <p class="text-muted">Products</p>
                            </div>
                        </div>
                    </div>

                    <!-- Order Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="stat-card text-center">
                                <i class="fas fa-shopping-cart stat-icon text-primary"></i>
                                <h3><?php echo $stats['total_orders']; ?></h3>
                                <p class="text-muted">Total Orders</p>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card text-center">
                                <i class="fas fa-clock stat-icon text-warning"></i>
                                <h3><?php echo $stats['pending_orders']; ?></h3>
                                <p class="text-muted">Pending Orders</p>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card text-center">
                                <i class="fas fa-check-circle stat-icon text-success"></i>
                                <h3><?php echo $stats['completed_orders']; ?></h3>
                                <p class="text-muted">Completed Orders</p>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="stat-card text-center">
                                <i class="fas fa-times-circle stat-icon text-danger"></i>
                                <h3><?php echo $stats['cancelled_orders']; ?></h3>
                                <p class="text-muted">Cancelled Orders</p>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activity -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5>Recent Users</h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Name</th>
                                                    <th>Type</th>
                                                    <th>Joined</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php while($user = $recent_users->fetch_assoc()): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($user['name']); ?></td>
                                                    <td><span class="badge bg-secondary"><?php echo $user['user_type']; ?></span></td>
                                                    <td><?php echo date('M j', strtotime($user['created_at'])); ?></td>
                                                </tr>
                                                <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5>Recent Products</h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Product</th>
                                                    <th>Seller</th>
                                                    <th>Price</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php while($product = $recent_products->fetch_assoc()): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                                                    <td><?php echo htmlspecialchars($product['seller_name']); ?></td>
                                                    <td>₹<?php echo $product['price']; ?></td>
                                                </tr>
                                                <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
