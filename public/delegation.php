<?php
require_once __DIR__ . '/../includes/header.php';

$token = generate_csrf_token();
$categories = get_categories();
$members = get_family_members();

// Obtener mis delegaciones actuales
$stmt = $pdo->prepare("
    SELECT d.*, u.name as delegate_name, u.avatar_icon, c.name as category_name, c.icon as category_icon
    FROM delegations d
    JOIN users u ON d.delegate_id = u.id
    LEFT JOIN categories c ON d.category_id = c.id
    WHERE d.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$my_delegations = $stmt->fetchAll();
?>

<div class="flex flex-col gap-10 pb-12">
    <div>
        <h2 class="text-3xl font-black text-gray-900 dark:text-white">Democracia Líquida</h2>
        <p class="text-gray-500 dark:text-gray-400">Delega tu peso de voto en alguien que sepa más de un tema</p>
    </div>

    <!-- Nueva Delegación -->
    <div class="bg-white dark:bg-dark-800 p-8 rounded-3xl shadow-xl border border-gray-100 dark:border-dark-700">
        <h3 class="text-xl font-bold mb-6">Crear Nueva Delegación</h3>
        <form action="../actions/delegation_action.php?action=add" method="POST" class="grid sm:grid-cols-3 gap-4">
            <input type="hidden" name="csrf_token" value="<?= $token ?>">
            
            <div>
                <label class="block text-[10px] font-black uppercase text-gray-400 mb-2 ml-1">Delegar mi peso a...</label>
                <select name="delegate_id" required class="w-full px-4 py-3 bg-gray-50 dark:bg-dark-900 border border-gray-200 dark:border-dark-700 rounded-2xl focus:outline-none focus:ring-2 focus:ring-brand-500 appearance-none font-bold">
                    <option value="">Seleccionar miembro...</option>
                    <?php foreach ($members as $m): if ($m['id'] == $_SESSION['user_id']) continue; ?>
                        <option value="<?= $m['id'] ?>"><?= $m['avatar_icon'] ?> <?= htmlspecialchars($m['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-black uppercase text-gray-400 mb-2 ml-1">Para la categoría...</label>
                <select name="category_id" class="w-full px-4 py-3 bg-gray-50 dark:bg-dark-900 border border-gray-200 dark:border-dark-700 rounded-2xl focus:outline-none focus:ring-2 focus:ring-brand-500 appearance-none font-bold">
                    <option value="">🌎 Global (Todo)</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= $cat['icon'] ?> <?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="flex items-end">
                <button type="submit" class="w-full py-3.5 bg-brand-500 text-white font-black rounded-2xl hover:bg-brand-600 transition-all shadow-lg shadow-brand-500/20">
                    Delegar Peso 🤝
                </button>
            </div>
        </form>
    </div>

    <!-- Mis Delegaciones Activas -->
    <div>
        <h3 class="text-xs font-bold uppercase tracking-widest text-gray-400 mb-4 ml-1">Mis Delegaciones Activas</h3>
        <div class="grid gap-4">
            <?php if (empty($my_delegations)): ?>
                <div class="p-10 text-center bg-gray-50 dark:bg-dark-900/50 rounded-3xl border-2 border-dashed border-gray-100 dark:border-dark-800">
                    <p class="text-gray-400 text-sm font-bold uppercase tracking-widest">No has delegado tu voto todavía</p>
                </div>
            <?php else: ?>
                <?php foreach ($my_delegations as $d): ?>
                    <div class="flex items-center justify-between p-6 bg-white dark:bg-dark-800 rounded-3xl border border-gray-100 dark:border-dark-700 shadow-sm">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-2xl bg-brand-50 dark:bg-brand-900/20 flex items-center justify-center text-2xl">
                                <?= $d['category_icon'] ?: '🌎' ?>
                            </div>
                            <div>
                                <h4 class="font-black text-gray-900 dark:text-white"><?= $d['category_name'] ?: 'Todas las categorías' ?></h4>
                                <p class="text-xs text-gray-500">Peso cedido a <span class="font-bold text-brand-500"><?= $d['delegate_name'] ?></span></p>
                            </div>
                        </div>
                        
                        <form action="../actions/delegation_action.php?action=delete" method="POST">
                            <input type="hidden" name="csrf_token" value="<?= $token ?>">
                            <input type="hidden" name="delegation_id" value="<?= $d['id'] ?>">
                            <button type="submit" class="p-3 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/10 rounded-xl transition-all" title="Eliminar Delegación">
                                🗑️
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Nota Explicativa -->
    <div class="p-6 bg-blue-50 dark:bg-blue-900/10 border border-blue-100 dark:border-blue-900/30 rounded-3xl">
        <h4 class="text-blue-600 dark:text-blue-400 font-bold mb-2 flex items-center gap-2">
            <span>ℹ️</span> ¿Cómo funciona?
        </h4>
        <p class="text-xs text-blue-500 leading-relaxed">
            Cuando delegas tu voto, tu peso se suma al de la persona elegida en las decisiones de esa categoría. 
            <strong>Sin embargo</strong>, si decides votar personalmente en una decisión, tu voto manual tendrá prioridad y se ignorará la delegación para ese caso concreto.
        </p>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
