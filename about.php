<?php
session_start();
include 'config/database.php';
include 'includes/functions.php';
include_once 'config/languages.php'; // Include the language configuration
?>

<!DOCTYPE html>
<html lang="<?php echo get_current_language(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('about'); ?> - <?php echo t('farmers_market'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .about-hero {
            background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), 
                        url('assets/images/kisan.jpg');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 100px 0;
            text-align: center;
        }
        
        .feature-card {
            transition: transform 0.3s ease;
            border: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .feature-card:hover {
            transform: translateY(-5px);
        }
        
        .team-member {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .team-member img {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 15px;
        }
        
        .mission-section {
            background-color: #f8f9fa;
            padding: 60px 0;
        }
        
        .stats-section {
            background-color: #28a745;
            color: white;
            padding: 60px 0;
        }
        
        .stat-item {
            text-align: center;
            padding: 20px;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .indian-theme {
            background: linear-gradient(135deg, #ff9933, #ffffff, #138808);
            color: #333;
        }
        
        .section-title {
            color: #ff6600;
            font-weight: bold;
            margin-bottom: 30px;
        }
    </style>
</head>
<body>
    <?php include 'includes/navigation.php'; ?>
 <!-- Mission Section -->
<section class="py-5 indian-theme">
    <div class="container">
        <div class="row">
            <div class="col-lg-6">
                <h2 class="section-title"><?php echo t('our_mission'); ?></h2>
                <p class="mb-3">
                    <?php echo t('mission_description'); ?>
                </p>
                <p class="mb-3">
                    <?php echo t('mission_vision'); ?>
                </p>
                <ul>
                    <li><i class="fas fa-check-circle text-success"></i> <?php echo t('empower_farmers'); ?></li>
                    <li><i class="fas fa-check-circle text-success"></i> <?php echo t('reduce_waste'); ?></li>
                    <li><i class="fas fa-check-circle text-success"></i> <?php echo t('promote_organic'); ?></li>
                    <li><i class="fas fa-check-circle text-success"></i> <?php echo t('support_economy'); ?></li>
                </ul>
            </div>
            <div class="col-lg-6">
                <div class="text-center">
                    <img src="assets/images/farmers-banner.jpg" alt="Farmers Market Team" class="img-fluid rounded shadow" style="max-height: 300px;">
                                <p class="mt-3 text-muted"><?php echo t('our_team_working'); ?></p>
                </div>
            </div>
        </div>
    </div>
</section>
   

    <!-- Features Section -->
    <section class="py-5">
        <div class="container">
            <h2 class="text-center section-title mb-5"><?php echo t('our_features'); ?></h2>
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card feature-card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-seedling fa-3x text-success mb-3"></i>
                            <h5 class="card-title"><?php echo t('direct_connection'); ?></h5>
                            <p class="card-text"><?php echo t('direct_connection_desc'); ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card feature-card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-rupee-sign fa-3x text-success mb-3"></i>
                            <h5 class="card-title"><?php echo t('fair_pricing'); ?></h5>
                            <p class="card-text"><?php echo t('fair_pricing_desc'); ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card feature-card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-mobile-alt fa-3x text-success mb-3"></i>
                            <h5 class="card-title"><?php echo t('easy_to_use'); ?></h5>
                            <p class="card-text"><?php echo t('easy_to_use_desc'); ?></p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card feature-card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-shield-alt fa-3x text-success mb-3"></i>
                            <h5 class="card-title"><?php echo t('quality_assurance'); ?></h5>
                            <p class="card-text"><?php echo t('quality_assurance_desc'); ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card feature-card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-map-marker-alt fa-3x text-success mb-3"></i>
                            <h5 class="card-title"><?php echo t('pan_india'); ?></h5>
                            <p class="card-text"><?php echo t('pan_india_desc'); ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card feature-card h-100">
                        <div class="card-body text-center">
                            <i class="fas fa-clock fa-3x text-success mb-3"></i>
                            <h5 class="card-title"><?php echo t('support_247'); ?></h5>
                            <p class="card-text"><?php echo t('support_247_desc'); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    

    

<!-- Team Section -->
<section class="py-5">
    <div class="container">
        <h2 class="text-center section-title mb-5"><?php echo t('our_team'); ?></h2>
        <div class="row">
            <!-- First Row -->
            <div class="col-md-6">
                <div class="team-member">
                    <h5><?php echo t('ravindra_kute'); ?></h5>
                    <p class="text-muted"><?php echo t('farmer_relations_head'); ?></p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="team-member">
                    <h5><?php echo t('NARESH PATIL'); ?></h5>
                    <p class="text-muted"><?php echo t('vendor_partnership_manager'); ?></p>
                </div>
            </div>
        </div>
        <div class="row mt-4">
            <!-- Second Row -->
            <div class="col-md-6">
                <div class="team-member">
                    <h5><?php echo t('rampratap_gupta'); ?></h5>
                    <p class="text-muted"><?php echo t('technology_operations_head'); ?></p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="team-member">
                    <h5><?php echo t('PRAFUL PATIL'); ?></h5>
                    <p class="text-muted"><?php echo t('marketing_growth_manager'); ?></p>
                </div>
            </div>
        </div>
    </div>
</section>


    

    
   

<!-- Stats Section -->
    <section class="stats-section">
        <div class="container">
            <h2 class="text-center mb-5">Our Impact </h2>
            <div class="row">
                <div class="col-md-3">
                    <div class="stat-item">
                        <div class="stat-number" data-count="5000">0</div>
                    <h5><?php echo t('registered_farmers'); ?></h5>
                    <p><?php echo t('registered_farmers'); ?></p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-item">
                        <div class="stat-number" data-count="1200">0</div>
                    <h5><?php echo t('active_vendors'); ?></h5>
                    <p><?php echo t('active_vendors'); ?></p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-item">
                        <div class="stat-number" data-count="25000">0</div>
                    <h5><?php echo t('products_listed'); ?></h5>
                    <p><?php echo t('products_listed'); ?></p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-item">
                        <div class="stat-number" data-count="15">0</div>
                    <h5><?php echo t('states_covered'); ?></h5>
                    <p><?php echo t('states_covered'); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </section>


    <!-- Footer -->
      <!-- Footer -->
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
                    <?php echo t('phone'); ?>: +91 7285866714</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Animated counter for stats
        function animateCounter(element, target) {
            let current = 0;
            const increment = target / 100;
            const timer = setInterval(() => {
                current += increment;
                if (current >= target) {
                    current = target;
                    clearInterval(timer);
                }
                element.textContent = Math.floor(current);
            }, 20);
        }

        // Trigger animations when page loads
        window.addEventListener('load', () => {
            const counters = document.querySelectorAll('.stat-number');
            counters.forEach(counter => {
                const target = parseInt(counter.getAttribute('data-count'));
                animateCounter(counter, target);
            });
        });
    </script>
</body>
</html>
