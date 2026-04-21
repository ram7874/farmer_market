<?php
session_start();
include 'config/database.php';
include 'includes/functions.php';
include 'includes/review_functions.php';
include 'config/languages.php';

// Function to get correct product image path
function get_product_image($image_path) {
    if (empty($image_path)) {
        return 'assets/images/foodbg.jpg';
    }
    if (filter_var($image_path, FILTER_VALIDATE_URL)) {
        return $image_path;
    }
    if (strpos($image_path, 'image/') === 0) {
        return 'assets/images/' . substr($image_path, 6);
    }
    if (strpos($image_path, 'assets/images/') !== 0 && strpos($image_path, 'uploads/') !== 0) {
        return 'assets/images/' . $image_path;
    }
    return $image_path;
}

$search = isset($_GET['search']) ? $_GET['search'] : '';
$category = isset($_GET['category']) ? $_GET['category'] : '';
$product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;
$view_mode = $product_id > 0 ? 'detail' : 'list';

// Handle product disable/enable actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'farmer') {
    if (isset($_POST['disable_product_id'])) {
        $disable_id = intval($_POST['disable_product_id']);
        $farmer_id = $_SESSION['user_id'];
        $stmt = $conn->prepare("UPDATE products SET status = 'inactive' WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $disable_id, $farmer_id);
        $stmt->execute();
        $stmt->close();
        header("Location: products.php");
        exit();
    } elseif (isset($_POST['enable_product_id'])) {
        $enable_id = intval($_POST['enable_product_id']);
        $farmer_id = $_SESSION['user_id'];
        $stmt = $conn->prepare("UPDATE products SET status = 'active' WHERE id = ? AND user_id = ? AND status != 'blocked'");
        $stmt->bind_param("ii", $enable_id, $farmer_id);
        $stmt->execute();
        $stmt->close();
        header("Location: products.php");
        exit();
    }
}

// Fetch single product detail if product_id is provided
if ($view_mode === 'detail') {
    if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'farmer') {
        $farmer_id = $_SESSION['user_id'];
        $sql = "SELECT p.*, u.name as user_name, u.user_type, u.email as seller_email, u.phone as seller_phone
                FROM products p 
                JOIN users u ON p.user_id = u.id 
                WHERE p.id = ? AND (p.status = 'active' OR (p.status IN ('inactive', 'blocked') AND p.user_id = ?))";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $product_id, $farmer_id);
    } else {
        $sql = "SELECT p.*, u.name as user_name, u.user_type, u.email as seller_email, u.phone as seller_phone
                FROM products p 
                JOIN users u ON p.user_id = u.id 
                WHERE p.id = ? AND p.status = 'active' AND u.is_blocked = 0";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $product_id);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $product_detail = $result->fetch_assoc();
        
        // Get product reviews statistics
        $product_avg_rating = get_product_average_rating($conn, $product_id);
        $product_total_reviews = get_product_total_reviews($conn, $product_id);
        $product_reviews = get_product_reviews($conn, $product_id, 5, 0);
        
        // Check if current user can review
        $can_review = false;
        $has_reviewed = false;
        $user_review = null;
        if (isset($_SESSION['user_id'])) {
            $can_review = user_has_purchased_product($conn, $_SESSION['user_id'], $product_id);
            $has_reviewed = user_has_reviewed_product($conn, $_SESSION['user_id'], $product_id);
            if ($has_reviewed) {
                $user_review = get_user_product_review($conn, $_SESSION['user_id'], $product_id);
            }
        }
    } else {
        $view_mode = 'list';
        $error_message = "Product not found or no longer available.";
    }
    $stmt->close();
}

// Fetch products list if not in detail view
if ($view_mode === 'list') {
if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'farmer') {
        $farmer_id = $_SESSION['user_id'];
        // Check if farmer is blocked
        $stmt = $conn->prepare("SELECT is_blocked FROM users WHERE id = ?");
        $stmt->bind_param("i", $farmer_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $farmer_blocked = $result->fetch_assoc()['is_blocked'] ?? 0;
        $stmt->close();
        if($farmer_blocked == 1) {
            ?>
            <!DOCTYPE html>
            <html>
            <head>
                <title>Account Blocked</title>
                <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
            </head>
            <body class="bg-light">
                <div class="container mt-5">
                    <div class="row justify-content-center">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-body text-center">
                                    <i class="fas fa-ban fa-5x text-danger mb-4"></i>
                                    <h2 class="card-title text-danger">Account Blocked</h2>
                                    <p class="card-text">Your account has been temporarily blocked by admin. Please contact support for more information.</p>
                                    <a href="dashboard.php" class="btn btn-primary">Dashboard</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </body>
            </html>
            <?php
            exit();
        }
        if (!empty($search)) {
            $category = $conn->real_escape_string($category);
            $sql = "SELECT p.*, u.name as user_name, u.user_type
                    FROM products p
                    JOIN users u ON p.user_id = u.id
                    WHERE p.user_id = $farmer_id
                    AND p.category = '$category'
                    ORDER BY p.created_at DESC";
        } else {
            $sql = "SELECT p.*, u.name as user_name, u.user_type
                    FROM products p
                    JOIN users u ON p.user_id = u.id
                    WHERE p.user_id = $farmer_id
                    ORDER BY p.created_at DESC";
        }
    } else {
        if (!empty($search)) {
            $searchTerm = $conn->real_escape_string($search);
            $sql = "SELECT p.*, u.name as user_name, u.user_type
                    FROM products p
                    JOIN users u ON p.user_id = u.id
                    WHERE p.status = 'active' AND u.is_blocked = 0
                    AND (p.name LIKE '%$searchTerm%' OR p.description LIKE '%$searchTerm%' OR p.category LIKE '%$searchTerm%')
                    ORDER BY p.created_at DESC";
        } elseif (!empty($category)) {
            $category = $conn->real_escape_string($category);
            $sql = "SELECT p.*, u.name as user_name, u.user_type
                    FROM products p
                    JOIN users u ON p.user_id = u.id
                    WHERE p.status = 'active' AND u.is_blocked = 0
                    AND p.category = '$category'
                    ORDER BY p.created_at DESC";
        } else {
            $sql = "SELECT p.*, u.name as user_name, u.user_type
                    FROM products p
                    JOIN users u ON p.user_id = u.id
                    WHERE p.status = 'active' AND u.is_blocked = 0
                    ORDER BY p.created_at DESC";
        }
    }

    $result = $conn->query($sql);
    $products = $result->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('products'); ?> - <?php echo t('farmers_market'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .star-rating {
            display: flex;
            flex-direction: row-reverse;
            justify-content: flex-end;
        }
        .star-rating input {
            display: none;
        }
        .star-rating label {
            cursor: pointer;
            font-size: 1.5rem;
            color: #ddd;
            transition: color 0.2s;
        }
        .star-rating label:before {
            content: '\f005';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
        }
        .star-rating label:hover,
        .star-rating label:hover ~ label,
        .star-rating input:checked ~ label {
            color: #ffc107;
        }
        .review-card {
            border-left: 3px solid #28a745;
        }
    </style>
</head>
<body>
    <?php include 'includes/navigation.php'; ?>

    <!-- Products Header -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <?php if ($view_mode === 'detail' && isset($product_detail)): ?>
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb">
                                <li class="breadcrumb-item"><a href="products.php"><?php echo t('all_products'); ?></a></li>
                                <li class="breadcrumb-item active"><?php echo htmlspecialchars($product_detail['name']); ?></li>
                            </ol>
                        </nav>
                        <h2><?php echo htmlspecialchars($product_detail['name']); ?></h2>
                        <p class="text-muted"><?php echo t('product_details'); ?></p>
                    <?php else: ?>
                        <?php if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'farmer'): ?>
                            <h2>My Products</h2>
                            <p class="text-muted">Products added by you</p>
                        <?php else: ?>
                            <h2><?php echo t('all_products'); ?></h2>
                            <p class="text-muted"><?php echo t('fresh_produce'); ?></p>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <div class="col-md-6">
                    <div class="d-flex justify-content-end align-items-start gap-2">
                        <?php if ($view_mode === 'detail' && isset($product_detail)): ?>
                            <a href="products.php" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left"></i> <?php echo t('back_to_products'); ?>
                            </a>
                        <?php else: ?>
                            <form method="GET" action="products.php" class="d-flex">
                                <input type="text" name="search" class="form-control me-2" 
                                       placeholder="Search products..." 
                                       value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>"
                                       style="width: 250px;">
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-search"></i>
                                </button>
                                <?php if (isset($_GET['search']) && !empty($_GET['search'])): ?>
                                    <a href="products.php" class="btn btn-outline-secondary ms-1">
                                        <i class="fas fa-times"></i>
                                    </a>
                                <?php endif; ?>
                            </form>
                            <a href="products.php?category=fruits" class="btn btn-warning">
                                <i class="fas fa-apple-alt"></i> Fruits
                            </a>
                            <a href="products.php?category=vegetables" class="btn btn-success">
                                <i class="fas fa-carrot"></i> Vegetables
                            </a>
                            <?php if (isset($_SESSION['user_type']) && $_SESSION['user_type'] == 'farmer'): ?>
                                <a href="add-product.php" class="btn btn-success">
                                    <i class="fas fa-plus"></i> <?php echo t('register_new_product'); ?>
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Product Detail View -->
    <?php if ($view_mode === 'detail' && isset($product_detail)): ?>
        <section class="py-4">
            <div class="container">
                <?php if (isset($error_message)): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i> <?php echo $error_message; ?>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <div class="col-md-6">
                            <img src="<?php echo get_product_image($product_detail['image']); ?>" 
                                 class="img-fluid rounded" 
                                 alt="<?php echo htmlspecialchars($product_detail['name']); ?>"
                                 style="max-height: 400px; object-fit: cover;">
                        </div>
                        <div class="col-md-6">
                            <div class="product-details">
                                <h3 class="mb-3"><?php echo htmlspecialchars($product_detail['name']); ?></h3>
                                
                                <div class="mb-3">
                                    <span class="badge bg-<?php echo $product_detail['category'] == 'vegetables' ? 'success' : 'warning'; ?> fs-6">
                                        <?php echo t($product_detail['category']); ?>
                                    </span>
                                    <?php if($product_detail['featured']): ?>
                                        <span class="badge bg-danger fs-6"><?php echo t('featured'); ?></span>
                                    <?php endif; ?>
                                </div>
                                
                                <h4 class="text-success mb-3">
                                    ₹<?php echo number_format($product_detail['price'], 2); ?> 
                                    <small class="text-muted">per kg</small>
                                </h4>
                                
                                <!-- Rating Display -->
                                <?php if ($product_total_reviews > 0): ?>
                                <div class="mb-3">
                                    <div class="d-flex align-items-center">
                                        <?php
                                        $full_stars = floor($product_avg_rating);
                                        $half_star = ($product_avg_rating - $full_stars) >= 0.5;
                                        for ($i = 0; $i < $full_stars; $i++) {
                                            echo '<i class="fas fa-star text-warning"></i>';
                                        }
                                        if ($half_star) {
                                            echo '<i class="fas fa-star-half-alt text-warning"></i>';
                                        }
                                        for ($i = $full_stars + ($half_star ? 1 : 0); $i < 5; $i++) {
                                            echo '<i class="far fa-star text-warning"></i>';
                                        }
                                        ?>
                                        <span class="ms-2">
                                            <strong><?php echo number_format($product_avg_rating, 1); ?></strong> 
                                            (<?php echo $product_total_reviews; ?> reviews)
                                        </span>
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <div class="mb-3">
                                    <p class="mb-1"><strong>Stock Available:</strong> <?php echo $product_detail['stock']; ?> kg</p>
                                    <p class="mb-1"><strong><?php echo t('minimum_order'); ?>:</strong> <?php echo isset($product_detail['min_order']) ? $product_detail['min_order'] : 1; ?> kg</p>
                                </div>
                                
                                <div class="mb-4">
                                    <h5>Description</h5>
                                    <p class="text-muted"><?php echo nl2br(htmlspecialchars($product_detail['description'])); ?></p>
                                </div>
                                
                                <div class="seller-info mb-4 p-3 bg-light rounded">
                                    <h5>Seller Information</h5>
                                    <p class="mb-1">
                                        <strong><?php echo htmlspecialchars($product_detail['user_name']); ?></strong>
                                        <span class="badge bg-<?php echo $product_detail['user_type'] == 'farmer' ? 'primary' : 'info'; ?>">
                                            <?php echo ucfirst($product_detail['user_type']); ?>
                                        </span>
                                    </p>
                                    <?php if (!empty($product_detail['seller_email'])): ?>
                                        <p class="mb-1"><strong>Email:</strong> <?php echo htmlspecialchars($product_detail['seller_email']); ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($product_detail['seller_phone'])): ?>
                                        <p class="mb-1"><strong>Phone:</strong> <?php echo htmlspecialchars($product_detail['seller_phone']); ?></p>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'farmer'): ?>
                                <div class="d-flex gap-2">
                                    <button type="button" 
                                            class="btn btn-success btn-lg add-to-cart" 
                                            data-product-id="<?php echo $product_detail['id']; ?>"
                                            data-product-name="<?php echo htmlspecialchars($product_detail['name']); ?>"
                                            data-product-price="<?php echo $product_detail['price']; ?>"
                                            data-product-stock="<?php echo $product_detail['stock']; ?>"
                                            data-min-order="<?php echo isset($product_detail['min_order']) ? $product_detail['min_order'] : 1; ?>">
                                        <i class="fas fa-shopping-cart"></i> <?php echo t('add_to_cart'); ?>
                                    </button>
                                    
                                    <a href="products.php" class="btn btn-outline-secondary btn-lg">
                                        <i class="fas fa-arrow-left"></i> <?php echo t('continue_shopping'); ?>
                                    </a>
                                </div>
                                <?php endif; ?>
                                
                                <div class="mt-3 text-muted">
                                    <small>
                                        <?php echo t('listed_on'); ?> <?php echo date('F j, Y', strtotime($product_detail['created_at'])); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Reviews Section -->
                    <div class="row mt-5">
                        <div class="col-12">
                            <hr>
                            <h4 class="mb-4"><i class="fas fa-star text-warning"></i> Product Reviews</h4>
                            
                            <!-- Review Form -->
                            <?php if (isset($_SESSION['user_id'])): ?>
                                <?php if ($can_review): ?>
                                    <div class="card mb-4">
                                        <div class="card-header bg-success text-white">
                                            <h5 class="mb-0"><?php echo $has_reviewed ? 'Update Your Review' : 'Write a Review'; ?></h5>
                                        </div>
                                        <div class="card-body">
                                            <div id="reviewMessage"></div>
                                            <form id="reviewForm">
                                                <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                                                
                                                <div class="mb-3">
                                                    <label class="form-label">Your Rating *</label>
                                                    <div class="star-rating">
                                                        <input type="radio" id="star5" name="rating" value="5" <?php echo (isset($user_review['rating']) && $user_review['rating'] == 5) ? 'checked' : ''; ?> />
                                                        <label for="star5" title="5 stars"></label>
                                                        
                                                        <input type="radio" id="star4" name="rating" value="4" <?php echo (isset($user_review['rating']) && $user_review['rating'] == 4) ? 'checked' : ''; ?> />
                                                        <label for="star4" title="4 stars"></label>
                                                        
                                                        <input type="radio" id="star3" name="rating" value="3" <?php echo (isset($user_review['rating']) && $user_review['rating'] == 3) ? 'checked' : ''; ?> />
                                                        <label for="star3" title="3 stars"></label>
                                                        
                                                        <input type="radio" id="star2" name="rating" value="2" <?php echo (isset($user_review['rating']) && $user_review['rating'] == 2) ? 'checked' : ''; ?> />
                                                        <label for="star2" title="2 stars"></label>
                                                        
                                                        <input type="radio" id="star1" name="rating" value="1" <?php echo (isset($user_review['rating']) && $user_review['rating'] == 1) ? 'checked' : ''; ?> />
                                                        <label for="star1" title="1 star"></label>
                                                    </div>
                                                </div>
                                                
                                                <div class="mb-3">
                                                    <label for="review" class="form-label">Your Review (Optional)</label>
                                                    <textarea class="form-control" id="review" name="review" rows="4" placeholder="Share your experience with this product..."><?php echo isset($user_review['review']) ? htmlspecialchars($user_review['review']) : ''; ?></textarea>
                                                </div>
                                                
                                                <button type="submit" class="btn btn-success">
                                                    <i class="fas fa-paper-plane"></i> <?php echo $has_reviewed ? 'Update Review' : 'Submit Review'; ?>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <?php if (!$has_reviewed): ?>
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle"></i> Purchase this product to write a review.
                                    </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle"></i> Please <a href="login.php">login</a> to write a review.
                                </div>
                            <?php endif; ?>
                            
                            <!-- Reviews List -->
                            <?php if (count($product_reviews) > 0): ?>
                                <div class="row">
                                    <?php foreach ($product_reviews as $review): ?>
                                        <div class="col-md-6 mb-3">
                                            <div class="card review-card">
                                                <div class="card-body">
                                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($review['user_name']); ?></strong>
                                                            <div class="star-rating-small">
                                                                <?php
                                                                for ($i = 1; $i <= 5; $i++) {
                                                                    if ($i <= $review['rating']) {
                                                                        echo '<i class="fas fa-star text-warning small"></i>';
                                                                    } else {
                                                                        echo '<i class="far fa-star text-warning small"></i>';
                                                                    }
                                                                }
                                                                ?>
                                                            </div>
                                                        </div>
                                                        <small class="text-muted"><?php echo date('M j, Y', strtotime($review['created_at'])); ?></small>
                                                    </div>
                                                    <?php if ($review['review']): ?>
                                                        <p class="mb-0"><?php echo nl2br(htmlspecialchars($review['review'])); ?></p>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php if ($product_total_reviews > 5): ?>
                                    <div class="text-center mt-3">
                                        <button class="btn btn-outline-primary">View All <?php echo $product_total_reviews; ?> Reviews</button>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="alert alert-secondary">
                                    <i class="fas fa-star"></i> No reviews yet. Be the first to review this product!
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    <?php else: ?>
        <!-- Products Grid -->
        <section class="py-4">
            <div class="container">
                <?php if(isset($error_message)): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i> <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>
                
                <?php if(empty($products)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> <?php echo t('no_products'); ?>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach($products as $product): ?>
                            <div class="col-md-4 mb-4">
                            <div class="card h-100 <?php echo (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'farmer' && in_array($product['status'], ['inactive', 'blocked'])) ? 'opacity-50' : ''; ?>">
                                    <a href="products.php?product_id=<?php echo $product['id']; ?>" class="text-decoration-none">
                                        <img src="<?php echo get_product_image($product['image']); ?>" 
                                             class="card-img-top" alt="<?php echo htmlspecialchars($product['name']); ?>"
                                             style="height: 200px; object-fit: cover;">
                                    </a>
                                    <div class="card-body">
                                        <h5 class="card-title">
                                            <a href="products.php?product_id=<?php echo $product['id']; ?>" class="text-decoration-none text-dark">
                                                <?php echo htmlspecialchars($product['name']); ?>
                                            </a>
                                        </h5>
                                        <p class="card-text">
                                            <span class="badge bg-<?php echo $product['category'] == 'vegetables' ? 'success' : 'warning'; ?>">
                                                <?php echo t($product['category']); ?>
                                            </span>
                                            <?php if($product['featured']): ?>
                                                <span class="badge bg-danger">Featured</span>
                                            <?php endif; ?>
                                        </p>
                                        <p class="card-text">
                                            <strong>₹<?php echo number_format($product['price'], 2); ?></strong> 
                                            <small class="text-muted">per kg</small>
                                        </p>
                                        <p class="card-text">
                                            <small><?php echo t('stock_available'); ?>: <?php echo $product['stock']; ?> <?php echo t('units'); ?></small>
                                            <br><small class="text-info"><?php echo t('minimum_order'); ?>: <?php echo isset($product['min_order']) ? $product['min_order'] : 1; ?> <?php echo t('units'); ?></small>
                                        </p>
                                        <?php if ($product['stock'] == 0): ?>
                                            <div class="alert alert-danger p-1 mb-2" style="font-size: 0.95em;">Currently Unavailable</div>
                                        <?php endif; ?>
                                        <p class="card-text">
                                            <small><?php echo htmlspecialchars(substr($product['description'], 0, 100)) . '...'; ?></small>
                                        </p>
                                        <p class="card-text">
                                            <small class="text-muted">
                                                <?php echo t('seller'); ?>: <strong><?php echo htmlspecialchars($product['user_name']); ?></strong>
                                                <span class="badge bg-<?php echo $product['user_type'] == 'farmer' ? 'primary' : 'info'; ?>">
                                                    <?php echo t($product['user_type']); ?>
                                                </span>
                                            </small>
                                        </p>
                                    </div>
                                    <div class="card-footer">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <small class="text-muted">
                                                <?php echo t('listed_on'); ?> <?php echo date('M j, Y', strtotime($product['created_at'])); ?>
                                                <?php if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'farmer'): ?>
                                                <span class="badge bg-<?php echo $product['status'] == 'active' ? 'success' : ($product['status'] == 'blocked' ? 'danger' : 'secondary'); ?> ms-2">
                                                        <?php echo ucfirst($product['status']); ?>
                                                    </span>
                                                <?php endif; ?>
                                            </small>
                                            <div class="d-flex gap-1">
                                                <a href="products.php?product_id=<?php echo $product['id']; ?>" class="btn btn-outline-primary btn-sm">
                                                    <i class="fas fa-eye"></i> View Details
                                                </a>
                                                <?php if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'farmer'): ?>
                                                <?php if ($product['status'] == 'blocked'): ?>
                                                    <button class="btn btn-danger btn-sm" disabled title="Blocked by Admin">
                                                        <i class="fas fa-lock"></i> Blocked by Admin
                                                    </button>
                                                <?php elseif ($product['status'] == 'active'): ?>
                                                        <form method="POST" style="display:inline;">
                                                            <input type="hidden" name="disable_product_id" value="<?php echo $product['id']; ?>">
                                                            <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to disable this product?');">
                                                                <i class="fas fa-ban"></i> Disable
                                                            </button>
                                                        </form>
                                                    <?php else: ?>
                                                        <form method="POST" style="display:inline;">
                                                            <input type="hidden" name="enable_product_id" value="<?php echo $product['id']; ?>">
                                                            <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Are you sure you want to enable this product?');">
                                                                <i class="fas fa-check"></i> Enable
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                <?php elseif (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'farmer'): ?>
                                                    <button type="button"
                                                        class="btn btn-success btn-sm add-to-cart"
                                                        data-product-id="<?php echo $product['id']; ?>"
                                                        data-product-name="<?php echo htmlspecialchars($product['name']); ?>"
                                                        data-product-price="<?php echo $product['price']; ?>"
                                                        data-product-stock="<?php echo $product['stock']; ?>"
                                                        data-min-order="<?php echo isset($product['min_order']) ? $product['min_order'] : 1; ?>"
                                                        <?php if ($product['stock'] == 0) echo 'disabled'; ?>>
                                                        <i class="fas fa-shopping-cart"></i> Add to Cart
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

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
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Add to cart functionality
        const addToCartButtons = document.querySelectorAll('.add-to-cart');
        
        addToCartButtons.forEach(button => {
            button.addEventListener('click', function() {
                const productId = this.dataset.productId;
                const productName = this.dataset.productName;
                const productPrice = this.dataset.productPrice;
                const productStock = this.dataset.productStock;
                const minOrder = this.dataset.minOrder || 1;
                
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';
                
                fetch('api/add-to-cart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `product_id=${productId}&quantity=${minOrder}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        updateCartCount();
                        showNotification('Item added to cart!', 'success');
                        this.innerHTML = '<i class="fas fa-check"></i> Added';
                        setTimeout(() => {
                            this.innerHTML = '<i class="fas fa-shopping-cart"></i> Add to Cart';
                        }, 2000);
                    } else {
                        showNotification(data.message, 'error');
                        this.innerHTML = '<i class="fas fa-shopping-cart"></i> Add to Cart';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Error adding to cart', 'error');
                    this.innerHTML = '<i class="fas fa-shopping-cart"></i> Add to Cart';
                });
            });
        });
        
        // Review form submission
        const reviewForm = document.getElementById('reviewForm');
        if (reviewForm) {
            reviewForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const rating = document.querySelector('input[name="rating"]:checked');
                if (!rating) {
                    showNotification('Please select a rating!', 'error');
                    return;
                }
                
                const formData = new FormData(this);
                const submitBtn = this.querySelector('button[type="submit"]');
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
                submitBtn.disabled = true;
                
                fetch('api/submit-product-review.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    const messageDiv = document.getElementById('reviewMessage');
                    if (data.success) {
                        messageDiv.innerHTML = '<div class="alert alert-success"><i class="fas fa-check"></i> ' + data.message + '</div>';
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        messageDiv.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> ' + data.message + '</div>';
                    }
                    submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Review';
                    submitBtn.disabled = false;
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Error submitting review', 'error');
                    submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Review';
                    submitBtn.disabled = false;
                });
            });
        }
        
        function updateCartCount() {
            fetch('api/get-cart-count.php')
                .then(response => response.json())
                .then(data => {
                    const cartCount = document.querySelector('.cart-count');
                    if (cartCount) {
                        cartCount.textContent = data.count;
                    }
                })
                .catch(error => console.error('Error:', error));
        }
        
        function showNotification(message, type) {
            const notification = document.createElement('div');
            notification.className = `alert alert-${type}`;
            notification.textContent = message;
            notification.style.position = 'fixed';
            notification.style.top = '20px';
            notification.style.right = '20px';
            notification.style.zIndex = '9999';
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }
        
        updateCartCount();
    });
    </script>
</body>
</html>
