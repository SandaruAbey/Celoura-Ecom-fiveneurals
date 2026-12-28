
// Enhanced main functionality for Ceylon Harvest

// Search functionality
function handleSearch() {
    const searchInputs = document.querySelectorAll('.search-input');
    searchInputs.forEach(input => {
        input.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const query = this.value.trim();
                if (query) {
                    window.location.href = `search.html?q=${encodeURIComponent(query)}`;
                }
            }
        });
    });
}

// Enhanced product card generation matching React design
function generateProductCard(product) {
    const discount = product.originalPrice ? Math.round((1 - product.price / product.originalPrice) * 100) : 0;
    const savings = product.originalPrice ? (product.originalPrice - product.price).toFixed(2) : 0;
    
    return `
        <div class="product-card" onclick="window.location.href='product.html?id=${product.id}'">
            <div class="product-image-container">
                <img src="${product.image}" alt="${product.name}" class="product-image">
                ${discount > 0 ? `<div class="save-badge">${discount}% OFF</div>` : ''}
            </div>
            <div class="product-card-content">
                <h6 class="product-name">${product.name}</h6>
                <div class="product-rating">
                    <div class="stars">
                        ${'★'.repeat(Math.floor(product.rating))}${'☆'.repeat(5 - Math.floor(product.rating))}
                    </div>
                    <span class="rating-text">${product.rating} (${Math.floor(Math.random() * 200) + 50} reviews)</span>
                </div>
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="product-price">$${product.price.toFixed(2)}</span>
                        ${product.originalPrice ? `<span class="product-original-price">$${product.originalPrice.toFixed(2)}</span>` : ''}
                    </div>
                </div>
                <button class="btn-add-cart" onclick="event.stopPropagation(); addToCartWithAnimation(${product.id}, this)">
                    <i class="fas fa-shopping-cart me-2"></i>Add to Cart
                </button>
            </div>
        </div>
    `;
}

// Enhanced add to cart with animation
function addToCartWithAnimation(productId, button) {
    event.stopPropagation();
    
    const originalText = button.innerHTML;
    button.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Adding...';
    button.disabled = true;
    
    setTimeout(() => {
        addToCart(productId);
        button.innerHTML = '<i class="fas fa-check me-2"></i>Added!';
        button.style.background = 'var(--harvest-green-light)';
        
        setTimeout(() => {
            button.innerHTML = originalText;
            button.disabled = false;
            button.style.background = '';
        }, 1500);
    }, 300);
}

// Load featured products with animation
function loadFeaturedProducts() {
    const container = document.getElementById('featuredProducts');
    if (!container) return;
    
    // Show loading state
    container.innerHTML = Array(8).fill(0).map(() => `
        <div class="col-lg-3 col-md-6 mb-4">
            <div class="loading-shimmer" style="height: 400px; border-radius: 1rem;"></div>
        </div>
    `).join('');
    
    // Load products with staggered animation
    setTimeout(() => {
        const featuredProducts = products.slice(0, 8);
        container.innerHTML = featuredProducts.map((product, index) => `
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="fade-in" style="animation-delay: ${index * 100}ms">
                    ${generateProductCard(product)}
                </div>
            </div>
        `).join('');
    }, 800);
}

// Update mobile navigation active state
function updateMobileNavActive() {
    const currentPage = window.location.pathname.split('/').pop() || 'index.html';
    const navItems = document.querySelectorAll('.mobile-nav-item');
    
    navItems.forEach(item => {
        item.classList.remove('active');
        const href = item.getAttribute('href');
        
        if (href === currentPage || 
            (currentPage === '' && href === 'index.html') ||
            (currentPage === 'index.html' && href === 'index.html')) {
            item.classList.add('active');
        }
    });
}

// Smooth scroll for anchor links
function setupSmoothScroll() {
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

// Intersection Observer for animations
function setupScrollAnimations() {
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);
    
    // Observe elements that should animate on scroll
    document.querySelectorAll('.category-card, .feature-card').forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(30px)';
        el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
        observer.observe(el);
    });
}

// Enhanced product hover effects
function setupProductHoverEffects() {
    document.addEventListener('mouseover', function(e) {
        const productCard = e.target.closest('.product-card');
        if (productCard) {
            productCard.style.transform = 'translateY(-5px)';
            productCard.style.boxShadow = '0 15px 30px rgba(0, 0, 0, 0.1)';
        }
    });
    
    document.addEventListener('mouseout', function(e) {
        const productCard = e.target.closest('.product-card');
        if (productCard && !productCard.matches(':hover')) {
            productCard.style.transform = '';
            productCard.style.boxShadow = '';
        }
    });
}

// Initialize page functionality
document.addEventListener('DOMContentLoaded', function() {
    const currentPage = window.location.pathname.split('/').pop();
    
    // Initialize common functionality
    handleSearch();
    updateMobileNavActive();
    setupSmoothScroll();
    setupScrollAnimations();
    setupProductHoverEffects();
    
    // Page-specific initialization
    switch(currentPage) {
        case 'index.html':
        case '':
            loadFeaturedProducts();
            break;
    }
    
    // Add page transition effect
    document.body.style.opacity = '0';
    setTimeout(() => {
        document.body.style.transition = 'opacity 0.3s ease';
        document.body.style.opacity = '1';
    }, 100);
});

// Helper functions
function formatCurrency(amount) {
    return `$${amount.toFixed(2)}`;
}

function isLoggedIn() {
    return localStorage.getItem('ceylonHarvestUser') !== null;
}

function getCurrentUser() {
    const user = localStorage.getItem('ceylonHarvestUser');
    return user ? JSON.parse(user) : null;
}

// Category navigation helper
function navigateToCategory(category) {
    window.location.href = `category.html?category=${category}`;
}

// Product navigation helper
function navigateToProduct(productId) {
    window.location.href = `product.html?id=${productId}`;
}

// Cart helpers
function getCartItemCount() {
    const cart = JSON.parse(localStorage.getItem('ceylonHarvestCart')) || [];
    return cart.reduce((sum, item) => sum + item.quantity, 0);
}

function updateCartDisplay() {
    const count = getCartItemCount();
    const cartBadges = document.querySelectorAll('.cart-badge, #cartCount');
    cartBadges.forEach(badge => {
        badge.textContent = count;
        badge.style.display = count > 0 ? 'block' : 'none';
    });
}

// Initialize cart display
updateCartDisplay();

// Global error handler
window.addEventListener('error', function(e) {
    console.log('Global error caught:', e.error);
});

// Global unhandled promise rejection handler
window.addEventListener('unhandledrejection', function(e) {
    console.log('Unhandled promise rejection:', e.reason);
});
