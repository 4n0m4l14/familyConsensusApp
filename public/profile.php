<?php
require_once __DIR__ . '/../includes/header.php';

// Determinar qué perfil estamos viendo
$is_own_profile = true;
$target_user_id = $_SESSION['user_id'];

if (isset($_GET['id']) && $_GET['id'] != $_SESSION['user_id']) {
    $target_user_id = (int)$_GET['id'];
    $is_own_profile = false;
}

// Datos del usuario (validando que sea de la misma familia)
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$target_user_id]);
$user_data = $stmt->fetch();

if (!$user_data || $user_data['family_id'] != $_SESSION['family_id']) {
    // Si no existe o es de otra familia, volvemos al dashboard
    header('Location: dashboard.php');
    exit();
}

// Obtener todos los logros disponibles
$stmt = $pdo->query("SELECT * FROM badges ORDER BY requirement_code, level ASC");
$all_badges = $stmt->fetchAll();

// Obtener los logros del usuario objetivo
$stmt = $pdo->prepare("SELECT badge_id FROM user_badges WHERE user_id = ?");
$stmt->execute([$target_user_id]);
$earned_badge_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

$token = generate_csrf_token();
?>

<div class="flex flex-col gap-10 pb-12">
    <!-- Header Perfil -->
    <div class="flex flex-col items-center text-center">
        <div class="relative group">
            <div class="w-32 h-32 rounded-full bg-gradient-to-tr from-brand-500 to-dark-accent p-1 shadow-2xl">
                <div class="w-full h-full rounded-full bg-white dark:bg-dark-800 flex items-center justify-center text-6xl">
                    <?= $user_data['avatar_icon'] ?>
                </div>
            </div>
            <?php if ($is_own_profile): ?>
                <button onclick="document.getElementById('avatar-modal').classList.remove('hidden')" class="absolute bottom-0 right-0 p-2 bg-white dark:bg-dark-700 rounded-full shadow-lg border border-gray-100 dark:border-dark-600 hover:scale-110 transition-transform">
                    ✏️
                </button>
            <?php endif; ?>
        </div>

        <!-- Avatar Selection Modal -->
        <div id="avatar-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4">
            <div class="bg-white dark:bg-dark-800 rounded-3xl p-8 max-w-lg w-full shadow-2xl border border-gray-100 dark:border-dark-700 overflow-y-auto max-h-[80vh]">
                <h3 class="text-2xl font-bold mb-6">Elige tu avatar</h3>
                
                <?php 
                $icon_groups = [
                    'Básicos' => ['👤', '🧔', '👩', '👧', '👦', '👵', '👴', '👶', '🤵', '👰', '🧕', '👳', '👲', '💂', '👷', '👮', '🕵️', '🧑'],
                    'Oficios' => ['👨‍⚕️', '👨‍🍳', '👨‍🏫', '👨‍🎨', '👨‍💻', '👨‍🚒', '👨‍✈️', '👨‍🚀', '👨‍🔬', '👨‍🔧', '👨‍🌾', '👨‍⚖️', '👨‍🏭', '👨‍💼', '👨‍🎨', '👨‍🎤', '🕵️‍♂️', '👮‍♂️'],
                    'Fantasía' => ['🧙‍♂️', '🧝‍♂️', '🧛‍♂️', '🧟‍♂️', '🧜‍♂️', '🧚‍♂️', '🦄', '🐉', '👺', '👹', '👻', '👽', '👾', '🤖', '🧞‍♂️', '🎃', '🧙‍♀️', '🧚‍♀️'],
                    'Animales' => ['🐶', '🐱', '🐭', '🐹', '🐰', '🦊', '🐻', '🐼', '🦁', '🐯', '🐮', '🐷', '🐸', '🐵', '🐔', '🐧', '🐦', '🦆', '🦅', '🦉', '🐢', '🐍'],
                    'Vehículos' => ['🚗', '🚕', '🚙', '🚌', '🏎️', '🚓', '🚑', '🚒', '✈️', '🚀', '🚢', '🚲', '🛵', '🏍️', '🚜', '🚛', '🚂', '🚁', '⛵', '🛸'],
                    'Comida' => ['🍕', '🌮', '🍔', '🍦', '🍩', '🍎', '🍓', '🍣', '🍿', '🥓', '🍳', '🥞', '🥨', '🧀', '🍖', '🍗', '🍟', '🥖', '🥨', '🍪']
                ];
                foreach ($icon_groups as $group_name => $icons): ?>
                    <div class="mb-6">
                        <h4 class="text-xs font-black uppercase tracking-widest text-gray-400 mb-3 ml-1"><?= $group_name ?></h4>
                        <div class="grid grid-cols-6 gap-3">
                            <?php foreach ($icons as $icon): ?>
                                <form action="../actions/update_profile.php" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= $token ?>">
                                    <input type="hidden" name="avatar_icon" value="<?= $icon ?>">
                                    <button type="submit" class="text-2xl p-2 hover:bg-gray-100 dark:hover:bg-dark-700 rounded-xl transition-all hover:scale-110"><?= $icon ?></button>
                                </form>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <button onclick="document.getElementById('avatar-modal').classList.add('hidden')" class="w-full py-4 bg-gray-100 dark:bg-dark-700 text-gray-500 font-bold rounded-2xl hover:bg-gray-200 transition-colors">Cerrar</button>
            </div>
        </div>
        <div class="mt-6">
            <h2 class="text-3xl font-black text-gray-900 dark:text-white"><?= htmlspecialchars($user_data['name']) ?></h2>
            <p class="text-gray-500 dark:text-gray-400 font-medium">@<?= htmlspecialchars($user_data['username']) ?> • Miembro de la familia</p>
        </div>
        
        <div class="flex gap-4 mt-8">
            <div class="bg-white dark:bg-dark-800 px-6 py-3 rounded-2xl shadow-sm border border-gray-100 dark:border-dark-700">
                <span class="block text-2xl font-black text-brand-500"><?= $user_data['vote_weight'] ?>x</span>
                <span class="text-[10px] font-bold uppercase tracking-widest text-gray-400">Peso de Voto</span>
            </div>
            <div class="bg-white dark:bg-dark-800 px-6 py-3 rounded-2xl shadow-sm border border-gray-100 dark:border-dark-700">
                <span class="block text-2xl font-black text-dark-accent"><?= count($earned_badge_ids) ?></span>
                <span class="text-[10px] font-bold uppercase tracking-widest text-gray-400">Logros</span>
            </div>
        </div>
    </div>

    <!-- Sección de Logros -->
    <div>
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-xl font-bold"><?= $is_own_profile ? 'Mis Medallas' : 'Logros de ' . htmlspecialchars($user_data['name']) ?></h3>
            <span class="text-xs font-bold text-gray-400 uppercase tracking-widest"><?= count($earned_badge_ids) ?> / <?= count($all_badges) ?></span>
        </div>
        
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
            <?php foreach ($all_badges as $badge): 
                $is_earned = in_array($badge['id'], $earned_badge_ids);
            ?>
                <div class="bg-white dark:bg-dark-800 p-5 rounded-3xl border border-gray-100 dark:border-dark-700 flex flex-col items-center text-center transition-all <?= $is_earned ? 'shadow-md scale-100' : 'grayscale opacity-40 scale-95' ?>">
                    <span class="text-4xl mb-3"><?= $badge['icon'] ?></span>
                    <h4 class="text-sm font-bold mb-1 line-clamp-1"><?= htmlspecialchars($badge['name']) ?></h4>
                    <p class="text-[10px] text-gray-400 leading-tight"><?= htmlspecialchars($badge['description']) ?></p>
                    
                    <?php if ($is_earned): ?>
                        <div class="mt-3 px-2 py-0.5 bg-brand-100 text-brand-600 text-[8px] font-black rounded-full uppercase">Obtenido</div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Historial de Participación -->
    <div class="mt-8 border-t border-gray-100 dark:border-dark-700 pt-10">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
            <div>
                <h3 class="text-xl font-bold"><?= $is_own_profile ? 'Mi Historial' : 'Historial de ' . htmlspecialchars($user_data['name']) ?></h3>
                <p class="text-xs text-gray-500"><?= $is_own_profile ? 'Decisiones en las que has participado' : 'Decisiones en las que ha participado este miembro' ?></p>
            </div>
            
            <form method="GET" class="flex flex-wrap gap-2">
                <input type="text" name="q" value="<?= htmlspecialchars($_GET['q'] ?? '') ?>" 
                       placeholder="Buscar..." 
                       class="px-4 py-2 text-sm bg-white dark:bg-dark-900 border border-gray-200 dark:border-dark-700 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                
                <select name="cat" class="px-4 py-2 text-sm bg-white dark:bg-dark-900 border border-gray-200 dark:border-dark-700 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500">
                    <option value="">Categorías</option>
                    <?php foreach (get_categories() as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= ($_GET['cat'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= $c['icon'] ?> <?= $c['name'] ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="px-4 py-2 bg-brand-500 text-white font-bold rounded-xl hover:bg-brand-600 transition-all">🔍</button>
            </form>
        </div>

        <div class="grid gap-4">
            <?php 
            $history = get_filtered_history($target_user_id, $_GET['cat'] ?? null, $_GET['q'] ?? null);
            if (empty($history)): ?>
                <div class="p-8 text-center bg-gray-50 dark:bg-dark-900/50 rounded-3xl border-2 border-dashed border-gray-100 dark:border-dark-800">
                    <p class="text-gray-400 text-sm font-bold uppercase tracking-widest">No hay resultados en el historial</p>
                </div>
            <?php else: ?>
                <?php foreach ($history as $h): ?>
                    <a href="voting.php?id=<?= $h['id'] ?>" class="flex items-center justify-between p-4 bg-white dark:bg-dark-800 rounded-2xl border border-gray-100 dark:border-dark-700 hover:shadow-md transition-all group">
                        <div class="flex items-center gap-4">
                            <div class="w-10 h-10 <?= $h['category_color'] ?: 'bg-gray-100' ?> rounded-xl flex items-center justify-center text-xl">
                                <?= $h['category_icon'] ?: '📌' ?>
                            </div>
                            <div>
                                <h4 class="font-bold text-sm group-hover:text-brand-500 transition-colors"><?= htmlspecialchars($h['title']) ?></h4>
                                <p class="text-[10px] text-gray-400"><?= date('d/m/Y', strtotime($h['updated_at'])) ?> • Por <?= htmlspecialchars($h['creator_name']) ?></p>
                            </div>
                        </div>
                        <span class="text-[8px] font-black uppercase tracking-widest px-2 py-1 bg-gray-100 dark:bg-dark-900 text-gray-500 rounded-lg">Finalizado</span>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Acciones de Cuenta -->
    <?php if ($is_own_profile): ?>
        <div class="flex flex-col sm:flex-row justify-center gap-4 mt-12 pt-8 border-t border-gray-50 dark:border-dark-800">
            <a href="../actions/logout_action.php" class="px-8 py-3 bg-gray-100 dark:bg-dark-700 text-gray-600 dark:text-gray-300 font-bold rounded-2xl hover:bg-gray-200 transition-all text-center">
                Cerrar Sesión Segura
            </a>
            
            <form action="../actions/delete_account.php" method="POST" onsubmit="return confirm('⚠️ ¿ESTÁS SEGURO? Esta acción es irreversible. Se borrarán tus votos, reacciones y datos personales.');">
                <input type="hidden" name="csrf_token" value="<?= $token ?>">
                <button type="submit" class="w-full px-8 py-3 bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400 font-bold rounded-2xl hover:bg-red-600 hover:text-white transition-all">
                    Eliminar Cuenta
                </button>
            </form>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
