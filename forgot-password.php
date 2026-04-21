<?php
/**
 * forgot-password.php - OTP-based password reset request page
 * 
 * This page allows users to:
 * 1. Enter their registered email or mobile number
 * 2. Request OTP to be sent
 * 3. Redirect to OTP verification page
 */

session_start();
include 'config/database.php';
include 'config/languages.php';
include 'includes/functions.php';

// Handle cancel action from verify-otp page
if (isset($_GET['action']) && $_GET['action'] === 'cancel') {
    unset($_SESSION['otp_user_id']);
    unset($_SESSION['otp_type']);
    unset($_SESSION['otp_identifier']);
    header("Location: forgot-password.php");
    exit();
}

// If user already has OTP session, redirect to verification
if (isset($_SESSION['otp_user_id'])) {
    header("Location: verify-otp.php");
    exit();
}

// If user is logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('forgot_password'); ?> - Farmers Market</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Include navigation -->
    <?php include 'includes/navigation.php'; ?>

    <!-- Forgot Password Form -->
    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="text-center"><?php echo t('forgot_password'); ?></h3>
                        </div>
                        <div class="card-body">
                            <div id="alert-container"></div>
                            
                            <form id="forgot-password-form">
                                <div class="mb-3">
                                    <label for="identifier" class="form-label"><?php echo t('enter_email_or_mobile'); ?></label>
                                    <input type="text" class="form-control" id="identifier" name="identifier" required 
                                           placeholder="<?php echo t('email_or_mobile_placeholder'); ?>">
                                    <div class="form-text"><?php echo t('otp_reset_instructions'); ?></div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label"><?php echo t('send_otp_via'); ?></label>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="otp_type" id="otp_type_email" value="email" checked>
                                        <label class="form-check-label" for="otp_type_email">
                                            <i class="fas fa-envelope"></i> <?php echo t('email'); ?>
                                        </label>
                                    </div>
                                    <!-- SMS Option Temporarily Disabled
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="otp_type" id="otp_type_sms" value="sms">
                                        <label class="form-check-label" for="otp_type_sms">
                                            <i class="fas fa-sms"></i> <?php echo t('sms'); ?>
                                        </label>
                                    </div>
                                    -->
                                </div>
                                
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-success" id="send-otp-btn">
                                        <?php echo t('send_otp'); ?>
                                    </button>
                                </div>
                            </form>

                            
                            <div class="text-center mt-3">
                                <p><?php echo t('remember_password'); ?> <a href="login.php"><?php echo t('login_here'); ?></a></p>
                            </div>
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
    <script>
        document.getElementById('forgot-password-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const identifier = document.getElementById('identifier').value.trim();
            const otpType = document.querySelector('input[name="otp_type"]:checked').value;
            const btn = document.getElementById('send-otp-btn');
            const alertContainer = document.getElementById('alert-container');
            
            // Basic validation
            if (!identifier) {
                showAlert('Please enter your email or mobile number', 'danger');
                return;
            }
            
            // Disable button and show loading
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <?php echo t('sending'); ?>...';
            
            try {
                console.log('Sending OTP request...', { identifier, type: otpType });
                
                const response = await fetch('send_otp.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        identifier: identifier,
                        type: otpType
                    })
                });
                
                console.log('Response status:', response.status);
                
                if (!response.ok) {
                    throw new Error('HTTP error! status: ' + response.status);
                }
                
                const text = await response.text();
                console.log('Raw response:', text);
                
                let data;
                try {
                    data = JSON.parse(text);
                } catch (e) {
                    console.error('JSON parse error:', e);
                    throw new Error('Invalid response from server');
                }
                
                console.log('Parsed data:', data);
                
                if (data.success) {
                    showAlert(data.message + (data.otp ? ' (Dev OTP: ' + data.otp + ')' : ''), 'success');
                    // Redirect to OTP verification page after 2 seconds
                    setTimeout(() => {
                        window.location.href = 'verify-otp.php';
                    }, 2000);
                } else {
                    showAlert(data.message, 'danger');
                    btn.disabled = false;
                    btn.innerHTML = '<?php echo t('send_otp'); ?>';
                }
            } catch (error) {
                console.error('Fetch error:', error);
                showAlert('Network error: ' + error.message + '. Please check console for details.', 'danger');
                btn.disabled = false;
                btn.innerHTML = '<?php echo t('send_otp'); ?>';
            }

        });
        
        function showAlert(message, type) {
            const alertContainer = document.getElementById('alert-container');
            alertContainer.innerHTML = `
                <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;
        }
        
        // Auto-detect input type and select appropriate radio
        document.getElementById('identifier').addEventListener('input', function(e) {
            const value = e.target.value;
            const emailRadio = document.getElementById('otp_type_email');
            // const smsRadio = document.getElementById('otp_type_sms');
            
            // Simple detection: if contains @, it's email; if all digits, it's phone
            if (value.includes('@')) {
                emailRadio.checked = true;
            } else if (/^\d+$/.test(value) && value.length >= 10) {
                // smsRadio.checked = true;
            }
        });
    </script>
</body>
</html>
