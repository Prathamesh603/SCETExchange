<?php
require_once 'config/config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user = getCurrentUser();

// If session exists but user not found in DB, force login
if (!$user) {
    // Clear possibly invalid session and redirect to login
    session_unset();
    session_destroy();
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $category_id = (int)($_POST['category_id'] ?? 0);
    $condition = sanitize($_POST['condition'] ?? 'good');
    $location = sanitize($_POST['location'] ?? '');
    
    if (empty($title) || $price <= 0 || $category_id <= 0) {
        $error = 'Please fill all required fields correctly.';
    } else {
        $userId = getCurrentUserId();
        
        $stmt = $conn->prepare("INSERT INTO products (user_id, category_id, title, description, price, `condition`, location, status) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, 'active')");
        $stmt->bind_param("iissdss", $userId, $category_id, $title, $description, $price, $condition, $location);
        
        if ($stmt->execute()) {
            $productId = $conn->insert_id;
            
            // Handle image uploads
            if (!empty($_FILES['images']['name'][0])) {
                foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
                    if (!empty($tmp_name)) {
                        $file = [
                            'name' => $_FILES['images']['name'][$key],
                            'tmp_name' => $tmp_name,
                            'size' => $_FILES['images']['size'][$key]
                        ];
                        
                        $uploadResult = uploadImage($file);
                        if ($uploadResult['success']) {
                            $isPrimary = ($key === 0) ? 1 : 0;
                            $filename = $uploadResult['filename'];
                            
                            $conn->query("INSERT INTO product_images (product_id, image_path, is_primary) 
                                        VALUES ($productId, '$filename', $isPrimary)");
                        }
                    }
                }
            }
            
            redirect('product-detail.php?id=' . $productId);
        } else {
            $error = 'Failed to post product. Please try again.';
        }
    }
}

// Get categories
$catResult = $conn->query("SELECT * FROM categories ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post Product - SCETExchange</title>
    <link rel="stylesheet" href="includes/css/style.css">
    <style>
        .form-container {
            max-width: 600px;
            margin: 40px auto;
            background: var(--white);
            padding: 30px;
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-md);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark);
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid var(--gray-light);
            border-radius: var(--radius-sm);
            font-family: inherit;
            font-size: 15px;
            color: var(--dark);
            background: var(--white);
            transition: var(--transition);
        }
        
        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }
        
        .image-upload-area {
            border: 2px dashed var(--gray-light);
            border-radius: var(--radius-md);
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .image-upload-area:hover {
            border-color: var(--primary-color);
            background: rgba(52, 152, 219, 0.05);
        }
        
        .image-upload-area input {
            display: none;
        }
        
        .uploaded-images {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
            gap: 10px;
            margin-top: 15px;
        }
        
        .uploaded-image {
            position: relative;
            width: 100%;
            aspect-ratio: 1;
            border-radius: var(--radius-sm);
            overflow: hidden;
            background: var(--light);
        }
        
        .uploaded-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .uploaded-image .remove-btn {
            position: absolute;
            top: 5px;
            right: 5px;
            background: rgba(231, 76, 60, 0.9);
            color: white;
            border: none;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        .error-message {
            background: #ffe5e5;
            color: #c0392b;
            padding: 15px;
            border-radius: var(--radius-sm);
            margin-bottom: 20px;
            border-left: 4px solid #c0392b;
        }
        
        @media (max-width: 600px) {
            .form-row {
                grid-template-columns: 1fr;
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
                <a href="dashboard.php" class="btn btn-outline">Dashboard</a>
                <a href="logout.php" class="btn btn-outline">Logout</a>
            </div>
        </div>
    </nav>

    <section class="products-section">
        <div class="form-container">
            <h1 style="margin-bottom: 30px;">📦 Post a Product for Sale</h1>
            
            <?php if (isset($error)): ?>
                <div class="error-message"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <!-- Title -->
                <div class="form-group">
                    <label for="title">Product Title *</label>
                    <input type="text" id="title" name="title" required placeholder="e.g., Used Economics Textbook">
                </div>

                <!-- Description -->
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" placeholder="Describe the product condition, features, etc."></textarea>
                </div>

                <!-- Category & Condition -->
                <div class="form-row">
                    <div class="form-group">
                        <label for="category">Category *</label>
                        <select id="category" name="category_id" required>
                            <option value="">Select Category</option>
                            <?php if ($catResult): ?>
                                <?php while ($cat = $catResult->fetch_assoc()): ?>
                                    <option value="<?php echo $cat['category_id']; ?>">
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="condition">Condition *</label>
                        <select id="condition" name="condition" required>
                            <option value="new">New</option>
                            <option value="like-new">Like New</option>
                            <option value="good" selected>Good</option>
                            <option value="fair">Fair</option>
                        </select>
                    </div>
                </div>

                <!-- Price & Location -->
                <div class="form-row">
                    <div class="form-group">
                        <label for="price">Price (₹) *</label>
                        <input type="number" id="price" name="price" required step="0.01" placeholder="100">
                    </div>
                    <div class="form-group">
                        <label for="location">Location *</label>
                        <input type="text" id="location" name="location" required placeholder="e.g., Library, Hostel">
                    </div>
                </div>

                <!-- Images -->
                <div class="form-group">
                    <label>Product Images</label>
                    <div class="image-upload-area" onclick="document.getElementById('imageInput').click()">
                        <div style="font-size: 40px; margin-bottom: 10px;">📸</div>
                        <div style="font-weight: 600; color: var(--dark); margin-bottom: 5px;">Click to upload images</div>
                        <div style="color: var(--gray); font-size: 14px;">or drag and drop</div>
                        <input type="file" id="imageInput" name="images[]" multiple accept="image/*">
                    </div>
                    <div class="uploaded-images" id="uploadedImages"></div>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 15px; font-size: 16px;">
                    ✨ Post Product
                </button>
            </form>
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
        const imageInput = document.getElementById('imageInput');
        const uploadedImagesContainer = document.getElementById('uploadedImages');
        let selectedFiles = new DataTransfer();

        imageInput.addEventListener('change', (e) => {
            Array.from(e.target.files).forEach(file => {
                if (file.type.startsWith('image/')) {
                    selectedFiles.items.add(file);
                }
            });
            updateImagePreview();
        });

        function updateImagePreview() {
            uploadedImagesContainer.innerHTML = '';
            Array.from(selectedFiles.files).forEach((file, index) => {
                const reader = new FileReader();
                reader.onload = (e) => {
                    const div = document.createElement('div');
                    div.className = 'uploaded-image';
                    div.innerHTML = `
                        <img src="${e.target.result}" alt="Preview">
                        <button type="button" class="remove-btn" onclick="removeImage(${index})">✕</button>
                    `;
                    uploadedImagesContainer.appendChild(div);
                };
                reader.readAsDataURL(file);
            });
            imageInput.files = selectedFiles.files;
        }

        function removeImage(index) {
            const newFiles = new DataTransfer();
            Array.from(selectedFiles.files).forEach((file, i) => {
                if (i !== index) newFiles.items.add(file);
            });
            selectedFiles = newFiles;
            imageInput.files = selectedFiles.files;
            updateImagePreview();
        }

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

        // Drag and drop
        const uploadArea = document.querySelector('.image-upload-area');
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.style.borderColor = 'var(--primary-color)';
            uploadArea.style.background = 'rgba(52, 152, 219, 0.1)';
        });
        uploadArea.addEventListener('dragleave', () => {
            uploadArea.style.borderColor = 'var(--gray-light)';
            uploadArea.style.background = 'transparent';
        });
        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.style.borderColor = 'var(--gray-light)';
            uploadArea.style.background = 'transparent';
            Array.from(e.dataTransfer.files).forEach(file => {
                if (file.type.startsWith('image/')) {
                    selectedFiles.items.add(file);
                }
            });
            updateImagePreview();
        });
    </script>
</body>
</html>
