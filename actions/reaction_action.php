<?php
require_once __DIR__ . '/../includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$argument_id = $data['argument_id'] ?? null;
$type = $data['reaction_type'] ?? 'LIKE';

if (!$argument_id) {
    http_response_code(400);
    exit();
}

// Comprobar si ya existe la reacción
$stmt = $pdo->prepare("SELECT id FROM reactions WHERE user_id = ? AND argument_id = ? AND reaction_type = ?");
$stmt->execute([$_SESSION['user_id'], $argument_id, $type]);
$existing = $stmt->fetch();

if ($existing) {
    // Si existe, la quitamos (Toggle)
    $stmt = $pdo->prepare("DELETE FROM reactions WHERE id = ?");
    $stmt->execute([$existing['id']]);
    $status = 'removed';
} else {
    // Si no existe, la añadimos
    $stmt = $pdo->prepare("INSERT INTO reactions (user_id, argument_id, reaction_type) VALUES (?, ?, ?)");
    $stmt->execute([$_SESSION['user_id'], $argument_id, $type]);
    $status = 'added';
}

// Devolver conteo actualizado
$stmt = $pdo->prepare("SELECT COUNT(*) FROM reactions WHERE argument_id = ? AND reaction_type = ?");
$stmt->execute([$argument_id, $type]);
$count = $stmt->fetchColumn();

header('Content-Type: application/json');
echo json_encode([
    'status' => $status,
    'count' => $count,
    'reaction_type' => $type
]);
