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

    $user_id = $_SESSION['user_id'];
    $family_id = $_SESSION['family_id'];
    $role = $_SESSION['role'];

    try {
        $pdo->beginTransaction();

        // Borramos la cuenta del usuario, sea admin o no.
        // Las claves foráneas se encargarán de anular (SET NULL) el creator_id de sus decisiones.
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$user_id]);

        $pdo->commit();

        // Destruir sesión y redirigir
        session_destroy();
        header('Location: ../public/login.php?deleted=1');
        exit();

    } catch (Exception $e) {
        $pdo->rollBack();
        die('Error al eliminar la cuenta: ' . $e->getMessage());
    }
}
