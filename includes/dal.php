<?php
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Obtiene el family_id de la sesión actual de forma segura.
 */
function get_current_family_id() {
    return $_SESSION['family_id'] ?? null;
}

/**
 * Obtiene todas las categorías de la familia actual.
 */
function get_categories() {
    global $pdo;
    $family_id = get_current_family_id();
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE family_id = ? OR family_id IS NULL ORDER BY name ASC");
    $stmt->execute([$family_id]);
    return $stmt->fetchAll();
}

/**
 * Obtiene las decisiones activas de la familia con filtros opcionales.
 */
function get_active_decisions($status = null, $category_id = null) {
    global $pdo;
    $family_id = get_current_family_id();
    
    $query = "
        SELECT d.*, c.name as category_name, c.icon as category_icon, c.color as category_color, u.name as creator_name
        FROM decisions d
        LEFT JOIN categories c ON d.category_id = c.id
        JOIN users u ON d.creator_id = u.id
        WHERE d.family_id = ? AND d.status IN ('DEBATING', 'VOTING')
    ";
    
    $params = [$family_id];
    
    if ($status) {
        $query .= " AND d.status = ?";
        $params[] = $status;
    }
    
    if ($category_id) {
        $query .= " AND d.category_id = ?";
        $params[] = $category_id;
    }
    
    $query .= " ORDER BY d.deadline ASC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Obtiene el historial de decisiones filtrado.
 * @param int|null $user_id Si se pasa, solo devuelve donde el usuario participó (creó, argumentó o votó).
 * @param int|null $category_id Filtrar por categoría.
 * @param string|null $keyword Filtrar por palabras en título o descripción.
 */
function get_filtered_history($user_id = null, $category_id = null, $keyword = null) {
    global $pdo;
    $family_id = get_current_family_id();
    
    $query = "
        SELECT DISTINCT d.*, c.name as category_name, c.icon as category_icon, c.color as category_color, u.name as creator_name
        FROM decisions d
        LEFT JOIN categories c ON d.category_id = c.id
        JOIN users u ON d.creator_id = u.id
        LEFT JOIN arguments a ON a.decision_id = d.id
        LEFT JOIN final_votes v ON v.decision_id = d.id
        WHERE d.family_id = ? AND d.status NOT IN ('DEBATING', 'VOTING')
    ";
    
    $params = [$family_id];
    
    if ($user_id) {
        $query .= " AND (d.creator_id = ? OR a.creator_id = ? OR v.user_id = ?)";
        $params[] = $user_id;
        $params[] = $user_id;
        $params[] = $user_id;
    }
    
    if ($category_id) {
        $query .= " AND d.category_id = ?";
        $params[] = $category_id;
    }
    
    if ($keyword) {
        $query .= " AND (d.title LIKE ? OR d.description LIKE ?)";
        $params[] = "%$keyword%";
        $params[] = "%$keyword%";
    }
    
    $query .= " ORDER BY d.updated_at DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Obtiene los miembros de la familia.
 */
function get_family_members() {
    global $pdo;
    $family_id = get_current_family_id();
    $stmt = $pdo->prepare("SELECT id, username, name, role, avatar_icon, membership_status, vote_weight FROM users WHERE family_id = ? AND membership_status != 'REJECTED' ORDER BY name ASC");
    $stmt->execute([$family_id]);
    return $stmt->fetchAll();
}

/**
 * Obtiene las notificaciones no leídas del usuario.
 */
function get_unread_notifications_count() {
    global $pdo;
    $user_id = $_SESSION['user_id'] ?? 0;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = FALSE");
    $stmt->execute([$user_id]);
    return $stmt->fetchColumn();
}

/**
 * Calcula el peso de voto efectivo de un usuario para una decisión específica.
 * Suma su peso base + el peso de todos los que han delegado en él para esa categoría (o global).
 * IMPORTANTE: La participación directa de un delegante anula su delegación para esa decisión.
 */
function get_effective_vote_weight($user_id, $decision_id) {
    global $pdo;
    
    // 1. Obtener datos de la decisión (categoría)
    $stmt = $pdo->prepare("SELECT category_id FROM decisions WHERE id = ?");
    $stmt->execute([$decision_id]);
    $cat_id = $stmt->fetchColumn();
    
    // 2. Obtener peso base del usuario
    $stmt = $pdo->prepare("SELECT vote_weight FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $base_weight = $stmt->fetchColumn() ?: 0;
    
    // 3. Obtener todos los que han delegado en este usuario para esta categoría o global
    $stmt = $pdo->prepare("
        SELECT user_id 
        FROM delegations 
        WHERE delegate_id = ? AND (category_id = ? OR category_id IS NULL)
    ");
    $stmt->execute([$user_id, $cat_id]);
    $delegators = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $delegated_weight = 0;
    if (!empty($delegators)) {
        // Filtrar delegadores que YA han votado directamente en esta decisión
        $placeholders = implode(',', array_fill(0, count($delegators), '?'));
        $stmt = $pdo->prepare("
            SELECT vote_weight 
            FROM users 
            WHERE id IN ($placeholders) 
            AND id NOT IN (SELECT user_id FROM final_votes WHERE decision_id = ?)
        ");
        $stmt->execute(array_merge($delegators, [$decision_id]));
        $active_delegators = $stmt->fetchAll();
        
        foreach ($active_delegators as $ad) {
            $delegated_weight += $ad['vote_weight'];
        }
    }
    
    return $base_weight + $delegated_weight;
}
