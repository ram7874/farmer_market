<?php
session_start();
include 'config/database.php';
include 'config/languages.php'; // Include language configuration
include 'includes/functions.php';
include 'includes/cart-functions.php';

$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

// Check user type
$user_type = isset($_SESSION['user_type']) ? $_SESSION['user_type'] : null;

// Handle cart updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_cart'])) {
        foreach ($_POST['quantity'] as $product_id => $quantity) {
            update_cart_quantity($conn, $product_id, $quantity, $user_id);
        }
    }
    
    if (isset($_POST['remove_item'])) {
        $product_id = $_POST['remove_item'];
        remove_from_cart($conn, $product_id, $user_id);
    }
}

// Get cart contents
$cart_items = get_cart_contents($conn, $user_id);
$cart_total = get_cart_total($conn, $user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('cart'); ?> - Farmers Market</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/navigation.php'; ?>

    <!-- Cart Header -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h2><?php echo t('cart'); ?></h2>
                    <p class="text-muted"><?php echo t('review_items_before_checkout'); ?></p>
                </div>
                <div class="col-md-6 text-end">
                    <a href="products.php" class="btn btn-outline-success">
                        <i class="fas fa-arrow-left"></i> <?php echo t('continue_shopping'); ?>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Cart Content -->
    <section class="py-4">
        <div class="container">
            <?php if(empty($cart_items)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> <?php echo t('your_cart_empty'); ?> 
                    <a href="products.php" class="alert-link"><?php echo t('start_shopping'); ?></a>
                </div>
            <?php else: ?>
                <form method="POST" action="cart.php">
                    <div class="row">
                        <div class="col-lg-8">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0"><?php echo t('cart_items'); ?></h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table">
                                            <thead>
                                                <tr>
                                                    <th><?php echo t('product'); ?></th>
                                                    <th><?php echo t('price'); ?></th>
                                                    <th><?php echo t('quantity'); ?></th>
                                                    <th><?php echo t('subtotal'); ?></th>
                                                    <th><?php echo t('action'); ?></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach($cart_items as $item): ?>
                                                    <tr>
                                                        <td>
                                                            <div class="d-flex align-items-center">
                                                                <img src="<?php echo htmlspecialchars($item['image']); ?>" 
                                                                     alt="<?php echo htmlspecialchars($item['name']); ?>"
                                                                     style="width: 50px; height: 50px; object-fit: cover;"
                                                                     class="me-3">
                                                                <div>
                                                                    <h6 class="mb-0"><?php echo htmlspecialchars($item['name']); ?></h6>
                                                                    <small class="text-muted"><?php echo t('seller'); ?>: <?php echo htmlspecialchars($item['seller_name']); ?></small>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td>₹<?php echo number_format($item['price'], 2); ?></td>
                                                        <td>
                                                            <input type="number" 
                                                                   name="quantity[<?php echo $item['product_id']; ?>]"
                                                                   value="<?php echo $item['quantity']; ?>"
                                                                   min="<?php echo isset($item['min_order']) ? $item['min_order'] : 1; ?>" 
                                                                   max="<?php echo $item['stock']; ?>"
                                                                   class="form-control"
                                                                   style="width: 80px;">
                                                        </td>
                                                        <td>₹<?php echo number_format($item['subtotal'], 2); ?></td>
                                                        <td>
                                                            <button type="submit" 
                                                                    name="remove_item" 
                                                                    value="<?php echo $item['product_id']; ?>"
                                                                    class="btn btn-sm btn-danger">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="card-footer">
                                    <button type="submit" name="update_cart" class="btn btn-primary">
                                        <i class="fas fa-sync"></i> <?php echo t('update_cart'); ?>
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0"><?php echo t('order_summary'); ?></h5>
                                </div>
                                <div class="card-body">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span><?php echo t('subtotal'); ?>:</span>
                                        <span>₹<?php echo number_format($cart_total, 2); ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span><?php echo t('shipping'); ?>:</span>
                                        <span>₹50.00</span>
                                    </div>
                                    <hr>
                                    <div class="d-flex justify-content-between fw-bold">
                                        <span><?php echo t('total'); ?>:</span>
                                        <span>₹<?php echo number_format($cart_total + 50, 2); ?></span>
                                    </div>
                                </div>
                                <div class="card-footer">
                                    <?php if(isset($_SESSION['user_id'])): ?>
                                        <a href="checkout.php" class="btn btn-success w-100">
                                            <i class="fas fa-credit-card"></i> <?php echo t('proceed_to_checkout'); ?>
                                        </a>
                                    <?php else: ?>
                                        <div class="alert alert-warning mb-2">
                                            <i class="fas fa-info-circle"></i> <?php echo t('please'); ?> 
                                            <a href="login.php" class="alert-link"><?php echo t('login'); ?></a> <?php echo t('to_checkout'); ?>
                                        </div>
                                        <a href="checkout.php" class="btn btn-success w-100">
                                            <i class="fas fa-credit-card"></i> <?php echo t('proceed_as_guest'); ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-light py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5><?php echo t('farmers_market'); ?></h5>
                    <p><?php echo t('footer_desc'); ?></p>
                </div>
                <div class="col-md-6">
                    <h5><?php echo t('contact_us'); ?></h5>
                    <p><?php echo t('email'); ?>: info@farmersmarket.com<br>
                    <?php echo t('phone'); ?>: +91 9876543210</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
