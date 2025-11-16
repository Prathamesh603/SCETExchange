<?php
require_once 'config/config.php';

// Fetch recent products from database
$query = "SELECT p.*, c.name as category_name, c.slug as category_slug, u.name as seller_name,
          (SELECT image_path FROM product_images WHERE product_id = p.product_id AND is_primary = 1 LIMIT 1) as primary_image
          FROM products p
          JOIN categories c ON p.category_id = c.category_id
          JOIN users u ON p.user_id = u.user_id
          WHERE p.status = 'active'
          ORDER BY p.created_at DESC
          LIMIT 8";

$result = $conn->query($query);
$products = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}

// Fetch categories with product count
$catQuery = "SELECT c.*, COUNT(p.product_id) as product_count 
             FROM categories c 
             LEFT JOIN products p ON c.category_id = p.category_id AND p.status = 'active'
             GROUP BY c.category_id 
             ORDER BY c.name ASC";
$catResult = $conn->query($catQuery);

// Map category slugs to Font Awesome icons (fallback to a box icon)
$categoryIcons = [
    'books' => 'fa-solid fa-book-open',
    'electronics' => 'fa-solid fa-laptop',
    'furniture' => 'fa-solid fa-wrench',
    'fashion' => 'fa-solid fa-shirt',
    'gaming' => 'fa-solid fa-gamepad',
    'home' => 'fa-solid fa-tag',
    'sports' => 'fa-solid fa-basketball',
    'others' => 'fa-solid fa-box'
];
// Display name overrides for certain slugs (keeps DB slugs unchanged)
$categoryDisplay = [
    'furniture' => 'Tools',
    'home' => 'Accessories'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SCETExchange - Buy & Sell in College</title>
    <link rel="stylesheet" href="includes/css/style.css">
</head>
<body data-theme="light">
    <!-- Toast Container -->
    <div class="toast-container" id="toastContainer"></div>

    <!-- NAVBAR -->
    <nav class="navbar" id="navbar">
        <div class="container navbar-content">
            <a href="index.php" class="logo">
                SCET<span>Exchange</span>
            </a>
            
            <div class="search-bar">
                <form action="search.php" method="GET">
                    <input type="text" class="search-input" name="q" id="searchInput" placeholder="Search for products...">
                    <button type="submit" class="search-btn">🔍</button>
                </form>
            </div>
            
            <div class="nav-actions">
                <button class="theme-toggle" id="themeToggle" onclick="toggleTheme()">🌙</button>
                <?php if (isLoggedIn()): ?>
                    <a href="dashboard.php" class="btn btn-outline">Dashboard</a>
                    <a href="post-product.php" class="btn btn-secondary">+ Sell</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-outline">Login</a>
                    <a href="register.php" class="btn btn-secondary">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- HERO SECTION -->
    <section class="hero">
        <div class="container hero-content">
            <h1>Buy & Sell Anything in Your College</h1>
            <p>Find great deals on books, electronics, tools & accessories from fellow SCET students</p>
            <div class="hero-search">
                <form action="search.php" method="GET">
                    <input type="text" name="q" placeholder="What are you looking for?">
                    <button type="submit">Search</button>
                </form>
            </div>
        </div>
    </section>

    <!-- CATEGORIES -->
    <section class="categories">
        <div class="container">
            <h2 class="section-title">Browse Categories</h2>
            <div class="category-grid">
                    <?php if ($catResult && $catResult->num_rows > 0): ?>
                    <?php while ($category = $catResult->fetch_assoc()): ?>
                    <a href="listing.php?category=<?php echo $category['slug']; ?>" class="category-card">
                        <div class="category-icon"><i class="<?php echo $categoryIcons[$category['slug']] ?? 'fa-solid fa-box'; ?>"></i></div>
                        <?php $displayName = $categoryDisplay[$category['slug']] ?? $category['name']; ?>
                        <div class="category-name"><?php echo htmlspecialchars($displayName); ?></div>
                        <div style="font-size: 12px; color: #7f8c8d; margin-top: 5px;">
                            <?php echo $category['product_count']; ?> items
                        </div>
                    </a>
                    <?php endwhile; ?>
                <?php else: ?>
                    <a href="listing.php?category=books" class="category-card">
                        <div class="category-icon"><i class="fa-solid fa-book-open"></i></div>
                        <div class="category-name">Books</div>
                    </a>
                    <a href="listing.php?category=electronics" class="category-card">
                        <div class="category-icon"><i class="fa-solid fa-laptop"></i></div>
                        <div class="category-name">Electronics</div>
                    </a>
                    <a href="listing.php?category=furniture" class="category-card">
                        <div class="category-icon"><i class="fa-solid fa-wrench"></i></div>
                        <div class="category-name">Tools</div>
                    </a>
                    <a href="listing.php?category=fashion" class="category-card">
                        <div class="category-icon"><i class="fa-solid fa-shirt"></i></div>
                        <div class="category-name">Fashion</div>
                    </a>
                    <a href="listing.php?category=gaming" class="category-card">
                        <div class="category-icon"><i class="fa-solid fa-gamepad"></i></div>
                        <div class="category-name">Gaming</div>
                    </a>
                    <a href="listing.php?category=home" class="category-card">
                        <div class="category-icon"><i class="fa-solid fa-tag"></i></div>
                        <div class="category-name">Accessories</div>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- FILTER & SORT BAR -->
    <section class="products-section">
        <div class="container">
            <div class="filter-bar">
                <div class="filter-group">
                    <button class="filter-btn active" onclick="sortProducts('recent')">Recent</button>
                    <button class="filter-btn" onclick="sortProducts('price-low')">Price: Low to High</button>
                    <button class="filter-btn" onclick="sortProducts('price-high')">Price: High to Low</button>
                </div>
                <div class="view-toggle">
                    <button class="view-btn active" onclick="toggleView('grid')">⊞</button>
                    <button class="view-btn" onclick="toggleView('list')">☰</button>
                </div>
            </div>

            <h2 class="section-title">Recent Listings</h2>
            <div class="product-grid" id="productGrid">
                <?php if (empty($products)): ?>
                    <div style="grid-column: 1/-1; text-align: center; padding: 60px 20px;">
                        <div style="font-size: 80px; margin-bottom: 20px;"><i class="fa-solid fa-box-open"></i></div>
                        <h3 style="font-size: 24px; margin-bottom: 10px; color: var(--dark);">No products yet</h3>
                        <p style="color: var(--gray); margin-bottom: 20px;">Be the first to post a product!</p>
                        <a href="post-product.php" class="btn btn-secondary">+ Post Product</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($products as $product): ?>
                    <div class="product-card" onclick="window.location.href='product-detail.php?id=<?php echo $product['product_id']; ?>'">
                        <div class="product-image">
                            <?php if ($product['primary_image']): ?>
                                <img src="uploads/products/<?php echo $product['primary_image']; ?>" 
                                     alt="<?php echo htmlspecialchars($product['title']); ?>">
                            <?php else: ?>
                                <img src="https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=400" alt="No image">
                            <?php endif; ?>
                            <?php if ($product['condition'] == 'new'): ?>
                                <span class="product-badge">NEW</span>
                            <?php endif; ?>
                        </div>
                        <div class="product-info">
                            <h3 class="product-title"><?php echo htmlspecialchars($product['title']); ?></h3>
                            <div class="product-price"><?php echo formatPrice($product['price']); ?></div>
                            <div class="product-meta">
                                <span><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($product['location']); ?></span>
                                <span><i class="fa-solid fa-clock"></i> <?php echo timeAgo($product['created_at']); ?></span>
                            </div>
                            <div class="product-actions">
                                <button class="icon-btn" data-fav-id="<?php echo $product['product_id']; ?>" onclick="event.stopPropagation(); addToFavorites(<?php echo $product['product_id']; ?>, this)">
                                    <i class="fa-regular fa-heart"></i> Save
                                </button>
                                <button class="icon-btn" onclick="event.stopPropagation(); showToast('Chat feature coming soon!', 'info')">
                                    <i class="fa-regular fa-comment"></i> Chat
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <?php if (count($products) >= 8): ?>
                <div style="text-align: center; margin-top: 30px;">
                    <a href="listing.php" class="btn btn-primary" style="padding: 15px 40px; font-size: 16px;">View All Products →</a>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>About SCETExchange</h3>
                    <p>Your trusted marketplace for buying and selling within the SCET college community. Safe, easy, and student-friendly!</p>
                </div>
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <ul class="footer-links">
                        <li><a href="#">About Us</a></li>
                        <li><a href="#">How It Works</a></li>
                        <li><a href="#">Safety Tips</a></li>
                        <li><a href="#">Contact Us</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h3>Categories</h3>
                    <ul class="footer-links">
                        <li><a href="listing.php?category=books">Books</a></li>
                        <li><a href="listing.php?category=electronics">Electronics</a></li>
                        <li><a href="listing.php?category=furniture">Tools</a></li>
                        <li><a href="listing.php?category=fashion">Fashion</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h3>Support</h3>
                    <ul class="footer-links">
                        <li><a href="#">Help Center</a></li>
                        <li><a href="#">Terms of Service</a></li>
                        <li><a href="#">Privacy Policy</a></li>
                        <li><a href="#">Report Issue</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 SCETExchange. Made with ❤️ by SCET Students, for SCET Students</p>
            </div>
        </div>
    </footer>

    <!-- SCROLL TO TOP -->
    <button class="scroll-top" id="scrollTop" onclick="window.scrollTo({top: 0, behavior: 'smooth'})">↑</button>

    <script>
        // Toggle Theme
        function toggleTheme() {
            const body = document.body;
            const themeToggle = document.getElementById('themeToggle');
            const currentTheme = body.getAttribute('data-theme');
            
            if (currentTheme === 'light') {
                body.setAttribute('data-theme', 'dark');
                themeToggle.textContent = '☀️';
                localStorage.setItem('theme', 'dark');
            } else {
                body.setAttribute('data-theme', 'light');
                themeToggle.textContent = '🌙';
                localStorage.setItem('theme', 'light');
            }
        }

        // Load saved theme
        window.addEventListener('DOMContentLoaded', () => {
            const savedTheme = localStorage.getItem('theme') || 'light';
            document.body.setAttribute('data-theme', savedTheme);
            document.getElementById('themeToggle').textContent = savedTheme === 'dark' ? '☀️' : '🌙';
        });

        // Navbar scroll effect
        window.addEventListener('scroll', () => {
            const navbar = document.getElementById('navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }

            // Scroll to top button
            const scrollTop = document.getElementById('scrollTop');
            if (window.scrollY > 300) {
                scrollTop.classList.add('visible');
            } else {
                scrollTop.classList.remove('visible');
            }
        });

        // Toast notification function
        function showToast(message, type = 'success') {
            const container = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            toast.innerHTML = `
                <span>${type === 'success' ? '✅' : type === 'error' ? '❌' : 'ℹ️'}</span>
                <span>${message}</span>
            `;
            container.appendChild(toast);

            setTimeout(() => {
                toast.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }

        // Add to favorites
        function addToFavorites(productId, btn = null) {
            <?php if (isLoggedIn()): ?>
                const form = new URLSearchParams();
                form.append('product_id', productId);
                // If button already marked saved, send remove action
                let actionType = 'add';
                if (btn && btn.classList.contains('saved')) actionType = 'remove';
                form.append('action', actionType);

                fetch('actions/favorites.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: form.toString()
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        if (!btn) btn = document.querySelector(`[data-fav-id="${productId}"]`);
                        if (data.action === 'added') {
                            if (btn) {
                                btn.classList.add('saved');
                                btn.innerHTML = '<i class="fa-solid fa-heart"></i> Saved';
                            }
                            showToast('Added to favorites!', 'success');
                        } else if (data.action === 'removed') {
                            if (btn) {
                                btn.classList.remove('saved');
                                btn.innerHTML = '<i class="fa-regular fa-heart"></i> Save';
                            }
                            showToast('Removed from favorites', 'info');
                        }
                    } else {
                        showToast(data.message || 'Failed to update favorites', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showToast('An error occurred', 'error');
                });
            <?php else: ?>
                if (confirm('Please login to save favorites. Go to login page?')) {
                    window.location.href = 'login.php?redirect=' + encodeURIComponent(window.location.href);
                }
            <?php endif; ?>
        }

        // Toggle View (Grid/List)
        function toggleView(view) {
            const grid = document.getElementById('productGrid');
            const buttons = document.querySelectorAll('.view-btn');
            
            buttons.forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');
            
            if (view === 'list') {
                grid.classList.add('list-view');
            } else {
                grid.classList.remove('list-view');
            }
        }

        // Sort Products
        function sortProducts(sortBy) {
            const buttons = document.querySelectorAll('.filter-btn');
            buttons.forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');
            
            // In a real app, this would reload products with sorting
            showToast(`Sorting by: ${sortBy}`, 'info');
            
            // You can add AJAX call here to reload products
            // fetch('actions/get-products.php?sort=' + sortBy)
        }

        // Product card click animation
        document.querySelectorAll('.product-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-10px) scale(1.02)';
            });
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
            });
        });

        // Category card hover effect
        document.querySelectorAll('.category-card').forEach(card => {
            card.addEventListener('click', function(e) {
                // Add ripple effect
                const ripple = document.createElement('div');
                ripple.style.position = 'absolute';
                ripple.style.borderRadius = '50%';
                ripple.style.background = 'rgba(52, 152, 219, 0.3)';
                ripple.style.width = ripple.style.height = '100px';
                ripple.style.left = e.offsetX - 50 + 'px';
                ripple.style.top = e.offsetY - 50 + 'px';
                ripple.style.animation = 'ripple 0.6s ease-out';
                this.appendChild(ripple);
                setTimeout(() => ripple.remove(), 600);
            });
        });

        // Ripple animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes ripple {
                from {
                    transform: scale(0);
                    opacity: 1;
                }
                to {
                    transform: scale(4);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);

        // Search suggestions (can be enhanced with AJAX)
        const searchInput = document.getElementById('searchInput');
        searchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase();
            if (query.length > 2) {
                // Here you can add AJAX call to get suggestions
                // fetch('actions/search-suggestions.php?q=' + query)
            }
        });

        // Smooth scroll for all anchor links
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

        // Lazy loading for images (if you add more products)
        if ('IntersectionObserver' in window) {
            const imageObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        img.src = img.dataset.src;
                        img.classList.add('loaded');
                        observer.unobserve(img);
                    }
                });
            });

            document.querySelectorAll('img[data-src]').forEach(img => {
                imageObserver.observe(img);
            });
        }

        // Add keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl/Cmd + K to focus search
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                document.getElementById('searchInput').focus();
            }
            
            // Ctrl/Cmd + D to toggle dark mode
            if ((e.ctrlKey || e.metaKey) && e.key === 'd') {
                e.preventDefault();
                toggleTheme();
            }
        });

        console.log('%cSCETExchange 🚀', 'font-size: 24px; color: #3498db; font-weight: bold;');
        console.log('%cWelcome to SCETExchange! Happy buying and selling! 😊', 'font-size: 14px; color: #2ecc71;');
    </script>
</body>
</html>