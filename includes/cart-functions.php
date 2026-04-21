<?php
/**
 * Cart functionality for Farmers Market
 * Handles cart operations for both logged-in users and guests
 */

/**
 * Get cart contents for current user or guest
 */
function get_cart_contents($conn, $user_id = null) {
    $cart_items = [];
    
    if ($user_id) {
        // For logged-in users
        $sql = "SELECT c.*, p.name, p.price, p.image, p.stock, p.min_order, u.name as seller_name 
                FROM cart c 
                JOIN products p ON c.product_id = p.id 
                    JOIN users u ON p.user_id = u.id 
                    WHERE c.user_id = ? AND p.status = 'active' AND u.is_blocked = 0";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
    } else {
        // For guest users
        $session_id = session_id();
        $sql = "SELECT cs.*, p.name, p.price, p.image, p.stock, p.min_order, u.name as seller_name 
                FROM cart_sessions cs 
                JOIN products p ON cs.product_id = p.id 
                    JOIN users u ON p.user_id = u.id 
                    WHERE cs.session_id = ? AND p.status = 'active' AND u.is_blocked = 0";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $session_id);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $row['subtotal'] = $row['price'] * $row['quantity'];
        $cart_items[] = $row;
    }
    
    return $cart_items;
}

/**
 * Add item to cart
 */
function add_to_cart($conn, $product_id, $quantity = 1, $user_id = null) {
    // Validate product exists and has stock
    $sql = "SELECT stock, min_order FROM products WHERE id = ? AND status = 'active'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        return ['success' => false, 'message' => 'Product not found'];
    }
    
    $product = $result->fetch_assoc();
    $min_order = isset($product['min_order']) ? intval($product['min_order']) : 1;
    if ($quantity < $min_order) {
        $quantity = $min_order;
    }
    
    if ($product['stock'] < $quantity) {
        return ['success' => false, 'message' => 'Insufficient stock'];
    }
    
    if ($user_id) {
        // For logged-in users
        $sql = "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?) 
                ON DUPLICATE KEY UPDATE quantity = quantity + ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iiii", $user_id, $product_id, $quantity, $quantity);
    } else {
        // For guest users
        $session_id = session_id();
        $sql = "INSERT INTO cart_sessions (session_id, product_id, quantity) VALUES (?, ?, ?) 
                ON DUPLICATE KEY UPDATE quantity = quantity + ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("siii", $session_id, $product_id, $quantity, $quantity);
    }
    
    if ($stmt->execute()) {
        return ['success' => true, 'message' => 'Item added to cart'];
    } else {
        return ['success' => false, 'message' => 'Failed to add item'];
    }
}

/**
 * Update cart item quantity
 */
function update_cart_quantity($conn, $product_id, $quantity, $user_id = null) {
    if ($quantity <= 0) {
        return remove_from_cart($conn, $product_id, $user_id);
    }
    
    // Validate stock
    $sql = "SELECT stock, min_order FROM products WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        return ['success' => false, 'message' => 'Product not found'];
    }
    
    $product = $result->fetch_assoc();
    $min_order = isset($product['min_order']) ? intval($product['min_order']) : 1;
    if ($quantity > 0 && $quantity < $min_order) {
        $quantity = $min_order;
    }
    
    if ($product['stock'] < $quantity) {
        return ['success' => false, 'message' => 'Insufficient stock'];
    }
    
    if ($user_id) {
        $sql = "UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iii", $quantity, $user_id, $product_id);
    } else {
        $session_id = session_id();
        $sql = "UPDATE cart_sessions SET quantity = ? WHERE session_id = ? AND product_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isi", $quantity, $session_id, $product_id);
    }
    
    if ($stmt->execute()) {
        return ['success' => true, 'message' => 'Cart updated'];
    } else {
        return ['success' => false, 'message' => 'Failed to update cart'];
    }
}

/**
 * Remove item from cart
 */
function remove_from_cart($conn, $product_id, $user_id = null) {
    if ($user_id) {
        $sql = "DELETE FROM cart WHERE user_id = ? AND product_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $user_id, $product_id);
    } else {
        $session_id = session_id();
        $sql = "DELETE FROM cart_sessions WHERE session_id = ? AND product_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $session_id, $product_id);
    }
    
    if ($stmt->execute()) {
        return ['success' => true, 'message' => 'Item removed from cart'];
    } else {
        return ['success' => false, 'message' => 'Failed to remove item'];
    }
}

/**
 * Get cart total
 */
function get_cart_total($conn, $user_id = null) {
    $items = get_cart_contents($conn, $user_id);
    $total = 0;
    
    foreach ($items as $item) {
        $total += $item['subtotal'];
    }
    
    return $total;
}

/**
 * Get cart item count
 */
function get_cart_count($conn, $user_id = null) {
    if ($user_id) {
        $sql = "SELECT SUM(quantity) as count FROM cart WHERE user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
    } else {
        $session_id = session_id();
        $sql = "SELECT SUM(quantity) as count FROM cart_sessions WHERE session_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $session_id);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    return $row['count'] ? $row['count'] : 0;
}

/**
 * Transfer guest cart to user cart after login
 */
function transfer_guest_cart_to_user($conn, $user_id) {
    $session_id = session_id();
    
    // Get guest cart items
    $sql = "SELECT * FROM cart_sessions WHERE session_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $session_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        // Add to user cart
        $sql = "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?) 
                ON DUPLICATE KEY UPDATE quantity = quantity + ?";
        $stmt2 = $conn->prepare($sql);
        $stmt2->bind_param("iiii", $user_id, $row['product_id'], $row['quantity'], $row['quantity']);
        $stmt2->execute();
    }
    
    // Clear guest cart
    $sql = "DELETE FROM cart_sessions WHERE session_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $session_id);
    $stmt->execute();
}
?>
