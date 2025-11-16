<?php
function sanitize($data) {
    global $conn;
    return mysqli_real_escape_string($conn, trim(htmlspecialchars($data)));
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

function getCurrentUser() {
    if (!isLoggedIn()) return null;
    
    global $conn;
    $userId = getCurrentUserId();
    $query = "SELECT * FROM users WHERE user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function formatPrice($price) {
    return '₹' . number_format($price, 0);
}

function timeAgo($timestamp) {
    $time = strtotime($timestamp);
    $diff = time() - $time;
    
    if ($diff < 60) return $diff . 's ago';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    if ($diff < 604800) return floor($diff / 86400) . 'd ago';
    
    return date('M d, Y', $time);
}

function uploadImage($file) {
    $targetDir = UPLOAD_DIR;
    
    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0777, true);
    }
    
    $fileName = basename($file["name"]);
    $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $newFileName = uniqid() . '_' . time() . '.' . $fileExtension;
    $targetFile = $targetDir . $newFileName;
    
    if ($file["size"] > MAX_FILE_SIZE) {
        return ["success" => false, "message" => "File too large. Max 5MB."];
    }
    
    if (!in_array($fileExtension, ALLOWED_EXTENSIONS)) {
        return ["success" => false, "message" => "Invalid file type."];
    }
    
    if (move_uploaded_file($file["tmp_name"], $targetFile)) {
        return ["success" => true, "filename" => $newFileName];
    } else {
        return ["success" => false, "message" => "Upload failed."];
    }
}

function getProductById($productId) {
    global $conn;
    $query = "SELECT p.*, c.name as category_name, u.name as seller_name, 
              u.email as seller_email, u.phone as seller_phone, u.user_id as seller_id
              FROM products p
              JOIN categories c ON p.category_id = c.category_id
              JOIN users u ON p.user_id = u.user_id
              WHERE p.product_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $productId);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

function getProductImages($productId) {
    global $conn;
    $query = "SELECT * FROM product_images 
              WHERE product_id = ? 
              ORDER BY is_primary DESC, image_id ASC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $productId);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}
?>