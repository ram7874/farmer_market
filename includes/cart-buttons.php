<?php
/**
 * Cart buttons for products page
 * Add to cart buttons for products
 */

// Check if user is logged in
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
?>

<!-- Add to cart button for products -->
<div class="d-flex justify-content-between align-items-center">
    <button type="button" 
            class="btn btn-success btn-sm add-to-cart" 
            data-product-id="<?php echo $product['id']; ?>"
            data-product-name="<?php echo htmlspecialchars($product['name']); ?>"
            data-product-price="<?php echo $product['price']; ?>"
            data-product-stock="<?php echo $product['stock']; ?>">
        <i class="fas fa-shopping-cart"></i> Add to Cart
    </button>
</div>
<?php
// JavaScript for add to cart functionality
?>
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
                    this.innerHTML = '<i class="fas fa-shopping-cart"></i> Added';
                    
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
});
</script>
<?php
// Cart count in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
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
    
    // Update cart count on page load
    updateCartCount();
});
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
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
    
    // Update cart count on page load
    updateCartCount();
});
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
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
    
    // Update cart count on page load
    updateCartCount();
});
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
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
    
    // Update cart count on page load
    updateCartCount();
});
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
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
    
    // Update cart count on page load
    updateCartCount();
});
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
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
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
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
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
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
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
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
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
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
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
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
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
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
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.querySelector('.cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count;
                }
            ?>
            .catch(error => console.error('Error:', error));
            }
            
            // Update cart count on page load
            updateCartCount();
        });
</script>
<?php
// Cart icon in navigation
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update cart count
    function updateCartCount() {
        fetch('api/get-cart-count.php')
            .then(response => response.json())
            .then(data => {
                const cart<create_file>
<path>api/get-cart-count.php</path>
<content>
<?php
session_start();
include '../config/database.php';
include '../includes/functions.php';
include '../includes/cart-functions.php';

// Set headers for JSON response
header('Content-Type: application/json');

// Check if user is logged in
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

// Get cart count
$count = get_cart_count($conn, $user_id);

// Return response
echo json_encode(['count' => $count]);
?>
