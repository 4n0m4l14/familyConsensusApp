<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$status = $_SESSION['membership_status'] ?? 'PENDING';
$family_id = $_SESSION['family_id'] ?? null;

// Si ya está aprobado, al dashboard
if ($family_id && $status === 'APPROVED') {
    header('Location: dashboard.php');
    exit();
}

$token = generate_csrf_token();

// Obtener familias disponibles para unirse
$stmt = $pdo->query("SELECT * FROM families ORDER BY name ASC");
$families = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es" class="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Onboarding - App Familia</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
          darkMode: 'class',
          theme: {
            extend: {
              colors: {
                brand: { 50: '#fff7ed', 100: '#ffedd5', 500: '#f97316', 600: '#ea580c' },
                dark: { 900: '#0f172a', 800: '#1e293b', 700: '#334155', accent: '#a855f7' },
                status: { debating: '#f59e0b', voting: '#3b82f6', completed: '#10b981', danger: '#ef4444' }
              },
              fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] }
            }
          }
        }
    </script>
    <?php require_once __DIR__ . '/../includes/localization_script.php'; ?>
</head>
<body class="bg-brand-50 dark:bg-dark-900 text-gray-800 dark:text-gray-100 min-h-screen">
    <div class="max-w-4xl mx-auto px-4 py-12">
        
        <?php if ($status === 'PENDING' && $family_id !== null): ?>
            <!-- ESTADO B: Esperando aprobación -->
            <div class="flex flex-col items-center justify-center py-16 text-center">
                <span class="text-8xl mb-6 grayscale opacity-80">⏳</span>
                <h1 class="text-3xl font-bold mb-4">Solicitud Enviada</h1>
                <p class="text-gray-500 dark:text-gray-400 max-w-md mx-auto text-lg">
                    Has solicitado unirte a la familia. Un administrador debe aprobar tu acceso para que puedas participar.
                </p>
                <div class="mt-8">
                    <a href="../actions/logout_action.php" class="text-brand-500 font-semibold hover:underline">Cerrar Sesión</a>
                </div>
            </div>

        <?php elseif ($status === 'REJECTED'): ?>
            <!-- ESTADO C: Acceso denegado -->
            <div class="flex flex-col items-center justify-center py-16 text-center">
                <span class="text-8xl mb-6">🚫</span>
                <h1 class="text-3xl font-bold mb-4 text-red-500">Acceso Denegado</h1>
                <p class="text-gray-500 dark:text-gray-400 max-w-md mx-auto text-lg">
                    Tu solicitud para unirte a esta familia ha sido rechazada por el administrador.
                </p>
                <div class="mt-8 flex gap-4">
                    <form action="../actions/family_action.php?action=reset_onboarding" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= $token ?>">
                        <button type="submit" class="px-6 py-3 bg-brand-500 text-white font-bold rounded-2xl shadow-lg hover:bg-brand-600 transition-all">
                            Probar con otra familia
                        </button>
                    </form>
                    <a href="../actions/logout_action.php" class="px-6 py-3 bg-gray-200 dark:bg-dark-700 text-gray-700 dark:text-gray-300 font-bold rounded-2xl">
                        Cerrar Sesión
                    </a>
                </div>
            </div>

        <?php else: ?>
            <!-- ESTADO A: Sin familia -->
            <div class="text-center mb-12">
                <h1 class="text-4xl font-extrabold text-gray-900 dark:text-white mb-4">¡Hola, <?= htmlspecialchars($_SESSION['username']) ?>!</h1>
                <p class="text-xl text-gray-500 dark:text-gray-400">Para empezar, necesitas formar parte de una familia.</p>
            </div>

            <div class="grid md:grid-cols-2 gap-8">
                <!-- Crear Familia -->
                <div class="bg-white dark:bg-dark-800 rounded-3xl p-8 shadow-xl border border-gray-100 dark:border-dark-700">
                    <div class="text-brand-500 mb-6 text-5xl">🏠</div>
                    <h2 class="text-2xl font-bold mb-4">Crear una nueva familia</h2>
                    <p class="text-gray-500 dark:text-gray-400 mb-8">Serás el administrador y podrás invitar a otros miembros.</p>
                    
                    <form action="../actions/family_action.php?action=create" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= $token ?>">
                        <div class="mb-6">
                            <input type="text" name="family_name" required 
                                   class="w-full px-4 py-3 bg-gray-50 dark:bg-dark-900 border border-gray-200 dark:border-dark-700 rounded-2xl focus:outline-none focus:ring-2 focus:ring-brand-500 dark:focus:ring-dark-accent"
                                   placeholder="Nombre de tu familia">
                        </div>
                        <button type="submit" class="w-full px-6 py-4 bg-brand-500 hover:bg-brand-600 text-white font-bold rounded-2xl shadow-lg transition-all active:scale-95">
                            Crear Familia
                        </button>
                    </form>
                </div>

                <!-- Unirse a Familia -->
                <div class="bg-white dark:bg-dark-800 rounded-3xl p-8 shadow-xl border border-gray-100 dark:border-dark-700">
                    <div class="text-brand-500 mb-6 text-5xl">🤝</div>
                    <h2 class="text-2xl font-bold mb-4">Unirse a una familia</h2>
                    <p class="text-gray-500 dark:text-gray-400 mb-8">Selecciona una familia existente para enviar una solicitud.</p>
                    
                    <form action="../actions/family_action.php?action=join" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= $token ?>">
                        <div class="mb-6">
                            <select name="family_id" required 
                                    class="w-full px-4 py-3 bg-gray-50 dark:bg-dark-900 border border-gray-200 dark:border-dark-700 rounded-2xl focus:outline-none focus:ring-2 focus:ring-brand-500 dark:focus:ring-dark-accent appearance-none">
                                <option value="">Seleccionar familia...</option>
                                <?php foreach ($families as $family): ?>
                                    <option value="<?= $family['id'] ?>"><?= htmlspecialchars($family['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="w-full px-6 py-4 bg-dark-700 hover:bg-dark-600 text-white font-bold rounded-2xl shadow-lg transition-all active:scale-95">
                            Solicitar Acceso
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

    </div>
</body>
</html>
