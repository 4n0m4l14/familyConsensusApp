<?php
require_once __DIR__ . '/../includes/header.php';

$decision_id = $_GET['id'] ?? null;
if (!$decision_id) {
    header('Location: dashboard.php');
    exit();
}

// Obtener datos de la decisión
$stmt = $pdo->prepare("SELECT * FROM decisions WHERE id = ? AND family_id = ?");
$stmt->execute([$decision_id, $_SESSION['family_id']]);
$decision = $stmt->fetch();

if (!$decision) die('No encontrado.');

// Obtener alternativas (Argumentos tipo ALT)
$stmt = $pdo->prepare("SELECT * FROM arguments WHERE decision_id = ? AND type = 'ALT'");
$stmt->execute([$decision_id]);
$alternatives = $stmt->fetchAll();

// Comprobar si ya ha votado
$stmt = $pdo->prepare("SELECT selected_alternative_id FROM final_votes WHERE decision_id = ? AND user_id = ?");
$stmt->execute([$decision_id, $_SESSION['user_id']]);
$my_vote = $stmt->fetchColumn();

$token = generate_csrf_token();
?>

<div class="flex flex-col gap-10 pb-12">
    <!-- Header Votación -->
    <div class="text-center">
        <h2 class="text-3xl font-black text-gray-900 dark:text-white"><?= htmlspecialchars($decision['title']) ?></h2>
        <p class="text-gray-500 dark:text-gray-400 mt-2">
            Votación final ponderada
            <?php if ($decision['estimated_cost'] > 0): ?>
                • <span class="text-brand-500 font-bold">💰 <?= number_format($decision['estimated_cost'], 2) ?>€</span>
            <?php endif; ?>
        </p>
    </div>

    <?php if ($decision['status'] === 'COMPLETED'): 
        // 1. Obtener conteo complejo: Votos + Reacciones (ALT, PRO, CON)
        $stmt = $pdo->prepare("
            SELECT 
                alt.id,
                alt.content,
                COALESCE(vote_sum.total_weight, 0) as base_weight,
                COALESCE(alt_reactions.score, 0) as alt_score,
                COALESCE(children_reactions.pro_score, 0) as pro_score,
                COALESCE(children_reactions.con_score, 0) as con_score
            FROM arguments alt
            LEFT JOIN (
                SELECT selected_alternative_id, SUM(weight) as total_weight
                FROM final_votes
                GROUP BY selected_alternative_id
            ) vote_sum ON alt.id = vote_sum.selected_alternative_id
            LEFT JOIN (
                SELECT r.argument_id, 
                       SUM(CASE WHEN r.reaction_type IN ('LIKE', 'LOVE', 'LAUGH') THEN u.vote_weight 
                                WHEN r.reaction_type = 'DISAGREE' THEN -u.vote_weight ELSE 0 END) as score
                FROM reactions r
                JOIN users u ON r.user_id = u.id
                GROUP BY r.argument_id
            ) alt_reactions ON alt.id = alt_reactions.argument_id
            LEFT JOIN (
                SELECT a.parent_id,
                       SUM(CASE WHEN a.type = 'PRO' THEN (CASE WHEN r.reaction_type IN ('LIKE', 'LOVE', 'LAUGH') THEN u.vote_weight WHEN r.reaction_type = 'DISAGREE' THEN -u.vote_weight ELSE 0 END) ELSE 0 END) as pro_score,
                       SUM(CASE WHEN a.type = 'CON' THEN (CASE WHEN r.reaction_type IN ('LIKE', 'LOVE', 'LAUGH') THEN u.vote_weight WHEN r.reaction_type = 'DISAGREE' THEN -u.vote_weight ELSE 0 END) ELSE 0 END) as con_score
                FROM arguments a
                JOIN reactions r ON a.id = r.argument_id
                JOIN users u ON r.user_id = u.id
                WHERE a.type IN ('PRO', 'CON')
                GROUP BY a.parent_id
            ) children_reactions ON alt.id = children_reactions.parent_id
            WHERE alt.type = 'ALT' AND alt.decision_id = ?
        ");
        $stmt->execute([$decision_id]);
        $raw_results = $stmt->fetchAll();

        // Calcular totales finales en PHP
        $results = [];
        foreach ($raw_results as $row) {
            $total = $row['base_weight'] + $row['alt_score'] + $row['pro_score'] - $row['con_score'];
            $results[] = [
                'id' => $row['id'],
                'content' => $row['content'],
                'total_weight' => max(0, $total), // No permitir pesos negativos totales
                'base_weight' => $row['base_weight'],
                'reaction_score' => $row['alt_score'] + $row['pro_score'] - $row['con_score']
            ];
        }

        // Ordenar por base_weight (primario) y reaction_score (secundario en caso de empate)
        usort($results, function($a, $b) {
            if ($b['base_weight'] != $a['base_weight']) {
                return $b['base_weight'] <=> $a['base_weight'];
            }
            return $b['reaction_score'] <=> $a['reaction_score'];
        });

        $total_all_votes = array_sum(array_column($results, 'base_weight'));
        $winner = $results[0] ?? null;
        $is_tie_breaker = count($results) > 1 && $results[0]['base_weight'] == $results[1]['base_weight'];
    ?>
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

        <!-- RESULTADOS FINALES -->
        <div class="grid gap-8">
            <!-- Tarjeta de Ganador -->
            <?php if ($winner): ?>
                <div class="bg-gradient-to-br from-brand-500 to-dark-accent p-8 rounded-3xl text-white text-center shadow-2xl relative overflow-hidden">
                    <div class="relative z-10">
                        <span class="px-4 py-1 bg-white/20 backdrop-blur-md rounded-full text-[10px] font-black uppercase tracking-widest mb-4 inline-block">
                            <?= $is_tie_breaker ? '🏆 Ganador por Desempate' : '🏆 Opción Ganadora' ?>
                        </span>
                        <h3 class="text-4xl font-black mb-2"><?= htmlspecialchars($winner['content']) ?></h3>
                        <p class="text-white/80 font-bold">
                            <?php if ($total_all_votes > 0): ?>
                                Con <?= $winner['base_weight'] ?> votos de <?= $total_all_votes ?> totales
                            <?php else: ?>
                                Decisión tomada por consenso de reacciones
                            <?php endif; ?>
                        </p>
                        <?php if ($is_tie_breaker): ?>
                            <p class="text-[10px] mt-2 opacity-80 uppercase font-black tracking-tighter">
                                Desempatado por un balance de <?= $winner['reaction_score'] ?> puntos en el debate
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Gráfico de Pastel (Votos Reales) -->
            <div class="bg-white dark:bg-dark-800 p-8 rounded-3xl shadow-xl border border-gray-100 dark:border-dark-700">
                <h3 class="text-xl font-bold mb-8 text-center">Distribución de Votos</h3>
                <div class="max-w-xs mx-auto">
                    <canvas id="resultsChart"></canvas>
                </div>
            </div>

            <div class="grid gap-4">
                <?php foreach ($results as $res): ?>
                    <div class="flex flex-col p-4 bg-white dark:bg-dark-800 rounded-2xl border <?= ($winner['id'] == $res['id']) ? 'border-brand-500' : 'border-gray-100 dark:border-dark-700' ?>">
                        <div class="flex items-center justify-between mb-2">
                            <span class="font-bold text-sm"><?= htmlspecialchars($res['content']) ?></span>
                            <span class="text-xs font-black text-brand-500"><?= $res['base_weight'] ?> <span class="text-[8px] text-gray-400">Votos</span></span>
                        </div>
                        <div class="flex items-center gap-4">
                            <div class="flex-1 h-2 bg-gray-100 dark:bg-dark-900 rounded-full overflow-hidden">
                                <div class="h-full bg-brand-500" style="width: <?= $total_all_votes > 0 ? ($res['base_weight'] / $total_all_votes) * 100 : 0 ?>%"></div>
                            </div>
                            <div class="flex items-center gap-2 px-3 py-1 bg-purple-50 dark:bg-purple-900/20 rounded-lg">
                                <span class="text-[9px] font-black text-purple-400 uppercase tracking-tighter">Debate: <?= ($res['reaction_score'] >= 0 ? '+' : '') . $res['reaction_score'] ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <a href="decision.php?id=<?= $decision_id ?>" class="text-center py-4 bg-gray-100 dark:bg-dark-700 text-gray-500 font-bold rounded-2xl hover:bg-gray-200 transition-colors mt-4">
                Volver al debate (Historial)
            </a>
        </div>

        <script>
            const ctx = document.getElementById('resultsChart').getContext('2d');
            const data = {
                labels: <?= json_encode(array_column($results, 'content')) ?>,
                datasets: [{
                    data: <?= json_encode(array_column($results, 'base_weight')) ?>,
                    backgroundColor: [
                        '#f97316', '#a855f7', '#3b82f6', '#10b981', '#f59e0b', '#ef4444'
                    ],
                    borderWidth: 0,
                    hoverOffset: 10
                }]
            };
            new Chart(ctx, {
                type: 'doughnut',
                data: data,
                options: {
                    cutout: '70%',
                    plugins: {
                        legend: { display: false }
                    }
                }
            });
        </script>

    <?php elseif ($my_vote): ?>
        <!-- Estado: Ya votó pero sigue abierto -->
        <div class="flex flex-col items-center justify-center py-16 text-center bg-white dark:bg-dark-800 rounded-3xl border border-emerald-100 dark:border-emerald-900/30 shadow-xl">
            <span class="text-8xl mb-6 animate-bounce">⏳</span>
            <h3 class="text-2xl font-bold text-emerald-600 dark:text-emerald-400">Voto registrado</h3>
            <p class="text-gray-500 dark:text-gray-400 mt-4 max-w-sm px-8 text-lg">
                Estamos esperando a que el resto de la familia termine de votar para mostrar los resultados.
            </p>
            <div class="mt-8 p-4 bg-gray-50 dark:bg-dark-900 rounded-2xl border border-gray-100 dark:border-dark-700">
                <p class="text-[10px] font-black uppercase text-gray-400 tracking-widest">Tu Peso de Voto Aplicado</p>
                <span class="text-3xl font-black text-brand-500">x<?= $_SESSION['vote_weight'] ?></span>
            </div>
            <a href="dashboard.php" class="mt-10 px-8 py-3 bg-brand-500 text-white font-bold rounded-2xl shadow-lg">Ir al Panel</a>
        </div>
    <?php else: ?>
        <!-- Formulario de Voto -->
        <form action="../actions/vote_action.php" method="POST" class="grid gap-6">
            <input type="hidden" name="csrf_token" value="<?= $token ?>">
            <input type="hidden" name="decision_id" value="<?= $decision_id ?>">
            
            <h3 class="text-xs font-bold uppercase tracking-widest text-gray-400 ml-1">Selecciona una opción</h3>
            
            <div class="grid gap-4">
                <?php foreach ($alternatives as $alt): ?>
                    <label class="block cursor-pointer group">
                        <input type="radio" name="argument_id" value="<?= $alt['id'] ?>" class="hidden peer" required>
                        <div class="p-6 bg-white dark:bg-dark-800 rounded-3xl border-2 border-gray-100 dark:border-dark-700 peer-checked:border-brand-500 peer-checked:bg-brand-50 dark:peer-checked:bg-brand-900/10 transition-all hover:shadow-lg flex items-center gap-4">
                            <div class="w-10 h-10 rounded-full border-2 border-gray-200 dark:border-dark-600 flex items-center justify-center peer-checked:bg-brand-500 peer-checked:border-brand-500 transition-all">
                                <div class="w-3 h-3 rounded-full bg-white opacity-0 peer-checked:opacity-100"></div>
                            </div>
                            <span class="text-lg font-bold text-gray-700 dark:text-gray-200 group-hover:text-brand-600 transition-colors">
                                <?= htmlspecialchars($alt['content']) ?>
                            </span>
                        </div>
                    </label>
                <?php endforeach; ?>
            </div>

            <button type="submit" class="mt-4 w-full py-5 bg-brand-500 hover:bg-brand-600 text-white text-xl font-black rounded-3xl shadow-xl shadow-brand-500/30 transition-all active:scale-95">
                Confirmar Voto <?= $_SESSION['vote_weight'] > 0 ? 'x' . $_SESSION['vote_weight'] : '(Sin Peso)' ?> 🚀
            </button>
        </form>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
