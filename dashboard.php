<?php
require_once 'config/config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user = getCurrentUser();

// Dashboard stats
$userId = getCurrentUserId();
$productsPosted = 0;
$itemsSold = 0;
$savedItems = 0;
$messagesCount = 0;

if ($userId) {
    $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM products WHERE user_id = ?");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $productsPosted = $res['cnt'] ?? 0;

    $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM products WHERE user_id = ? AND status = 'sold'");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $itemsSold = $res['cnt'] ?? 0;

    $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM favorites WHERE user_id = ?");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $savedItems = $res['cnt'] ?? 0;

    $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM messages WHERE receiver_id = ?");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $messagesCount = $res['cnt'] ?? 0;
}

// Fetch user's products
$myProducts = [];
$stmt = $conn->prepare("SELECT p.*, (SELECT image_path FROM product_images WHERE product_id = p.product_id AND is_primary = 1 LIMIT 1) as primary_image FROM products p WHERE p.user_id = ? ORDER BY p.created_at DESC");
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $myProducts[] = $row;
}

// Fetch user's favorite products
$favoriteProducts = [];
$stmt = $conn->prepare("SELECT p.*, f.favorite_id, (SELECT image_path FROM product_images WHERE product_id = p.product_id AND is_primary = 1 LIMIT 1) as primary_image FROM favorites f JOIN products p ON f.product_id = p.product_id WHERE f.user_id = ? ORDER BY f.created_at DESC");
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $favoriteProducts[] = $row;
}

// Fetch received messages for user
$receivedMessages = [];
$stmt = $conn->prepare("SELECT m.*, u.name as sender_name, p.title as product_title FROM messages m JOIN users u ON m.sender_id = u.user_id LEFT JOIN products p ON m.product_id = p.product_id WHERE m.receiver_id = ? ORDER BY m.created_at DESC");
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $receivedMessages[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - SCETExchange</title>
    <link rel="stylesheet" href="includes/css/style.css">
    <style>
        .dashboard-container {
            display: grid;
            grid-template-columns: 250px 1fr;
            gap: 30px;
            margin: 40px 0;
        }
        
        .sidebar {
            background: var(--white);
            padding: 20px;
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-sm);
            height: fit-content;
        }
        
        .sidebar-menu {
            list-style: none;
        }
        
        .sidebar-menu li {
            margin: 10px 0;
        }
        
        .sidebar-menu a {
            display: block;
            padding: 12px 15px;
            border-radius: var(--radius-sm);
            color: var(--dark);
            transition: var(--transition);
            border-left: 3px solid transparent;
        }
        
        .sidebar-menu a:hover, .sidebar-menu a.active {
            background: var(--primary-light);
            color: white;
            border-left-color: var(--primary-color);
        }
        
        .content-area {
            background: var(--white);
            padding: 30px;
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-sm);
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: var(--light);
            padding: 20px;
            border-radius: var(--radius-md);
            text-align: center;
        }
        
        .stat-value {
            font-size: 28px;
            font-weight: bold;
            color: var(--primary-color);
        }
        
        .stat-label {
            color: var(--gray);
            font-size: 14px;
            margin-top: 5px;
        }
        
        @media (max-width: 768px) {
            .dashboard-container {
                grid-template-columns: 1fr;
            }
            
            .sidebar {
                display: flex;
                gap: 10px;
            }
            
            .sidebar-menu {
                display: flex;
                gap: 10px;
                width: 100%;
            }
            
            .sidebar-menu li {
                margin: 0;
            }
            
            .sidebar-menu a {
                padding: 8px 12px;
                font-size: 12px;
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
                <a href="post-product.php" class="btn btn-secondary">+ Sell</a>
                <a href="logout.php" class="btn btn-outline">Logout</a>
            </div>
        </div>
    </nav>

    <section class="products-section">
        <div class="container dashboard-container">
            <!-- Sidebar -->
            <div class="sidebar">
                <ul class="sidebar-menu">
                    <li><a href="#" class="active">📊 Dashboard</a></li>
                    <li><a href="#my-products">📦 My Products</a></li>
                    <li><a href="#favorites"><i class="fa-regular fa-heart"></i> Favorites</a></li>
                    <li><a href="#messages">💬 Messages</a></li>
                    <li><a href="profile.php">👤 Profile</a></li>
                    <li><a href="logout.php">🚪 Logout</a></li>
                </ul>
            </div>

            <!-- Content -->
            <div class="content-area">
                <h1 style="margin-bottom: 30px;">Welcome, <?php echo htmlspecialchars($user['name']); ?>! 👋</h1>

                <!-- Stats -->
                <div class="stats">
                    <div class="stat-card">
                        <div class="stat-value" id="productsPostedCount"><?php echo (int)$productsPosted; ?></div>
                        <div class="stat-label">Products Posted</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value" id="itemsSoldCount"><?php echo (int)$itemsSold; ?></div>
                        <div class="stat-label">Items Sold</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value" id="savedCount"><?php echo (int)$savedItems; ?></div>
                        <div class="stat-label">Saved Items</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value" id="messagesCount"><?php echo (int)$messagesCount; ?></div>
                        <div class="stat-label">Messages</div>
                    </div>
                </div>

                <div style="background: var(--light); padding: 20px; border-radius: var(--radius-md); margin-bottom: 20px;">
                    <h3 style="margin-bottom: 10px;">Quick Actions</h3>
                    <p style="color: var(--gray); margin-bottom: 15px;">Get started with your SCET exchange journey</p>
                    <a href="post-product.php" class="btn btn-primary">+ Post Your First Product</a>
                </div>

                <div style="border-top: 1px solid var(--light); padding-top: 20px;">
                    <h3>Account Information</h3>
                    <table style="width: 100%; margin-top: 15px;">
                        <tr style="border-bottom: 1px solid var(--light);">
                            <td style="padding: 10px 0; color: var(--gray);">Name</td>
                            <td style="padding: 10px 0; color: var(--dark); font-weight: 600;"><?php echo htmlspecialchars($user['name']); ?></td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--light);">
                            <td style="padding: 10px 0; color: var(--gray);">Email</td>
                            <td style="padding: 10px 0; color: var(--dark);"><?php echo htmlspecialchars($user['email']); ?></td>
                        </tr>
                        <tr style="border-bottom: 1px solid var(--light);">
                            <td style="padding: 10px 0; color: var(--gray);">Phone</td>
                            <td style="padding: 10px 0; color: var(--dark);"><?php echo htmlspecialchars($user['phone'] ?? 'Not set'); ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 10px 0; color: var(--gray);">Location</td>
                            <td style="padding: 10px 0; color: var(--dark);"><?php echo htmlspecialchars($user['location'] ?? 'Not set'); ?></td>
                        </tr>
                    </table>
                </div>

                <!-- My Products Section -->
                <div id="my-products" style="margin-top:30px;">
                    <h3>My Products</h3>
                    <?php if (empty($myProducts)): ?>
                        <div style="padding:20px; background:var(--light); border-radius:8px; margin-top:10px;">You haven't posted any products yet. <a href="post-product.php">Post one now</a>.</div>
                    <?php else: ?>
                        <div class="product-grid" style="margin-top:15px;">
                            <?php foreach ($myProducts as $p): ?>
                            <div class="product-card">
                                <div class="product-image">
                                    <?php if ($p['primary_image']): ?>
                                        <img src="uploads/products/<?php echo htmlspecialchars($p['primary_image']); ?>" alt="<?php echo htmlspecialchars($p['title']); ?>">
                                    <?php else: ?>
                                        <img src="https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=400" alt="No image">
                                    <?php endif; ?>
                                </div>
                                <div class="product-info">
                                    <h3 class="product-title"><?php echo htmlspecialchars($p['title']); ?></h3>
                                    <div class="product-price"><?php echo formatPrice($p['price']); ?></div>
                                    <div class="product-meta" style="margin-top:8px;">
                                        <a href="product-detail.php?id=<?php echo $p['product_id']; ?>" class="btn btn-outline">View</a>
                                        <a href="edit-product.php?id=<?php echo $p['product_id']; ?>" class="btn btn-secondary">Edit</a>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Favorites Section -->
                <div id="favorites" style="margin-top:30px;">
                    <h3>Saved Items</h3>
                    <?php if (empty($favoriteProducts)): ?>
                        <div style="padding:20px; background:var(--light); border-radius:8px; margin-top:10px;">You have no saved items yet. Browse products and click the heart to save items.</div>
                    <?php else: ?>
                        <div class="product-grid" style="margin-top:15px;">
                            <?php foreach ($favoriteProducts as $f): ?>
                            <div class="product-card" data-fav-id="<?php echo $f['product_id']; ?>">
                                <div class="product-image">
                                    <?php if ($f['primary_image']): ?>
                                        <img src="uploads/products/<?php echo htmlspecialchars($f['primary_image']); ?>" alt="<?php echo htmlspecialchars($f['title']); ?>">
                                    <?php else: ?>
                                        <img src="https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=400" alt="No image">
                                    <?php endif; ?>
                                </div>
                                <div class="product-info">
                                    <h3 class="product-title"><?php echo htmlspecialchars($f['title']); ?></h3>
                                    <div class="product-price"><?php echo formatPrice($f['price']); ?></div>
                                    <div class="product-meta" style="margin-top:8px; display:flex; gap:8px;">
                                        <a href="product-detail.php?id=<?php echo $f['product_id']; ?>" class="btn btn-outline">View</a>
                                        <button class="btn btn-outline" onclick="dashboardRemoveFavorite(<?php echo $f['product_id']; ?>, this)">Remove</button>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Messages Section -->
                <div id="messages" style="margin-top:30px;">
                    <h3>Messages</h3>
                    <?php if (empty($receivedMessages)): ?>
                        <div style="padding:20px; background:var(--light); border-radius:8px; margin-top:10px;">You have no messages yet.</div>
                    <?php else: ?>
                        <div style="margin-top:15px; display:flex; flex-direction:column; gap:12px;">
                            <?php foreach ($receivedMessages as $m): ?>
                            <div style="padding:15px; background:var(--white); border-radius:8px; box-shadow: var(--shadow-sm); display:flex; gap:12px; align-items:flex-start;">
                                <div style="width:48px; height:48px; border-radius:50%; background:var(--primary-color); color:#fff; display:flex; align-items:center; justify-content:center; font-weight:700;">
                                    <?php echo strtoupper($m['sender_name'][0] ?? 'U'); ?>
                                </div>
                                <div style="flex:1;">
                                    <div style="display:flex; justify-content:space-between; align-items:center; gap:12px;">
                                        <div>
                                            <strong><?php echo htmlspecialchars($m['sender_name']); ?></strong>
                                            <?php if ($m['product_title']): ?>
                                                <span style="color:var(--gray);"> — <?php echo htmlspecialchars($m['product_title']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div style="color:var(--gray); font-size:12px;"><?php echo timeAgo($m['created_at']); ?></div>
                                    </div>
                                    <div style="margin-top:8px; color:var(--dark);"><?php echo nl2br(htmlspecialchars($m['message'])); ?></div>
                                    <div style="margin-top:10px; display:flex; gap:8px;">
                                        <button class="btn btn-outline" onclick="replyToMessage(<?php echo $m['sender_id']; ?>, <?php echo (int)$m['product_id']; ?>, this)">Reply</button>
                                        <button class="btn btn-outline" onclick="markRead(<?php echo $m['message_id']; ?>, this)">Mark Read</button>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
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

        // Remove favorite from dashboard
        function dashboardRemoveFavorite(productId, btn) {
            if (!confirm('Remove this item from saved items?')) return;
            const params = new URLSearchParams();
            params.append('product_id', productId);
            params.append('action', 'remove');

            fetch('actions/favorites.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: params.toString()
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    // Remove card from DOM
                    const card = btn.closest('.product-card');
                    if (card) card.remove();
                    // Decrement saved count
                    const savedEl = document.getElementById('savedCount');
                    if (savedEl) savedEl.textContent = Math.max(0, parseInt(savedEl.textContent || '0') - 1);
                    showToast('Removed from saved items', 'info');
                } else {
                    alert(data.message || 'Failed to remove favorite');
                }
            })
            .catch(err => {
                console.error(err);
                alert('An error occurred');
            });
        }
    </script>
    <script>
        function replyToMessage(receiverId, productId, btn) {
            const text = prompt('Type your reply message:');
            if (!text) return;
            const params = new URLSearchParams();
            params.append('receiver_id', receiverId);
            params.append('product_id', productId || '');
            params.append('message', text);

            fetch('actions/send-message.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: params.toString()
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    alert('Reply sent');
                } else {
                    alert(data.message || 'Failed to send reply');
                }
            })
            .catch(err => { console.error(err); alert('Error'); });
        }

        function markRead(messageId, btn) {
            const params = new URLSearchParams();
            params.append('message_id', messageId);
            fetch('actions/mark-message-read.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: params.toString()
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    if (btn) btn.textContent = 'Marked';
                } else {
                    alert(data.message || 'Failed');
                }
            })
            .catch(err => { console.error(err); alert('Error'); });
        }
    </script>
</body>
</html>
