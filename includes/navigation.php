<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include_once 'config/languages.php'; // Include the language configuration
include_once 'cart-functions.php'; // Include cart functions

// Get cart count for navigation
$cart_count = get_cart_count($conn, isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null);
?>
<!-- Navigation -->
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
    <div class="container">
        <a class="navbar-brand" href="index.php">🌾 <?php echo t('farmers_market'); ?></a>
        <div class="d-flex align-items-center">
            <?php if (basename($_SERVER['PHP_SELF']) != 'index.php'): ?>
                <!-- Back Button -->
                <button class="btn btn-outline-light me-2" id="backButton" title="Go Back">
                    <i class="fas fa-arrow-left"></i> <?php echo t('back'); ?>
                </button>
            <?php endif; ?>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>" href="index.php"><?php echo t('home'); ?></a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'products.php' ? 'active' : ''; ?>" href="products.php"><?php echo t('products'); ?></a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'about.php' ? 'active' : ''; ?>" href="about.php"><?php echo t('about'); ?></a>
                </li>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <?php if ($_SESSION['user_type'] != 'customer'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php"><?php echo t('dashboard'); ?></a>
                        </li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav">
                <!-- Language Selector -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="languageDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-globe"></i> <?php echo t('language'); ?>
                    </a>
                    <ul class="dropdown-menu" aria-labelledby="languageDropdown">
                        <li><a class="dropdown-item" href="?lang=en">🇺🇸 English</a></li>
                        <li><a class="dropdown-item" href="?lang=hi">🇮🇳 हिंदी</a></li>
                        <li><a class="dropdown-item" href="?lang=gu">🇮🇳 ગુજરાતી</a></li>
                        <li><a class="dropdown-item" href="?lang=mr">🇮🇳 मराठी</a></li>
                    </ul>
                </li>
                
                <?php if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'farmer'): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'cart.php' ? 'active' : ''; ?>" href="cart.php">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="badge bg-danger cart-count"><?php echo $cart_count; ?></span>
                    </a>
                </li>
                <?php endif; ?>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'feedback.php' ? 'active' : ''; ?>" href="feedback.php">
                            <i class="fas fa-star"></i> <?php echo t('feedback'); ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php"><?php echo t('logout'); ?></a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'login.php' ? 'active' : ''; ?>" href="login.php"><?php echo t('login'); ?></a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'register.php' ? 'active' : ''; ?>" href="register.php"><?php echo t('register'); ?></a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<script>
// Back button functionality
var backButton = document.getElementById('backButton');
if (backButton) {
    backButton.addEventListener('click', function() {
        window.history.back();
    });
}

// Function to update cart count dynamically
function updateCartCount() {
    fetch('api/get-cart-count.php')
        .then(response => response.json())
        .then(data => {
            const cartCountElements = document.querySelectorAll('.cart-count');
            cartCountElements.forEach(element => {
                element.textContent = data.count;
            });
        })
        .catch(error => console.error('Error updating cart count:', error));
}

// Update cart count on page load
document.addEventListener('DOMContentLoaded', function() {
    updateCartCount();
});
</script>
