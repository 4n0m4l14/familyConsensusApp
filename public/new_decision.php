<?php
require_once __DIR__ . '/../includes/header.php';

$categories = get_categories();
$token = generate_csrf_token();

$templates = [
    ['icon' => '🍕', 'title' => '¿Qué cenamos?', 'desc' => 'Elegir comida para hoy'],
    ['icon' => '✈️', 'title' => 'Próximo viaje', 'desc' => 'Planificar vacaciones'],
    ['icon' => '🎬', 'title' => 'Noche de cine', 'desc' => 'Elegir película'],
    ['icon' => '💰', 'title' => 'Gasto común', 'desc' => 'Aprobar compra importante'],
];
?>

<div class="flex flex-col gap-10 pb-12">
    <!-- Header -->
    <div>
        <h2 class="text-3xl font-black text-gray-900 dark:text-white">Nueva Decisión</h2>
        <p class="text-gray-500 dark:text-gray-400">Plantea un debate a tu familia</p>
    </div>

    <!-- Carrusel de Atajos -->
    <div>
        <h3 class="text-xs font-bold uppercase tracking-widest text-gray-400 mb-4 ml-1">Plantillas Rápidas</h3>
        <div class="flex gap-4 overflow-x-auto pb-4 no-scrollbar">
            <?php foreach ($templates as $tpl): ?>
                <button type="button" onclick="applyTemplate('<?= $tpl['title'] ?>')" class="flex-shrink-0 w-40 bg-white dark:bg-dark-800 p-5 rounded-3xl border border-gray-100 dark:border-dark-700 text-left hover:border-brand-500 dark:hover:border-brand transition-all group">
                    <span class="text-3xl block mb-3 group-hover:scale-110 transition-transform"><?= $tpl['icon'] ?></span>
                    <h4 class="font-bold text-sm mb-1"><?= $tpl['title'] ?></h4>
                    <p class="text-[10px] text-gray-400 leading-tight"><?= $tpl['desc'] ?></p>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Formulario Principal -->
    <form action="../actions/decision_action.php" method="POST" class="grid gap-8">
        <input type="hidden" name="csrf_token" value="<?= $token ?>">
        
        <div class="bg-white dark:bg-dark-800 rounded-3xl p-8 shadow-xl border border-gray-100 dark:border-dark-700">
            <div class="grid gap-6">
                <!-- Título -->
                <div>
                    <label class="block text-sm font-bold mb-2 ml-1">Título del Debate</label>
                    <input type="text" name="title" id="title-input" required 
                           class="w-full px-4 py-4 bg-gray-50 dark:bg-dark-900 border border-gray-200 dark:border-dark-700 rounded-2xl focus:outline-none focus:ring-2 focus:ring-brand-500 dark:focus:ring-brand text-lg font-bold"
                           placeholder="¿A dónde vamos este verano?">
                </div>

                <!-- Descripción -->
                <div>
                    <label class="block text-sm font-bold mb-2 ml-1 text-gray-400">Contexto (Opcional)</label>
                    <textarea name="description" rows="3" 
                              class="w-full px-4 py-3 bg-gray-50 dark:bg-dark-900 border border-gray-200 dark:border-dark-700 rounded-2xl focus:outline-none focus:ring-2 focus:ring-brand-500 dark:focus:ring-brand"
                              placeholder="Explica los detalles del debate..."></textarea>
                </div>

                <!-- Costo Estimado -->
                <div>
                    <label class="block text-sm font-bold mb-2 ml-1">Costo Estimado (Opcional)</label>
                    <div class="relative">
                        <input type="number" name="estimated_cost" step="0.01" min="0" 
                               class="w-full pl-12 pr-4 py-4 bg-gray-50 dark:bg-dark-900 border border-gray-200 dark:border-dark-700 rounded-2xl focus:outline-none focus:ring-2 focus:ring-brand-500 dark:focus:ring-brand text-lg font-bold"
                               placeholder="0.00">
                        <span class="absolute left-5 top-1/2 -translate-y-1/2 text-xl">€</span>
                    </div>
                </div>

                <!-- Primera Alternativa (ALT) -->
                <div class="p-5 bg-brand-50 dark:bg-brand-900/10 rounded-2xl border-2 border-dashed border-brand-200 dark:border-brand-900/30">
                    <label class="block text-sm font-bold mb-2 text-brand-600 dark:text-brand-400">Tu Propuesta Inicial</label>
                    <input type="text" name="first_alt" required 
                           class="w-full px-4 py-3 bg-white dark:bg-dark-800 border border-brand-200 dark:border-brand-700 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500 font-bold"
                           placeholder="Ej. Ir a la playa en Cádiz">
                    <p class="text-[10px] text-brand-400 mt-2 uppercase tracking-widest font-black">Esta será la primera opción para votar</p>
                </div>

                <div class="grid sm:grid-cols-2 gap-6 mt-2">
                    <!-- Categoría -->
                    <div>
                        <label class="block text-sm font-bold mb-2 ml-1">Categoría</label>
                        <select name="category_id" required class="w-full px-4 py-3 bg-gray-50 dark:bg-dark-900 border border-gray-200 dark:border-dark-700 rounded-2xl focus:outline-none focus:ring-2 focus:ring-brand-500 appearance-none">
                            <option value="">Seleccionar...</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>"><?= $cat['icon'] ?> <?= htmlspecialchars($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Duración -->
                    <div>
                        <label class="block text-sm font-bold mb-2 ml-1">Tiempo de Debate</label>
                        <select name="duration_hours" id="duration-select" onchange="toggleCustomDeadline()" class="w-full px-4 py-3 bg-gray-50 dark:bg-dark-900 border border-gray-200 dark:border-dark-700 rounded-2xl focus:outline-none focus:ring-2 focus:ring-brand-500 appearance-none">
                            <option value="1">1 hora (Exprés)</option>
                            <option value="6">6 horas</option>
                            <option value="24" selected>24 horas (Recomendado)</option>
                            <option value="48">48 horas</option>
                            <option value="168">1 semana</option>
                            <option value="custom">📅 Personalizado...</option>
                        </select>
                        
                        <!-- Input de fecha personalizada (oculto por defecto) -->
                        <div id="custom-deadline-container" class="hidden mt-4 animate-slide-down">
                            <label class="block text-[10px] font-black uppercase text-brand-500 mb-2 ml-1">Elegir fecha y hora de cierre</label>
                            <input type="datetime-local" name="custom_deadline" id="custom-deadline-input" 
                                   class="w-full px-4 py-3 bg-white dark:bg-dark-800 border-2 border-brand-200 dark:border-brand-900/50 rounded-xl focus:outline-none focus:ring-2 focus:ring-brand-500 font-bold">
                        </div>
                    </div>
                </div>

                <!-- Nivel de Fricción -->
                <div>
                    <label class="block text-sm font-bold mb-3 ml-1">Nivel de Fricción</label>
                    <div class="flex gap-4">
                        <label class="flex-1 cursor-pointer">
                            <input type="radio" name="friction_level" value="LOW" checked class="hidden peer">
                            <div class="p-4 rounded-2xl border-2 border-gray-100 dark:border-dark-700 peer-checked:border-emerald-500 peer-checked:bg-emerald-50 dark:peer-checked:bg-emerald-900/10 transition-all text-center">
                                <span class="block text-xl mb-1">🍃</span>
                                <span class="block text-xs font-bold uppercase tracking-widest">Baja</span>
                            </div>
                        </label>
                        <label class="flex-1 cursor-pointer">
                            <input type="radio" name="friction_level" value="HIGH" class="hidden peer">
                            <div class="p-4 rounded-2xl border-2 border-gray-100 dark:border-dark-700 peer-checked:border-red-500 peer-checked:bg-red-50 dark:peer-checked:bg-red-900/10 transition-all text-center">
                                <span class="block text-xl mb-1">🔥</span>
                                <span class="block text-xs font-bold uppercase tracking-widest">Alta</span>
                            </div>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <button type="submit" class="w-full py-5 bg-brand-500 hover:bg-brand-600 text-white text-xl font-black rounded-3xl shadow-xl shadow-brand-500/30 transition-all active:scale-95 flex items-center justify-center gap-3">
            Lanzar Propuesta 🚀
        </button>
    </form>
</div>

<script>
function applyTemplate(title) {
    const input = document.getElementById('title-input');
    input.value = title;
    input.focus();
    // Efecto visual
    input.classList.add('ring-2', 'ring-brand-500');
    setTimeout(() => input.classList.remove('ring-2', 'ring-brand-500'), 1000);
}

function toggleCustomDeadline() {
    const select = document.getElementById('duration-select');
    const container = document.getElementById('custom-deadline-container');
    const input = document.getElementById('custom-deadline-input');
    
    if (select.value === 'custom') {
        container.classList.remove('hidden');
        input.required = true;
        
        // Poner por defecto ahora + 24h si está vacío
        if (!input.value) {
            const now = new Date();
            now.setHours(now.getHours() + 24);
            input.value = now.toISOString().slice(0, 16);
        }
    } else {
        container.classList.add('hidden');
        input.required = false;
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
