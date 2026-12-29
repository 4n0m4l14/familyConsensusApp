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
    if (!$decision_id) die('ID de decisión no válido.');

    // Verificar permisos: Creador o Admin de la misma familia
    $stmt = $pdo->prepare("SELECT creator_id, family_id FROM decisions WHERE id = ?");
    $stmt->execute([$decision_id]);
    $decision = $stmt->fetch();

    if (!$decision || $decision['family_id'] != $_SESSION['family_id']) {
        die('No tienes permiso o la decisión no existe.');
    }

    if ($decision['creator_id'] != $_SESSION['user_id'] && $_SESSION['role'] !== 'ADMIN') {
        die('Solo el creador o un administrador pueden borrar esta decisión.');
    }

    $stmt = $pdo->prepare("DELETE FROM decisions WHERE id = ?");
    $stmt->execute([$decision_id]);

    header('Location: ../public/dashboard.php?deleted=1');
    exit();
}
