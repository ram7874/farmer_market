<?php
session_start();
include 'config/database.php';
include 'includes/functions.php';
include 'includes/cart-functions.php';
include 'config/languages.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=checkout');
    exit;
}

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];
$cart_items = get_cart_contents($conn, $user_id);
$cart_total = get_cart_total($conn, $user_id);

// Redirect if cart is empty
if (empty($cart_items)) {
    header('Location: cart.php');
    exit;
}

if ($user_type === 'farmer') {
    header('Location: cart.php?error=Farmers cannot checkout');
    exit;
}

// Get user details for form
$sql = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Calculate shipping and total
$shipping = 50.00;
$total = $cart_total + $shipping;

// Get applied coupon from session if exists
$applied_coupon = isset($_SESSION['applied_coupon']) ? $_SESSION['applied_coupon'] : null;
$discount_amount = 0;
$final_total = $total;

if ($applied_coupon) {
    $discount_amount = $applied_coupon['discount_amount'];
    $final_total = $total - $discount_amount;
    if ($final_total < 0) $final_total = 0;
}
?>
<!DOCTYPE html>
<html lang="<?php echo get_current_language(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('checkout'); ?> - Farmers Market</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Razorpay Checkout Script -->
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
</head>
<body>
    <?php include 'includes/navigation.php'; ?>

    <!-- Checkout Header -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                   
                    <h2><?php echo t('checkout'); ?></h2>
                    <p class="text-muted"><?php echo t('complete_purchase'); ?></p>
                </div>
                <div class="col-md-6 text-end">
                    <a href="cart.php" class="btn btn-outline-success">
                        <i class="fas fa-arrow-left"></i> <?php echo t('back_to_cart'); ?>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Checkout Content -->
    <section class="py-4">
        <div class="container">
            <div class="row">
                <div class="col-lg-8">
                    <!-- Error/Success Messages -->
                    <div id="message-container"></div>

                    <form id="checkout-form">
                        <div class="card mb-4">
                            <div class="card-header">
                                
                                <h5 class="mb-0"><?php echo t('shipping_info'); ?></h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="name" class="form-label"><?php echo t('full_name'); ?></label>
                                        <input type="text" class="form-control" id="name" name="name" 
                                               value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="email" class="form-label"><?php echo t('email'); ?></label>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="phone" class="form-label"><?php echo t('phone'); ?></label>
                                        <input type="tel" class="form-control" id="phone" name="phone" 
                                               value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="address" class="form-label"><?php echo t('address'); ?></label>
                                        <input type="text" class="form-control" id="address" name="address" value="<?php echo htmlspecialchars($user['address'] ?? ''); ?>" required>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label for="city" class="form-label"><?php echo t('city'); ?></label>
                                        <input type="text" class="form-control" id="city" name="city" value="<?php echo htmlspecialchars($user['city'] ?? ''); ?>" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="state" class="form-label"><?php echo t('state'); ?></label>
                                        <input type="text" class="form-control" id="state" name="state" value="<?php echo htmlspecialchars($user['state'] ?? ''); ?>" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="zip" class="form-label"><?php echo t('zip_code'); ?></label>
                                        <input type="text" class="form-control" id="zip" name="zip" value="<?php echo htmlspecialchars($user['zip'] ?? ''); ?>" required>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Coupon Section -->
                        <div class="card mb-4">
                            <div class="card-header">
                                
                                <h5 class="mb-0"><i class="fas fa-tag"></i> <?php echo t('apply_coupon'); ?></h5>
                            </div>
                            <div class="card-body">
                                <?php if ($applied_coupon): ?>
                                    <div class="alert alert-success" id="coupon-applied">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <strong>🎉 Coupon Applied!</strong><br>
                                                <small><?php echo htmlspecialchars($applied_coupon['coupon_code']); ?> - 
                                                <?php echo $applied_coupon['discount_type'] === 'percentage' ? $applied_coupon['discount_value'] . '%' : '₹' . number_format($applied_coupon['discount_value'], 2); ?> OFF</small>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeCoupon()">
                                                
                                                <i class="fas fa-times"></i> <?php echo t('remove'); ?>
                                            </button>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="input-group">
                                        <input type="text" class="form-control" id="coupon-code" 
                                               placeholder="<?php echo t('enter_coupon'); ?>" 
                                               style="text-transform: uppercase;">
                                        <button class="btn btn-success" type="button" onclick="applyCoupon()">
                                           
                                            <i class="fas fa-check"></i> <?php echo t('apply'); ?>
                                        </button>
                                    </div>
                                    <small class="text-muted">Have a coupon? Enter it above to avail discount</small>
                                    <small class="text-muted"><?php echo t('coupon_help'); ?></small>
                                <?php endif; ?>
                                <div id="coupon-message"></div>
                            </div>
                        </div>

                        <div class="card mb-4">
                            <div class="card-header">
                                
                                <h5 class="mb-0"><?php echo t('payment_method'); ?></h5>
                            </div>
                            <div class="card-body">
                                <!-- Razorpay Payment Option -->
                                <div class="mb-3">
                                    <div class="form-check">
                                        <input class="form-check-input payment-method" type="radio" name="payment_method" id="razorpay" value="razorpay" checked>
                                        <label class="form-check-label" for="razorpay">
                                            <i class="fas fa-credit-card"></i> <?php echo t('pay_online'); ?>
                                        </label>
                                    </div>
                                    <div class="form-text ms-4"><?php echo t('secure_payment'); ?></div>
                                </div>
                                
                                <!-- Cash on Delivery Option -->
                                <div class="mb-3">
                                    <div class="form-check">
                                        <input class="form-check-input payment-method" type="radio" name="payment_method" id="cod" value="cod">
                                        <label class="form-check-label" for="cod">
                                            <i class="fas fa-money-bill-wave"></i> <?php echo t('cash_on_delivery'); ?>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success btn-lg w-100" id="checkout-btn">
                      
                            <i class="fas fa-lock"></i> <span id="btn-text"><?php echo t('place_order'); ?> - Rs.<?php echo number_format($total, 2); ?></span>
                        </button>
                    </form>
                </div>

                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><?php echo t('order_summary'); ?></h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th><?php echo t('product'); ?></th>
                                            <th><?php echo t('qty'); ?></th>
                                            <th><?php echo t('price'); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($cart_items as $item): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($item['name']); ?></td>
                                                <td><?php echo $item['quantity']; ?></td>
                                                <td>Rs.<?php echo number_format($item['price'], 2); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between">
                                <span><?php echo t('subtotal'); ?>:</span>
                                <span>Rs.<?php echo number_format($cart_total, 2); ?></span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span><?php echo t('shipping'); ?>:</span>
                                <span>Rs.<?php echo number_format($shipping, 2); ?></span>
                            </div>
                            <hr>
                            <?php if ($applied_coupon): ?>
                            <div class="d-flex justify-content-between text-success">
                                <span><?php echo t('discount'); ?> (<?php echo htmlspecialchars($applied_coupon['coupon_code']); ?>):</span>
                                <span>- Rs.<?php echo number_format($discount_amount, 2); ?></span>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between fw-bold">
                                <span><?php echo t('final_payable'); ?>:</span>
                                <span>Rs.<?php echo number_format($final_total, 2); ?></span>
                            </div>
                            <?php else: ?>
                            <div class="d-flex justify-content-between fw-bold">
                                <span><?php echo t('total'); ?>:</span>
                                <span>Rs.<?php echo number_format($total, 2); ?></span>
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
    
    <script>
    // Global variable to store Razorpay Key ID
    let RAZORPAY_KEY_ID = '';
    
    // Fetch Razorpay Key ID on page load
    fetch('api/get-razorpay-key.php')
        .then(response => {
            console.log('Razorpay key response status:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('Razorpay key data:', data);
            if (data.success) {
                RAZORPAY_KEY_ID = data.key_id;
                console.log('Razorpay Key ID loaded:', RAZORPAY_KEY_ID);
            } else {
                console.error('Failed to load Razorpay key:', data.message);
                document.getElementById('message-container').innerHTML = '<div class="alert alert-danger">Error loading payment: ' + data.message + '</div>';
            }
        })
        .catch(error => {
            console.error('Error loading Razorpay key:', error);
        });
    
    let isProcessingCheckout = false;

    document.getElementById('checkout-form').addEventListener('submit', function(e) {
        e.preventDefault();
        
        if (isProcessingCheckout) return;
        isProcessingCheckout = true;
        
        const checkoutBtn = document.getElementById('checkout-btn');
        const btnText = document.getElementById('btn-text');
        const messageContainer = document.getElementById('message-container');
        
        // Get form data
        const formData = {
            name: document.getElementById('name').value,
            email: document.getElementById('email').value,
            phone: document.getElementById('phone').value,
            address: document.getElementById('address').value,
            city: document.getElementById('city').value,
            state: document.getElementById('state').value,
            zip: document.getElementById('zip').value,
            payment_method: document.querySelector('input[name="payment_method"]:checked').value
        };
        
        // Disable button
        checkoutBtn.disabled = true;
        btnText.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
        btnText.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <?php echo t('processing'); ?>';
        messageContainer.innerHTML = '';
        
        // Process checkout
        fetch('process_checkout.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams(formData)
        })
        .then(response => {
            console.log('Checkout response status:', response.status);
            if (!response.ok) {
                throw new Error('HTTP error ' + response.status);
            }
            return response.text();
        })
        .then(text => {
            console.log('Checkout raw response:', text);
            let data;
            try {
                data = JSON.parse(text);
            } catch (e) {
                console.error('JSON parse error:', e);
                throw new Error('Invalid JSON response: ' + text.substring(0, 500));
            }
            
            if (data.success) {
                if (data.payment_method === 'razorpay') {
                    // Open Razorpay Checkout
                    openRazorpayCheckout(data);
                } else {
                    // COD - Redirect to success page
                    window.location.href = data.redirect_url;
                }
            } else {
                // Show error message
                messageContainer.innerHTML = '<div class="alert alert-danger">' + data.message + '</div>';
                checkoutBtn.disabled = false;
                isProcessingCheckout = false;
                btnText.innerHTML = '<?php echo t('place_order'); ?> - Rs.<?php echo number_format($total, 2); ?>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            messageContainer.innerHTML = '<div class="alert alert-danger">Error: ' + error.message + '</div>';
            checkoutBtn.disabled = false;
            isProcessingCheckout = false;
            btnText.innerHTML = '<?php echo t('place_order'); ?> - Rs.<?php echo number_format($total, 2); ?>';
        });
    });
    
    function openRazorpayCheckout(orderData) {
        // Wait for RAZORPAY_KEY_ID to be loaded
        if (!RAZORPAY_KEY_ID) {
            alert('Please wait, loading payment...');
            setTimeout(() => openRazorpayCheckout(orderData), 1000);
            return;
        }
        
        // Razorpay Checkout Options
        var options = {
            "key": RAZORPAY_KEY_ID,
            "amount": orderData.amount_in_paise,
            "currency": orderData.currency,
            "name": "Farmers Market",
            "description": "Order #" + orderData.order_number,
            "image": "",
            "order_id": orderData.razorpay_order_id,
            "handler": function (response) {
                verifyPayment(response, orderData.order_id);
            },
            "prefill": {
                "name": orderData.user_name,
                "email": orderData.user_email,
                "contact": orderData.user_phone
            },
            "notes": {
                "order_id": orderData.order_id,
                "order_number": orderData.order_number
            },
            "theme": {
                "color": "#198754"
            },
            "modal": {
                "ondismiss": function() {
                    const checkoutBtn = document.getElementById('checkout-btn');
                    const btnText = document.getElementById('btn-text');
                    checkoutBtn.disabled = false;
                    btnText.innerHTML = '<?php echo t('place_order'); ?> - Rs.<?php echo number_format($total, 2); ?>';
                    isProcessingCheckout = false;
                }
            }
        };
        
        var rzp1 = new Razorpay(options);
        
        rzp1.on('payment.failed', function (response) {
            alert('Payment failed: ' + response.error.description);
            window.location.href = 'checkout.php?payment_failed=true';
        });
        
        rzp1.open();
    }
    
    function verifyPayment(response, orderId) {
        const checkoutBtn = document.getElementById('checkout-btn');
        const btnText = document.getElementById('btn-text');
        
        checkoutBtn.disabled = true;
        btnText.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verifying Payment...';
        
        fetch('payment_verify.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                razorpay_payment_id: response.razorpay_payment_id,
                razorpay_order_id: response.razorpay_order_id,
                razorpay_signature: response.razorpay_signature,
                order_id: orderId
            })
        })
        .then(response => response.text())
        .then(text => {
            console.log('Payment verify raw response:', text);
            let data;
            try {
                data = JSON.parse(text);
            } catch (e) {
                throw new Error('Invalid JSON response: ' + text.substring(0, 200));
            }
            
            if (data.success) {
                window.location.href = data.redirect_url;
            } else {
                alert('Payment verification failed: ' + data.message);
                window.location.href = 'checkout.php?verification_failed=true';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Payment verification failed. Please contact support.');
            window.location.href = 'checkout.php?verification_failed=true';
        });
    }
    
    // Coupon Functions
    function applyCoupon() {
        const couponCode = document.getElementById('coupon-code').value.trim();
        const messageDiv = document.getElementById('coupon-message');
        
        if (!couponCode) {
            messageDiv.innerHTML = '<div class="alert alert-warning mt-2">Please enter a coupon code</div>';
            return;
        }
        
        messageDiv.innerHTML = '<div class="alert alert-info mt-2">Validating coupon...</div>';
        
        fetch('api/apply-coupon.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                coupon_code: couponCode,
                order_amount: <?php echo $total; ?>
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                messageDiv.innerHTML = '<div class="alert alert-success mt-2">' + data.message + '</div>';
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
            } else {
                messageDiv.innerHTML = '<div class="alert alert-danger mt-2">' + data.message + '</div>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            messageDiv.innerHTML = '<div class="alert alert-danger mt-2">Error applying coupon. Please try again.</div>';
        });
    }
    
    function removeCoupon() {
        const messageDiv = document.getElementById('coupon-message');
        messageDiv.innerHTML = '<div class="alert alert-info mt-2">Removing coupon...</div>';
        
        fetch('api/remove-coupon.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            }
        })
        .then(response => response.json())
        .then(data => {
            window.location.reload();
        })
        .catch(error => {
            console.error('Error:', error);
            window.location.reload();
        });
    }
    
    // Allow Enter key to apply coupon
    document.getElementById('coupon-code').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            applyCoupon();
        }
    });
    </script>
</body>
</html>
