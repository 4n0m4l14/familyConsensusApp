<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    die('Acceso denegado.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token'] ?? '');

    $decision_id = $_POST['decision_id'] ?? null;
    $new_status = $_POST['status'] ?? '';

    if (!$decision_id || !in_array($new_status, ['DEBATING', 'VOTING', 'COMPLETED', 'REJECTED'])) {
        die('Datos no válidos.');
    }

    // Permisos
    $stmt = $pdo->prepare("SELECT creator_id, family_id FROM decisions WHERE id = ?");
    $stmt->execute([$decision_id]);
    $decision = $stmt->fetch();

    if (!$decision || $decision['family_id'] != $_SESSION['family_id']) {
        die('No encontrado.');
    }

    if ($decision['creator_id'] != $_SESSION['user_id'] && $_SESSION['role'] !== 'ADMIN') {
        die('Sin permisos.');
    }

    $stmt = $pdo->prepare("UPDATE decisions SET status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$new_status, $decision_id]);

    header("Location: ../public/decision.php?id=$decision_id");
    exit();
}
