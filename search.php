<?php
require_once 'config/config.php';

$searchQuery = isset($_GET['q']) ? sanitize($_GET['q']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * PRODUCTS_PER_PAGE;

$products = [];
$totalProducts = 0;

if (!empty($searchQuery)) {
    // Search in title and description
    $search = "%{$searchQuery}%";
    $query = "SELECT p.*, c.name as category_name, u.name as seller_name,
              (SELECT image_path FROM product_images WHERE product_id = p.product_id AND is_primary = 1 LIMIT 1) as primary_image
              FROM products p
              JOIN categories c ON p.category_id = c.category_id
              JOIN users u ON p.user_id = u.user_id
              WHERE p.status = 'active' AND (p.title LIKE ? OR p.description LIKE ?)
              ORDER BY p.created_at DESC
              LIMIT ?, ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ssii", $search, $search, $offset, $ppp);
    $ppp = PRODUCTS_PER_PAGE;
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
    
    // Get total count
    $countQuery = "SELECT COUNT(*) as total FROM products p
                   WHERE p.status = 'active' AND (p.title LIKE ? OR p.description LIKE ?)";
    $countStmt = $conn->prepare($countQuery);
    $countStmt->bind_param("ss", $search, $search);
    $countStmt->execute();
    $countResult = $countStmt->get_result();
    $totalProducts = $countResult->fetch_assoc()['total'];
}

$totalPages = ceil($totalProducts / PRODUCTS_PER_PAGE);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Results - SCETExchange</title>
    <link rel="stylesheet" href="includes/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container navbar-content">
            <a href="index.php" class="logo">SCET<span>Exchange</span></a>
            <div class="search-bar">
                <form action="search.php" method="GET">
                    <input type="text" class="search-input" name="q" value="<?php echo htmlspecialchars($searchQuery); ?>" placeholder="Search for products...">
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

    <section class="products-section">
        <div class="container">
            <h2 class="section-title">Search Results for "<?php echo htmlspecialchars($searchQuery); ?>"</h2>
            
            <?php if (empty($searchQuery)): ?>
                <div style="text-align: center; padding: 60px 20px;">
                    <div style="font-size: 80px; margin-bottom: 20px;">🔍</div>
                    <h3 style="color: var(--dark); margin-bottom: 10px;">Enter a search query</h3>
                    <p style="color: var(--gray);">Use the search bar above to find products</p>
                </div>
            <?php elseif (empty($products)): ?>
                <div style="text-align: center; padding: 60px 20px;">
                    <div style="font-size: 80px; margin-bottom: 20px;">😔</div>
                    <h3 style="color: var(--dark); margin-bottom: 10px;">No results found</h3>
                    <p style="color: var(--gray);">Try different keywords or browse our categories</p>
                    <a href="index.php" class="btn btn-primary" style="margin-top: 20px;">Back to Home</a>
                </div>
            <?php else: ?>
                <p style="color: var(--gray); margin-bottom: 20px;">Found <?php echo $totalProducts; ?> results</p>
                <div class="product-grid" id="productGrid">
                    <?php foreach ($products as $product): ?>
                    <div class="product-card" onclick="window.location.href='product-detail.php?id=<?php echo $product['product_id']; ?>'">
                        <div class="product-image">
                            <?php if ($product['primary_image']): ?>
                                <img src="uploads/products/<?php echo $product['primary_image']; ?>" alt="<?php echo htmlspecialchars($product['title']); ?>">
                            <?php else: ?>
                                <img src="https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=400" alt="No image">
                            <?php endif; ?>
                        </div>
                        <div class="product-info">
                            <h3 class="product-title"><?php echo htmlspecialchars($product['title']); ?></h3>
                            <div class="product-price"><?php echo formatPrice($product['price']); ?></div>
                            <div class="product-meta">
                                <span>📍 <?php echo htmlspecialchars($product['location']); ?></span>
                                <span>⏰ <?php echo timeAgo($product['created_at']); ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <?php if ($totalPages > 1): ?>
                    <div style="text-align: center; margin-top: 30px; display: flex; gap: 10px; justify-content: center;">
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="search.php?q=<?php echo urlencode($searchQuery); ?>&page=<?php echo $i; ?>" 
                               class="btn <?php echo $page === $i ? 'btn-primary' : 'btn-outline'; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>

    <footer class="footer">
        <div class="container footer-content">
            <div class="footer-section">
                <h3>About SCETExchange</h3>
                <p>Your trusted marketplace for buying and selling within the SCET college community.</p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2024 SCETExchange. Made with ❤️ by SCET Students</p>
        </div>
    </footer>

    <script>
        function toggleTheme() {
            const body = document.body;
            const currentTheme = body.getAttribute('data-theme') || 'light';
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            body.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            document.getElementById('themeToggle').textContent = newTheme === 'dark' ? '☀️' : '🌙';
        }
        
        window.addEventListener('DOMContentLoaded', () => {
            const savedTheme = localStorage.getItem('theme') || 'light';
            document.body.setAttribute('data-theme', savedTheme);
            document.getElementById('themeToggle').textContent = savedTheme === 'dark' ? '☀️' : '🌙';
        });
    </script>
</body>
</html>
