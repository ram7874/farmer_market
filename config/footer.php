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
                    Phone: +91 7285866714</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Add to cart functionality
        const addToCartButtons = document.querySelectorAll('.add-to-cart');
        
        addToCartButtons.forEach(button => {
            button.addEventListener('click', function() {
                const productId = this.dataset.productId;
                const productName = this.dataset.productName;
                const productPrice = this.dataset.productPrice;
                const productStock = this.dataset.productStock;
                
                // Show loading state
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';
                
                // Send AJAX request
                fetch('api/add-to-cart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `product_id=${productId}&quantity=1`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update cart count
                        updateCartCount();
                        
                        // Show success message
                        showNotification('Item added to cart!', 'success');
                        
                        // Reset button
                        this.innerHTML = '<i class="fas fa-check"></i> Added';
                        
                        // Reset after 2 seconds
                        setTimeout(() => {
                            this.innerHTML = '<i class="fas fa-shopping-cart"></i> Add to Cart';
                        }, 2000);
                    } else {
                        showNotification(data.message, 'error');
                        this.innerHTML = '<i class="fas fa-shopping-cart"></i> Add to Cart';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Error adding to cart', 'error');
                    this.innerHTML = '<i class="fas fa-shopping-cart"></i> Add to Cart';
                });
            });
        });
        
        // Update cart count
        function updateCartCount() {
            fetch('api/get-cart-count.php')
                .then(response => response.json())
                .then(data => {
                    const cartCount = document.querySelector('.cart-count');
                    if (cartCount) {
                        cartCount.textContent = data.count;
                    }
                })
                .catch(error => console.error('Error:', error));
        }
        
        // Show notification
        function showNotification(message, type) {
            const notification = document.createElement('div');
            notification.className = `alert alert-${type}`;
            notification.textContent = message;
            notification.style.position = 'fixed';
            notification.style.top = '20px';
            notification.style.right = '20px';
            notification.style.zIndex = '9999';
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }
        
        // Update cart count on page load
        updateCartCount();
    });
    </script>
    
    <!-- ============================================================ -->
    <!-- AI Chatbot - Include chatbot UI component -->
    <!-- ============================================================ -->
    <?php 
    // Only include chatbot for logged-in users
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (isset($_SESSION['user_id'])) {
        include_once __DIR__ . '/../chatbot.php';
    }
    ?>
</body>
</html>
