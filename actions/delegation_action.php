<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    die('Acceso denegado.');
}

$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token'] ?? '');

    switch ($action) {
        case 'add':
            $delegate_id = $_POST['delegate_id'] ?? null;
            $category_id = !empty($_POST['category_id']) ? $_POST['category_id'] : null;

            if (!$delegate_id || $delegate_id == $_SESSION['user_id']) {
                die('Error: Delegado no válido.');
            }

            try {
                // Eliminar delegación previa para la misma categoría (o global)
                $stmt = $pdo->prepare("DELETE FROM delegations WHERE user_id = ? AND (category_id = ? OR (category_id IS NULL AND ? IS NULL))");
                $stmt->execute([$_SESSION['user_id'], $category_id, $category_id]);

                $stmt = $pdo->prepare("INSERT INTO delegations (user_id, delegate_id, category_id) VALUES (?, ?, ?)");
                $stmt->execute([$_SESSION['user_id'], $delegate_id, $category_id]);
                
                header('Location: ../public/delegation.php?success=1');
            } catch (Exception $e) {
                die('Error al delegar: ' . $e->getMessage());
            }
            break;

        case 'delete':
            $id = $_POST['delegation_id'] ?? null;
            if (!$id) die('ID no válido.');

            $stmt = $pdo->prepare("DELETE FROM delegations WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $_SESSION['user_id']]);
            header('Location: ../public/delegation.php?deleted=1');
            break;
            
        default:
            die('Acción no reconocida.');
    }
    exit();
}
