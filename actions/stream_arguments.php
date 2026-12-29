<?php
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');

// Configuración para evitar que el script se cuelgue o consuma recursos si se cierra la pestaña
ignore_user_abort(false);
set_time_limit(0);

require_once __DIR__ . '/../includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$decision_id = $_GET['decision_id'] ?? null;
$last_id = intval($_GET['last_id'] ?? 0);

if (!$decision_id || !isset($_SESSION['user_id'])) {
    exit();
}

// Liberar el bloqueo de sesión para permitir otras peticiones del mismo usuario
session_write_close();

// Loop infinito para SSE
while (true) {
    $stmt = $pdo->prepare("
        SELECT a.*, u.name as creator_name, u.avatar_icon
        FROM arguments a
        JOIN users u ON a.creator_id = u.id
        WHERE a.decision_id = ? AND a.id > ?
        ORDER BY a.id ASC
    ");
    $stmt->execute([$decision_id, $last_id]);
    $new_args = $stmt->fetchAll();

    if (!empty($new_args)) {
        foreach ($new_args as $arg) {
            echo "data: " . json_encode($arg) . "\n\n";
            $last_id = $arg['id'];
        }
        ob_flush();
        flush();
    }

    // Esperar 2 segundos antes de volver a consultar
    sleep(2);
    
    // Comprobar si la conexión se ha cerrado
    if (connection_aborted()) break;
}
