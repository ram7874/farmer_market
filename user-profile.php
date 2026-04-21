<?php
session_start();
include 'config/database.php';
include 'includes/functions.php';

$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$user_id) {
    header('Location: dashboard.php');
    exit();
}

$user = get_user_by_id($conn, $user_id);
$products = get_user_products($conn, $user_id);

if (!$user) {
    header('Location: dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($user['name']); ?> - Profile</title>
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
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">Dashboard</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="login.php">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="register.php">Register</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Profile Header -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row">
                <div class="col-md-8">
                    <h2><?php echo htmlspecialchars($user['name']); ?></h2>
                    <p class="text-muted">
                        <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user['email']); ?> | 
                        <i class="fas fa-phone"></i> <?php echo htmlspecialchars($user['phone']); ?>
                    </p>
                    <span class="badge bg-<?php echo $user['user_type'] == 'farmer' ? 'primary' : 'warning'; ?> fs-6">
                        <i class="fas fa-<?php echo $user['user_type'] == 'farmer' ? 'seedling' : 'store'; ?>"></i>
                        <?php echo ucfirst($user['user_type']); ?>
                    </span>
                </div>
                <div class="col-md-4 text-end">
                    <a href="dashboard.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- User Details -->
    <section class="py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-info-circle"></i> User Details</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Name:</strong> <?php echo htmlspecialchars($user['name']); ?></p>
                                    <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($user['phone']); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Type:</strong> <?php echo ucfirst($user['user_type']); ?></p>
                                    <p><strong>Joined:</strong> <?php echo date('F j, Y', strtotime($user['created_at'])); ?></p>
                                    <p><strong>Last Updated:</strong> <?php echo date('F j, Y', strtotime($user['updated_at'])); ?></p>
                                </div>
                            </div>
                            <div class="mt-3">
                                <p><strong>Address:</strong></p>
                                <p><?php echo nl2br(htmlspecialchars($user['address'])); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-chart-bar"></i> Statistics</h5>
                        </div>
                        <div class="card-body">
                            <p><strong>Total Products:</strong> <?php echo count($products); ?></p>
                            <p><strong>Account Type:</strong> 
                                <span class="badge bg-<?php echo $user['user_type'] == 'farmer' ? 'primary' : 'warning'; ?>">
                                    <?php echo ucfirst($user['user_type']); ?>
                                </span>
                            </p>
                            <p><strong>Status:</strong> 
                                <span class="badge bg-success">Active</span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- User Products -->
    <section class="py-4">
        <div class="container">
            <h3><i class="fas fa-box"></i> Products by <?php echo htmlspecialchars($user['name']); ?></h3>
            
            <?php if(empty($products)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> No products listed yet.
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach($products as $product): ?>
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
                                        <small class="text-muted">per kg</small>
                                    </p>
                                    <p class="card-text">
                                        <small>Stock: <?php echo $product['stock']; ?> kg</small>
                                    </p>
                                    <p class="card-text">
                                        <small><?php echo htmlspecialchars(substr($product['description'], 0, 100)) . '...'; ?></small>
                                    </p>
                                </div>
                                <div class="card-footer">
                                    <small class="text-muted">
                                        Listed on <?php echo date('M j, Y', strtotime($product['created_at'])); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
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
