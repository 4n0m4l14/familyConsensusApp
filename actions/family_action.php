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
    $action = $_GET['action'] ?? '';
    verify_csrf_token($_POST['csrf_token'] ?? '');

    if ($action === 'create') {
        $family_name = trim($_POST['family_name'] ?? '');
        if (empty($family_name)) die('El nombre de la familia es obligatorio.');

        try {
            $pdo->beginTransaction();

            // 1. Crear la familia
            $stmt = $pdo->prepare("INSERT INTO families (name) VALUES (?)");
            $stmt->execute([$family_name]);
            $family_id = $pdo->lastInsertId();

            // 2. Actualizar al usuario como ADMIN y APPROVED
            $stmt = $pdo->prepare("UPDATE users SET family_id = ?, role = 'ADMIN', membership_status = 'APPROVED' WHERE id = ?");
            $stmt->execute([$family_id, $_SESSION['user_id']]);


            $pdo->commit();

            // Actualizar sesión
            $_SESSION['family_id'] = $family_id;
            $_SESSION['role'] = 'ADMIN';
            $_SESSION['membership_status'] = 'APPROVED';

            header('Location: ../public/dashboard.php');
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            die('Error al crear la familia: ' . $e->getMessage());
        }
    } 
    
    elseif ($action === 'join') {
        $family_id = $_POST['family_id'] ?? null;
        if (!$family_id) die('Debes seleccionar una familia.');

        // 1. Actualizar estado del usuario
        $stmt = $pdo->prepare("UPDATE users SET family_id = ?, membership_status = 'PENDING' WHERE id = ?");
        $stmt->execute([$family_id, $_SESSION['user_id']]);

        // 2. Notificar a los administradores de la familia
        $stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user_name = $stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT id FROM users WHERE family_id = ? AND role = 'ADMIN'");
        $stmt->execute([$family_id]);
        $admins = $stmt->fetchAll(PDO::FETCH_COLUMN);

        foreach ($admins as $admin_id) {
            $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, ?)");
            $stmt->execute([
                $admin_id,
                "🏠 Solicitud de acceso",
                "$user_name quiere unirse a tu familia.",
                "admin.php"
            ]);
        }

        $_SESSION['family_id'] = $family_id;
        $_SESSION['membership_status'] = 'PENDING';

        header('Location: ../public/onboarding.php?status=pending');
        exit();
    } elseif ($action === 'reset_onboarding') {
        $stmt = $pdo->prepare("UPDATE users SET family_id = NULL, membership_status = 'PENDING', role = 'USER' WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);

        $_SESSION['family_id'] = null;
        $_SESSION['membership_status'] = 'PENDING';
        $_SESSION['role'] = 'USER';

        header('Location: ../public/onboarding.php');
        exit();
    }
}
