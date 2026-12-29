<?php
require_once __DIR__ . '/../includes/dal.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'No session']);
    exit();
}

$count = get_unread_notifications_count();

echo json_encode([
    'unread_count' => $count,
    'timestamp' => time()
]);
