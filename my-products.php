<?php
session_start();
include 'config/database.php';
include 'includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check if user is a farmer
if ($_SESSION['user_type'] != 'farmer') {
    header("Location: dashboard.php");
    exit();
}

$farmer_id = $_SESSION['user_id'];

// Check if user is blocked
$stmt = $conn->prepare("SELECT is_blocked FROM users WHERE id = ?");
$stmt->bind_param("i", $farmer_id);
$stmt->execute();
$user_blocked = $stmt->get_result()->fetch_assoc()['is_blocked'] ?? 0;

// Get all products for this farmer
$products = get_farmer_products($conn, $farmer_id);

// Handle delete action via AJAX
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'delete') {
    $product_id = intval($_POST['product_id']);
    
    // Verify product belongs to this farmer
    if (is_farmer_product($conn, $product_id, $farmer_id)) {
        $result = delete_farmer_product($conn, $product_id, $farmer_id);
        echo json_encode($result);
        exit();
    } else {
        echo json_encode(['success' => false, 'error' => 'Unauthorized']);
        exit();
    }
}

// Handle toggle status action via AJAX
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'toggle_status') {
    $product_id = intval($_POST['product_id']);
    
    // Verify product belongs to this farmer
    if (is_farmer_product($conn, $product_id, $farmer_id)) {
        $stmt = $conn->prepare("SELECT status FROM products WHERE id = ?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $curr_status = $stmt->get_result()->fetch_assoc()['status'];
        $stmt->close();
        
        if ($curr_status != 'blocked') {
            $new_status = ($curr_status == 'active') ? 'inactive' : 'active';
            $update_stmt = $conn->prepare("UPDATE products SET status = ? WHERE id = ?");
            $update_stmt->bind_param("si", $new_status, $product_id);
            $update_stmt->execute();
            $update_stmt->close();
            echo json_encode(['success' => true]);
            exit();
        } else {
            echo json_encode(['success' => false, 'error' => 'Cannot change status of a blocked product']);
            exit();
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Unauthorized']);
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Products - Farmers Market</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .product-card {
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
        .product-image {
            height: 180px;
            object-fit: cover;
        }
        .stock-badge {
            font-size: 0.75rem;
            padding: 0.35rem 0.65rem;
        }
    </style>
</head>
<body>
    <?php include 'includes/navigation.php'; ?>

    <div class="container py-5">
        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="fas fa-box-open"></i> My Products</h2>
                <p class="text-muted">Manage your products and inventory</p>
            </div>
            <div>
                <?php if($user_blocked == 0): ?>
                    <a href="add-product.php" class="btn btn-success">
                        <i class="fas fa-plus"></i> Add New Product
                    </a>
                <?php else: ?>
                    <button class="btn btn-success" disabled title="Account Blocked">
                        <i class="fas fa-plus"></i> Add New Product
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="row mb-4">
            <?php
            $total_products = count($products);
            $in_stock = 0;
            $low_stock = 0;
            $out_of_stock = 0;
            
            foreach ($products as $p) {
                // Calculate stock status from quantity if column doesn't exist
                $stock_status = isset($p['stock_status']) ? $p['stock_status'] : calculate_stock_status($p['stock']);
                
                if ($stock_status == 'in_stock') $in_stock++;
                elseif ($stock_status == 'low_stock') $low_stock++;
                else $out_of_stock++;
            }
            ?>
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-0">Total Products</h6>
                                <h2 class="mb-0"><?php echo $total_products; ?></h2>
                            </div>
                            <i class="fas fa-box fa-2x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-0">In Stock</h6>
                                <h2 class="mb-0"><?php echo $in_stock; ?></h2>
                            </div>
                            <i class="fas fa-check-circle fa-2x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-dark">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-0">Low Stock</h6>
                                <h2 class="mb-0"><?php echo $low_stock; ?></h2>
                            </div>
                            <i class="fas fa-exclamation-triangle fa-2x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-danger text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-0">Out of Stock</h6>
                                <h2 class="mb-0"><?php echo $out_of_stock; ?></h2>
                            </div>
                            <i class="fas fa-times-circle fa-2x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Products Grid -->
        <?php if (empty($products)): ?>
            <div class="text-center py-5">
                <i class="fas fa-box-open fa-4x text-muted mb-3"></i>
                <h4>No Products Yet</h4>
                <p class="text-muted">Start by adding your first product!</p>
                <?php if($user_blocked == 0): ?>
                    <a href="add-product.php" class="btn btn-success">
                        <i class="fas fa-plus"></i> Add First Product
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($products as $product): ?>
                    <?php 
                    // Calculate stock status from quantity if column doesn't exist
                    $stock_status = isset($product['stock_status']) ? $product['stock_status'] : calculate_stock_status($product['stock']);
                    ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card h-100 product-card">
                            <img src="<?php echo htmlspecialchars($product['image']); ?>" 
                                 class="card-img-top product-image" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="badge bg-<?php echo $product['category'] == 'vegetables' ? 'success' : 'warning'; ?>">
                                        <?php echo ucfirst($product['category']); ?>
                                    </span>
                                <div>
                                    <span class="badge bg-<?php echo get_stock_status_badge($stock_status); ?> stock-badge">
                                        <?php echo get_stock_status_text($stock_status); ?>
                                    </span>
                                    <?php if ($product['status'] == 'blocked'): ?>
                                        <span class="badge bg-danger stock-badge ms-1" title="Blocked by Admin">
                                            <i class="fas fa-lock"></i> Blocked
                                        </span>
                                    <?php elseif ($product['status'] == 'inactive'): ?>
                                        <span class="badge bg-secondary stock-badge ms-1" title="Disabled by you">
                                            <i class="fas fa-eye-slash"></i> Inactive
                                        </span>
                                    <?php endif; ?>
                                </div>
                                </div>
                                <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                                <p class="card-text text-muted small">
                                    <?php echo htmlspecialchars(substr($product['description'], 0, 100)); ?>
                                    <?php echo strlen($product['description']) > 100 ? '...' : ''; ?>
                                </p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong class="text-success h5">₹<?php echo number_format($product['price'], 2); ?></strong>
                                    </div>
                                    <div>
                                        <small class="text-muted">
                                            <i class="fas fa-cubes"></i> <?php echo $product['stock']; ?> kg
                                        </small>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer bg-white border-top-0">
                                <div class="d-flex justify-content-between gap-1">
                                <?php if ($product['status'] == 'blocked'): ?>
                                    <button class="btn btn-sm btn-outline-primary disabled" title="Cannot edit a blocked product">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                <?php else: ?>
                                    <a href="edit-my-product.php?id=<?php echo $product['id']; ?>" 
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <button class="btn btn-sm <?php echo $product['status'] == 'active' ? 'btn-outline-warning' : 'btn-outline-success'; ?>" 
                                            onclick="toggleStatus(<?php echo $product['id']; ?>)">
                                        <i class="fas fa-<?php echo $product['status'] == 'active' ? 'eye-slash' : 'eye'; ?>"></i> 
                                        <?php echo $product['status'] == 'active' ? 'Disable' : 'Enable'; ?>
                                    </button>
                                <?php endif; ?>
                                    <button class="btn btn-sm btn-outline-danger" 
                                            onclick="deleteProduct(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>')">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="fas fa-exclamation-triangle"></i> Confirm Delete</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete this product?</p>
                    <p><strong id="deleteProductName"></strong></p>
                    <p class="text-muted small">This action cannot be undone. The product will be permanently removed.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteBtn">
                        <i class="fas fa-trash"></i> Delete Product
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let deleteProductId = null;
        
        function deleteProduct(productId, productName) {
            deleteProductId = productId;
            document.getElementById('deleteProductName').textContent = productName;
            var deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
            deleteModal.show();
        }
        
        document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
            if (deleteProductId) {
                var formData = new FormData();
                formData.append('action', 'delete');
                formData.append('product_id', deleteProductId);
                
                fetch('my-products.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + data.error);
                    }
                })
                .catch(error => {
                    alert('An error occurred. Please try again.');
                });
            }
        });
        
        function toggleStatus(productId) {
            var formData = new FormData();
            formData.append('action', 'toggle_status');
            formData.append('product_id', productId);
            
            fetch('my-products.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Error: ' + data.error);
                }
            })
            .catch(error => {
                alert('An error occurred. Please try again.');
            });
        }
    </script>
</body>
</html>
