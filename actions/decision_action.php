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

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category_id = $_POST['category_id'] ?? null;
    $friction_level = $_POST['friction_level'] ?? 'LOW';
    $duration_hours = intval($_POST['duration_hours'] ?? 24);
    $first_alt = trim($_POST['first_alt'] ?? '');
    $estimated_cost = floatval($_POST['estimated_cost'] ?? 0);

    if (empty($title) || empty($first_alt) || empty($category_id) || empty($_POST['duration_hours'])) {
        die('Error: Todos los campos marcados como obligatorios son necesarios (Título, Propuesta Inicial, Categoría y Tiempo).');
    }

    if ($_POST['duration_hours'] === 'custom' && empty($_POST['custom_deadline'])) {
        die('Error: Debe especificar una fecha de cierre para la duración personalizada.');
    }

    try {
        $pdo->beginTransaction();

        // 1. Insertar decisión
        if ($_POST['duration_hours'] === 'custom' && !empty($_POST['custom_deadline'])) {
            $deadline = date('Y-m-d H:i:s', strtotime($_POST['custom_deadline']));
            $stmt = $pdo->prepare("
                INSERT INTO decisions (family_id, creator_id, category_id, title, description, friction_level, deadline, estimated_cost)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $params = [$_SESSION['family_id'], $_SESSION['user_id'], $category_id, $title, $description, $friction_level, $deadline, $estimated_cost];
        } else {
            $duration_hours = intval($_POST['duration_hours'] ?? 24);
            $stmt = $pdo->prepare("
                INSERT INTO decisions (family_id, creator_id, category_id, title, description, friction_level, deadline, estimated_cost)
                VALUES (?, ?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? HOUR), ?)
            ");
            $params = [$_SESSION['family_id'], $_SESSION['user_id'], $category_id, $title, $description, $friction_level, $duration_hours, $estimated_cost];
        }
        $stmt->execute($params);
        $decision_id = $pdo->lastInsertId();

        // 2. Insertar primera alternativa como argumento tipo 'ALT'
        $stmt = $pdo->prepare("
            INSERT INTO arguments (decision_id, creator_id, type, content)
            VALUES (?, ?, 'ALT', ?)
        ");
        $stmt->execute([$decision_id, $_SESSION['user_id'], $first_alt]);

        $pdo->commit();
        header('Location: ../public/decision.php?id=' . $decision_id);
    } catch (Exception $e) {
        $pdo->rollBack();
        die('Error al crear la decisión: ' . $e->getMessage());
    }
    exit();
}
