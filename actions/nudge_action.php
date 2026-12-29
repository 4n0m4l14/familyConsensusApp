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

    $target_user_id = $_POST['user_id'] ?? null;
    $decision_id = $_POST['decision_id'] ?? null;
    $decision_title = $_POST['decision_title'] ?? 'una decisión';

    if (!$target_user_id || !$decision_id) {
        die('Datos incompletos.');
    }

    require_once __DIR__ . '/../includes/push_utils.php';
    
    $title = "¡Empujoncito! 🔔";
    $message = "{$_SESSION['name']} te invita a participar en el debate: $decision_title";
    $link = "decision.php?id=$decision_id";

    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, title, message, link)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$target_user_id, $title, $message, $link]);

    // Intentar Push nativo
    send_push_notification($target_user_id, $title, $message, $link);

    header("Location: ../public/decision.php?id=$decision_id&nudged=1");
    exit();
}
