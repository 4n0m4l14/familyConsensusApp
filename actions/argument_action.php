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

    $decision_id = $_POST['decision_id'] ?? null;
    $parent_id = !empty($_POST['parent_id']) ? $_POST['parent_id'] : null;
    $type = $_POST['type'] ?? 'INFO';
    $content = trim($_POST['content'] ?? '');

    if (!$decision_id || empty($content)) {
        die('Datos incompletos.');
    }

    // 1. Barrera de Concurrencia de Fechas
    $stmt = $pdo->prepare("SELECT deadline, status, title FROM decisions WHERE id = ?");
    $stmt->execute([$decision_id]);
    $decision = $stmt->fetch();

    if (!$decision) die('Decisión no encontrada.');
    
    if (date('Y-m-d H:i:s') > $decision['deadline'] || $decision['status'] !== 'DEBATING') {
        die('El tiempo de debate ha finalizado o la decisión ya no acepta argumentos.');
    }

    try {
        $pdo->beginTransaction();

        // 2. Insertar argumento
        $stmt = $pdo->prepare("INSERT INTO arguments (decision_id, creator_id, parent_id, type, content) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$decision_id, $_SESSION['user_id'], $parent_id, $type, $content]);
        $argument_id = $pdo->lastInsertId();

        // 3. Menciones RegEx @([a-zA-Z0-9_]+)
        preg_match_all('/@([a-zA-Z0-9_]+)/', $content, $matches);
        if (!empty($matches[1])) {
            $usernames = array_unique($matches[1]);
            $notif_stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, link) SELECT id, ?, ?, ? FROM users WHERE username = ? AND family_id = ?");
            
            foreach ($usernames as $username) {
                $notif_stmt->execute([
                    "Mención en: " . $decision['title'],
                    "{$_SESSION['username']} te ha mencionado en un argumento.",
                    "decision.php?id=$decision_id#arg-$argument_id",
                    $username,
                    $_SESSION['family_id']
                ]);
            }
        }

        $pdo->commit();
        header("Location: ../public/decision.php?id=$decision_id");
    } catch (Exception $e) {
        $pdo->rollBack();
        die('Error al publicar el argumento: ' . $e->getMessage());
    }
    exit();
}
