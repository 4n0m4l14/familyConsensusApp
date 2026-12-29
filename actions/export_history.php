<?php
require_once __DIR__ . '/../includes/dal.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'ADMIN') {
    die('Acceso denegado.');
}

$history = get_decision_history();
$filename = "historial_familia_" . date('Y-m-d') . ".csv";

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

$output = fopen('php://output', 'w');

// Header
fputcsv($output, ['ID', 'Titulo', 'Estado', 'Categoria', 'Creador', 'Creado el', 'Finalizado el']);

foreach ($history as $row) {
    fputcsv($output, [
        $row['id'],
        $row['title'],
        $row['status'],
        $row['category_name'] ?: 'Sin Categoria',
        $row['creator_name'],
        $row['created_at'],
        $row['updated_at']
    ]);
}

fclose($output);
exit();
