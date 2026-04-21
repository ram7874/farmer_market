<?php
session_start();
include 'config/database.php';
include 'config/languages.php';

$error = '';
$success = '';
$show_modal = false;
$modal_username = '';
$modal_password = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_type = $_POST['user_type'] ?? '';
    $name = trim($_POST['name']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);

    // Validation
    if (empty($user_type) || !in_array($user_type, ['farmer', 'vendor'])) {
        $error = 'Please select valid user type';
    } elseif (empty($name) || strlen($name) < 2) {
        $error = 'Name is required and must be at least 2 characters';
    } elseif (empty($username) || !preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) {
        $error = 'Username must be 3-20 characters (letters, numbers, underscore)';
    } elseif (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Valid email is required';
    } elseif (strlen($password) < 8 || !preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $password)) {
        $error = 'Password must be 8+ chars with uppercase, lowercase, number, special char';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (empty($phone) || !preg_match('/^[0-9]{10}$/', $phone)) {
        $error = 'Valid 10-digit phone number required';
    } elseif (empty($address)) {
        $error = 'Address is required';
    } else {
        // Check if email/username exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
        $stmt->bind_param("ss", $email, $username);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $error = 'Email or username already registered';
        } else {
            // Insert user
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (name, username, email, password, user_type, phone, address, is_blocked) VALUES (?, ?, ?, ?, ?, ?, ?, 0)");
            $stmt->bind_param("sssssss", $name, $username, $email, $hashed_password, $user_type, $phone, $address);
            
            if ($stmt->execute()) {
                $success = 'Registration successful! Please login to continue.';
                $show_modal = true;
                $modal_username = $username;
                $modal_password = $password;
            } else {
                $error = 'Registration failed. Try again.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('register'); ?> - Farmers Market</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Include navigation -->
    <?php include 'includes/navigation.php'; ?>

    <!-- Registration Form -->
    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="text-center"><?php echo t('register_as'); ?> <?php echo t('farmer'); ?>, <?php echo t('vendor'); ?>, or <?php echo t('customer'); ?></h3>
                        </div>
                        <div class="card-body">
                            <?php if ($error): ?>
                                <div class="alert alert-danger"><?php echo $error; ?></div>
                            <?php endif; ?>
                            
                            <?php if ($success): ?>
                                <div class="alert alert-success"><?php echo $success; ?></div>
                            <?php endif; ?>
                            
                            <form method="POST">
                                <div class="mb-3">
                                    <label for="user_type" class="form-label"><?php echo t('register_as'); ?></label>
                                    <select class="form-select" id="user_type" name="user_type" required>
                                        <option value="">Select User Type</option>
                                        <option value="farmer"><?php echo t('farmer'); ?></option>
                                        <option value="vendor"><?php echo t('vendor'); ?></option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="name" class="form-label"><?php echo t('full_name'); ?></label>
                                    <input type="text" class="form-control" id="name" name="name" required autocomplete="name">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="username" class="form-label"><?php echo t('username'); ?></label>
                                    <input type="text" class="form-control" id="username" name="username" required>
                                    <div class="form-text">3-20 characters, letters, numbers </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="email" class="form-label"><?php echo t('email'); ?></label>
                                    <input type="email" class="form-control" id="email" name="email" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="password" class="form-label"><?php echo t('password'); ?></label>
                                    <input type="password" class="form-control" id="password" name="password" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label"><?php echo t('confirm_password'); ?></label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="phone" class="form-label"><?php echo t('phone_number'); ?></label>
                                    <input type="tel" class="form-control" id="phone" name="phone" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="address" class="form-label"><?php echo t('address'); ?></label>
                                    <textarea class="form-control" id="address" name="address" rows="3" required></textarea>
                                </div>
                                
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-success"><?php echo t('register'); ?></button>
                                </div>
                            </form>
                            
                            <div class="text-center mt-3">
                                <p>Already have an account? <a href="login.php">Login here</a></p>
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
                    <p>Connecting farmers directly with vendors for fresh, quality produce.</p>
                </div>
                <div class="col-md-6">
                    <h5>Contact Us</h5>
                    <p>Email: info@farmersmarket.com<br>
                    Phone: +91 9876543210</p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Registration Success Modal -->
    <div class="modal fade" id="registrationModal" tabindex="-1" aria-labelledby="registrationModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="registrationModalLabel">Registration Successful</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p><strong>Username:</strong> <?php echo htmlspecialchars($modal_username); ?></p>
                    <p><strong>Password:</strong> <?php echo htmlspecialchars($modal_password); ?></p>
                    <p>Please note your login credentials. You will be redirected to the login page shortly.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <?php if ($show_modal): ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const registrationModal = new bootstrap.Modal(document.getElementById('registrationModal'));
        registrationModal.show();
        
        setTimeout(function() {
            registrationModal.hide();
            window.location.href = 'login.php';
        }, 3000);
    });
    </script>
    <?php endif; ?>
</body>
</html>
