<?php
/**
 * verify-otp.php - Frontend page for OTP verification
 * 
 * This page allows users to:
 * 1. Enter the 6-digit OTP sent to their email/mobile
 * 2. Submit OTP for verification
 * 3. Resend OTP if needed
 * 4. Proceed to password reset on successful verification
 */

session_start();
include 'config/database.php';
include 'config/languages.php';
include 'includes/functions.php';

// Check if user has active OTP session
if (!isset($_SESSION['otp_user_id'])) {
    header("Location: forgot-password.php");
    exit();
}

$error = '';
$success = '';
$identifier = $_SESSION['otp_identifier'] ?? '';
$type = $_SESSION['otp_type'] ?? 'email';

// Mask identifier for display
$masked_identifier = maskIdentifier($identifier, $type);

/**
 * Mask email or phone for privacy
 * 
 * @param string $identifier - Email or phone number
 * @param string $type - 'email' or 'sms'
 * @return string - Masked identifier
 */
function maskIdentifier($identifier, $type) {
    if ($type === 'email') {
        // Mask email: show first 2 chars and domain
        $parts = explode('@', $identifier);
        if (count($parts) === 2) {
            $name = $parts[0];
            $domain = $parts[1];
            $masked_name = substr($name, 0, 2) . str_repeat('*', max(0, strlen($name) - 2));
            return $masked_name . '@' . $domain;
        }
    } else {
        // Mask phone: show last 4 digits
        if (strlen($identifier) >= 4) {
            return str_repeat('*', strlen($identifier) - 4) . substr($identifier, -4);
        }
    }
    return $identifier;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('verify_otp'); ?> - Farmers Market</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .otp-input {
            width: 50px;
            height: 60px;
            text-align: center;
            font-size: 24px;
            font-weight: bold;
            margin: 0 5px;
            border: 2px solid #ddd;
            border-radius: 8px;
        }
        .otp-input:focus {
            border-color: #28a745;
            outline: none;
            box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
        }
        .timer {
            font-size: 18px;
            font-weight: bold;
            color: #dc3545;
        }
        .resend-link {
            color: #6c757d;
            text-decoration: none;
            cursor: not-allowed;
        }
        .resend-link.active {
            color: #28a745;
            cursor: pointer;
        }
        .resend-link.active:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <!-- Include navigation -->
    <?php include 'includes/navigation.php'; ?>

    <!-- OTP Verification Form -->
    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="text-center"><?php echo t('verify_otp'); ?></h3>
                        </div>
                        <div class="card-body">
                            <div class="text-center mb-4">
                                <i class="fas fa-mobile-alt fa-3x text-success mb-3"></i>
                                <p class="mb-1"><?php echo t('otp_sent_to'); ?></p>
                                <p class="fw-bold"><?php echo htmlspecialchars($masked_identifier); ?></p>
                                <p class="text-muted small"><?php echo t('otp_valid_for'); ?> <span class="timer" id="timer">05:00</span></p>
                            </div>

                            <?php if ($error): ?>
                                <div class="alert alert-danger" id="error-alert"><?php echo $error; ?></div>
                            <?php endif; ?>
                            
                            <?php if ($success): ?>
                                <div class="alert alert-success" id="success-alert"><?php echo $success; ?></div>
                            <?php endif; ?>

                            <!-- OTP Input Form -->
                            <form id="otp-form" method="POST">
                                <div class="mb-4 text-center">
                                    <label class="form-label"><?php echo t('enter_otp'); ?></label>
                                    <div class="d-flex justify-content-center">
                                        <input type="text" class="otp-input" maxlength="1" pattern="[0-9]" required>
                                        <input type="text" class="otp-input" maxlength="1" pattern="[0-9]" required>
                                        <input type="text" class="otp-input" maxlength="1" pattern="[0-9]" required>
                                        <input type="text" class="otp-input" maxlength="1" pattern="[0-9]" required>
                                        <input type="text" class="otp-input" maxlength="1" pattern="[0-9]" required>
                                        <input type="text" class="otp-input" maxlength="1" pattern="[0-9]" required>
                                    </div>
                                    <input type="hidden" name="otp" id="full-otp" value="">
                                </div>
                                
                                <div class="d-grid mb-3">
                                    <button type="submit" class="btn btn-success" id="verify-btn">
                                        <?php echo t('verify_otp_button'); ?>
                                    </button>
                                </div>
                            </form>

                            <!-- Resend OTP -->
                            <div class="text-center">
                                <p class="mb-1"><?php echo t('didnt_receive_otp'); ?></p>
                                <a href="#" class="resend-link" id="resend-link" onclick="return false;">
                                    <?php echo t('resend_otp'); ?> (<span id="resend-timer">60</span>s)
                                </a>
                            </div>

                            <div class="text-center mt-3">
                                <a href="forgot-password.php?action=cancel" class="text-decoration-none">
                                    <i class="fas fa-arrow-left"></i> <?php echo t('back_to_forgot_password'); ?>
                                </a>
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
        // OTP Input Handling
        const otpInputs = document.querySelectorAll('.otp-input');
        const fullOtpInput = document.getElementById('full-otp');
        const otpForm = document.getElementById('otp-form');
        const verifyBtn = document.getElementById('verify-btn');
        
        // Auto-focus and auto-advance
        otpInputs.forEach((input, index) => {
            // Only allow numbers
            input.addEventListener('keypress', (e) => {
                if (!/[0-9]/.test(e.key)) {
                    e.preventDefault();
                }
            });
            
            // Handle input
            input.addEventListener('input', (e) => {
                if (e.target.value.length === 1) {
                    // Move to next input
                    if (index < otpInputs.length - 1) {
                        otpInputs[index + 1].focus();
                    }
                }
                updateFullOtp();
            });
            
            // Handle backspace
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && e.target.value === '' && index > 0) {
                    otpInputs[index - 1].focus();
                }
            });
            
            // Handle paste
            input.addEventListener('paste', (e) => {
                e.preventDefault();
                const pastedData = e.clipboardData.getData('text').slice(0, 6);
                if (/^\d+$/.test(pastedData)) {
                    pastedData.split('').forEach((digit, i) => {
                        if (otpInputs[i]) {
                            otpInputs[i].value = digit;
                        }
                    });
                    updateFullOtp();
                }
            });
        });
        
        function updateFullOtp() {
            let otp = '';
            otpInputs.forEach(input => {
                otp += input.value;
            });
            fullOtpInput.value = otp;
        }
        
        // Form Submission
        otpForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const otp = fullOtpInput.value;
            
            if (otp.length !== 6) {
                showError('Please enter all 6 digits');
                return;
            }
            
            verifyBtn.disabled = true;
            verifyBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verifying...';
            
            try {
                const response = await fetch('verify_otp.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ otp: otp })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showSuccess(data.message);
                    // Redirect to password reset page after 1 second
                    setTimeout(() => {
                        window.location.href = data.redirect;
                    }, 1000);
                } else {
                    showError(data.message);
                    verifyBtn.disabled = false;
                    verifyBtn.innerHTML = '<?php echo t('verify_otp_button'); ?>';
                    
                    // Clear inputs on error
                    if (data.message.includes('expired') || data.message.includes('attempts')) {
                        otpInputs.forEach(input => input.disabled = true);
                    }
                }
            } catch (error) {
                showError('Network error. Please try again.');
                verifyBtn.disabled = false;
                verifyBtn.innerHTML = '<?php echo t('verify_otp_button'); ?>';
            }
        });
        
        function showError(message) {
            const errorDiv = document.getElementById('error-alert') || document.createElement('div');
            errorDiv.className = 'alert alert-danger';
            errorDiv.id = 'error-alert';
            errorDiv.textContent = message;
            
            if (!document.getElementById('error-alert')) {
                otpForm.insertBefore(errorDiv, otpForm.firstChild);
            }
            
            // Remove success message if exists
            const successDiv = document.getElementById('success-alert');
            if (successDiv) {
                successDiv.remove();
            }
        }
        
        function showSuccess(message) {
            const successDiv = document.getElementById('success-alert') || document.createElement('div');
            successDiv.className = 'alert alert-success';
            successDiv.id = 'success-alert';
            successDiv.textContent = message;
            
            if (!document.getElementById('success-alert')) {
                otpForm.insertBefore(successDiv, otpForm.firstChild);
            }
            
            // Remove error message if exists
            const errorDiv = document.getElementById('error-alert');
            if (errorDiv) {
                errorDiv.remove();
            }
        }
        
        // Countdown Timer (5 minutes)
        let timeLeft = 300; // 5 minutes in seconds
        
        function updateTimer() {
            const minutes = Math.floor(timeLeft / 60);
            const seconds = timeLeft % 60;
            document.getElementById('timer').textContent = 
                String(minutes).padStart(2, '0') + ':' + String(seconds).padStart(2, '0');
            
            if (timeLeft > 0) {
                timeLeft--;
                setTimeout(updateTimer, 1000);
            } else {
                document.getElementById('timer').textContent = 'Expired';
                otpInputs.forEach(input => input.disabled = true);
                verifyBtn.disabled = true;
                showError('OTP has expired. Please request a new one.');
            }
        }
        
        // Resend Timer (60 seconds)
        let resendTimeLeft = 60;
        const resendLink = document.getElementById('resend-link');
        const resendTimer = document.getElementById('resend-timer');
        
        function updateResendTimer() {
            if (resendTimeLeft > 0) {
                resendTimer.textContent = resendTimeLeft;
                resendTimeLeft--;
                setTimeout(updateResendTimer, 1000);
            } else {
                resendLink.classList.add('active');
                resendLink.innerHTML = '<?php echo t('resend_otp_now'); ?>';
                resendLink.onclick = resendOtp;
            }
        }
        
        async function resendOtp() {
            resendLink.classList.remove('active');
            resendLink.onclick = () => false;
            resendLink.innerHTML = '<?php echo t('sending'); ?>...';
            
            try {
                const response = await fetch('send_otp.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        identifier: '<?php echo htmlspecialchars($identifier); ?>',
                        type: '<?php echo htmlspecialchars($type); ?>'
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showSuccess('New OTP sent successfully!');
                    // Reset timers
                    timeLeft = 300;
                    resendTimeLeft = 60;
                    updateTimer();
                    updateResendTimer();
                    
                    // Clear and enable inputs
                    otpInputs.forEach(input => {
                        input.value = '';
                        input.disabled = false;
                    });
                    fullOtpInput.value = '';
                    verifyBtn.disabled = false;
                    otpInputs[0].focus();
                } else {
                    showError(data.message);
                    resendLink.classList.add('active');
                    resendLink.innerHTML = '<?php echo t('resend_otp_now'); ?>';
                    resendLink.onclick = resendOtp;
                }
            } catch (error) {
                showError('Failed to resend OTP. Please try again.');
                resendLink.classList.add('active');
                resendLink.innerHTML = '<?php echo t('resend_otp_now'); ?>';
                resendLink.onclick = resendOtp;
            }
        }
        
        // Start timers
        updateTimer();
        updateResendTimer();
        
        // Focus first input on load
        otpInputs[0].focus();
    </script>
</body>
</html>
