<?php
session_start();
include 'config/database.php';
include 'includes/functions.php';
include 'includes/cart-functions.php';
include 'includes/feedback_functions.php';
include 'config/languages.php';

// Get average rating for display
$avg_rating = get_average_rating($conn);
$total_feedback = get_total_feedback($conn);
?>
<!DOCTYPE html>
<html lang="<?php echo get_current_language(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('farmers_market'); ?> - <?php echo t('fresh_produce'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .rating-display {
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .rating-stars {
            color: #ffc107;
            font-size: 1.2rem;
        }
        .rating-number {
            font-weight: bold;
            color: #ffc107;
        }
    </style>
</head>
<body>
    <?php include 'includes/navigation.php'; ?>

    <section class="hero-section">
        <img src="assets/images/header.jpg" alt="Farmers Market" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover; z-index: -1;">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1 class="display-4 fw-bold text-white"><?php echo t('fresh_produce'); ?></h1>
                    <p class="lead"><?php echo t('connect_farmers'); ?></p>
                    <div class="mt-4"></div>
                </div>
                <div class="col-lg-6"></div>
            </div>
        </div>
    </section>

    <section class="py-5">
        <center><div class="mt-4">
            <a href="products.php" class="btn btn-success btn-lg me-3"><?php echo t('shop_now'); ?></a>
            <a href="register.php" class="btn btn-outline-success btn-lg me-3"><?php echo t('join_farmer'); ?></a>
        </div></center><br><br>
        
        <!-- Website Rating Display -->
        <?php if ($total_feedback > 0): ?>
        <div class="container mb-4">
            <div class="row justify-content-center">
                <div class="col-md-6 text-center">
                    <div class="bg-light rounded p-3 d-inline-block">
                        <span class="text-muted me-2">Website Rating:</span>
                        <div class="rating-display">
                            <?php
                            $full_stars = floor($avg_rating);
                            $half_star = ($avg_rating - $full_stars) >= 0.5;
                            for ($i = 0; $i < $full_stars; $i++) {
                                echo '<i class="fas fa-star rating-stars"></i>';
                            }
                            if ($half_star) {
                                echo '<i class="fas fa-star-half-alt rating-stars"></i>';
                            }
                            for ($i = $full_stars + ($half_star ? 1 : 0); $i < 5; $i++) {
                                echo '<i class="far fa-star rating-stars"></i>';
                            }
                            ?>
                            <span class="rating-number ms-2"><?php echo number_format($avg_rating, 1); ?></span>
                            <span class="text-muted">/ 5</span>
                            <span class="text-muted ms-1">(<?php echo $total_feedback; ?> <?php echo t('reviews'); ?>)</span>
                        </div>
                        <?php if(isset($_SESSION['user_id'])): ?>
                            <div class="mt-2">
                                <a href="feedback.php" class="btn btn-sm btn-outline-success">
                                    <i class="fas fa-star"></i> <?php echo t('give_feedback'); ?>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php else: ?>
        <?php if(isset($_SESSION['user_id'])): ?>
        <div class="container mb-4">
            <div class="row justify-content-center">
                <div class="col-md-6 text-center">
                    <a href="feedback.php" class="btn btn-success">
                        <i class="fas fa-star"></i> <?php echo t('give_feedback'); ?>
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>
        <?php endif; ?>
        
        <div class="container">
            <div class="row">
                <div class="col-md-4 text-center">
                    <div class="feature-box">
                        <h3><?php echo t('fresh_vegetables'); ?></h3>
                        <p><?php echo t('fresh_vegetables_desc'); ?></p>
                    </div>
                </div>
                <div class="col-md-4 text-center">
                    <div class="feature-box">
                        <h3><?php echo t('quality_fruits'); ?></h3>
                        <p><?php echo t('quality_fruits_desc'); ?></p>
                    </div>
                </div>
                <div class="col-md-4 text-center">
                    <div class="feature-box">
                        <h3><?php echo t('best_prices'); ?></h3>
                        <p><?php echo t('best_prices_desc'); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'farmer'): ?>
    <section class="py-5 bg-light">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="display-5 fw-bold text-success">Featured Products</h2>
                <p class="lead">Discover our most popular farm-fresh products</p>
            </div>
            <div class="row">
                <div class="col-md-3 mb-4">
                    <div class="card h-100 shadow-sm">
                        <img src="assets/images/tomato.jpg" class="card-img-top" alt="Fresh Tomatoes">
                        <div class="card-body text-center">
                            <h5 class="card-title">Fresh Tomatoes</h5>
                            <p class="text-success fw-bold">₹45/kg</p>
                            <p class="card-text">Organic, farm-fresh tomatoes</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-4">
                    <div class="card h-100 shadow-sm">
                        <img src="assets/images/apple.jpg" class="card-img-top" alt="Fresh Apples">
                        <div class="card-body text-center">
                            <h5 class="card-title">Fresh Apples</h5>
                            <p class="text-success fw-bold">₹120/kg</p>
                            <p class="card-text">Crispy and sweet Kashmiri apples</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-4">
                    <div class="card h-100 shadow-sm">
                        <img src="assets/images/potato.jpg" class="card-img-top" alt="Organic Potatoes">
                        <div class="card-body text-center">
                            <h5 class="card-title">Organic Potatoes</h5>
                            <p class="text-success fw-bold">₹35/kg</p>
                            <p class="card-text">Fresh from the farm potatoes</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-4">
                    <div class="card h-100 shadow-sm">
                        <img src="assets/images/mango.jpg" class="card-img-top" alt="Seasonal Mangoes">
                        <div class="card-body text-center">
                            <h5 class="card-title">Seasonal Mangoes</h5>
                            <p class="text-success fw-bold">₹150/kg</p>
                            <p class="card-text">Sweet and juicy Alphonso mangoes</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="text-center mt-4">
                <a href="products.php" class="btn btn-success btn-lg">View All Products</a>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <section class="py-5" style="background: linear-gradient(135deg, #198754, #20c997); color: white;">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="display-5 fw-bold">Our Impact</h2>
                <p class="lead">Making a difference in farmers' lives</p>
            </div>
            <div class="row text-center">
                <div class="col-md-3 mb-4">
                    <div class="stat-box">
                        <h3 class="display-4 fw-bold">500+</h3>
                        <p>Happy Farmers</p>
                    </div>
                </div>
                <div class="col-md-3 mb-4">
                    <div class="stat-box">
                        <h3 class="display-4 fw-bold">1000+</h3>
                        <p>Products Listed</p>
                    </div>
                </div>
                <div class="col-md-3 mb-4">
                    <div class="stat-box">
                        <h3 class="display-4 fw-bold">25+</h3>
                        <p>States Covered</p>
                    </div>
                </div>
                <div class="col-md-3 mb-4">
                    <div class="stat-box">
                        <h3 class="display-4 fw-bold">10,000+</h3>
                        <p>Happy Customers</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="py-5 bg-light">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="display-5 fw-bold text-success">What Our Customers Say</h2>
                <p class="lead">Real stories from our happy community</p>
            </div>
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body text-center">
                            <div class="mb-3">
                                <span class="text-warning">★★★★★</span>
                            </div>
                            <p class="card-text">"The quality of vegetables is amazing! Fresh from farm to my kitchen. Highly recommended!"</p>
                            <h6 class="card-subtitle mb-2 text-muted">- Rajesh Kumar, Delhi</h6>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body text-center">
                            <div class="mb-3">
                                <span class="text-warning">★★★★★</span>
                            </div>
                            <p class="card-text">"Best platform for fresh fruits. The mangoes were so sweet and juicy. Will order again!"</p>
                            <h6 class="card-subtitle mb-2 text-muted">- Priya Sharma, Mumbai</h6>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body text-center">
                            <div class="mb-3">
                                <span class="text-warning">★★★★★</span>
                            </div>
                            <p class="card-text">"Supporting local farmers while getting quality produce. What more could I ask for?"</p>
                            <h6 class="card-subtitle mb-2 text-muted">- Amit Patel, Ahmedabad</h6>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-8 text-center">
                    <h2 class="display-5 fw-bold text-success">Stay Updated</h2>
                    <p class="lead mb-4">Get the latest updates on new products and seasonal offers</p>
                    <form class="row g-3 justify-content-center">
                        <div class="col-md-8">
                            <input type="email" class="form-control form-control-lg" placeholder="Enter your email address">
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-success btn-lg w-100">Subscribe</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <footer class="bg-dark text-light py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5><?php echo t('farmers_market'); ?></h5>
                    <p><?php echo t('footer_desc'); ?></p>
                </div>
                <div class="col-md-6">
                    <h5><?php echo t('contact_us'); ?></h5>
                    <p><?php echo t('email'); ?>: info@farmersmarket.com<br>
                    <?php echo t('phone'); ?>: +91 9876543210</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- AI Chatbot -->
    <?php include_once 'chatbot.php'; ?>
</body>
</html>
