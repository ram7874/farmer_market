<?php
/**
 * API endpoint to get the latest OTP from the database
 * Returns JSON response with OTP details
 */

header('Content-Type: application/json');

include '../config/database.php';

$response = [
    'success' => false,
    'otp' => null,
    'message' => ''
];

// Check database connection
if (!isset($conn) || $conn->connect_error) {
    $response['message'] = 'Database connection failed';
    echo json_encode($response);
    exit();
}

// Query to get the latest OTP with user information
$sql = "SELECT 
            o.id,
            o.otp_code,
            o.otp_type,
            o.expires_at,
            o.created_at,
            o.verified,
            u.id as user_id,
            u.name as user_name,
            u.email as user_email,
            u.phone as user_phone
        FROM password_reset_otp o
        LEFT JOIN users u ON o.user_id = u.id
        ORDER BY o.id DESC
        LIMIT 1";

$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    $otp_data = $result->fetch_assoc();
    
    // Check if OTP is expired
    $now = new DateTime();
    $expires = new DateTime($otp_data['expires_at']);
    $is_expired = $now > $expires;
    
    $response['success'] = true;
    $response['otp'] = [
        'code' => $otp_data['otp_code'],
        'type' => $otp_data['otp_type'],
        'created_at' => $otp_data['created_at'],
        'expires_at' => $otp_data['expires_at'],
        'is_expired' => $is_expired,
        'verified' => (bool)$otp_data['verified'],
        'user' => [
            'name' => $otp_data['user_name'] ?? 'Unknown',
            'email' => $otp_data['user_email'] ?? 'N/A',
            'phone' => $otp_data['user_phone'] ?? 'N/A'
        ]
    ];
} else {
    $response['message'] = 'No OTP found in the database';
}

echo json_encode($response);
exit();
?>
