<?php
/**
 * API Endpoint: Submit Feedback
 * Saves user feedback and rating to database
 */

header('Content-Type: application/json');
session_start();

include '../config/database.php';
include '../includes/functions.php';
include '../includes/feedback_functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Please login to submit feedback'
    ]);
    exit();
}

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
    exit();
}

// Get input data
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    // Try form data
    $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
    $message = isset($_POST['message']) ? sanitize_input($_POST['message']) : '';
} else {
    $rating = isset($input['rating']) ? intval($input['rating']) : 0;
    $message = isset($input['message']) ? sanitize_input($input['message']) : '';
}

$user_id = $_SESSION['user_id'];

// Validate rating
if ($rating < 1 || $rating > 5) {
    echo json_encode([
        'success' => false,
        'message' => 'Please select a rating from 1 to 5 stars'
    ]);
    exit();
}

// Save feedback
$result = save_feedback($conn, $user_id, $rating, $message);

if ($result['success']) {
    echo json_encode([
        'success' => true,
        'message' => $result['message'],
        'data' => [
            'rating' => $rating,
            'message' => $message
        ]
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => $result['message']
    ]);
}

$conn->close();
