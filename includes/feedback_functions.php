<?php
/**
 * Feedback Functions for Farmers Market
 * Helper functions for feedback and rating operations
 */

/**
 * Save feedback to database
 * @param mysqli $conn Database connection
 * @param int $user_id User ID
 * @param int $rating Rating (1-5)
 * @param string $message Feedback message
 * @return array Result with success status and message
 */
function save_feedback($conn, $user_id, $rating, $message) {
    // Validate rating
    if ($rating < 1 || $rating > 5) {
        return ['success' => false, 'message' => 'Rating must be between 1 and 5'];
    }
    
    // Check if user has already submitted feedback
    $check_sql = "SELECT id FROM feedback WHERE user_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("i", $user_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        // Update existing feedback
        $sql = "UPDATE feedback SET rating = ?, message = ?, created_at = NOW() WHERE user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isi", $rating, $message, $user_id);
    } else {
        // Insert new feedback
        $sql = "INSERT INTO feedback (user_id, rating, message) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iss", $user_id, $rating, $message);
    }
    
    if ($stmt->execute()) {
        return ['success' => true, 'message' => 'Feedback submitted successfully!'];
    } else {
        return ['success' => false, 'message' => 'Failed to submit feedback: ' . $conn->error];
    }
}

/**
 * Get average rating for the website
 * @param mysqli $conn Database connection
 * @return float Average rating
 */
function get_average_rating($conn) {
    $sql = "SELECT AVG(rating) as avg_rating FROM feedback";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    return $row['avg_rating'] ? round($row['avg_rating'], 1) : 0;
}

/**
 * Get total number of feedback entries
 * @param mysqli $conn Database connection
 * @return int Total feedback count
 */
function get_total_feedback($conn) {
    $sql = "SELECT COUNT(*) as total FROM feedback";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    return $row['total'] ? $row['total'] : 0;
}

/**
 * Get all feedback with user information
 * @param mysqli $conn Database connection
 * @param int $limit Number of records to return
 * @param int $offset Offset for pagination
 * @return array Array of feedback records
 */
function get_all_feedback($conn, $limit = 20, $offset = 0) {
    $sql = "SELECT f.*, u.name as user_name, u.email as user_email 
            FROM feedback f 
            JOIN users u ON f.user_id = u.id 
            ORDER BY f.created_at DESC 
            LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $limit, $offset);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

/**
 * Get user's feedback if exists
 * @param mysqli $conn Database connection
 * @param int $user_id User ID
 * @return array|null User's feedback or null
 */
function get_user_feedback($conn, $user_id) {
    $sql = "SELECT * FROM feedback WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

/**
 * Check if user has already submitted feedback
 * @param mysqli $conn Database connection
 * @param int $user_id User ID
 * @return bool
 */
function user_has_feedback($conn, $user_id) {
    $sql = "SELECT id FROM feedback WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->num_rows > 0;
}

/**
 * Generate star HTML for display
 * @param float $rating Rating value
 * @param bool $show_number Whether to show numeric rating
 * @return string HTML string
 */
function display_stars($rating, $show_number = true) {
    $full_stars = floor($rating);
    $half_star = ($rating - $full_stars) >= 0.5;
    $empty_stars = 5 - $full_stars - ($half_star ? 1 : 0);
    
    $html = '<span class="stars">';
    
    // Full stars
    for ($i = 0; $i < $full_stars; $i++) {
        $html .= '<i class="fas fa-star text-warning"></i>';
    }
    
    // Half star
    if ($half_star) {
        $html .= '<i class="fas fa-star-half-alt text-warning"></i>';
    }
    
    // Empty stars
    for ($i = 0; $i < $empty_stars; $i++) {
        $html .= '<i class="far fa-star text-warning"></i>';
    }
    
    if ($show_number) {
        $html .= ' <span class="rating-number">(' . number_format($rating, 1) . ')</span>';
    }
    
    $html .= '</span>';
    
    return $html;
}

/**
 * Get rating distribution for statistics
 * @param mysqli $conn Database connection
 * @return array Rating distribution
 */
function get_rating_distribution($conn) {
    $sql = "SELECT rating, COUNT(*) as count FROM feedback GROUP BY rating ORDER BY rating DESC";
    $result = $conn->query($sql);
    
    $distribution = [];
    while ($row = $result->fetch_assoc()) {
        $distribution[$row['rating']] = $row['count'];
    }
    
    return $distribution;
}
