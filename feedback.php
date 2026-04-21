<?php
session_start();
include 'config/database.php';
include 'includes/functions.php';
include 'includes/feedback_functions.php';
include 'config/languages.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// Check if user already has feedback
$existing_feedback = get_user_feedback($conn, $user_id);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
    $message = sanitize_input($_POST['message'] ?? '');
    
    if ($rating < 1 || $rating > 5) {
        $error_message = "Please select a rating from 1 to 5 stars.";
    } else {
        $result = save_feedback($conn, $user_id, $rating, $message);
        if ($result['success']) {
            $success_message = $result['message'];
            // Refresh existing feedback
            $existing_feedback = get_user_feedback($conn, $user_id);
        } else {
            $error_message = $result['message'];
        }
    }
}

// Get average rating for display
$avg_rating = get_average_rating($conn);
$total_feedback = get_total_feedback($conn);
?>
<!DOCTYPE html>
<html lang="<?php echo get_current_language(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('feedback'); ?> - Farmers Market</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .star-rating {
            display: flex;
            flex-direction: row-reverse;
            justify-content: flex-end;
        }
        .star-rating input {
            display: none;
        }
        .star-rating label {
            cursor: pointer;
            font-size: 2rem;
            color: #ddd;
            transition: color 0.2s;
        }
        .star-rating label:before {
            content: '\f005';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
        }
        .star-rating label:hover,
        .star-rating label:hover ~ label,
        .star-rating input:checked ~ label {
            color: #ffc107;
        }
        .star-display {
            font-size: 1.5rem;
        }
        .feedback-card {
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .feedback-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <?php include 'includes/navigation.php'; ?>

    <section class="py-5">
        <div class="container">
            <!-- Header Section -->
            <div class="text-center mb-5">
                <h1 class="display-5 fw-bold text-success"><?php echo t('feedback'); ?></h1>
                <p class="lead">Help us improve by sharing your experience</p>
                
                <!-- Average Rating Display -->
                <div class="mt-4">
                    <div class="d-inline-block bg-light rounded p-4">
                        <div class="star-display mb-2">
                            <?php
                            $full_stars = floor($avg_rating);
                            $half_star = ($avg_rating - $full_stars) >= 0.5;
                            for ($i = 0; $i < $full_stars; $i++) {
                                echo '<i class="fas fa-star text-warning"></i>';
                            }
                            if ($half_star) {
                                echo '<i class="fas fa-star-half-alt text-warning"></i>';
                            }
                            for ($i = $full_stars + ($half_star ? 1 : 0); $i < 5; $i++) {
                                echo '<i class="far fa-star text-warning"></i>';
                            }
                            ?>
                        </div>
                        <h3 class="mb-0"><?php echo number_format($avg_rating, 1); ?> <small class="text-muted">/ 5</small></h3>
                        <p class="text-muted mb-0"><?php echo $total_feedback; ?> <?php echo t('reviews'); ?></p>
                    </div>
                </div>
            </div>

            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <!-- Feedback Form Card -->
                    <div class="card feedback-card shadow-sm">
                        <div class="card-header bg-success text-white">
                            <h4 class="mb-0"><i class="fas fa-star"></i> <?php echo $existing_feedback ? 'Update Your Feedback' : 'Submit Your Feedback'; ?></h4>
                        </div>
                        <div class="card-body">
                            <?php if ($success_message): ?>
                                <div class="alert alert-success alert-dismissible fade show" role="alert">
                                    <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($error_message): ?>
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>

                            <form method="POST" id="feedbackForm">
                                <!-- Star Rating -->
                                <div class="mb-4">
                                    <label class="form-label fw-bold">Your Rating *</label>
                                    <div class="star-rating">
                                        <input type="radio" id="star5" name="rating" value="5" <?php echo (isset($existing_feedback['rating']) && $existing_feedback['rating'] == 5) ? 'checked' : ''; ?> required />
                                        <label for="star5" title="5 stars"></label>
                                        
                                        <input type="radio" id="star4" name="rating" value="4" <?php echo (isset($existing_feedback['rating']) && $existing_feedback['rating'] == 4) ? 'checked' : ''; ?> />
                                        <label for="star4" title="4 stars"></label>
                                        
                                        <input type="radio" id="star3" name="rating" value="3" <?php echo (isset($existing_feedback['rating']) && $existing_feedback['rating'] == 3) ? 'checked' : ''; ?> />
                                        <label for="star3" title="3 stars"></label>
                                        
                                        <input type="radio" id="star2" name="rating" value="2" <?php echo (isset($existing_feedback['rating']) && $existing_feedback['rating'] == 2) ? 'checked' : ''; ?> />
                                        <label for="star2" title="2 stars"></label>
                                        
                                        <input type="radio" id="star1" name="rating" value="1" <?php echo (isset($existing_feedback['rating']) && $existing_feedback['rating'] == 1) ? 'checked' : ''; ?> />
                                        <label for="star1" title="1 star"></label>
                                    </div>
                                    <div class="form-text">Click on a star to rate</div>
                                </div>

                                <!-- Feedback Message -->
                                <div class="mb-4">
                                    <label for="message" class="form-label fw-bold">Your Feedback (Optional)</label>
                                    <textarea class="form-control" id="message" name="message" rows="5" 
                                        placeholder="Share your experience with Farmers Market..."><?php echo isset($existing_feedback['message']) ? htmlspecialchars($existing_feedback['message']) : ''; ?></textarea>
                                    <div class="form-text">Your feedback helps us improve our service</div>
                                </div>

                                <!-- Submit Button -->
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-success btn-lg">
                                        <i class="fas fa-paper-plane"></i> <?php echo $existing_feedback ? 'Update Feedback' : 'Submit Feedback'; ?>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Info Card -->
                    <div class="card mt-4 bg-light border-0">
                        <div class="card-body">
                            <h5><i class="fas fa-info-circle text-success"></i> Why Your Feedback Matters</h5>
                            <ul class="mb-0">
                                <li>Help us understand what we're doing well</li>
                                <li>Identify areas where we can improve</li>
                                <li>Support other customers in making informed decisions</li>
                                <li>Contribute to building a better farming community</li>
                            </ul>
                        </div>
                    </div>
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
    <script>
        // Form validation
        document.getElementById('feedbackForm').addEventListener('submit', function(e) {
            const rating = document.querySelector('input[name="rating"]:checked');
            if (!rating) {
                e.preventDefault();
                alert('Please select a rating before submitting!');
            }
        });

        // Add animation to stars on hover
        const stars = document.querySelectorAll('.star-rating label');
        stars.forEach(star => {
            star.addEventListener('mouseenter', function() {
                this.style.transform = 'scale(1.2)';
            });
            star.addEventListener('mouseleave', function() {
                this.style.transform = 'scale(1)';
            });
        });
    </script>
</body>
</html>
