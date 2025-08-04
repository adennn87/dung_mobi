// JavaScript for Dũng Mobi Website

document.addEventListener('DOMContentLoaded', function() {
    // Initialize all components
    initializeComponents();
    updateCartCount();
    setupEventListeners();
});

// Initialize all components
function initializeComponents() {
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Initialize popovers
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
    
    // Smooth scrolling for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
}

// Setup event listeners
function setupEventListeners() {
    // Password toggle
    const togglePasswordButtons = document.querySelectorAll('#togglePassword');
    togglePasswordButtons.forEach(button => {
        button.addEventListener('click', function() {
            const passwordInput = this.previousElementSibling;
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
    });
    
    // Form validation
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
                
                // Show shake animation on invalid form
                form.classList.add('shake');
                setTimeout(() => {
                    form.classList.remove('shake');
                }, 500);
            }
            form.classList.add('was-validated');
        });
    });
    
    // Add to cart buttons
    const addToCartButtons = document.querySelectorAll('.add-to-cart');
    addToCartButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const productId = this.getAttribute('data-product-id');
            addToCart(productId);
        });
    });
    
    // Newsletter form
    const newsletterForm = document.querySelector('.input-group button');
    if (newsletterForm) {
        newsletterForm.addEventListener('click', function() {
            const emailInput = this.previousElementSibling;
            const email = emailInput.value;
            
            if (validateEmail(email)) {
                showNotification('Đăng ký thành công! Cảm ơn bạn đã quan tâm.', 'success');
                emailInput.value = '';
            } else {
                showNotification('Vui lòng nhập email hợp lệ', 'error');
                emailInput.focus();
            }
        });
    }
}

// Add to cart function
function addToCart(productId) {
    // Show loading state
    const button = document.querySelector(`[data-product-id="${productId}"]`);
    if (!button) return;
    
    const originalText = button.innerHTML;
    button.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Đang thêm...';
    button.disabled = true;
    
    // Gửi request đến API
    fetch('api/add_to_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            product_id: productId,
            quantity: 1
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(data.message, 'success');
            updateCartCount(data.cart_count);
            
            // Add success animation
            button.classList.add('btn-success');
            setTimeout(() => {
                button.classList.remove('btn-success');
            }, 2000);
        } else {
            showNotification(data.message, 'error');
            
            // Check if user needs to login
            if (data.message.includes('đăng nhập')) {
                setTimeout(() => {
                    window.location.href = 'login.php?redirect=' + encodeURIComponent(window.location.pathname);
                }, 1500);
            }
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Có lỗi xảy ra, vui lòng thử lại', 'error');
    })
    .finally(() => {
        // Restore button
        button.innerHTML = originalText;
        button.disabled = false;
    });
}

// Update cart count
function updateCartCount(count = null) {
    const cartCountElement = document.getElementById('cart-count');
    if (cartCountElement) {
        if (count !== null) {
            cartCountElement.textContent = count;
            cartCountElement.style.display = count > 0 ? 'inline' : 'none';
        } else if (isUserLoggedIn()) {
            // Lấy số lượng từ server
            fetch('api/get_cart_count.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        cartCountElement.textContent = data.count;
                        cartCountElement.style.display = data.count > 0 ? 'inline' : 'none';
                    }
                })
                .catch(error => console.error('Error getting cart count:', error));
        } else {
            cartCountElement.style.display = 'none';
        }
    }
}

// Check if user is logged in
function isUserLoggedIn() {
    // Check if user menu exists
    return document.getElementById('navbarDropdown') !== null;
}

// Show login modal
function showLoginModal() {
    const modal = new bootstrap.Modal(document.createElement('div'));
    const modalHTML = `
        <div class="modal fade" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Yêu cầu đăng nhập</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p>Bạn cần đăng nhập để thêm sản phẩm vào giỏ hàng.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                        <a href="login.php" class="btn btn-primary">Đăng nhập</a>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    const modalElement = document.body.lastElementChild;
    const bootstrapModal = new bootstrap.Modal(modalElement);
    bootstrapModal.show();
    
    // Remove modal from DOM after hiding
    modalElement.addEventListener('hidden.bs.modal', function() {
        modalElement.remove();
    });
}

// Show notification
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type === 'error' ? 'danger' : type} alert-dismissible fade show position-fixed`;
    notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    
    notification.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(notification);
    
    // Auto hide after 5 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 5000);
}

// Email validation
function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

// Quantity controls for cart
function increaseQuantity(cartId) {
    const input = document.getElementById(`quantity-${cartId}`);
    const currentValue = parseInt(input.value);
    input.value = currentValue + 1;
    
    // Add animation
    input.style.transform = 'scale(1.1)';
    setTimeout(() => {
        input.style.transform = 'scale(1)';
    }, 200);
}

function decreaseQuantity(cartId) {
    const input = document.getElementById(`quantity-${cartId}`);
    const currentValue = parseInt(input.value);
    if (currentValue > 1) {
        input.value = currentValue - 1;
        
        // Add animation
        input.style.transform = 'scale(0.9)';
        setTimeout(() => {
            input.style.transform = 'scale(1)';
        }, 200);
    }
}

// Enhanced quantity controls for cart
function increaseQuantity(cartId, maxStock = 999) {
    const input = document.getElementById(`quantity-${cartId}`);
    const currentValue = parseInt(input.value);
    
    if (currentValue < maxStock) {
        input.value = currentValue + 1;
        
        // Add animation
        input.style.transform = 'scale(1.1)';
        setTimeout(() => {
            input.style.transform = 'scale(1)';
        }, 200);
        
        // Update item total if price is available
        const priceElement = input.closest('.cart-item').querySelector('[data-price]');
        if (priceElement) {
            const price = parseFloat(priceElement.dataset.price);
            updateItemTotal(cartId, price);
        }
    } else {
        showNotification('Đã đạt số lượng tối đa trong kho', 'warning');
    }
}

function decreaseQuantity(cartId) {
    const input = document.getElementById(`quantity-${cartId}`);
    const currentValue = parseInt(input.value);
    
    if (currentValue > 1) {
        input.value = currentValue - 1;
        
        // Add animation
        input.style.transform = 'scale(0.9)';
        setTimeout(() => {
            input.style.transform = 'scale(1)';
        }, 200);
        
        // Update item total if price is available
        const priceElement = input.closest('.cart-item').querySelector('[data-price]');
        if (priceElement) {
            const price = parseFloat(priceElement.dataset.price);
            updateItemTotal(cartId, price);
        }
    }
}

// Update individual item total
function updateItemTotal(cartId, price) {
    const input = document.getElementById(`quantity-${cartId}`);
    const quantity = parseInt(input.value);
    const total = price * quantity;
    
    const totalElement = document.getElementById(`item-total-${cartId}`);
    if (totalElement) {
        totalElement.textContent = formatCurrency(total);
    }
    
    // Update grand total
    updateGrandTotal();
}

// Update grand total
function updateGrandTotal() {
    let grandTotal = 0;
    let totalItems = 0;
    
    // Calculate total from all items
    document.querySelectorAll('[id^="quantity-"]').forEach(input => {
        const quantity = parseInt(input.value);
        const priceElement = input.closest('.cart-item').querySelector('[data-price]');
        
        if (priceElement) {
            const price = parseFloat(priceElement.dataset.price);
            grandTotal += price * quantity;
            totalItems += quantity;
        }
    });
    
    // Update UI
    const subtotalElement = document.getElementById('subtotal');
    const totalElement = document.getElementById('total');
    
    if (subtotalElement) subtotalElement.textContent = formatCurrency(grandTotal);
    if (totalElement) totalElement.textContent = formatCurrency(grandTotal);
}

// Format currency
function formatCurrency(amount) {
    return new Intl.NumberFormat('vi-VN').format(amount) + 'đ';
}

// Remove item from cart
function removeItem(cartId) {
    document.getElementById('removeItemId').value = cartId;
    const modal = new bootstrap.Modal(document.getElementById('removeItemModal'));
    modal.show();
}

// Apply voucher
function applyVoucher() {
    const voucherCode = document.getElementById('voucherCode').value.trim();
    
    if (!voucherCode) {
        showNotification('Vui lòng nhập mã giảm giá', 'warning');
        return;
    }
    
    // Simulate voucher validation
    const validVouchers = {
        'WELCOME10': 10,
        'SAVE20': 20,
        'NEWUSER': 15
    };
    
    if (validVouchers[voucherCode.toUpperCase()]) {
        const discount = validVouchers[voucherCode.toUpperCase()];
        showNotification(`Áp dụng mã giảm giá thành công! Giảm ${discount}%`, 'success');
        
        // Update discount display
        const discountElement = document.getElementById('discount');
        if (discountElement) {
            const subtotal = parseFloat(document.getElementById('subtotal').textContent.replace(/[^\d]/g, ''));
            const discountAmount = subtotal * discount / 100;
            discountElement.textContent = formatCurrency(discountAmount);
            
            // Update total
            const newTotal = subtotal - discountAmount;
            document.getElementById('total').textContent = formatCurrency(newTotal);
        }
    } else {
        showNotification('Mã giảm giá không hợp lệ', 'error');
    }
}

// Show checkout modal
function showCheckoutModal() {
    const modal = new bootstrap.Modal(document.getElementById('checkoutModal'));
    modal.show();
}

// Process checkout
function processCheckout() {
    const form = document.getElementById('checkoutForm');
    if (form.checkValidity()) {
        // Show loading
        const submitButton = event.target;
        const originalText = submitButton.innerHTML;
        submitButton.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Đang xử lý...';
        submitButton.disabled = true;
        
        // Simulate order processing
        setTimeout(() => {
            showNotification('Đặt hàng thành công! Chúng tôi sẽ liên hệ với bạn sớm nhất.', 'success');
            bootstrap.Modal.getInstance(document.getElementById('checkoutModal')).hide();
            
            // Redirect to order confirmation or clear cart
            setTimeout(() => {
                window.location.href = 'profile.php#order-history';
            }, 2000);
        }, 2000);
    } else {
        form.classList.add('was-validated');
        showNotification('Vui lòng điền đầy đủ thông tin', 'error');
    }
}

// Search functionality
function initializeSearch() {
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        let searchTimeout;
        
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            const query = this.value.trim();
            
            if (query.length > 2) {
                searchTimeout = setTimeout(() => {
                    performSearch(query);
                }, 500);
            }
        });
    }
}

function performSearch(query) {
    // Implement search logic here
    console.log('Searching for:', query);
}

// Lazy loading for images
function initializeLazyLoading() {
    const images = document.querySelectorAll('img[data-src]');
    
    if ('IntersectionObserver' in window) {
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src;
                    img.classList.remove('lazy');
                    observer.unobserve(img);
                }
            });
        });
        
        images.forEach(img => imageObserver.observe(img));
    } else {
        // Fallback for browsers without IntersectionObserver
        images.forEach(img => {
            img.src = img.dataset.src;
        });
    }
}

// Initialize components when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    initializeSearch();
    initializeLazyLoading();
    
    // Add fade-in animation to elements
    const animatedElements = document.querySelectorAll('.card, .feature-box');
    animatedElements.forEach((element, index) => {
        setTimeout(() => {
            element.classList.add('fade-in-up');
        }, index * 100);
    });
    
    // Initialize payment method toggle
    const paymentRadios = document.querySelectorAll('input[name="payment_method"]');
    paymentRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            const bankInfo = document.getElementById('bankInfo');
            if (bankInfo) {
                if (this.value === 'bank') {
                    bankInfo.style.display = 'block';
                } else {
                    bankInfo.style.display = 'none';
                }
            }
        });
    });
    
    // Auto-update totals when quantities change
    document.querySelectorAll('[id^="quantity-"]').forEach(input => {
        input.addEventListener('change', function() {
            const cartId = this.id.replace('quantity-', '');
            const priceElement = this.closest('.cart-item').querySelector('[data-price]');
            if (priceElement) {
                const price = parseFloat(priceElement.dataset.price);
                updateItemTotal(cartId, price);
            }
        });
    });
});

// Handle network errors
window.addEventListener('online', function() {
    showNotification('Kết nối internet đã được khôi phục', 'success');
});

window.addEventListener('offline', function() {
    showNotification('Mất kết nối internet. Vui lòng kiểm tra kết nối của bạn.', 'warning');
});

// Back to top button
function initializeBackToTop() {
    const backToTopButton = document.createElement('button');
    backToTopButton.innerHTML = '<i class="fas fa-arrow-up"></i>';
    backToTopButton.className = 'btn btn-primary position-fixed';
    backToTopButton.style.cssText = 'bottom: 20px; right: 20px; z-index: 999; border-radius: 50%; width: 50px; height: 50px; display: none;';
    backToTopButton.id = 'backToTop';
    
    document.body.appendChild(backToTopButton);
    
    // Show/hide button based on scroll position
    window.addEventListener('scroll', function() {
        if (window.pageYOffset > 300) {
            backToTopButton.style.display = 'block';
        } else {
            backToTopButton.style.display = 'none';
        }
    });
    
    // Scroll to top when clicked
    backToTopButton.addEventListener('click', function() {
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });
}

// Initialize back to top button
document.addEventListener('DOMContentLoaded', initializeBackToTop);