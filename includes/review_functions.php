<?php
/**
 * Product Review Functions for Farmers Market
 * Helper functions for product rating and review operations
 */

/**
 * Check if user has purchased a product
 * @param mysqli $conn Database connection
 * @param int $user_id User ID
 * @param int $product_id Product ID
 * @return bool
 */
function user_has_purchased_product($conn, $user_id, $product_id) {
    $sql = "SELECT COUNT(*) as count FROM order_items oi
            JOIN orders o ON oi.order_id = o.id
            WHERE o.user_id = ? AND oi.product_id = ? AND o.status != 'cancelled'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $user_id, $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    return $row['count'] > 0;
}

/**
 * Save a product review
 * @param mysqli $conn Database connection
 * @param int $user_id User ID
 * @param int $product_id Product ID
 * @param int $rating Rating (1-5)
 * @param string $review Review text
 * @return array Result with success status and message
 */
function save_product_review($conn, $user_id, $product_id, $rating, $review) {
    // Validate rating
    if ($rating < 1 || $rating > 5) {
        return ['success' => false, 'message' => 'Rating must be between 1 and 5'];
    }
    
    // Check if user has purchased the product
    if (!user_has_purchased_product($conn, $user_id, $product_id)) {
        return ['success' => false, 'message' => 'You must purchase this product before reviewing it'];
    }
    
    // Check if user has already reviewed
    $check_sql = "SELECT id FROM product_reviews WHERE user_id = ? AND product_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("ii", $user_id, $product_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        // Update existing review
        $sql = "UPDATE product_reviews SET rating = ?, review = ?, created_at = NOW() WHERE user_id = ? AND product_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isii", $rating, $review, $user_id, $product_id);
    } else {
        // Insert new review
        $sql = "INSERT INTO product_reviews (user_id, product_id, rating, review) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iiis", $user_id, $product_id, $rating, $review);
    }
    
    if ($stmt->execute()) {
        return ['success' => true, 'message' => 'Review submitted successfully!'];
    } else {
        return ['success' => false, 'message' => 'Failed to submit review: ' . $conn->error];
    }
}

/**
 * Get average rating for a product
 * @param mysqli $conn Database connection
 * @param int $product_id Product ID
 * @return float Average rating
 */
function get_product_average_rating($conn, $product_id) {
    $sql = "SELECT AVG(rating) as avg_rating FROM product_reviews WHERE product_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    return $row['avg_rating'] ? round($row['avg_rating'], 1) : 0;
}

/**
 * Get total number of reviews for a product
 * @param mysqli $conn Database connection
 * @param int $product_id Product ID
 * @return int Total review count
 */
function get_product_total_reviews($conn, $product_id) {
    $sql = "SELECT COUNT(*) as total FROM product_reviews WHERE product_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    return $row['total'] ? $row['total'] : 0;
}

/**
 * Get all reviews for a product
 * @param mysqli $conn Database connection
 * @param int $product_id Product ID
 * @param int $limit Number of records to return
 * @param int $offset Offset for pagination
 * @return array Array of review records
 */
function get_product_reviews($conn, $product_id, $limit = 10, $offset = 0) {
    $sql = "SELECT pr.*, u.name as user_name 
            FROM product_reviews pr 
            JOIN users u ON pr.user_id = u.id 
            WHERE pr.product_id = ?
            ORDER BY pr.created_at DESC 
            LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iii", $product_id, $limit, $offset);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

/**
 * Get user's review for a product
 * @param mysqli $conn Database connection
 * @param int $user_id User ID
 * @param int $product_id Product ID
 * @return array|null User's review or null
 */
function get_user_product_review($conn, $user_id, $product_id) {
    $sql = "SELECT * FROM product_reviews WHERE user_id = ? AND product_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $user_id, $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

/**
 * Check if user has already reviewed a product
 * @param mysqli $conn Database connection
 * @param int $user_id User ID
 * @param int $product_id Product ID
 * @return bool
 */
function user_has_reviewed_product($conn, $user_id, $product_id) {
    $sql = "SELECT id FROM product_reviews WHERE user_id = ? AND product_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $user_id, $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->num_rows > 0;
}

/**
 * Delete a product review
 * @param mysqli $conn Database connection
 * @param int $review_id Review ID
 * @return bool Success status
 */
function delete_product_review($conn, $review_id) {
    $sql = "DELETE FROM product_reviews WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $review_id);
    return $stmt->execute();
}

/**
 * Get rating distribution for a product
 * @param mysqli $conn Database connection
 * @param int $product_id Product ID
 * @return array Rating distribution
 */
function get_product_rating_distribution($conn, $product_id) {
    $sql = "SELECT rating, COUNT(*) as count FROM product_reviews WHERE product_id = ? GROUP BY rating ORDER BY rating DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $distribution = [];
    while ($row = $result->fetch_assoc()) {
        $distribution[$row['rating']] = $row['count'];
    }
    
    return $distribution;
}

/**
 * Get all product reviews for admin
 * @param mysqli $conn Database connection
 * @param int $limit Number of records
 * @param int $offset Offset for pagination
 * @return array All reviews with product and user info
 */
function get_all_reviews($conn, $limit = 50, $offset = 0) {
    $sql = "SELECT pr.*, u.name as user_name, p.name as product_name 
            FROM product_reviews pr 
            JOIN users u ON pr.user_id = u.id
            JOIN products p ON pr.product_id = p.id
            ORDER BY pr.created_at DESC 
            LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $limit, $offset);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

/**
 * Get total review count for admin
 * @param mysqli $conn Database connection
 * @return int Total count
 */
function get_total_review_count($conn) {
    $sql = "SELECT COUNT(*) as total FROM product_reviews";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    return $row['total'] ? $row['total'] : 0;
}
