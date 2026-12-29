<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'ADMIN') {
    die('Acceso denegado.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_GET['action'] ?? '';
    verify_csrf_token($_POST['csrf_token'] ?? '');

    switch ($action) {
        case 'add':
            $name = trim($_POST['name'] ?? '');
            $icon = $_POST['icon'] ?? '📌';
            $color = $_POST['color'] ?? 'bg-gray-100';
            
            if ($name) {
                $stmt = $pdo->prepare("INSERT INTO categories (family_id, name, icon, color) VALUES (?, ?, ?, ?)");
                $stmt->execute([$_SESSION['family_id'], $name, $icon, $color]);
            }
            break;

        case 'delete':
            $cat_id = $_POST['category_id'] ?? null;
            if ($cat_id) {
                // Solo borrar si pertenece a la familia y no es global (null family_id)
                $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ? AND family_id = ?");
                $stmt->execute([$cat_id, $_SESSION['family_id']]);
            }
            break;
    }

    header('Location: ../public/admin.php#categories');
    exit();
}
