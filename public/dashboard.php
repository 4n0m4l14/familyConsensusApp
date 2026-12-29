<?php
require_once __DIR__ . '/../includes/header.php';

$filter_status = $_GET['status'] ?? null;
$filter_category = $_GET['category_id'] ?? null;

$active_decisions = get_active_decisions($filter_status, $filter_category);
$categories = get_categories();

function get_status_color($status) {
    switch ($status) {
        case 'DEBATING': return 'bg-status-debating text-white';
        case 'VOTING': return 'bg-status-voting text-white';
        case 'COMPLETED': return 'bg-status-completed text-white';
        default: return 'bg-gray-400 text-white';
    }
}

function calculate_progress($created_at, $deadline) {
    $start = strtotime($created_at);
    $end = strtotime($deadline);
    $now = time();
    
    if ($now >= $end) return 100;
    if ($now <= $start) return 0;
    
    $total = $end - $start;
    $elapsed = $now - $start;
    return round(($elapsed / $total) * 100, 1);
}

// Función para construir el link de filtro manteniendo el otro filtro activo
function filter_url($type, $value) {
    $params = $_GET;
    if ($value === null) {
        unset($params[$type]);
    } else {
        $params[$type] = $value;
    }
    return '?' . http_build_query($params);
}
?>

<div class="flex flex-col gap-8 pb-12">
    <!-- Header Dashboard -->
    <div class="flex justify-between items-end">
        <div>
            <h2 class="text-3xl font-black text-gray-900 dark:text-white">Panel Principal</h2>
            <p class="text-gray-500 dark:text-gray-400">Decisiones familiares en curso</p>
        </div>
        <a href="new_decision.php" class="hidden md:flex px-6 py-3 bg-brand-500 hover:bg-brand-600 text-white font-bold rounded-2xl shadow-lg shadow-brand-500/20 transition-all active:scale-95 items-center gap-2">
            <span>➕</span> Nueva Decisión
        </a>
    </div>

    <!-- Filtros de Estado -->
    <div class="flex flex-col gap-4">
        <div>
            <p class="text-[10px] font-black uppercase tracking-widest text-gray-400 ml-1 mb-2">Filtrar por estado</p>
            <div class="flex flex-wrap gap-2">
                <a href="<?= filter_url('status', null) ?>" 
                   class="px-5 py-2 <?= !$filter_status ? 'bg-brand-500 text-white shadow-md' : 'bg-white dark:bg-dark-800 text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-dark-700 shadow-sm' ?> rounded-full text-sm font-bold whitespace-nowrap transition-all">
                    Todas
                </a>
                <a href="<?= filter_url('status', 'DEBATING') ?>" 
                   class="px-5 py-2 <?= $filter_status === 'DEBATING' ? 'bg-status-debating text-white shadow-md' : 'bg-white dark:bg-dark-800 text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-dark-700 shadow-sm' ?> rounded-full text-sm font-bold whitespace-nowrap transition-all">
                    Debate
                </a>
                <a href="<?= filter_url('status', 'VOTING') ?>" 
                   class="px-5 py-2 <?= $filter_status === 'VOTING' ? 'bg-status-voting text-white shadow-md' : 'bg-white dark:bg-dark-800 text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-dark-700 shadow-sm' ?> rounded-full text-sm font-bold whitespace-nowrap transition-all">
                    Votación
                </a>
            </div>
        </div>

        <!-- Filtros de Categoría -->
        <div>
            <p class="text-[10px] font-black uppercase tracking-widest text-gray-400 ml-1 mb-2">Categorías</p>
            <div class="flex flex-wrap gap-2">
                <?php foreach ($categories as $cat): 
                    $is_active = ($filter_category == $cat['id']);
                ?>
                    <a href="<?= filter_url('category_id', $is_active ? null : $cat['id']) ?>" 
                       class="px-5 py-2 <?= $is_active ? 'bg-brand-500 text-white shadow-md' : 'bg-white dark:bg-dark-800 text-gray-600 dark:text-gray-300 border border-gray-300 dark:border-dark-700 shadow-sm' ?> rounded-full text-sm font-bold whitespace-nowrap transition-all hover:scale-105">
                        <?= $cat['icon'] ?> <?= htmlspecialchars($cat['name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Listado de Decisiones -->
    <div class="grid gap-6">
        <?php if (empty($active_decisions)): ?>
            <!-- EMPTY STATE -->
            <div class="flex flex-col items-center justify-center py-20 text-center">
                <span class="text-7xl mb-6 grayscale opacity-40">📝</span>
                <h3 class="text-2xl font-bold text-gray-400 dark:text-gray-600">No hay decisiones activas</h3>
                <p class="text-gray-400 dark:text-gray-600 mt-2">Propón algo nuevo para empezar el debate</p>
                <a href="new_decision.php" class="mt-8 px-8 py-3 bg-brand-500 hover:bg-brand-600 text-white font-bold rounded-2xl shadow-lg shadow-brand-500/20 transition-all active:scale-95">
                    Crear primera decisión
                </a>
            </div>
        <?php else: ?>
            <?php foreach ($active_decisions as $decision): 
                $progress = calculate_progress($decision['created_at'], $decision['deadline']);
                $is_voting = $decision['status'] === 'VOTING';
            ?>
                <a href="decision.php?id=<?= $decision['id'] ?>" class="group block card-premium rounded-3xl p-6 hover:shadow-xl transition-all relative overflow-hidden">
                    
                    <div class="flex justify-between items-start mb-4">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 <?= $decision['category_color'] ?: 'bg-gray-100' ?> rounded-2xl flex items-center justify-center text-2xl shadow-inner">
                                <?= $decision['category_icon'] ?: '📌' ?>
                            </div>
                            <div>
                                <h3 class="text-xl font-bold group-hover:text-brand-500 dark:group-hover:text-brand transition-colors"><?= htmlspecialchars($decision['title']) ?></h3>
                                <p class="text-sm text-gray-400">Por <?= htmlspecialchars($decision['creator_name']) ?></p>
                            </div>
                        </div>
                        <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest <?= get_status_color($decision['status']) ?>">
                            <?= $decision['status'] === 'DEBATING' ? 'En Debate' : 'Votando' ?>
                        </span>
                    </div>

                    <p class="text-gray-600 dark:text-gray-300 line-clamp-2 mb-6">
                        <?= htmlspecialchars($decision['description']) ?>
                    </p>

                    <div class="flex items-center justify-between text-xs font-bold uppercase tracking-widest text-gray-400">
                        <div class="flex items-center gap-2">
                            <span>⏱️ Finaliza: <?= date('d M, H:i', strtotime($decision['deadline'])) ?></span>
                        </div>
                        <span><?= $progress ?>% del tiempo</span>
                    </div>

                    <!-- Progress Bar -->
                    <div class="absolute bottom-0 left-0 w-full h-1.5 bg-gray-50 dark:bg-dark-900">
                        <div class="h-full <?= $is_voting ? 'bg-status-voting' : 'bg-status-debating' ?> transition-all duration-1000" style="width: <?= $progress ?>%"></div>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
