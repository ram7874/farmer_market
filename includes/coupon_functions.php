<?php
/**
 * Coupon Functions for Farmers Market
 * Handles all coupon-related operations including validation, calculation, and application
 */

/**
 * Validate a coupon code
 * @param mysqli $conn Database connection
 * @param string $coupon_code Coupon code to validate
 * @param float $order_amount Order total amount
 * @param int $user_id User ID applying the coupon
 * @return array ['success' => bool, 'message' => string, 'coupon' => array]
 */
function validate_coupon($conn, $coupon_code, $order_amount, $user_id = null) {
    // Sanitize input
    $coupon_code = strtoupper(trim($coupon_code));
    
    if (empty($coupon_code)) {
        return ['success' => false, 'message' => 'Please enter a coupon code'];
    }
    
    // Get coupon details
    $sql = "SELECT * FROM coupons WHERE coupon_code = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $coupon_code);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        return ['success' => false, 'message' => 'Invalid coupon code'];
    }
    
    $coupon = $result->fetch_assoc();
    
    // Check if coupon is active
    if ($coupon['status'] !== 'active') {
        return ['success' => false, 'message' => 'This coupon is not active'];
    }
    
    // Check if coupon is expired
    $today = date('Y-m-d');
    if ($coupon['expiry_date'] < $today) {
        return ['success' => false, 'message' => 'This coupon has expired'];
    }
    
    // Check minimum order amount
    if ($order_amount < $coupon['min_order_amount']) {
        return ['success' => false, 'message' => 'Minimum order amount of Rs.' . number_format($coupon['min_order_amount'], 2) . ' required for this coupon'];
    }
    
    // Check maximum uses
    if ($coupon['max_uses'] > 0 && $coupon['used_count'] >= $coupon['max_uses']) {
        return ['success' => false, 'message' => 'This coupon has reached its maximum usage limit'];
    }
    
    // Check if user has already used this coupon (prevent multiple uses per user)
    if ($user_id !== null) {
        $sql = "SELECT COUNT(*) as usage_count FROM coupon_usage WHERE coupon_id = ? AND user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $coupon['id'], $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $usage = $result->fetch_assoc();
        
        if ($usage['usage_count'] > 0) {
            return ['success' => false, 'message' => 'You have already used this coupon'];
        }
    }
    
    return ['success' => true, 'message' => 'Coupon is valid', 'coupon' => $coupon];
}

/**
 * Calculate discount amount based on coupon
 * @param array $coupon Coupon data
 * @param float $order_amount Order total amount
 * @return float Discount amount
 */
function calculate_discount($coupon, $order_amount) {
    $discount = 0;
    
    if ($coupon['discount_type'] === 'percentage') {
        // Calculate percentage discount
        $discount = ($order_amount * $coupon['discount_value']) / 100;
        
        // Ensure discount doesn't exceed order amount
        if ($discount > $order_amount) {
            $discount = $order_amount;
        }
    } else {
        // Fixed discount - cannot exceed order amount
        $discount = $coupon['discount_value'];
        
        // Ensure discount doesn't exceed order amount
        if ($discount > $order_amount) {
            $discount = $order_amount;
        }
    }
    
    return round($discount, 2);
}

/**
 * Apply coupon to an order
 * @param mysqli $conn Database connection
 * @param int $coupon_id Coupon ID
 * @param int $user_id User ID
 * @param int $order_id Order ID
 * @param float $discount_amount Discount amount applied
 * @return array ['success' => bool, 'message' => string]
 */
function apply_coupon_to_order($conn, $coupon_id, $user_id, $order_id, $discount_amount) {
    // Record coupon usage
    $sql = "INSERT INTO coupon_usage (coupon_id, user_id, order_id, discount_amount) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiid", $coupon_id, $user_id, $order_id, $discount_amount);
    
    if (!$stmt->execute()) {
        return ['success' => false, 'message' => 'Failed to record coupon usage'];
    }
    
    // Update coupon used_count
    $sql = "UPDATE coupons SET used_count = used_count + 1 WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $coupon_id);
    
    if (!$stmt->execute()) {
        return ['success' => false, 'message' => 'Failed to update coupon usage count'];
    }
    
    return ['success' => true, 'message' => 'Coupon applied successfully'];
}

/**
 * Get all coupons for admin panel
 * @param mysqli $conn Database connection
 * @return array List of all coupons
 */
function get_all_coupons($conn) {
    $sql = "SELECT * FROM coupons ORDER BY created_at DESC";
    $result = $conn->query($sql);
    return $result->fetch_all(MYSQLI_ASSOC);
}

/**
 * Get a single coupon by ID
 * @param mysqli $conn Database connection
 * @param int $coupon_id Coupon ID
 * @return array|null Coupon data or null
 */
function get_coupon_by_id($conn, $coupon_id) {
    $sql = "SELECT * FROM coupons WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $coupon_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

/**
 * Create a new coupon
 * @param mysqli $conn Database connection
 * @param array $data Coupon data
 * @return array ['success' => bool, 'message' => string, 'coupon_id' => int]
 */
function create_coupon($conn, $data) {
    // Validate required fields
    $required_fields = ['coupon_code', 'discount_type', 'discount_value', 'expiry_date'];
    foreach ($required_fields as $field) {
        if (empty($data[$field])) {
            return ['success' => false, 'message' => ucfirst(str_replace('_', ' ', $field)) . ' is required'];
        }
    }
    
    // Sanitize coupon code
    $coupon_code = strtoupper(trim($data['coupon_code']));
    
    // Validate coupon code format
    if (!preg_match('/^[A-Z0-9]{3,20}$/', $coupon_code)) {
        return ['success' => false, 'message' => 'Coupon code must be 3-20 characters (letters and numbers only)'];
    }
    
    // Check if coupon code already exists
    $sql = "SELECT id FROM coupons WHERE coupon_code = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $coupon_code);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        return ['success' => false, 'message' => 'This coupon code already exists'];
    }
    
    // Validate discount value
    if (!is_numeric($data['discount_value']) || $data['discount_value'] <= 0) {
        return ['success' => false, 'message' => 'Discount value must be a positive number'];
    }
    
    // Validate discount type and value
    if ($data['discount_type'] === 'percentage' && $data['discount_value'] > 100) {
        return ['success' => false, 'message' => 'Percentage discount cannot exceed 100%'];
    }
    
    // Set defaults
    $min_order_amount = !empty($data['min_order_amount']) ? $data['min_order_amount'] : 0;
    $max_uses = !empty($data['max_uses']) ? $data['max_uses'] : 0;
    $status = !empty($data['status']) ? $data['status'] : 'active';
    
    // Validate expiry date
    $expiry_date = date('Y-m-d', strtotime($data['expiry_date']));
    if ($expiry_date < date('Y-m-d')) {
        return ['success' => false, 'message' => 'Expiry date cannot be in the past'];
    }
    
    // Insert coupon
    $sql = "INSERT INTO coupons (coupon_code, discount_type, discount_value, min_order_amount, expiry_date, max_uses, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssddsis", $coupon_code, $data['discount_type'], $data['discount_value'], $min_order_amount, $expiry_date, $max_uses, $status);
    
    if ($stmt->execute()) {
        return ['success' => true, 'message' => 'Coupon created successfully', 'coupon_id' => $stmt->insert_id];
    } else {
        return ['success' => false, 'message' => 'Failed to create coupon: ' . $stmt->error];
    }
}

/**
 * Update an existing coupon
 * @param mysqli $conn Database connection
 * @param int $coupon_id Coupon ID
 * @param array $data Updated coupon data
 * @return array ['success' => bool, 'message' => string]
 */
function update_coupon($conn, $coupon_id, $data) {
    // Check if coupon exists
    $coupon = get_coupon_by_id($conn, $coupon_id);
    if (!$coupon) {
        return ['success' => false, 'message' => 'Coupon not found'];
    }
    
    // Sanitize coupon code if provided
    $coupon_code = !empty($data['coupon_code']) ? strtoupper(trim($data['coupon_code'])) : $coupon['coupon_code'];
    
    // Check if new coupon code already exists (excluding current coupon)
    if ($coupon_code !== $coupon['coupon_code']) {
        $sql = "SELECT id FROM coupons WHERE coupon_code = ? AND id != ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $coupon_code, $coupon_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            return ['success' => false, 'message' => 'This coupon code already exists'];
        }
    }
    
    // Validate discount value if provided
    if (!empty($data['discount_value'])) {
        if (!is_numeric($data['discount_value']) || $data['discount_value'] <= 0) {
            return ['success' => false, 'message' => 'Discount value must be a positive number'];
        }
        
        if ($data['discount_type'] === 'percentage' && $data['discount_value'] > 100) {
            return ['success' => false, 'message' => 'Percentage discount cannot exceed 100%'];
        }
    }
    
    // Build update query
    $updates = [];
    $params = [];
    $types = "";
    
    if (!empty($data['coupon_code'])) {
        $updates[] = "coupon_code = ?";
        $params[] = $coupon_code;
        $types .= "s";
    }
    
    if (!empty($data['discount_type'])) {
        $updates[] = "discount_type = ?";
        $params[] = $data['discount_type'];
        $types .= "s";
    }
    
    if (!empty($data['discount_value'])) {
        $updates[] = "discount_value = ?";
        $params[] = $data['discount_value'];
        $types .= "d";
    }
    
    if (isset($data['min_order_amount'])) {
        $updates[] = "min_order_amount = ?";
        $params[] = $data['min_order_amount'];
        $types .= "d";
    }
    
    if (!empty($data['expiry_date'])) {
        $updates[] = "expiry_date = ?";
        $params[] = date('Y-m-d', strtotime($data['expiry_date']));
        $types .= "s";
    }
    
    if (isset($data['max_uses'])) {
        $updates[] = "max_uses = ?";
        $params[] = $data['max_uses'];
        $types .= "i";
    }
    
    if (!empty($data['status'])) {
        $updates[] = "status = ?";
        $params[] = $data['status'];
        $types .= "s";
    }
    
    if (empty($updates)) {
        return ['success' => false, 'message' => 'No fields to update'];
    }
    
    $params[] = $coupon_id;
    $types .= "i";
    
    $sql = "UPDATE coupons SET " . implode(", ", $updates) . " WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    
    if ($stmt->execute()) {
        return ['success' => true, 'message' => 'Coupon updated successfully'];
    } else {
        return ['success' => false, 'message' => 'Failed to update coupon: ' . $stmt->error];
    }
}

/**
 * Delete a coupon
 * @param mysqli $conn Database connection
 * @param int $coupon_id Coupon ID
 * @return array ['success' => bool, 'message' => string]
 */
function delete_coupon($conn, $coupon_id) {
    // Check if coupon exists
    $coupon = get_coupon_by_id($conn, $coupon_id);
    if (!$coupon) {
        return ['success' => false, 'message' => 'Coupon not found'];
    }
    
    // Delete coupon (will cascade to coupon_usage due to foreign key)
    $sql = "DELETE FROM coupons WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $coupon_id);
    
    if ($stmt->execute()) {
        return ['success' => true, 'message' => 'Coupon deleted successfully'];
    } else {
        return ['success' => false, 'message' => 'Failed to delete coupon: ' . $stmt->error];
    }
}

/**
 * Toggle coupon status (activate/deactivate)
 * @param mysqli $conn Database connection
 * @param int $coupon_id Coupon ID
 * @return array ['success' => bool, 'message' => string]
 */
function toggle_coupon_status($conn, $coupon_id) {
    $coupon = get_coupon_by_id($conn, $coupon_id);
    if (!$coupon) {
        return ['success' => false, 'message' => 'Coupon not found'];
    }
    
    $new_status = $coupon['status'] === 'active' ? 'inactive' : 'active';
    
    $sql = "UPDATE coupons SET status = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $new_status, $coupon_id);
    
    if ($stmt->execute()) {
        return ['success' => true, 'message' => 'Coupon status updated', 'new_status' => $new_status];
    } else {
        return ['success' => false, 'message' => 'Failed to update status'];
    }
}

/**
 * Get coupon usage history
 * @param mysqli $conn Database connection
 * @param int $coupon_id Coupon ID
 * @return array List of coupon usages
 */
function get_coupon_usage_history($conn, $coupon_id) {
    $sql = "SELECT cu.*, u.name as user_name, u.email as user_email, o.order_number 
            FROM coupon_usage cu 
            JOIN users u ON cu.user_id = u.id 
            JOIN orders o ON cu.order_id = o.id 
            WHERE cu.coupon_id = ? 
            ORDER BY cu.used_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $coupon_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

/**
 * Get discount type display name
 * @param string $discount_type Discount type
 * @return string Display name
 */
function get_discount_type_display($discount_type) {
    switch ($discount_type) {
        case 'percentage':
            return 'Percentage (%)';
        case 'fixed':
            return 'Fixed Amount (₹)';
        default:
            return ucfirst($discount_type);
    }
}

/**
 * Format discount value for display
 * @param array $coupon Coupon data
 * @return string Formatted discount
 */
function format_discount_value($coupon) {
    if ($coupon['discount_type'] === 'percentage') {
        return $coupon['discount_value'] . '%';
    } else {
        return '₹' . number_format($coupon['discount_value'], 2);
    }
}
