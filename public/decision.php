<?php
require_once __DIR__ . '/../includes/header.php';

$decision_id = $_GET['id'] ?? null;
if (!$decision_id) {
    header('Location: dashboard.php');
    exit();
}

// Obtener datos de la decisión
$stmt = $pdo->prepare("
    SELECT d.*, u.name as creator_name, c.name as category_name, c.icon as category_icon, c.color as category_color
    FROM decisions d
    JOIN users u ON d.creator_id = u.id
    LEFT JOIN categories c ON d.category_id = c.id
    WHERE d.id = ? AND d.family_id = ?
");
$stmt->execute([$decision_id, $_SESSION['family_id']]);
$decision = $stmt->fetch();

if (!$decision) {
    die('Decisión no encontrada.');
}
$GLOBALS['decision_creator_id'] = $decision['creator_id'];

// Obtener argumentos
$stmt = $pdo->prepare("
    SELECT a.*, u.name as creator_name, u.avatar_icon
    FROM arguments a
    JOIN users u ON a.creator_id = u.id
    WHERE a.decision_id = ?
    ORDER BY a.created_at ASC
");
$stmt->execute([$decision_id]);
$arguments = $stmt->fetchAll();

// Obtener reacciones del usuario actual para todos los argumentos
$stmt = $pdo->prepare("SELECT argument_id, reaction_type FROM reactions WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$my_reactions = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$token = generate_csrf_token();
$is_open = (strtotime($decision['deadline']) > time()) && ($decision['status'] === 'DEBATING');
?>

<div class="flex flex-col gap-6 pb-20">
    <!-- Header Sticky -->
    <div class="sticky top-16 z-30 bg-white/95 dark:bg-black/95 backdrop-blur-md -mx-4 px-4 py-4 border-b border-gray-200 dark:border-gray-800">
        <div class="flex justify-between items-center">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 <?= $decision['category_color'] ?: 'bg-gray-100' ?> rounded-xl flex items-center justify-center text-xl shadow-sm">
                    <?= $decision['category_icon'] ?: '📌' ?>
                </div>
                <div>
                    <h2 class="text-xl font-black line-clamp-1"><?= htmlspecialchars($decision['title']) ?></h2>
                    <div class="flex items-center gap-2">
                        <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest">
                            <?= $decision['status'] ?> • Cierra en <?= round((strtotime($decision['deadline']) - time()) / 3600, 1) ?>h
                            <?php if ($decision['estimated_cost'] > 0): ?>
                                • <span class="text-brand-500">💰 <?= number_format($decision['estimated_cost'], 2) ?>€</span>
                            <?php endif; ?>
                        </p>
                        <?php if ($is_open && ($decision['creator_id'] == $_SESSION['user_id'] || $_SESSION['role'] === 'ADMIN')): ?>
                            <form action="../actions/force_voting_action.php" method="POST" class="inline">
                                <input type="hidden" name="csrf_token" value="<?= $token ?>">
                                <input type="hidden" name="decision_id" value="<?= $decision_id ?>">
                                <button type="submit" class="px-2 py-0.5 bg-status-voting/10 text-status-voting text-[8px] font-black rounded border border-status-voting/20 hover:bg-status-voting hover:text-white transition-all uppercase">
                                    Pasar a Votación ⚡
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <?php if ($decision['creator_id'] == $_SESSION['user_id'] || $_SESSION['role'] === 'ADMIN'): ?>
                <form action="../actions/delete_decision.php" method="POST" onsubmit="return confirm('¿Borrar definitivamente?')">
                    <input type="hidden" name="csrf_token" value="<?= $token ?>">
                    <input type="hidden" name="decision_id" value="<?= $decision_id ?>">
                    <button type="submit" class="p-2 text-gray-400 hover:text-red-500 transition-colors">🗑️</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Descripción Contexto -->
    <?php if ($decision['description']): ?>
        <div class="bg-white dark:bg-dark-800 p-6 rounded-3xl border border-gray-100 dark:border-dark-700 shadow-sm italic text-gray-600 dark:text-gray-400">
            <?= nl2br(htmlspecialchars($decision['description'])) ?>
        </div>
    <?php endif; ?>

    <!-- Argument Feed -->
    <div class="space-y-8">
        <?php 
        // Agrupar argumentos por parent_id
        $grouped = [];
        $globals = [];
        $alts = [];
        
        foreach ($arguments as $arg) {
            if ($arg['type'] === 'ALT') {
                $alts[$arg['id']] = $arg;
            } elseif ($arg['parent_id']) {
                $grouped[$arg['parent_id']][] = $arg;
            } else {
                $globals[] = $arg;
            }
        }
        ?>

        <!-- Argumentos Globales (sin alternativa) -->
        <?php if (!empty($globals)): ?>
            <div class="space-y-6">
                <div class="flex items-center gap-4">
                    <h3 class="text-sm font-black uppercase tracking-widest text-gray-500 whitespace-nowrap">Puntos Generales</h3>
                    <div class="h-px flex-1 bg-gray-400 dark:bg-gray-800"></div>
                </div>
                <div class="space-y-4">
                    <?php foreach ($globals as $arg) render_argument($arg, $pdo, $my_reactions); ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Alternativas y sus hilos -->
        <?php foreach ($alts as $alt_id => $alt): ?>
            <div class="space-y-6 pt-4">
                <div class="flex items-center gap-4">
                    <h3 class="text-sm font-black uppercase tracking-widest text-brand-600 whitespace-nowrap">Opción: <?= htmlspecialchars($alt['content']) ?></h3>
                    <div class="h-px flex-1 bg-brand-400 dark:bg-brand-900/30"></div>
                </div>
                
                <div class="space-y-4">
                    <?php 
                    render_argument($alt, $pdo, $my_reactions); 
                    if (isset($grouped[$alt_id])):
                        echo '<div class="ml-10 space-y-4 border-l-4 border-gray-100 dark:border-dark-700 pl-6">';
                        foreach ($grouped[$alt_id] as $child) {
                            render_argument($child, $pdo, $my_reactions);
                        }
                        echo '</div>';
                    endif;
                    ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php 
    // Función auxiliar para renderizar cada bloque de argumento (ya estaba en el código, pero la extraemos mentalmente para limpieza)
    function render_argument($arg, $pdo, $my_reactions) {
        $border_color = 'border-l-blue-500';
        $bg_color = 'bg-white dark:bg-dark-800';
        
        switch ($arg['type']) {
            case 'PRO': 
                $border_color = 'border-l-emerald-500'; 
                $bg_color = 'bg-emerald-50/90 dark:bg-emerald-900/20'; 
                break;
            case 'CON': 
                $border_color = 'border-l-red-500'; 
                $bg_color = 'bg-red-50/90 dark:bg-red-900/20'; 
                break;
            case 'INFO':
                $border_color = 'border-l-blue-500'; 
                $bg_color = 'bg-blue-50/90 dark:bg-blue-900/20'; 
                break;
            case 'ALT': 
                $border_color = 'border-l-purple-500'; 
                $bg_color = 'bg-purple-50/90 dark:bg-purple-900/20'; 
                break;
        }
        ?>
        <div id="arg-<?= $arg['id'] ?>" class="card-premium <?= $bg_color ?> p-5 rounded-2xl border-l-4 <?= $border_color ?> transition-all hover:shadow-md">
            <div class="flex justify-between items-start mb-3">
                <div class="flex items-center gap-2">
                    <span class="text-xl"><?= $arg['avatar_icon'] ?></span>
                    <span class="text-sm font-black text-gray-900 dark:text-white"><?= htmlspecialchars($arg['creator_name']) ?></span>
                    <?php if ($arg['creator_id'] == $GLOBALS['decision_creator_id']): ?>
                        <span class="px-1.5 py-0.5 bg-gray-100 dark:bg-dark-700 text-[8px] font-bold rounded text-gray-500 uppercase">Autor</span>
                    <?php endif; ?>
                </div>
                <span class="text-[10px] text-gray-400 font-medium"><?= date('H:i', strtotime($arg['created_at'])) ?></span>
            </div>
            <p class="text-gray-800 dark:text-gray-200 text-sm"><?= nl2br(htmlspecialchars($arg['content'])) ?></p>
            
            <div class="flex gap-2 mt-4">
                <button onclick="toggleReaction(event, <?= $arg['id'] ?>, 'LIKE')" 
                        class="reaction-btn inline-flex items-center gap-1 px-3 py-1 rounded-full text-[10px] cursor-pointer transition-all <?= ($my_reactions[$arg['id']] ?? '') === 'LIKE' ? 'bg-brand-500 text-white' : 'bg-gray-50 dark:bg-dark-900' ?>">
                    👍 <span class="font-bold" id="count-LIKE-<?= $arg['id'] ?>">
                        <?php 
                            $r_stmt = $pdo->prepare("SELECT COUNT(*) FROM reactions WHERE argument_id = ? AND reaction_type = 'LIKE'");
                            $r_stmt->execute([$arg['id']]);
                            echo $r_stmt->fetchColumn();
                        ?>
                    </span>
                </button>
            </div>
        </div>
    <?php } ?>

    <!-- Participantes y Nudge -->
    <div class="mt-8">
        <h3 class="text-xs font-bold uppercase tracking-widest text-gray-400 ml-1 mb-4">Participantes</h3>
        <div class="flex flex-wrap gap-4">
            <?php 
            $members = get_family_members();
            foreach ($members as $member): 
                $has_participated = false;
                foreach($arguments as $a) if($a['creator_id'] == $member['id']) $has_participated = true;
            ?>
                <div onclick="addMention('<?= htmlspecialchars($member['username']) ?>')" 
                     class="flex items-center gap-2 bg-white dark:bg-dark-800 p-2 pr-4 rounded-2xl border border-gray-100 dark:border-dark-700 cursor-pointer hover:border-brand-500 hover:shadow-md transition-all active:scale-95">
                    <div class="w-8 h-8 rounded-full bg-gray-50 dark:bg-dark-900 flex items-center justify-center text-lg <?= $has_participated ? '' : 'grayscale opacity-50' ?>">
                        <?= $member['avatar_icon'] ?>
                    </div>
                    <span class="text-xs font-bold"><?= htmlspecialchars($member['name']) ?></span>
                    <?php if (!$has_participated && $member['id'] != $_SESSION['user_id']): ?>
                        <form action="../actions/nudge_action.php" method="POST" onclick="event.stopPropagation()">
                            <input type="hidden" name="csrf_token" value="<?= $token ?>">
                            <input type="hidden" name="user_id" value="<?= $member['id'] ?>">
                            <input type="hidden" name="decision_id" value="<?= $decision_id ?>">
                            <input type="hidden" name="decision_title" value="<?= htmlspecialchars($decision['title']) ?>">
                            <button type="submit" title="Enviar Empujoncito" class="text-sm hover:scale-120 transition-transform">🔔</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Script SSE y Reacciones -->
    <script>
        let lastArgId = <?= !empty($arguments) ? end($arguments)['id'] : 0 ?>;
        
        // SSE Listener
        if (!!window.EventSource) {
            const source = new EventSource(`../actions/stream_arguments.php?decision_id=<?= $decision_id ?>&last_id=${lastArgId}`);
            
            source.onmessage = function(event) {
                const arg = JSON.parse(event.data);
                if (document.getElementById(`arg-${arg.id}`)) return;
                
                const feed = document.querySelector('.space-y-4');
                const argDiv = document.createElement('div');
                argDiv.id = `arg-${arg.id}`;
                argDiv.className = `bg-white dark:bg-dark-800 p-5 rounded-2xl shadow-sm border border-gray-100 dark:border-dark-700 border-l-4 transition-all hover:shadow-md animate-pulse`;
                
                // Determinar borde según tipo
                if (arg.type === 'PRO') argDiv.classList.add('border-l-emerald-500');
                else if (arg.type === 'CON') argDiv.classList.add('border-l-red-500');
                else if (arg.type === 'ALT') {
                    argDiv.classList.add('border-l-purple-500', 'bg-purple-50/50', 'dark:bg-purple-900/10');
                } else argDiv.classList.add('border-l-blue-500');

                argDiv.innerHTML = `
                    <div class="flex justify-between items-start mb-3">
                        <div class="flex items-center gap-2">
                            <span class="text-lg">${arg.avatar_icon}</span>
                            <span class="text-sm font-bold">${arg.creator_name}</span>
                        </div>
                        <span class="text-[10px] text-gray-400">Recién ahora</span>
                    </div>
                    <p class="text-gray-800 dark:text-gray-200">${arg.content.replace(/\n/g, '<br>')}</p>
                `;
                
                feed.appendChild(argDiv);
                setTimeout(() => argDiv.classList.remove('animate-pulse'), 2000);
                lastArgId = arg.id;
                
                // Mostrar Toast
                if (typeof showToast === 'function') showToast(`Nuevo argumento de ${arg.creator_name}`);
            };
        }

        // Función Reacciones
        async function toggleReaction(event, argId, type) {
            try {
                const response = await fetch('../actions/reaction_action.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ argument_id: argId, reaction_type: type })
                });
                const data = await response.json();
                
                const btn = event.currentTarget;
                const countSpan = document.getElementById(`count-${type}-${argId}`);
                countSpan.textContent = data.count;
                
                if (data.status === 'added') {
                    btn.classList.add(type === 'LIKE' ? 'bg-brand-500' : 'bg-red-500', 'text-white');
                    btn.classList.remove('bg-gray-50', 'dark:bg-dark-900');
                } else {
                    btn.classList.remove('bg-brand-500', 'bg-red-500', 'text-white');
                    btn.classList.add('bg-gray-50', 'dark:bg-dark-900');
                }
            } catch (err) {
                console.error("Error toggling reaction:", err);
            }
        }
    </script>

    <!-- Input de Argumento (Fijo al final si está abierto) -->
    <?php if ($is_open): ?>
        <div class="fixed bottom-20 left-0 w-full px-4 md:static md:px-0 md:mt-8 z-40">
            <div class="max-w-4xl mx-auto bg-white dark:bg-dark-800 p-4 rounded-3xl shadow-2xl border border-brand-100 dark:border-dark-700">
                <form action="../actions/argument_action.php" method="POST" class="flex flex-col gap-3">
                    <input type="hidden" name="csrf_token" value="<?= $token ?>">
                    <input type="hidden" name="decision_id" value="<?= $decision_id ?>">
                    
                    <div class="grid grid-cols-2 gap-4 mb-4">
                        <select name="parent_id" id="parent-selector" onchange="updateArgumentTypes()" class="px-4 py-4 bg-gray-50 dark:bg-dark-900 border border-gray-200 dark:border-dark-700 rounded-2xl text-sm font-bold focus:outline-none focus:ring-2 focus:ring-brand-500 appearance-none">
                            <option value="">📌 Punto General</option>
                            <?php foreach ($alts as $alt): ?>
                                <option value="<?= $alt['id'] ?>">💡 Opción: <?= mb_strimwidth($alt['content'], 0, 25, "...") ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="type" id="type-selector" class="px-4 py-4 bg-gray-50 dark:bg-dark-900 border border-gray-200 dark:border-dark-700 rounded-2xl text-sm font-bold focus:outline-none focus:ring-2 focus:ring-brand-500 appearance-none">
                            <!-- Opciones dinámicas vía JS -->
                        </select>
                    </div>

                    <div class="flex gap-3">
                        <textarea name="content" id="argument-textarea" required rows="2" 
                                  class="flex-1 px-5 py-4 bg-gray-50 dark:bg-dark-900 border border-gray-200 dark:border-dark-700 rounded-2xl focus:outline-none focus:ring-2 focus:ring-brand-500 resize-none font-medium"
                                  placeholder="Escribe tu argumento..."></textarea>
                        <button type="submit" class="px-8 py-4 bg-brand-500 text-white rounded-2xl font-black hover:bg-brand-600 active:scale-95 transition-all shadow-lg shadow-brand-500/20">
                            Enviar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    <?php else: ?>
        <div class="p-6 bg-gray-100 dark:bg-dark-800 rounded-3xl text-center border-2 border-dashed border-gray-200 dark:border-dark-700">
            <p class="text-gray-400 font-bold uppercase tracking-widest text-sm">El debate ha finalizado</p>
            <a href="voting.php?id=<?= $decision_id ?>" class="inline-block mt-4 px-8 py-3 bg-status-voting text-white font-bold rounded-2xl shadow-lg">Ver Votación</a>
        </div>
    <?php endif; ?>
</div>

<script>
    function updateArgumentTypes() {
        const parentId = document.getElementById('parent-selector').value;
        const typeSelector = document.getElementById('type-selector');
        
        typeSelector.innerHTML = ''; // Limpiar
        
        if (parentId === '') {
            // Punto General -> Solo INFO o Nueva ALT
            typeSelector.innerHTML = `
                <option value="INFO">ℹ️ INFO (General)</option>
                <option value="ALT">💡 NUEVA ALTERNATIVA</option>
            `;
        } else {
            // Referente a Alternativa -> PRO o CON
            typeSelector.innerHTML = `
                <option value="PRO">✅ PRO (A favor)</option>
                <option value="CON">❌ CON (En contra)</option>
                <option value="INFO">ℹ️ INFO (Sobre esto)</option>
            `;
        }
    }
    
    function addMention(username) {
        const textarea = document.getElementById('argument-textarea');
        if (!textarea) return;
        
        const mention = `@${username} `;
        textarea.value += mention;
        textarea.focus();
        
        // Efecto visual de scroll hacia el input si estamos en móvil
        textarea.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    
    // Ejecutar al cargar
    document.addEventListener('DOMContentLoaded', updateArgumentTypes);
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
