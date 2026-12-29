<?php
require_once __DIR__ . '/../includes/header.php';

// Validar que es ADMIN
if ($_SESSION['role'] !== 'ADMIN') {
    header('Location: dashboard.php');
    exit();
}

$members = get_family_members();
$token = generate_csrf_token();
?>

<div class="w-full flex flex-col gap-10 pb-20">
    <!-- Header Admin -->
    <div class="flex flex-col gap-2">
        <h2 class="text-4xl font-black text-gray-900 dark:text-white tracking-tight">Administración Central</h2>
        <p class="text-gray-500 dark:text-gray-400 font-medium">Control total de miembros, categorías y auditoría de decisiones</p>
    </div>

    <!-- Lista de Usuarios -->
    <section>
        <h3 class="text-xs font-black uppercase tracking-[0.2em] text-gray-400 mb-6 flex items-center gap-4">
            <span>Miembros de la Familia</span>
            <span class="flex-1 h-px bg-gray-100 dark:bg-dark-700"></span>
        </h3>
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
            <?php foreach ($members as $member): 
                $is_me = ($member['id'] == $_SESSION['user_id']);
                $is_pending = ($member['membership_status'] === 'PENDING');
                $is_inactive = ($member['membership_status'] === 'INACTIVE');
            ?>
                <div class="bg-white dark:bg-dark-800 rounded-[32px] p-5 shadow-sm border border-gray-100 dark:border-dark-700 flex flex-col sm:flex-row items-center justify-between gap-4">
                    <a href="profile.php?id=<?= $member['id'] ?>" class="flex items-center gap-4 group/user min-w-0 w-full sm:w-auto">
                        <div class="w-14 h-14 flex-shrink-0 rounded-2xl bg-gray-50 dark:bg-dark-900 flex items-center justify-center text-3xl shadow-inner group-hover/user:scale-110 transition-transform">
                            <?= $member['avatar_icon'] ?>
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2 mb-1">
                                <h4 class="font-black text-gray-800 dark:text-white group-hover/user:text-brand-500 transition-colors truncate max-w-[120px] sm:max-w-none"><?= htmlspecialchars($member['name']) ?></h4>
                                <?php if ($is_me): ?>
                                    <span class="px-2 py-0.5 bg-brand-500 text-white text-[8px] font-black rounded-lg uppercase">Tú</span>
                                <?php endif; ?>
                                <?php if ($member['role'] === 'ADMIN'): ?>
                                    <span class="px-2 py-0.5 bg-purple-500 text-white text-[8px] font-black rounded-lg uppercase tracking-tighter">Admin</span>
                                <?php endif; ?>
                            </div>
                            <p class="text-[11px] text-gray-400 font-bold uppercase tracking-wider truncate">@<?= htmlspecialchars($member['username']) ?> • <?= $member['membership_status'] ?></p>
                        </div>
                    </a>

                    <div class="flex items-center gap-3 sm:gap-4 w-full sm:w-auto justify-end">
                        <!-- Control de Peso de Voto -->
                        <form action="../actions/admin_users_action.php?action=set_weight" method="POST" class="flex items-center gap-2 bg-gray-50 dark:bg-dark-900 px-3 py-1.5 rounded-2xl border border-gray-100 dark:border-dark-700">
                            <input type="hidden" name="csrf_token" value="<?= $token ?>">
                            <input type="hidden" name="user_id" value="<?= $member['id'] ?>">
                            <div class="flex flex-col items-center">
                                <span class="text-[7px] font-black uppercase text-gray-400 leading-none mb-1">Peso</span>
                                <input type="number" name="weight" value="<?= $member['vote_weight'] ?>" min="0" max="99" 
                                       class="w-10 bg-transparent font-black text-brand-500 focus:outline-none text-sm p-0 text-center border-none">
                            </div>
                            <button type="submit" title="Guardar Peso" class="w-7 h-7 flex items-center justify-center bg-white dark:bg-dark-800 rounded-lg shadow-sm hover:bg-brand-500 hover:text-white transition-all text-[10px]">💾</button>
                        </form>

                        <div class="flex items-center gap-1.5 sm:gap-2">
                        <?php if ($is_pending): ?>
                            <form action="../actions/admin_users_action.php?action=approve" method="POST">
                                <input type="hidden" name="csrf_token" value="<?= $token ?>">
                                <input type="hidden" name="user_id" value="<?= $member['id'] ?>">
                                <button type="submit" class="px-4 py-2 bg-emerald-500 text-white text-xs font-black rounded-xl hover:bg-emerald-600 transition-all">Aprobar</button>
                            </form>
                        <?php else: ?>
                            <?php if (!$is_me): ?>
                                <?php if ($member['role'] !== 'ADMIN'): ?>
                                    <form action="../actions/admin_users_action.php?action=promote_admin" method="POST" onsubmit="return confirm('¿Ascender a este usuario a Administrador? Tendrá control total sobre la familia.')">
                                        <input type="hidden" name="csrf_token" value="<?= $token ?>">
                                        <input type="hidden" name="user_id" value="<?= $member['id'] ?>">
                                        <button type="submit" title="Hacer Administrador" class="p-2.5 bg-purple-50 text-purple-600 rounded-xl hover:bg-purple-100 transition-all">👑</button>
                                    </form>
                                <?php endif; ?>
                                <form action="../actions/admin_users_action.php?action=reset_password" method="POST" onsubmit="return confirm('¿Resetear contraseña a familia123?')">
                                    <input type="hidden" name="csrf_token" value="<?= $token ?>">
                                    <input type="hidden" name="user_id" value="<?= $member['id'] ?>">
                                    <button type="submit" title="Resetear Clave" class="p-2.5 bg-gray-50 dark:bg-dark-700 rounded-xl hover:bg-brand-50 text-brand-500 transition-all">🔑</button>
                                </form>
                                <?php if (!$is_inactive): ?>
                                    <form action="../actions/admin_users_action.php?action=inactive" method="POST" onsubmit="return confirm('¿Desactivar usuario?')">
                                        <input type="hidden" name="csrf_token" value="<?= $token ?>">
                                        <input type="hidden" name="user_id" value="<?= $member['id'] ?>">
                                        <button type="submit" title="Desactivar" class="p-2.5 bg-gray-50 dark:bg-dark-700 rounded-xl hover:bg-red-50 text-red-500 transition-all">🚫</button>
                                    </form>
                                <?php else: ?>
                                    <form action="../actions/admin_users_action.php?action=approve" method="POST">
                                        <input type="hidden" name="csrf_token" value="<?= $token ?>">
                                        <input type="hidden" name="user_id" value="<?= $member['id'] ?>">
                                        <button type="submit" title="Activar" class="p-2.5 bg-emerald-50 text-emerald-600 rounded-xl hover:bg-emerald-100 transition-all">✅</button>
                                    </form>
                                <?php endif; ?>
                            <?php endif; ?>
                        <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Herramientas y Categorías -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Categorías -->
        <div id="categories" class="bg-white dark:bg-dark-800 rounded-[40px] p-8 shadow-sm border border-gray-100 dark:border-dark-700">
            <h3 class="text-xl font-black mb-8 flex items-center gap-3">
                <span class="w-10 h-10 bg-brand-50 dark:bg-brand-900/20 rounded-xl flex items-center justify-center text-lg">🏷️</span>
                Gestión de Categorías
            </h3>
            
            <form action="../actions/admin_categories_action.php?action=add" method="POST" class="flex gap-3 mb-8">
                <input type="hidden" name="csrf_token" value="<?= $token ?>">
                <button type="button" onclick="document.getElementById('icon-picker-modal').classList.remove('hidden')" 
                        id="selected-icon-btn" class="w-14 h-14 bg-gray-50 dark:bg-dark-900 border border-gray-200 dark:border-dark-700 rounded-2xl flex items-center justify-center text-2xl hover:bg-gray-100 transition-colors">
                    📌
                </button>
                <input type="hidden" name="icon" id="category-icon-input" value="📌">
                <input type="text" name="name" placeholder="Nueva categoría..." required 
                       class="flex-1 px-5 bg-gray-50 dark:bg-dark-900 border border-gray-200 dark:border-dark-700 rounded-2xl focus:outline-none focus:ring-2 focus:ring-brand-500 font-bold">
                <button type="submit" class="w-14 h-14 bg-brand-500 text-white rounded-2xl hover:bg-brand-600 transition-all shadow-lg shadow-brand-500/20">➕</button>
            </form>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <?php foreach (get_categories() as $cat): $is_global = is_null($cat['family_id']); ?>
                    <div class="flex items-center justify-between p-4 bg-gray-50 dark:bg-dark-900/50 rounded-2xl border border-gray-100 dark:border-dark-700">
                        <div class="flex items-center gap-3">
                            <span class="text-xl"><?= $cat['icon'] ?></span>
                            <span class="font-bold text-sm"><?= htmlspecialchars($cat['name']) ?></span>
                            <?php if ($is_global): ?>
                                <span class="text-[8px] bg-gray-200 dark:bg-dark-700 px-1.5 py-0.5 rounded font-black uppercase text-gray-500 tracking-widest">Global</span>
                            <?php endif; ?>
                        </div>
                        <?php if (!$is_global): ?>
                            <form action="../actions/admin_categories_action.php?action=delete" method="POST" onsubmit="return confirm('¿Borrar?')">
                                <input type="hidden" name="csrf_token" value="<?= $token ?>"><input type="hidden" name="category_id" value="<?= $cat['id'] ?>">
                                <button type="submit" class="text-gray-400 hover:text-red-500 transition-colors">🗑️</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Herramientas -->
        <div class="bg-white dark:bg-dark-800 rounded-[40px] p-8 shadow-sm border border-gray-100 dark:border-dark-700">
            <h3 class="text-xl font-black mb-8 flex items-center gap-3">
                <span class="w-10 h-10 bg-purple-50 dark:bg-purple-900/20 rounded-xl flex items-center justify-center text-lg">⚙️</span>
                Mantenimiento
            </h3>
            <div class="space-y-4">
                <div class="p-6 bg-brand-50 dark:bg-brand-900/10 rounded-3xl border border-brand-100 dark:border-brand-900/30">
                    <h4 class="font-black text-brand-600 dark:text-brand-400 mb-1">Gamificación</h4>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mb-4 font-medium">Sincroniza los logros desde el archivo CSV central.</p>
                    <form action="../actions/admin_sync_badges.php" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= $token ?>">
                        <button type="submit" class="w-full py-3 bg-brand-500 hover:bg-brand-600 text-white text-xs font-black rounded-xl transition-all shadow-lg shadow-brand-500/20">Sincronizar CSV</button>
                    </form>
                </div>
                <div class="p-6 bg-gray-50 dark:bg-dark-900 rounded-3xl border border-gray-100 dark:border-dark-700">
                    <h4 class="font-black mb-1 text-gray-700 dark:text-gray-300 tracking-tight">Exportación de Datos</h4>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mb-4 font-medium">Obtén un respaldo completo de las decisiones.</p>
                    <a href="../actions/export_history.php" class="block w-full py-3 bg-dark-700 hover:bg-dark-600 text-white text-xs font-black rounded-xl transition-all text-center">Exportar CSV</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Archivo de Decisiones (HISTORIAL) -->
    <section class="mt-10 border-t border-gray-100 dark:border-dark-700 pt-16">
        <div class="mb-10">
            <h3 class="text-4xl font-black text-gray-900 dark:text-white mb-2 tracking-tight">Archivo de Decisiones</h3>
            <p class="text-gray-500 font-medium">Consulta el historial completo y los resultados de cada consenso familiar</p>
        </div>

        <div class="bg-gray-100 dark:bg-dark-900 p-6 rounded-[40px] mb-12 border border-gray-200 dark:border-dark-700 shadow-inner">
            <form method="GET" class="grid grid-cols-1 md:grid-cols-12 gap-4">
                <div class="md:col-span-7 relative">
                    <span class="absolute left-5 top-1/2 -translate-y-1/2 text-gray-400 text-xl">🔍</span>
                    <input type="text" name="q" value="<?= htmlspecialchars($_GET['q'] ?? '') ?>" placeholder="Buscar decisión..." 
                           class="w-full h-16 pl-14 pr-6 bg-white dark:bg-dark-800 border border-gray-200 dark:border-dark-700 rounded-3xl focus:outline-none focus:ring-4 focus:ring-brand-500/10 font-bold transition-all">
                </div>
                <div class="md:col-span-3">
                    <select name="cat" class="w-full h-16 px-6 bg-white dark:bg-dark-800 border border-gray-200 dark:border-dark-700 rounded-3xl focus:outline-none focus:ring-4 focus:ring-brand-500/10 font-black text-sm cursor-pointer">
                        <option value="">Todas</option>
                        <?php foreach (get_categories() as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= ($_GET['cat'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= $c['icon'] ?> <?= $c['name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="md:col-span-2">
                    <button type="submit" class="w-full h-16 bg-brand-500 hover:bg-brand-600 text-white font-black rounded-3xl shadow-xl shadow-brand-500/30 transition-all active:scale-95">Filtrar</button>
                </div>
            </form>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 2xl:grid-cols-3 gap-8">
            <?php 
            $global_history = get_filtered_history(null, $_GET['cat'] ?? null, $_GET['q'] ?? null);
            if (empty($global_history)): ?>
                <div class="col-span-full py-32 text-center bg-white dark:bg-dark-800 rounded-[60px] border-4 border-dashed border-gray-50 dark:border-dark-900">
                    <span class="text-8xl block mb-6 opacity-20 grayscale">📂</span>
                    <p class="text-gray-300 text-xl font-black uppercase tracking-[0.3em]">Historial Vacío</p>
                </div>
            <?php else: ?>
                <?php foreach ($global_history as $h): ?>
                    <a href="voting.php?id=<?= $h['id'] ?>" class="group bg-white dark:bg-dark-800 p-8 rounded-[48px] border border-gray-100 dark:border-dark-700 hover:border-brand-500 hover:shadow-2xl transition-all duration-500 flex flex-col justify-between">
                        <div class="flex items-center gap-6 mb-8">
                            <div class="w-20 h-20 <?= $h['category_color'] ?: 'bg-gray-50' ?> rounded-[28px] flex items-center justify-center text-5xl shadow-inner group-hover:scale-110 transition-transform duration-500">
                                <?= $h['category_icon'] ?: '📌' ?>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex justify-between items-start mb-2 gap-2">
                                    <h4 class="font-black text-xl text-gray-800 dark:text-white group-hover:text-brand-500 transition-colors truncate"><?= htmlspecialchars($h['title']) ?></h4>
                                    <span class="px-3 py-1 bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 text-[9px] font-black uppercase rounded-full border border-emerald-100 flex-shrink-0">Éxito</span>
                                </div>
                                <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest truncate"><?= date('d M Y', strtotime($h['updated_at'])) ?> • POR <?= htmlspecialchars($h['creator_name']) ?></p>
                            </div>
                        </div>
                        <div class="flex items-center justify-between pt-6 border-t border-gray-50 dark:border-dark-700">
                            <span class="text-[11px] font-black text-gray-300 uppercase tracking-tighter"><?= htmlspecialchars($h['category_name']) ?></span>
                            <span class="text-brand-500 font-black flex items-center gap-2 group-hover:translate-x-3 transition-transform duration-500">
                                Ver acta <span class="text-2xl">→</span>
                            </span>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
</div>

<!-- Modal de Iconos -->
<div id="icon-picker-modal" class="fixed inset-0 z-[100] bg-dark-900/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-white dark:bg-dark-800 w-full max-w-2xl max-h-[80vh] rounded-[40px] shadow-2xl overflow-hidden flex flex-col">
        <div class="p-8 border-b border-gray-100 dark:border-dark-700 flex justify-between items-center bg-gray-50/50 dark:bg-dark-900/50">
            <h3 class="text-2xl font-black">Selecciona un Icono</h3>
            <button onclick="document.getElementById('icon-picker-modal').classList.add('hidden')" class="w-12 h-12 bg-white dark:bg-dark-700 rounded-2xl flex items-center justify-center text-xl hover:bg-red-500 hover:text-white transition-all shadow-sm">✕</button>
        </div>
        <div class="p-8 overflow-y-auto grid grid-cols-6 sm:grid-cols-8 gap-4">
            <?php 
            $icons = ['🏷️','🏠','🧺','🍔','✈️','🎉','🎮','🐶','🚗','🚲','💡','🛠️','📚','💰','💊','🎨','🎭','⚖️','🏗️','🧬','🌳','🌍','🔥','❄️','⚡','🌈'];
            foreach ($icons as $icon): ?>
                <button type="button" onclick="selectIcon('<?= $icon ?>')" class="w-full aspect-square flex items-center justify-center text-3xl hover:bg-brand-50 dark:hover:bg-brand-900/30 rounded-2xl transition-all hover:scale-110 active:scale-95"><?= $icon ?></button>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
    function selectIcon(icon) {
        document.getElementById('selected-icon-btn').innerText = icon;
        document.getElementById('category-icon-input').value = icon;
        document.getElementById('icon-picker-modal').classList.add('hidden');
    }

    <?php if (isset($_GET['weight_success'])): ?>
        window.addEventListener('load', () => {
            showToast("Peso del voto actualizado con éxito.", "success");
        });
    <?php endif; ?>

    <?php if (isset($_GET['promote_success'])): ?>
        window.addEventListener('load', () => {
            showToast("Usuario ascendido a Administrador con éxito.", "success");
        });
    <?php endif; ?>

    <?php if (isset($_GET['reset_success'])): ?>
        window.addEventListener('load', () => {
            showToast("Clave reseteada a 'familia123'. Comunícaselo en persona.", "success");
        });
    <?php endif; ?>
    <?php if (isset($_GET['sync_success'])): ?>
        window.addEventListener('load', () => {
            showToast("Logros sincronizados correctamente.", "success");
        });
    <?php endif; ?>
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
