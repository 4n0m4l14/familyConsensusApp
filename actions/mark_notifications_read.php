<?php
require_once __DIR__ . '/../includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    die('Acceso denegado.');
}

$id = $_GET['id'] ?? null;
$redirect = $_GET['redirect'] ?? null;

if ($id) {
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $_SESSION['user_id']]);
} else {
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
}

if ($redirect) {
    // Si el redirect no empieza por http o /, asumimos que es relativo a public/
    if (!preg_match('/^(http|https|\/)/', $redirect)) {
        header('Location: ../public/' . $redirect);
    } else {
        header('Location: ' . $redirect);
    }
} else {
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '../public/dashboard.php'));
}
exit();
