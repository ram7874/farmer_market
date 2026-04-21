<?php
/**
 * send_otp.php - Backend API to generate and send OTP for password reset
 * 
 * This file handles:
 * 1. Receiving email/mobile from user
 * 2. Generating 6-digit OTP
 * 3. Storing OTP in database with 5-minute expiry
 * 4. Sending OTP via email (PHPMailer) or SMS
 * 5. Rate limiting to prevent abuse
 */

session_start();
include 'config/database.php';
include 'config/languages.php';
include 'includes/functions.php';
if (file_exists('config/credentials.php')) {
    include 'config/credentials.php';
}

// Set content type to JSON for API response
header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

// Enable error reporting for debugging (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors to browser
ini_set('log_errors', 1);
ini_set('error_log', 'otp_errors.log');

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method';
    echo json_encode($response);
    exit();
}

// Get input data (support both form-data and JSON)
$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

// Debug logging
error_log("send_otp.php - Received input: " . print_r($input, true));

$identifier = sanitize_input($input['identifier'] ?? '');
$type = sanitize_input($input['type'] ?? 'email'); // 'email' or 'sms'

// Validate input
if (empty($identifier)) {
    $response['message'] = 'Please provide email or mobile number';
    echo json_encode($response);
    exit();
}

// Validate based on type
if ($type === 'email' && !validate_email($identifier)) {
    $response['message'] = 'Please enter a valid email address';
    echo json_encode($response);
    exit();
} elseif ($type === 'sms' && !validate_phone($identifier)) {
    $response['message'] = 'Please enter a valid 10-digit mobile number';
    echo json_encode($response);
    exit();
}

// Check database connection
if (!isset($conn) || $conn->connect_error) {
    error_log("Database connection failed: " . ($conn->connect_error ?? 'Unknown error'));
    $response['message'] = 'Database connection failed. Please try again later.';
    echo json_encode($response);
    exit();
}


// Rate limiting: Check if user has requested OTP recently (last 60 seconds)
try {
    $rate_limit_sql = "SELECT created_at FROM password_reset_otp 
                       WHERE (user_id IN (SELECT id FROM users WHERE email = ? OR phone = ?))
                       AND created_at > DATE_SUB(NOW(), INTERVAL 60 SECOND)
                       ORDER BY created_at DESC LIMIT 1";

    $rate_stmt = $conn->prepare($rate_limit_sql);
    if (!$rate_stmt) {
        throw new Exception("Failed to prepare rate limit query: " . $conn->error);
    }
    $rate_stmt->bind_param("ss", $identifier, $identifier);
    $rate_stmt->execute();
    $rate_result = $rate_stmt->get_result();

    if ($rate_result->num_rows > 0) {
        $response['message'] = 'Please wait 60 seconds before requesting another OTP';
        echo json_encode($response);
        exit();
    }
} catch (Exception $e) {
    error_log("Rate limiting error: " . $e->getMessage());
    $response['message'] = 'System error. Please try again later.';
    echo json_encode($response);
    exit();
}


// Find user by email or phone
try {
    $user_sql = "SELECT id, email, phone, name FROM users WHERE email = ? OR phone = ?";
    $user_stmt = $conn->prepare($user_sql);
    if (!$user_stmt) {
        throw new Exception("Failed to prepare user query: " . $conn->error);
    }
    $user_stmt->bind_param("ss", $identifier, $identifier);
    $user_stmt->execute();
    $user_result = $user_stmt->get_result();

    if ($user_result->num_rows !== 1) {
        // Don't reveal if user exists or not (security best practice)
        $response['success'] = true;
        $response['message'] = 'If this account exists, you will receive an OTP shortly';
        echo json_encode($response);
        exit();
    }

    $user = $user_result->fetch_assoc();
    $user_id = $user['id'];

    // Delete any existing OTPs for this user
    $delete_sql = "DELETE FROM password_reset_otp WHERE user_id = ?";
    $delete_stmt = $conn->prepare($delete_sql);
    if (!$delete_stmt) {
        throw new Exception("Failed to prepare delete query: " . $conn->error);
    }
    $delete_stmt->bind_param("i", $user_id);
    $delete_stmt->execute();

    // Generate 6-digit OTP
    $otp_code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

    // Set expiry time (5 minutes from now)
    $expires_at = date('Y-m-d H:i:s', strtotime('+5 minutes'));

    // Store OTP in database
    $insert_sql = "INSERT INTO password_reset_otp (user_id, otp_code, otp_type, expires_at, attempts, verified) 
                   VALUES (?, ?, ?, ?, 0, 0)";
    $insert_stmt = $conn->prepare($insert_sql);
    if (!$insert_stmt) {
        throw new Exception("Failed to prepare insert query: " . $conn->error);
    }
    $insert_stmt->bind_param("isss", $user_id, $otp_code, $type, $expires_at);

    if (!$insert_stmt->execute()) {
        throw new Exception("Failed to insert OTP: " . $insert_stmt->error);
    }
    
    error_log("OTP generated successfully for user: " . $user_id . ", OTP: " . $otp_code);
    
} catch (Exception $e) {
    error_log("Database error in send_otp.php: " . $e->getMessage());
    $response['message'] = 'Failed to generate OTP. Please try again later.';
    echo json_encode($response);
    exit();
}


// Send OTP based on type
$sent = false;
if ($type === 'email') {
    $sent = sendOTPEmail($user['email'], $user['name'], $otp_code);
} else {
    $sent = sendOTPSMS($user['phone'], $otp_code);
}

if ($sent) {
    // Store user_id in session for verification step
    $_SESSION['otp_user_id'] = $user_id;
    $_SESSION['otp_type'] = $type;
    $_SESSION['otp_identifier'] = $identifier;
    
    $response['success'] = true;
    $response['message'] = 'OTP sent successfully';
    $response['expires_in'] = 300; // 5 minutes in seconds
    
    // For development/testing: include OTP in response (remove in production)
    $response['otp'] = $otp_code;
} else {
    $response['message'] = 'Failed to send OTP. Please try again.';
}

// Ensure clean JSON output
ob_clean();
echo json_encode($response);
exit();


/**
 * Send OTP via Email using PHPMailer
 * 
 * @param string $email - Recipient email address
 * @param string $name - Recipient name
 * @param string $otp - 6-digit OTP code
 * @return bool - True if email sent successfully
 */
function sendOTPEmail($email, $name, $otp) {
    // For development without PHPMailer configured, log to file
    $log_message = date('Y-m-d H:i:s') . " - OTP for {$email}: {$otp}\n";
    file_put_contents('otp_log.txt', $log_message, FILE_APPEND | LOCK_EX);
    
// Autoload ko pehle load karna zaroori hai taaki PHPMailer class mil sake
require_once 'vendor/autoload.php';

// Fallback checks
$smtp_user = defined('SMTP_USERNAME_CONFIG') ? SMTP_USERNAME_CONFIG : 'ramgupta7874@gmail.com';
$smtp_pass = defined('SMTP_PASSWORD_CONFIG') ? SMTP_PASSWORD_CONFIG : '';

// Gmail SMTP Configuration - UPDATE WITH YOUR APP PASSWORD
if (!defined('SMTP_HOST')) define('SMTP_HOST', 'smtp.gmail.com');
if (!defined('SMTP_PORT')) define('SMTP_PORT', 587);
if (!defined('SMTP_SECURE')) define('SMTP_SECURE', PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS);
if (!defined('SMTP_USERNAME')) define('SMTP_USERNAME', $smtp_user);  // Apna Gmail id dalein
if (!defined('SMTP_PASSWORD')) define('SMTP_PASSWORD', $smtp_pass); // Bina space ke App Password

try {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        // SMTP Config
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_SECURE;
        $mail->Port       = SMTP_PORT;

        // Recipients
        $mail->setFrom('noreply@farmersmarket.com', 'Farmers Market');
        $mail->addAddress($email, $name);

        // Content - Clean HTML Production Template
        $mail->isHTML(true);
        $mail->Subject = 'Your Farmers Market OTP Code (Expires in 5 Minutes)';
        $mail->Body    = "
<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>Farmers Market OTP</title>
</head>
<body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto;'>
    <div style='background: linear-gradient(135deg, #28a745, #20c997); padding: 40px 20px; text-align: center;'>
        <h1 style='color: white; margin: 0; font-size: 28px;'>Farmers Market</h1>
        <p style='color: white; opacity: 0.9;'>Fresh Produce • Direct from Farmers</p>
    </div>
    
    <div style='padding: 40px 30px; background: #f8f9fa;'>
        <h2 style='color: #28a745; font-size: 24px; margin-top: 0;'>Your Security Code</h2>
        
        <div style='background: white; border: 3px solid #28a745; border-radius: 12px; padding: 30px; text-align: center; margin: 30px 0; box-shadow: 0 4px 12px rgba(40,167,69,0.15);'>
            <div style='font-size: 48px; font-weight: bold; color: #28a745; letter-spacing: 8px; font-family: monospace;'>{$otp}</div>
            <p style='margin: 20px 0 0; color: #666; font-size: 16px;'>Your one-time password</p>
        </div>
        
        <div style='background: #e9ecef; padding: 20px; border-radius: 8px; margin: 25px 0;'>
            <p style='margin: 0; font-size: 14px; color: #495057;'>
                <strong>⏰ Valid for 5 minutes only</strong><br>
                This code was requested for your Farmers Market account.
            </p>
        </div>
        
        <p style='color: #666; font-size: 14px;'>
            If you didn&apos;t request this code, please ignore this email.
        </p>
    </div>
    
    <div style='background: #28a745; padding: 20px; text-align: center; color: white; font-size: 12px;'>
        <p style='margin: 0;'>© 2024 Farmers Market. All rights reserved.</p>
        <p style='margin: 5px 0 0;'>info@farmersmarket.com | +91 9876543210</p>
    </div>
</body>
</html>
        ";
        $mail->AltBody = "Your Farmers Market OTP: {$otp} (Expires in 5 minutes)";

        $mail->send();
        error_log(date('Y-m-d H:i:s') . " - PHPMailer SUCCESS: OTP sent to {$email}");
        return true;
    } catch (Exception $e) {
        $error_info = isset($mail) ? $mail->ErrorInfo : $e->getMessage();
        error_log(date('Y-m-d H:i:s') . " - PHPMailer ERROR ({$email}): " . $error_info);
        return false; // Ab bypass ki zaroorat nahi hai
    }
}

/**
 * Send OTP via SMS (Dummy function for development)
 * 
 * @param string $phone - Phone number
 * @param string $otp - 6-digit OTP code
 * @return bool - True if SMS sent successfully
 */
function sendOTPSMS($phone, $otp) {
    // Log SMS for development
    $log_message = date('Y-m-d H:i:s') . " - SMS OTP for {$phone}: {$otp}\n";
    file_put_contents('otp_sms_log.txt', $log_message, FILE_APPEND | LOCK_EX);
    
    // TODO: Implement actual SMS gateway (Twilio, MSG91, etc.)
    // Example implementation:
    /*
    $api_key = 'your-sms-api-key';
    $api_url = 'https://api.sms-provider.com/send';
    
    $data = [
        'api_key' => $api_key,
        'to' => $phone,
        'message' => "Your Farmers Market password reset OTP is: {$otp}. Valid for 5 minutes."
    ];
    
    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);
    
    return $response !== false;
    */
    
    // Return true for development (simulating successful send)
    return true;
}
?>
