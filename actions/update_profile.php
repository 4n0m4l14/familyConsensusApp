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

    $avatar = $_POST['avatar_icon'] ?? '👤';
    
    $stmt = $pdo->prepare("UPDATE users SET avatar_icon = ? WHERE id = ?");
    $stmt->execute([$avatar, $_SESSION['user_id']]);
    
    $_SESSION['avatar_icon'] = $avatar;

    header('Location: ../public/profile.php?updated=1');
    exit();
}
