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

$messageId = isset($_POST['message_id']) ? (int)$_POST['message_id'] : 0;
if (!$messageId) {
    echo json_encode(['success' => false, 'message' => 'Missing message id']);
    exit;
}

$userId = getCurrentUserId();

$stmt = $conn->prepare('UPDATE messages SET is_read = 1 WHERE message_id = ? AND receiver_id = ?');
$stmt->bind_param('ii', $messageId, $userId);
if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to mark read']);
}
exit;

?>
