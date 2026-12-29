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

    if (!$decision_id) {
        die('ID de decisión no proporcionado.');
    }

    // Verificar que el usuario es ADMIN o el creador de la decisión
    $stmt = $pdo->prepare("SELECT creator_id, family_id FROM decisions WHERE id = ?");
    $stmt->execute([$decision_id]);
    $decision = $stmt->fetch();

    if (!$decision || ($decision['creator_id'] != $_SESSION['user_id'] && $_SESSION['role'] !== 'ADMIN')) {
        die('No tienes permiso para realizar esta acción.');
    }

    // Cambiar estado a VOTING y poner el deadline a 'ahora mismo'
    $stmt = $pdo->prepare("UPDATE decisions SET status = 'VOTING', deadline = NOW() WHERE id = ?");
    $stmt->execute([$decision_id]);

    header('Location: ../public/decision.php?id=' . $decision_id);
    exit();
}
