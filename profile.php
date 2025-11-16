<?php
require_once 'config/config.php';

if (!isLoggedIn()) redirect('login.php');
$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Profile - SCETExchange</title>
<link rel="stylesheet" href="includes/css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="container navbar-content">
        <a href="index.php" class="logo">SCET<span>Exchange</span></a>
        <div class="nav-actions">
            <a href="dashboard.php" class="btn btn-outline">Dashboard</a>
            <a href="logout.php" class="btn btn-outline">Logout</a>
        </div>
    </div>
</nav>

<section class="products-section">
    <div class="container" style="margin:40px 0;">
        <h1>Profile</h1>
        <div style="background:var(--white); padding:20px; border-radius:10px; box-shadow:var(--shadow-sm); margin-top:20px; max-width:800px;">
            <p><strong>Name:</strong> <?php echo htmlspecialchars($user['name']); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
            <p><strong>Phone:</strong> <?php echo htmlspecialchars($user['phone'] ?? 'Not set'); ?></p>
            <p><strong>Location:</strong> <?php echo htmlspecialchars($user['location'] ?? 'Not set'); ?></p>
            <p><a href="dashboard.php">Back to Dashboard</a></p>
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

</body>
</html>
