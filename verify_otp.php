<?php
/**
 * verify_otp.php - Backend API to verify OTP for password reset
 * 
 * This file handles:
 * 1. Receiving OTP from user
 * 2. Validating OTP against database
 * 3. Checking expiry time
 * 4. Preventing brute-force attempts (max 3 attempts)
 * 5. Marking OTP as verified for password reset
 */

session_start();
include 'config/database.php';
include 'config/languages.php';
include 'includes/functions.php';

// Set content type to JSON for API response
header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method';
    echo json_encode($response);
    exit();
}

// Check if user has requested OTP (session check)
if (!isset($_SESSION['otp_user_id'])) {
    $response['message'] = 'OTP session expired. Please request a new OTP.';
    echo json_encode($response);
    exit();
}

// Get input data (support both form-data and JSON)
$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

$otp_code = sanitize_input($input['otp'] ?? '');
$user_id = $_SESSION['otp_user_id'];

// Validate OTP format (6 digits)
if (empty($otp_code) || !preg_match('/^\d{6}$/', $otp_code)) {
    $response['message'] = 'Please enter a valid 6-digit OTP';
    echo json_encode($response);
    exit();
}

// Get OTP record from database
$otp_sql = "SELECT id, otp_code, expires_at, attempts, verified 
            FROM password_reset_otp 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT 1";

$otp_stmt = $conn->prepare($otp_sql);
$otp_stmt->bind_param("i", $user_id);
$otp_stmt->execute();
$otp_result = $otp_stmt->get_result();

if ($otp_result->num_rows !== 1) {
    $response['message'] = 'No active OTP found. Please request a new OTP.';
    echo json_encode($response);
    exit();
}

$otp_record = $otp_result->fetch_assoc();

// Check if OTP is already verified
if ($otp_record['verified'] == 1) {
    $response['message'] = 'This OTP has already been used. Please request a new OTP.';
    echo json_encode($response);
    exit();
}

// Check if OTP has expired
if (strtotime($otp_record['expires_at']) < time()) {
    // Delete expired OTP
    $delete_sql = "DELETE FROM password_reset_otp WHERE id = ?";
    $delete_stmt = $conn->prepare($delete_sql);
    $delete_stmt->bind_param("i", $otp_record['id']);
    $delete_stmt->execute();
    
    // Clear session
    unset($_SESSION['otp_user_id']);
    unset($_SESSION['otp_type']);
    unset($_SESSION['otp_identifier']);
    
    $response['message'] = 'OTP has expired. Please request a new OTP.';
    echo json_encode($response);
    exit();
}

// Check brute-force attempts (max 3 attempts)
$max_attempts = 3;
if ($otp_record['attempts'] >= $max_attempts) {
    // Delete OTP after max attempts reached
    $delete_sql = "DELETE FROM password_reset_otp WHERE id = ?";
    $delete_stmt = $conn->prepare($delete_sql);
    $delete_stmt->bind_param("i", $otp_record['id']);
    $delete_stmt->execute();
    
    // Clear session
    unset($_SESSION['otp_user_id']);
    unset($_SESSION['otp_type']);
    unset($_SESSION['otp_identifier']);
    
    $response['message'] = 'Too many failed attempts. Please request a new OTP.';
    echo json_encode($response);
    exit();
}

// Verify OTP
if ($otp_record['otp_code'] !== $otp_code) {
    // Increment attempt counter
    $update_sql = "UPDATE password_reset_otp SET attempts = attempts + 1 WHERE id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("i", $otp_record['id']);
    $update_stmt->execute();
    
    $remaining_attempts = $max_attempts - ($otp_record['attempts'] + 1);
    
    if ($remaining_attempts <= 0) {
        $response['message'] = 'Too many failed attempts. Please request a new OTP.';
    } else {
        $response['message'] = "Invalid OTP. {$remaining_attempts} attempts remaining.";
    }
    
    echo json_encode($response);
    exit();
}

// OTP is valid - mark as verified
$verify_sql = "UPDATE password_reset_otp SET verified = 1 WHERE id = ?";
$verify_stmt = $conn->prepare($verify_sql);
$verify_stmt->bind_param("i", $otp_record['id']);
$verify_stmt->execute();

// Set session flag for password reset authorization
$_SESSION['otp_verified'] = true;
$_SESSION['otp_verified_at'] = time();
$_SESSION['otp_verified_user_id'] = $user_id;

// Get user info for response
$user_sql = "SELECT email, phone FROM users WHERE id = ?";
$user_stmt = $conn->prepare($user_sql);
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();

$response['success'] = true;
$response['message'] = 'OTP verified successfully';
$response['redirect'] = 'reset-password.php';

echo json_encode($response);
exit();
?>
