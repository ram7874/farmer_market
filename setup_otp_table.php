<?php
/**
 * setup_otp_table.php - Script to create the password_reset_otp table
 * 
 * Run this script to set up the OTP table in the database
 */

include 'config/database.php';

// SQL to create the password_reset_otp table
$sql = "CREATE TABLE IF NOT EXISTS password_reset_otp (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    otp_code VARCHAR(6) NOT NULL,
    otp_type ENUM('email', 'sms') DEFAULT 'email',
    expires_at DATETIME NOT NULL,
    attempts INT DEFAULT 0,
    verified TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_otp_code (otp_code),
    INDEX idx_expires_at (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

echo "<h2>Setting up OTP Table...</h2>";

if ($conn->query($sql) === TRUE) {
    echo "<p style='color: green;'>✅ Table 'password_reset_otp' created successfully!</p>";
    echo "<p>You can now use the OTP-based password reset system.</p>";
    echo "<br><a href='forgot-password.php' style='padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 5px;'>Go to Forgot Password Page</a>";
} else {
    echo "<p style='color: red;'>❌ Error creating table: " . $conn->error . "</p>";
    echo "<p>Please check your database connection and try again.</p>";
}

$conn->close();
?>
