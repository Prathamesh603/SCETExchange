<?php
require_once 'config/config.php';

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($productId <= 0) {
    redirect('index.php');
}

$product = getProductById($productId);

if (!$product) {
    redirect('index.php');
}

// Get product images
$images = getProductImages($productId);

// Update view count
$conn->query("UPDATE products SET views = views + 1 WHERE product_id = $productId");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['title']); ?> - SCETExchange</title>
    <link rel="stylesheet" href="includes/css/style.css">
    <style>
        .product-detail-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin: 40px 0;
        }
        
        .product-gallery {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .main-image {
            width: 100%;
            height: 400px;
            object-fit: cover;
            border-radius: var(--radius-md);
            background: var(--light);
        }
        
        .thumbnail-container {
            display: flex;
            gap: 10px;
        }
        
        .thumbnail {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: var(--radius-sm);
            cursor: pointer;
            border: 2px solid transparent;
            transition: var(--transition);
        }
        
        .thumbnail:hover, .thumbnail.active {
            border-color: var(--primary-color);
        }
        
        .product-details {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .seller-info {
            background: var(--light);
            padding: 20px;
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .seller-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        
        .condition-badge {
            display: inline-block;
            padding: 5px 10px;
            background: var(--secondary-color);
            color: white;
            border-radius: var(--radius-sm);
            font-size: 12px;
            font-weight: 600;
        }
        
        .product-actions {
            display: flex;
            gap: 10px;
        }
        
        .product-actions .btn {
            flex: 1;
        }
        
        @media (max-width: 768px) {
            .product-detail-container {
                grid-template-columns: 1fr;
            }
            
            .main-image {
                height: 300px;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container navbar-content">
            <a href="index.php" class="logo">SCET<span>Exchange</span></a>
            <div class="search-bar">
                <form action="search.php" method="GET">
                    <input type="text" class="search-input" name="q" placeholder="Search for products...">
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
            <div style="margin-bottom: 30px;">
                    <?php $backSlug = isset($product['category_slug']) ? $product['category_slug'] : ''; 
                        $categoryDisplay = ['furniture' => 'Tools', 'home' => 'Accessories'];
                        $backLabel = $categoryDisplay[$product['category_slug']] ?? ($product['category_name'] ?? ''); ?>
                    <a href="listing.php?category=<?php echo urlencode($backSlug); ?>" style="color: var(--primary-color);"><i class="fa-solid fa-arrow-left"></i> Back to <?php echo htmlspecialchars($backLabel); ?></a>
            </div>

            <div class="product-detail-container">
                <!-- Product Gallery -->
                <div class="product-gallery">
                    <img src="uploads/products/<?php echo htmlspecialchars($images[0]['image_path'] ?? 'placeholder.jpg'); ?>" 
                         class="main-image" id="mainImage" alt="Product image">
                    
                    <?php if (count($images) > 1): ?>
                    <div class="thumbnail-container">
                        <?php foreach ($images as $index => $image): ?>
                        <img src="uploads/products/<?php echo htmlspecialchars($image['image_path']); ?>" 
                             class="thumbnail <?php echo $index === 0 ? 'active' : ''; ?>" 
                             onclick="changeImage('uploads/products/<?php echo htmlspecialchars($image['image_path']); ?>', this)"
                             alt="Thumbnail">
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Product Details -->
                <div class="product-details">
                    <div>
                        <h1 style="font-size: 28px; margin-bottom: 10px; color: var(--dark);"><?php echo htmlspecialchars($product['title']); ?></h1>
                        <div style="display: flex; gap: 15px; align-items: center; margin-bottom: 15px;">
                            <span class="condition-badge"><?php echo ucfirst($product['condition']); ?></span>
                            <span style="color: var(--gray);">👁️ <?php echo $product['views']; ?> views</span>
                        </div>
                        <div style="font-size: 32px; color: var(--primary-color); font-weight: bold; margin-bottom: 20px;">
                            <?php echo formatPrice($product['price']); ?>
                        </div>
                    </div>

                    <div style="border-top: 1px solid var(--light); padding-top: 20px;">
                        <h3 style="margin-bottom: 10px; color: var(--dark);">Description</h3>
                        <p style="color: var(--dark); line-height: 1.6;">
                            <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                        </p>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; background: var(--light); padding: 15px; border-radius: var(--radius-md);">
                        <div>
                            <div style="color: var(--gray); font-size: 12px;">CATEGORY</div>
                            <div style="color: var(--dark); font-weight: 600;"><?php echo htmlspecialchars($product['category_name']); ?></div>
                        </div>
                        <div>
                            <div style="color: var(--gray); font-size: 12px;">LOCATION</div>
                            <div style="color: var(--dark); font-weight: 600;">📍 <?php echo htmlspecialchars($product['location']); ?></div>
                        </div>
                        <div>
                            <div style="color: var(--gray); font-size: 12px;">POSTED</div>
                            <div style="color: var(--dark); font-weight: 600;"><?php echo date('M d, Y', strtotime($product['created_at'])); ?></div>
                        </div>
                        <div>
                            <div style="color: var(--gray); font-size: 12px;">SELLER</div>
                            <div style="color: var(--dark); font-weight: 600;"><?php echo htmlspecialchars($product['seller_name']); ?></div>
                        </div>
                    </div>

                    <!-- Seller Card -->
                    <div class="seller-info">
                        <div class="seller-avatar"><?php echo strtoupper($product['seller_name'][0]); ?></div>
                        <div style="flex: 1;">
                            <div style="font-weight: 600; color: var(--dark); margin-bottom: 5px;"><?php echo htmlspecialchars($product['seller_name']); ?></div>
                            <div style="color: var(--gray); font-size: 14px;">Active seller from SCET</div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="product-actions">
                        <button class="btn btn-primary" onclick="window.location.href='mailto:<?php echo htmlspecialchars($product['seller_email']); ?>'">
                            📧 Contact Seller
                        </button>
                        <button class="btn btn-outline" data-fav-id="<?php echo $product['product_id']; ?>" onclick="addToFavorites(<?php echo $product['product_id']; ?>, this)">
                            <i class="fa-regular fa-heart"></i> Save
                        </button>
                    </div>

                    <!-- Message Seller -->
                    <div style="margin-top:20px;">
                        <h3>Message Seller</h3>
                        <?php if (isLoggedIn()): ?>
                        <div style="display:flex; gap:10px; align-items:flex-start;">
                            <textarea id="pmMessage" placeholder="Write a message to the seller..." style="flex:1; min-height:100px; padding:10px;"></textarea>
                            <div style="width:140px; display:flex; flex-direction:column; gap:8px;">
                                <button class="btn btn-primary" id="pmSendBtn">Send Message</button>
                                <button class="btn btn-outline" id="pmCancelBtn">Clear</button>
                            </div>
                        </div>
                        <?php else: ?>
                        <div style="padding:10px; background:var(--light); border-radius:8px;">Please <a href="login.php">login</a> to message the seller.</div>
                        <?php endif; ?>
                    </div>

                    <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $product['user_id']): ?>
                    <div style="display: flex; gap: 10px;">
                        <a href="edit-product.php?id=<?php echo $product['product_id']; ?>" class="btn btn-secondary" style="flex: 1;">
                            ✏️ Edit
                        </a>
                        <button class="btn btn-outline" style="flex: 1;" onclick="if(confirm('Delete this product?')) window.location.href='actions/delete-product.php?id=<?php echo $product['product_id']; ?>'">
                            🗑️ Delete
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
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
        function changeImage(src, element) {
            document.getElementById('mainImage').src = src;
            document.querySelectorAll('.thumbnail').forEach(el => el.classList.remove('active'));
            element.classList.add('active');
        }

        // Minimal toast for this page
        function showToast(message, type = 'success') {
            const existing = document.getElementById('pd-toast');
            if (existing) existing.remove();
            const div = document.createElement('div');
            div.id = 'pd-toast';
            div.style.position = 'fixed';
            div.style.top = '20px';
            div.style.right = '20px';
            div.style.background = type === 'error' ? '#ffe5e5' : '#eef9f1';
            div.style.color = type === 'error' ? '#c0392b' : '#2c662d';
            div.style.padding = '10px 15px';
            div.style.borderRadius = '6px';
            div.style.boxShadow = '0 6px 18px rgba(0,0,0,0.1)';
            div.textContent = message;
            document.body.appendChild(div);
            setTimeout(() => div.remove(), 3000);
        }

        function toggleTheme() {
            const body = document.body;
            const currentTheme = body.getAttribute('data-theme') || 'light';
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            body.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            document.getElementById('themeToggle').textContent = newTheme === 'dark' ? '☀️' : '🌙';
        }

        function addToFavorites(productId, btn = null) {
            <?php if (isLoggedIn()): ?>
                const params = new URLSearchParams();
                params.append('product_id', productId);
                let actionType = 'add';
                if (btn && btn.classList.contains('saved')) actionType = 'remove';
                params.append('action', actionType);

                fetch('actions/favorites.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: params.toString()
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        if (!btn) btn = document.querySelector(`[data-fav-id="${productId}"]`);
                        if (btn) {
                            if (data.action === 'added') {
                                btn.classList.add('saved');
                                btn.innerHTML = '<i class="fa-solid fa-heart"></i> Saved';
                                showToast('Added to favorites!', 'success');
                            } else if (data.action === 'removed') {
                                btn.classList.remove('saved');
                                btn.innerHTML = '<i class="fa-regular fa-heart"></i> Save';
                                showToast('Removed from favorites', 'info');
                            }
                        }
                    } else {
                        showToast(data.message || 'Failed to update favorites', 'error');
                    }
                })
                .catch(err => {
                    console.error(err);
                    showToast('An error occurred', 'error');
                });
            <?php else: ?>
                if (confirm('Please login to save favorites. Go to login page?')) {
                    window.location.href = 'login.php';
                }
            <?php endif; ?>
        }
        // Send private message to seller
        document.addEventListener('DOMContentLoaded', function() {
            const sendBtn = document.getElementById('pmSendBtn');
            const cancelBtn = document.getElementById('pmCancelBtn');
            if (sendBtn) {
                sendBtn.addEventListener('click', function() {
                    const txt = document.getElementById('pmMessage').value.trim();
                    if (!txt) { showToast('Please write a message', 'error'); return; }
                    const form = new URLSearchParams();
                    form.append('receiver_id', '<?php echo (int)($product['seller_id'] ?? 0); ?>');
                    form.append('product_id', '<?php echo (int)$product['product_id']; ?>');
                    form.append('message', txt);

                    fetch('actions/send-message.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                        body: form.toString()
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            document.getElementById('pmMessage').value = '';
                            showToast('Message sent', 'success');
                        } else {
                            showToast(data.message || 'Failed to send', 'error');
                        }
                    })
                    .catch(err => {
                        console.error(err);
                        showToast('An error occurred', 'error');
                    });
                });
            }
            if (cancelBtn) cancelBtn.addEventListener('click', function() { document.getElementById('pmMessage').value = ''; });
        });
        
        window.addEventListener('DOMContentLoaded', () => {
            const savedTheme = localStorage.getItem('theme') || 'light';
            document.body.setAttribute('data-theme', savedTheme);
            document.getElementById('themeToggle').textContent = savedTheme === 'dark' ? '☀️' : '🌙';
        });
    </script>
</body>
</html>
