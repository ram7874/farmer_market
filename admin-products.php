<?php
session_start();
include 'config/database.php';
include 'includes/functions.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin-login.php");
    exit();
}

// Auto-update database schema if 'blocked' is missing in ENUM
$check_enum = $conn->query("SHOW COLUMNS FROM products LIKE 'status'");
if ($check_enum) {
    $row = $check_enum->fetch_assoc();
    if (strpos($row['Type'], 'blocked') === false) {
        $conn->query("ALTER TABLE products MODIFY COLUMN status ENUM('active', 'inactive', 'blocked') DEFAULT 'active'");
    }
}

// Handle product actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'delete':
                $product_id = intval($_POST['product_id']);
                $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
                $stmt->bind_param("i", $product_id);
                $stmt->execute();
                break;
            case 'toggle_featured':
                $product_id = intval($_POST['product_id']);
                $stmt = $conn->prepare("UPDATE products SET featured = NOT featured WHERE id = ?");
                $stmt->bind_param("i", $product_id);
                $stmt->execute();
                break;
            case 'toggle_block':
                $product_id = intval($_POST['product_id']);
                $stmt = $conn->prepare("SELECT status FROM products WHERE id = ?");
                $stmt->bind_param("i", $product_id);
                $stmt->execute();
                $curr_status = $stmt->get_result()->fetch_assoc()['status'];
                $new_status = ($curr_status == 'blocked') ? 'active' : 'blocked';
                $update_stmt = $conn->prepare("UPDATE products SET status = ? WHERE id = ?");
                $update_stmt->bind_param("si", $new_status, $product_id);
                $update_stmt->execute();
                break;
        }
    }
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Search functionality
$search = isset($_GET['search']) ? $_GET['search'] : '';
$where = '';
$params = [];

if ($search) {
    $where = " WHERE (p.name LIKE ? OR p.description LIKE ? OR u.name LIKE ?)";
    $params = ["%$search%", "%$search%", "%$search%"];
}

// Get products
$sql = "SELECT p.*, u.name as seller_name FROM products p 
        JOIN users u ON p.user_id = u.id 
        $where 
        ORDER BY p.created_at DESC 
        LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
if ($search) {
    $stmt->bind_param("sssii", $params[0], $params[1], $params[2], $limit, $offset);
} else {
    $stmt->bind_param("ii", $limit, $offset);
}
$stmt->execute();
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get total products count
$count_sql = "SELECT COUNT(*) FROM products p JOIN users u ON p.user_id = u.id $where";
$count_stmt = $conn->prepare($count_sql);
if ($search) {
    $count_stmt->bind_param("sss", $params[0], $params[1], $params[2]);
}
$count_stmt->execute();
$total_products = $count_stmt->get_result()->fetch_row()[0];
$total_pages = ceil($total_products / $limit);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Products - Farmers Market</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .product-image {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
<?php $active_page = 'products'; include 'config/admin_sidebar.php'; ?>

            <!-- Main Content -->

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10">
                <div class="p-4">
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>Product Management</h1>
    <div>
        <button class="btn btn-secondary me-2" onclick="history.back()">
            <i class="fas fa-arrow-left"></i> Back
        </button>
    </div>
</div>

                    <!-- Search Form -->
                    <form method="GET" class="mb-4">
                        <div class="input-group">
                            <input type="text" name="search" class="form-control" placeholder="Search products..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                            <button type="submit" class="btn btn-outline-secondary">
                                <i class="fas fa-search"></i> Search
                            </button>
                        </div>
                    </form>

                    <!-- Products Table -->
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Image</th>
                                    <th>Name</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Stock</th>
                                    <th>Seller</th>
                                    <th>Featured</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($products as $product): ?>
                                <tr>
                                    <td>
                                        <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="product-image">
                                    </td>
                                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $product['category'] == 'vegetables' ? 'success' : 'warning'; ?>">
                                            <?php echo ucfirst($product['category']); ?>
                                        </span>
                                    </td>
                                    <td>₹<?php echo number_format($product['price'], 2); ?></td>
                                    <td><?php echo $product['stock']; ?></td>
                                    <td><?php echo htmlspecialchars($product['seller_name']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $product['featured'] ? 'success' : 'secondary'; ?>">
                                            <?php echo $product['featured'] ? 'Yes' : 'No'; ?>
                                        </span>
                                    </td>
                                    <td>
                                    <button class="btn btn-sm <?php echo $product['status'] != 'blocked' ? 'btn-outline-danger' : 'btn-outline-success'; ?>" onclick="toggleBlock(<?php echo $product['id']; ?>, '<?php echo $product['status']; ?>')">
                                        <?php echo $product['status'] != 'blocked' ? 'Block' : 'Unblock'; ?>
                                        </button>
                                        <button class="btn btn-sm btn-outline-primary" onclick="toggleFeatured(<?php echo $product['id']; ?>)">
                                            <?php echo $product['featured'] ? 'Unfeature' : 'Feature'; ?>
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger" onclick="deleteProduct(<?php echo $product['id']; ?>)">Delete</button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <nav aria-label="Page navigation">
                            <ul class="pagination justify-content-center">
                                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        function deleteProduct(productId) {
            if(confirm('Are you sure you want to delete this product?')) {
                const form = new FormData();
                form.append('action', 'delete');
                form.append('product_id', productId);
                
                fetch('admin-products.php', {
                    method: 'POST',
                    body: form
                }).then(() => location.reload());
            }
        }

        function toggleFeatured(productId) {
            const form = new FormData();
            form.append('action', 'toggle_featured');
            form.append('product_id', productId);
            
            fetch('admin-products.php', {
                method: 'POST',
                body: form
            }).then(() => location.reload());
        }

        function toggleBlock(productId, currentStatus) {
            const actionText = currentStatus !== 'blocked' ? 'block' : 'unblock';
            if(confirm('Are you sure you want to ' + actionText + ' this product?')) {
                const form = new FormData();
                form.append('action', 'toggle_block');
                form.append('product_id', productId);
                
                fetch('admin-products.php', {
                    method: 'POST',
                    body: form
                }).then(() => location.reload());
            }
        }
    </script>
</body>
</html>
