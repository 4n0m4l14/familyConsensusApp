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
    verify_csrf_token($_POST['csrf_token'] ?? '');

    $file_path = __DIR__ . '/../seeders/badges.csv';
    if (!file_exists($file_path)) {
        die('Archivo badges.csv no encontrado.');
    }

    $handle = fopen($file_path, 'r');
    $headers = fgetcsv($handle); // Skip header row

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("
            INSERT INTO badges (name, description, icon, requirement_code, level, required_count)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                name = VALUES(name),
                description = VALUES(description),
                icon = VALUES(icon),
                required_count = VALUES(required_count)
        ");

        while (($data = fgetcsv($handle)) !== FALSE) {
            $stmt->execute($data);
        }

        $pdo->commit();
        fclose($handle);
        header('Location: ../public/admin.php?sync_success=1');
    } catch (Exception $e) {
        $pdo->rollBack();
        die('Error en la sincronización: ' . $e->getMessage());
    }
    exit();
}
