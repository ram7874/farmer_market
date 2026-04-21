<?php
/**
 * Email Functions for Farmers Market
 * Handles order notifications to farmers using PHPMailer
 */

// Use __DIR__ to ensure the path is correctly resolved regardless of where it is included from
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}
// Include credentials safely
if (file_exists(__DIR__ . '/../config/credentials.php')) {
    require_once __DIR__ . '/../config/credentials.php';
}

/**
 * Send order notification email to farmer
 * 
 * @param mysqli $conn Database connection
 * @param int $order_id Order ID
 * @return bool True if sent successfully
 */
function sendOrderNotificationToFarmer($conn, $order_id) {
    try {
        // Fetch order and farmer details
        $sql = "SELECT 
                    o.order_number, 
                    o.name as customer_name,
                    u.name as farmer_name,
                    u.email as farmer_email
                FROM orders o 
                JOIN users u ON o.farmer_id = u.id 
                WHERE o.id = ?";
        
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            error_log("Email error: Failed to prepare query - " . $conn->error);
            return false;
        }
        
        $stmt->bind_param("i", $order_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            error_log("Email error: Order $order_id not found");
            return false;
        }
        
        $order = $result->fetch_assoc();
        
        // Fallback checks
        $smtp_user = defined('SMTP_USERNAME_CONFIG') ? SMTP_USERNAME_CONFIG : 'ramgupta7874@gmail.com';
        $smtp_pass = defined('SMTP_PASSWORD_CONFIG') ? SMTP_PASSWORD_CONFIG : '';

        // PHPMailer setup (same as send_otp.php)
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        
        // SMTP Config
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtp_user;
        $mail->Password   = $smtp_pass;
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        
        // Recipients
        $mail->setFrom('ramgupta7874@gmail.com', 'Farmers Market');
        $mail->addAddress($order['farmer_email'], $order['farmer_name']);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = 'New Order Received - ' . $order['order_number'];
        
        $mail->Body = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>New Order Notification</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto;">
    <div style="background: linear-gradient(135deg, #28a745, #20c997); padding: 40px 20px; text-align: center;">
        <h1 style="color: white; margin: 0; font-size: 28px;">🔔 New Order!</h1>
        <p style="color: white; opacity: 0.9;">Farmers Market Notification</p>
    </div>
    
    <div style="padding: 40px 30px; background: #f8f9fa;">
        <h2 style="color: #28a745;">Hello ' . htmlspecialchars($order['farmer_name']) . '!</h2>
        
        <div style="background: white; border-left: 5px solid #28a745; padding: 25px; margin: 25px 0;">
            <h3 style="margin-top: 0; color: #28a745;">📦 Order #' . htmlspecialchars($order['order_number']) . '</h3>
            <p><strong>Customer:</strong> ' . htmlspecialchars($order['customer_name']) . '</p>
            <p style="color: #dc3545; font-size: 18px; font-weight: bold;">
                You have received a new order. Please login and accept it.
            </p>
        </div>
        
        <div style="background: #e9ecef; padding: 20px; border-radius: 8px; margin: 25px 0;">
            <p style="margin: 0; font-size: 14px; color: #495057;">
                <strong>⚡ Next Steps:</strong><br>
                1. Login to your Farmers Market dashboard<br>
                2. Check Orders section<br>
                3. Accept and prepare the order for delivery
            </p>
        </div>
        
        <a href="http://localhost/farmers_market/farmer-orders.php" 
           style="background: #28a745; color: white; padding: 15px 30px; text-decoration: none; border-radius: 6px; display: inline-block; font-weight: bold;">
            View Orders → 
        </a>
    </div>
    
    <div style="background: #28a745; padding: 20px; text-align: center; color: white; font-size: 12px;">
        <p style="margin: 0;">© 2024 Farmers Market. All rights reserved.</p>
    </div>
</body>
</html>';

        $mail->AltBody = "New Order Received!\n\nHello " . $order['farmer_name'] . ",\n\nYou have received a new order: #" . $order['order_number'] . "\nCustomer: " . $order['customer_name'] . "\n\nPlease login and accept it.\n\nFarmers Market Team";
        
        $mail->send();
        error_log("Order notification sent to {$order['farmer_email']} for order {$order_id}");
        return true;
        
    } catch (Exception $e) {
        error_log("Order notification failed for order $order_id: " . $e->getMessage());
        return false;
    }
}
?>
