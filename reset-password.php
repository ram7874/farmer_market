<?php
/**
 * reset-password.php - Password reset page after OTP verification
 * 
 * This page allows users to:
 * 1. Set new password after successful OTP verification
 * 2. Validates password strength
 * 3. Updates password with secure hashing
 * 4. Clears all OTP sessions after successful reset
 */

session_start();
include 'config/database.php';
include 'config/languages.php';
include 'includes/functions.php';

$error = '';
$success = '';
$can_reset = false;
$user_id = null;

// Check if user is logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

// Check if OTP was verified (required to access this page)
if (isset($_SESSION['otp_verified']) && $_SESSION['otp_verified'] === true) {
    // Check if verification is still valid (within 10 minutes)
    $verification_time = $_SESSION['otp_verified_at'] ?? 0;
    if ((time() - $verification_time) <= 600) { // 10 minutes
        $can_reset = true;
        $user_id = $_SESSION['otp_verified_user_id'] ?? null;
    } else {
        // Verification expired
        unset($_SESSION['otp_verified']);
        unset($_SESSION['otp_verified_at']);
        unset($_SESSION['otp_verified_user_id']);
        unset($_SESSION['otp_user_id']);
        unset($_SESSION['otp_type']);
        unset($_SESSION['otp_identifier']);
        $error = "Your verification session has expired. Please request a new OTP.";
    }
} else {
    // No OTP verification - redirect to forgot password
    header("Location: forgot-password.php");
    exit();
}

// Handle password reset form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $can_reset && $user_id) {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validate password
    if (empty($password) || empty($confirm_password)) {
        $error = "Please fill in all fields!";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long!";
    } elseif (!preg_match("#[0-9]+#", $password)) {
        $error = "Password must include at least one number!";
    } elseif (!preg_match("#[A-Z]+#", $password)) {
        $error = "Password must include at least one uppercase letter!";
    } elseif (!preg_match("#[a-z]+#", $password)) {
        $error = "Password must include at least one lowercase letter!";
    } elseif (!preg_match("#[\W]+#", $password)) {
        $error = "Password must include at least one special character!";
    } else {
        // Hash the new password using secure algorithm
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Update user's password
        $update_sql = "UPDATE users SET password = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("si", $hashed_password, $user_id);
        
        if ($update_stmt->execute()) {
            // Clear all OTP-related data from database
            $delete_sql = "DELETE FROM password_reset_otp WHERE user_id = ?";
            $delete_stmt = $conn->prepare($delete_sql);
            $delete_stmt->bind_param("i", $user_id);
            $delete_stmt->execute();
            
            // Clear all OTP sessions
            unset($_SESSION['otp_verified']);
            unset($_SESSION['otp_verified_at']);
            unset($_SESSION['otp_verified_user_id']);
            unset($_SESSION['otp_user_id']);
            unset($_SESSION['otp_type']);
            unset($_SESSION['otp_identifier']);
            
            $success = "Your password has been reset successfully! You can now login with your new password.";
        } else {
            $error = "Failed to reset password. Please try again.";
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('reset_password'); ?> - Farmers Market</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Include navigation -->
    <?php include 'includes/navigation.php'; ?>

    <!-- Reset Password Form -->
    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="text-center"><?php echo t('reset_password'); ?></h3>
                        </div>
                        <div class="card-body">
                            <?php if ($error): ?>
                                <div class="alert alert-danger"><?php echo $error; ?></div>
                            <?php endif; ?>
                            
                            <?php if ($success): ?>
                                <div class="alert alert-success">
                                    <?php echo $success; ?>
                                    <br><br>
                                    <a href="login.php" class="btn btn-primary"><?php echo t('login_now'); ?></a>
                                </div>
                            <?php elseif ($can_reset): ?>

                                <form method="POST">
                                    <div class="mb-3">
                                        <label for="password" class="form-label"><?php echo t('new_password'); ?></label>
                                        <input type="password" class="form-control" id="password" name="password" required>
                                        <div class="form-text"><?php echo t('password_requirements'); ?></div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="confirm_password" class="form-label"><?php echo t('confirm_new_password'); ?></label>
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                    </div>
                                    
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-success"><?php echo t('reset_password_button'); ?></button>
                                    </div>
                                </form>
                            <?php else: ?>
                                <div class="text-center">
                                    <p><?php echo t('session_expired_message'); ?></p>
                                    <a href="forgot-password.php" class="btn btn-primary"><?php echo t('request_new_otp'); ?></a>
                                </div>
                            <?php endif; ?>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-light py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>Farmers Market</h5>
                    <p>Connecting farmers directly with customers for fresh, quality produce.</p>
                </div>
                <div class="col-md-6">
                    <h5>Contact Us</h5>
                    <p>Email: info@farmersmarket.com<br>
                    Phone: +91 9876543210</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
