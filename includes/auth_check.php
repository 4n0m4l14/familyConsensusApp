<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Obtener el nombre del script actual para evitar bucles de redirección
$current_page = basename($_SERVER['PHP_SELF']);

// Lista de páginas públicas (que no requieren autenticación)
$public_pages = ['login.php', 'register.php'];

if (!isset($_SESSION['user_id'])) {
    if (!in_array($current_page, $public_pages)) {
        header('Location: login.php');
        exit();
    }
} else {
    // El usuario está logueado, verificar onboarding
    // IMPORTANTE: Consultamos la DB para tener el estado en tiempo real (por si el admin nos ha rechazado/aprobado)
    require_once __DIR__ . '/db.php';
    $stmt = $pdo->prepare("SELECT family_id, membership_status, role FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user_live = $stmt->fetch();

    if ($user_live) {
        $_SESSION['family_id'] = $user_live['family_id'];
        $_SESSION['membership_status'] = $user_live['membership_status'];
        $_SESSION['role'] = $user_live['role'];
    } else {
        session_destroy();
        header('Location: login.php');
        exit();
    }

    $family_id = $_SESSION['family_id'] ?? null;
    $status = $_SESSION['membership_status'] ?? 'PENDING';

    if ($current_page !== 'onboarding.php' && $current_page !== 'logout_action.php') {
        if ($family_id === null || $status !== 'APPROVED') {
            header('Location: onboarding.php');
            exit();
        }
    }
}
