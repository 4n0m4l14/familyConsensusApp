<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Hardened Admin Auth
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'ADMIN') {
    die('Acceso denegado: Se requiere rol de Administrador.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_GET['action'] ?? '';
    verify_csrf_token($_POST['csrf_token'] ?? '');

    $target_user_id = $_POST['user_id'] ?? null;
    if (!$target_user_id) die('Usuario no especificado.');

    switch ($action) {
        case 'approve':
            $stmt = $pdo->prepare("UPDATE users SET membership_status = 'APPROVED' WHERE id = ? AND family_id = ?");
            $stmt->execute([$target_user_id, $_SESSION['family_id']]);
            break;

        case 'reject':
            $stmt = $pdo->prepare("UPDATE users SET membership_status = 'REJECTED' WHERE id = ? AND family_id = ?");
            $stmt->execute([$target_user_id, $_SESSION['family_id']]);
            break;

        case 'inactive':
            $stmt = $pdo->prepare("UPDATE users SET membership_status = 'INACTIVE' WHERE id = ? AND family_id = ?");
            $stmt->execute([$target_user_id, $_SESSION['family_id']]);
            break;

        case 'set_weight':
            $weight = intval($_POST['weight'] ?? 1);
            if ($weight < 0) $weight = 0;
            $stmt = $pdo->prepare("UPDATE users SET vote_weight = ? WHERE id = ? AND family_id = ?");
            $stmt->execute([$weight, $target_user_id, $_SESSION['family_id']]);
            
            // Si el admin se edita a sí mismo, actualizar su sesión
            if ($target_user_id == $_SESSION['user_id']) {
                $_SESSION['vote_weight'] = $weight;
            }
            
            header('Location: ../public/admin.php?weight_success=1');
            exit();

        case 'promote_admin':
            $stmt = $pdo->prepare("UPDATE users SET role = 'ADMIN' WHERE id = ? AND family_id = ?");
            $stmt->execute([$target_user_id, $_SESSION['family_id']]);
            header('Location: ../public/admin.php?promote_success=1');
            exit();

        case 'reset_password':
            $new_pass = password_hash('familia123', PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ? AND family_id = ?");
            $stmt->execute([$new_pass, $target_user_id, $_SESSION['family_id']]);
            header('Location: ../public/admin.php?reset_success=1');
            exit();

        default:
            die('Acción no válida.');
    }

    header('Location: ../public/admin.php');
    exit();
}
