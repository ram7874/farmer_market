<?php
// Security and utility functions

// Auto-update database schema for min_order
global $conn;
if (isset($conn)) {
    $check_min_order = $conn->query("SHOW COLUMNS FROM products LIKE 'min_order'");
    if ($check_min_order && $check_min_order->num_rows == 0) {
        $conn->query("ALTER TABLE products ADD COLUMN min_order INT NOT NULL DEFAULT 1 AFTER price");
    }
}

function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validate_phone($phone) {
    return preg_match('/^[0-9]{10}$/', $phone);
}

function validate_username($username) {
    // Username should be 3-20 characters, alphanumeric with underscores
    return preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username);
}

function validate_password($password) {
    // Password should be at least 8 characters, contain uppercase, lowercase, number, special char
    return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $password);
}

function get_users($conn, $limit = 10, $offset = 0) {
    $sql = "SELECT id, name, username, email, user_type, phone, address, created_at FROM users ORDER BY created_at DESC LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $limit, $offset);

    
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

function get_user_by_id($conn, $id) {
    $sql = "SELECT * FROM users WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

function get_user_products($conn, $user_id) {
    $sql = "SELECT * FROM products WHERE user_id = ? AND status = 'active' AND (SELECT is_blocked FROM users WHERE id = products.user_id) = 0";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

function get_total_users($conn) {
    $sql = "SELECT COUNT(*) as total FROM users";
    $result = $conn->query($sql);
    return $result->fetch_assoc()['total'];
}

function search_users($conn, $search_term) {
    $search_term = "%{$search_term}%";
    $sql = "SELECT id, name, username, email, user_type, phone, address, created_at 
            FROM users 
            WHERE name LIKE ? OR username LIKE ? OR email LIKE ? OR user_type LIKE ?
            ORDER BY created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $search_term, $search_term, $search_term, $search_term);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}
// Product registration validation
function validate_product_registration($data) {
    $errors = [];
    
    if (empty($data['name'])) {
        $errors[] = "Product name is required";
    }
    
    if (empty($data['description'])) {
        $errors[] = "Product description is required";
    }
    
    if (!is_numeric($data['price']) || $data['price'] <= 0) {
        $errors[] = "Price must be a positive number";
    }
    
    if (!is_numeric($data['stock']) || $data['stock'] <= 0) {
        $errors[] = "Stock must be a positive number";
    }
    
    return $errors;
}

// Get product categories
function get_product_categories() {
    return ['vegetables', 'fruits'];
}

// Check if user can register products
function can_register_products($conn, $user_id) {
    $sql = "SELECT user_type FROM users WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        return in_array($user['user_type'], ['farmer', 'vendor']);
    }

    return false;
}

// Check stock availability for cart items
function check_stock_availability($conn, $cart_items) {
    foreach ($cart_items as $item) {
        $sql = "SELECT p.stock, p.status, u.is_blocked FROM products p JOIN users u ON p.user_id = u.id WHERE p.id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $item['product_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $product = $result->fetch_assoc();

        if ($product['is_blocked'] == 1 || $product['status'] != 'active') {
            return ['success' => false, 'message' => "The product {$item['name']} is currently unavailable."];
        }

        if ($product['stock'] < $item['quantity']) {
            return ['success' => false, 'message' => "Insufficient stock for {$item['name']}. Available: {$product['stock']}, Requested: {$item['quantity']}"];
        }
        
        $min_order = isset($product['min_order']) ? intval($product['min_order']) : 1;
        if ($item['quantity'] < $min_order) {
            return ['success' => false, 'message' => "Minimum order for {$item['name']} is {$min_order}."];
        }
    }
    return ['success' => true];
}

// Update product stock after order placement
function update_product_stock($conn, $cart_items) {
    foreach ($cart_items as $item) { // Ensure proper stock is fetched before updating
        // Get current stock
        $stmt_get_stock = $conn->prepare("SELECT stock FROM products WHERE id = ?");
        $stmt_get_stock->bind_param("i", $item['product_id']);
        $stmt_get_stock->execute();
        $result_get_stock = $stmt_get_stock->get_result();
        $current_stock_row = $result_get_stock->fetch_assoc();
        $current_stock = $current_stock_row['stock'];

        $new_stock = $current_stock - $item['quantity'];

        // Update stock
        $sql = "UPDATE products SET stock = ? WHERE id = ?";
        $stmt_update_stock = $conn->prepare($sql);
        $stmt_update_stock->bind_param("ii", $new_stock, $item['product_id']);
        if (!$stmt_update_stock->execute()) {
            return ['success' => false, 'message' => 'Failed to update stock for product ID: ' . $item['product_id']];
        }

        // Update stock_status if the column exists
        if (has_stock_status_column($conn)) {
            $stock_status = calculate_stock_status($new_stock);
            $stmt_update_status = $conn->prepare("UPDATE products SET stock_status = ? WHERE id = ?");
            if (!$stmt_update_status->execute()) {
                // Log this error but don't necessarily fail the entire stock update
                error_log("Failed to update stock_status for product ID: {$item['product_id']}");
            }
        }
    }
    return ['success' => true];
}

/**
 * Check if stock_status column exists in products table
 */
function has_stock_status_column($conn) {
    $result = $conn->query("SHOW COLUMNS FROM products LIKE 'stock_status'");
    return $result->num_rows > 0;
}

// ==========================================
// Farmer Product Management Functions
// ==========================================

/**
 * Calculate stock status based on quantity
 * @param int $quantity Product quantity (stock)
 * @return string Stock status: 'in_stock', 'low_stock', or 'out_of_stock'
 */
function calculate_stock_status($quantity) {
    if ($quantity <= 0) {
        return 'out_of_stock';
    } elseif ($quantity <= 10) {
        return 'low_stock';
    } else {
        return 'in_stock';
    }
}

/**
 * Get human-readable stock status
 * @param string $status Internal stock status
 * @return string Display text
 */
function get_stock_status_text($status) {
    switch ($status) {
        case 'in_stock':
            return 'In Stock';
        case 'low_stock':
            return 'Low Stock';
        case 'out_of_stock':
            return 'Out of Stock';
        default:
            return 'Unknown';
    }
}

/**
 * Get badge class for stock status
 * @param string $status Internal stock status
 * @return string Bootstrap badge class
 */
function get_stock_status_badge($status) {
    switch ($status) {
        case 'in_stock':
            return 'success';
        case 'low_stock':
            return 'warning';
        case 'out_of_stock':
            return 'danger';
        default:
            return 'secondary';
    }
}

/**
 * Update product stock status based on quantity
 * @param mysqli $conn Database connection
 * @param int $product_id Product ID
 * @param int $quantity New quantity (stock)
 * @return bool Success status
 */
function update_stock_status($conn, $product_id, $quantity) {
    if (!has_stock_status_column($conn)) {
        return true; // Skip if column doesn't exist
    }
    $stock_status = calculate_stock_status($quantity);
    $stmt = $conn->prepare("UPDATE products SET stock_status = ? WHERE id = ?");
    $stmt->bind_param("si", $stock_status, $product_id);
    return $stmt->execute();
}

/**
 * Handle product image upload
 * @param array $file $_FILES['image'] data
 * @param string $upload_dir Target directory
 * @return array ['success' => bool, 'image_path' => string, 'error' => string]
 */
function upload_product_image($file, $upload_dir = 'uploads/products') {
    // Create directory if it doesn't exist
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Upload error occurred'];
    }

    // Validate file type
    $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime_type, $allowed_types)) {
        return ['success' => false, 'error' => 'Invalid file type. Only JPG and PNG images are allowed.'];
    }

    // Get file extension
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png'])) {
        return ['success' => false, 'error' => 'Invalid file extension. Only JPG and PNG are allowed.'];
    }

    // Generate unique filename
    $new_filename = uniqid('product_') . '.' . $ext;
    $target_path = $upload_dir . '/' . $new_filename;

    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        return ['success' => true, 'image_path' => $target_path];
    } else {
        return ['success' => false, 'error' => 'Failed to move uploaded file'];
    }
}

/**
 * Delete product image file
 * @param string $image_path Path to image file
 * @return bool Success status
 */
function delete_product_image($image_path) {
    // Don't delete if it's a URL (external image)
    if (filter_var($image_path, FILTER_VALIDATE_URL)) {
        return true;
    }
    
    // Don't delete default images
    if (empty($image_path) || strpos($image_path, 'assets/images/') !== false || strpos($image_path, 'image/') !== false || strpos($image_path, 'https://') !== false) {
        return true;
    }

    if (file_exists($image_path)) {
        return unlink($image_path);
    }
    return true;
}

/**
 * Get all products for a specific farmer
 * @param mysqli $conn Database connection
 * @param int $farmer_id Farmer's user ID
 * @return array List of products
 */
function get_farmer_products($conn, $farmer_id) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->bind_param("i", $farmer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

/**
 * Get a single product by ID and farmer
 * @param mysqli $conn Database connection
 * @param int $product_id Product ID
 * @param int $farmer_id Farmer's user ID
 * @return array|null Product data or null
 */
function get_farmer_product_by_id($conn, $product_id, $farmer_id) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $product_id, $farmer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

/**
 * Add a new product for a farmer
 * @param mysqli $conn Database connection
 * @param array $data Product data (uses 'quantity' key which maps to 'stock' column)
 * @return array ['success' => bool, 'product_id' => int, 'error' => string]
 */
function add_farmer_product($conn, $data) {
    // Check if stock_status column exists
    $has_stock_status = has_stock_status_column($conn);
    $min_order = isset($data['min_order']) ? intval($data['min_order']) : 1;
    
    if ($has_stock_status) {
        // Calculate stock status
        $stock_status = calculate_stock_status($data['quantity']);
        $stmt = $conn->prepare("INSERT INTO products (name, category, description, price, min_order, stock, stock_status, image, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssdiissi", 
            $data['name'],
            $data['category'],
            $data['description'],
            $data['price'],
            $min_order,
            $data['quantity'],
            $stock_status,
            $data['image'],
            $data['farmer_id']
        );
    } else {
        // Insert without stock_status column
        $stmt = $conn->prepare("INSERT INTO products (name, category, description, price, min_order, stock, image, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssdiisi", 
            $data['name'],
            $data['category'],
            $data['description'],
            $data['price'],
            $min_order,
            $data['quantity'],
            $data['image'],
            $data['farmer_id']
        );
    }

    if ($stmt->execute()) {
        return ['success' => true, 'product_id' => $stmt->insert_id];
    } else {
        return ['success' => false, 'error' => $stmt->error];
    }
}

/**
 * Update a farmer's product
 * @param mysqli $conn Database connection
 * @param int $product_id Product ID
 * @param int $farmer_id Farmer's user ID
 * @param array $data Updated product data (uses 'quantity' key which maps to 'stock' column)
 * @return array ['success' => bool, 'error' => string]
 */
function update_farmer_product($conn, $product_id, $farmer_id, $data) {
    // Check if stock_status column exists
    $has_stock_status = has_stock_status_column($conn);
    $min_order = isset($data['min_order']) ? intval($data['min_order']) : 1;
    
    if ($has_stock_status) {
        // Calculate stock status
        $stock_status = calculate_stock_status($data['quantity']);
        $stmt = $conn->prepare("UPDATE products SET name = ?, category = ?, description = ?, price = ?, min_order = ?, stock = ?, stock_status = ?, image = ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param("sssdiissii", 
            $data['name'],
            $data['category'],
            $data['description'],
            $data['price'],
            $min_order,
            $data['quantity'],
            $stock_status,
            $data['image'],
            $product_id,
            $farmer_id
        );
    } else {
        // Update without stock_status column
        $stmt = $conn->prepare("UPDATE products SET name = ?, category = ?, description = ?, price = ?, min_order = ?, stock = ?, image = ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param("sssdiisii", 
            $data['name'],
            $data['category'],
            $data['description'],
            $data['price'],
            $min_order,
            $data['quantity'],
            $data['image'],
            $product_id,
            $farmer_id
        );
    }

    if ($stmt->execute()) {
        return ['success' => true];
    } else {
        return ['success' => false, 'error' => $stmt->error];
    }
}

/**
 * Delete a farmer's product
 * @param mysqli $conn Database connection
 * @param int $product_id Product ID
 * @param int $farmer_id Farmer's user ID
 * @return array ['success' => bool, 'error' => string]
 */
function delete_farmer_product($conn, $product_id, $farmer_id) {
    // First get the product to delete its image
    $product = get_farmer_product_by_id($conn, $product_id, $farmer_id);
    
    if (!$product) {
        return ['success' => false, 'error' => 'Product not found'];
    }

    // Delete the product image
    if (!empty($product['image'])) {
        delete_product_image($product['image']);
    }

    $stmt = $conn->prepare("DELETE FROM products WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $product_id, $farmer_id);

    if ($stmt->execute()) {
        return ['success' => true];
    } else {
        return ['success' => false, 'error' => $stmt->error];
    }
}

/**
 * Validate product data
 * @param array $data Product data
 * @return array List of validation errors
 */
function validate_product_data($data) {
    $errors = [];

    if (empty($data['name'])) {
        $errors[] = "Product name is required";
    } elseif (strlen($data['name']) > 100) {
        $errors[] = "Product name must be less than 100 characters";
    }

    if (empty($data['category'])) {
        $errors[] = "Product category is required";
    }

    if (empty($data['description'])) {
        $errors[] = "Product description is required";
    }

    if (!isset($data['price']) || !is_numeric($data['price']) || $data['price'] <= 0) {
        $errors[] = "Price must be a positive number";
    }

    if (!isset($data['quantity']) || !is_numeric($data['quantity']) || $data['quantity'] < 0) {
        $errors[] = "Quantity must be a non-negative number";
    }
    
    if (!isset($data['min_order']) || !is_numeric($data['min_order']) || $data['min_order'] < 1) {
        $errors[] = "Minimum order must be at least 1";
    }

    return $errors;
}

/**
 * Check if product belongs to farmer
 * @param mysqli $conn Database connection
 * @param int $product_id Product ID
 * @param int $farmer_id Farmer's user ID
 * @return bool
 */
function is_farmer_product($conn, $product_id, $farmer_id) {
    $stmt = $conn->prepare("SELECT id FROM products WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $product_id, $farmer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->num_rows > 0;
}

/**
 * Get status badge class for orders/deliveries (shared function)
 */
function getStatusBadge($status) {
    switch($status){
        case 'Pending': return 'bg-warning text-dark';
        case 'Accepted': return 'bg-info';
        case 'Out_for_Delivery': 
        case 'Out for Delivery': return 'bg-primary';
        case 'Delivered': return 'bg-success';
        case 'Rejected': return 'bg-danger';
        case 'assigned': return 'bg-secondary';
        case 'picked': return 'bg-warning';
        case 'out_for_delivery': return 'bg-info';
        case 'delivered': return 'bg-success';
        default: return 'bg-secondary';
    }
}
?>
