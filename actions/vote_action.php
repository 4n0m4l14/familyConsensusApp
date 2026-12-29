<?php
require_once __DIR__ . '/../includes/dal.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    die('Acceso denegado.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token'] ?? '');

    $decision_id = $_POST['decision_id'] ?? null;
    $argument_id = $_POST['argument_id'] ?? null;
    
    // Calcular el peso efectivo (Base + Delegaciones)
    $weight = get_effective_vote_weight($_SESSION['user_id'], $decision_id);

    if (!$decision_id || !$argument_id) {
        die('Datos incompletos.');
    }

    try {
        $pdo->beginTransaction();

        // 1. Verificar si ya votó
        $stmt = $pdo->prepare("SELECT id FROM final_votes WHERE decision_id = ? AND user_id = ?");
        $stmt->execute([$decision_id, $_SESSION['user_id']]);
        if ($stmt->fetch()) die('Ya has votado en esta decisión.');

        // 2. Insertar voto ponderado
        $stmt = $pdo->prepare("INSERT INTO final_votes (decision_id, user_id, selected_alternative_id, weight) VALUES (?, ?, ?, ?)");
        $stmt->execute([$decision_id, $_SESSION['user_id'], $argument_id, $weight]);

        // 3. Comprobar si todos los miembros de la familia han votado
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE family_id = ? AND membership_status = 'APPROVED'");
        $stmt->execute([$_SESSION['family_id']]);
        $total_members = $stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COUNT(DISTINCT user_id) FROM final_votes WHERE decision_id = ?");
        $stmt->execute([$decision_id]);
        $total_votes = $stmt->fetchColumn();

        // 4. Si es el último, marcar como COMPLETED y NOTIFICAR
        if ($total_votes >= $total_members) {
            require_once __DIR__ . '/../includes/push_utils.php';

            $stmt = $pdo->prepare("UPDATE decisions SET status = 'COMPLETED', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$decision_id]);

            // Obtener título para la notificación
            $stmt = $pdo->prepare("SELECT title FROM decisions WHERE id = ?");
            $stmt->execute([$decision_id]);
            $d_title = $stmt->fetchColumn();

            // Notificar a todos los miembros de la familia
            $stmt = $pdo->prepare("SELECT id FROM users WHERE family_id = ? AND membership_status = 'APPROVED'");
            $stmt->execute([$_SESSION['family_id']]);
            $all_members = $stmt->fetchAll(PDO::FETCH_COLUMN);

            $notif_title = "🏁 Votación finalizada";
            $notif_message = "Todos han votado en: $d_title. ¡Mira el resultado!";
            $notif_link = "voting.php?id=$decision_id";

            foreach ($all_members as $member_id) {
                $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, ?)");
                $stmt->execute([$member_id, $notif_title, $notif_message, $notif_link]);
                
                // Enviar Push
                send_push_notification($member_id, $notif_title, $notif_message, $notif_link);
            }
        }

        $pdo->commit();
        header("Location: ../public/voting.php?id=$decision_id&success=1");
    } catch (Exception $e) {
        $pdo->rollBack();
        die('Error al procesar el voto: ' . $e->getMessage());
    }
    exit();
}
