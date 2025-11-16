<?php
require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Login required']);
    exit;
}

$senderId = getCurrentUserId();
$receiverId = isset($_POST['receiver_id']) ? (int)$_POST['receiver_id'] : 0;
$productId = isset($_POST['product_id']) && $_POST['product_id'] !== '' ? (int)$_POST['product_id'] : null;
$message = isset($_POST['message']) ? trim($_POST['message']) : '';

if (empty($receiverId) || empty($message)) {
    echo json_encode(['success' => false, 'message' => 'Missing parameters']);
    exit;
}

// Basic validation: ensure receiver exists
$stmt = $conn->prepare("SELECT user_id FROM users WHERE user_id = ?");
$stmt->bind_param('i', $receiverId);
$stmt->execute();
$res = $stmt->get_result();
if (!$res || $res->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Receiver not found']);
    exit;
}

// Optional: if productId provided, ensure product exists
if ($productId !== null) {
    $pstmt = $conn->prepare("SELECT product_id, user_id FROM products WHERE product_id = ?");
    $pstmt->bind_param('i', $productId);
    $pstmt->execute();
    $pres = $pstmt->get_result();
    if (!$pres || $pres->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        exit;
    }
}

$stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, product_id, message) VALUES (?, ?, ?, ?)");
$stmt->bind_param('iiis', $senderId, $receiverId, $productId, $message);
if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Message sent']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to send message']);
}

exit;

?>
