<?php
require_once __DIR__ . '/../includes/csrf.php';
$token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="es" class="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - App Familia</title>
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
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap');
    </style>
</head>
<body class="bg-brand-50 dark:bg-dark-900 text-gray-800 dark:text-gray-100 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white dark:bg-dark-800 rounded-3xl p-8 shadow-xl border border-gray-100 dark:border-dark-700">
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-brand-500 dark:text-dark-accent mb-2">Bienvenido</h1>
            <p class="text-gray-500 dark:text-gray-400">Entra para participar en las decisiones familiares</p>
        </div>

        <?php if (isset($_GET['error'])): ?>
            <div class="bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-400 p-4 rounded-2xl mb-6 text-sm font-medium border border-red-100 dark:border-red-800">
                Usuario o contraseña incorrectos.
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['registered'])): ?>
            <div class="bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 p-4 rounded-2xl mb-6 text-sm font-medium border border-emerald-100 dark:border-emerald-800">
                Registro completado. Ya puedes iniciar sesión.
            </div>
        <?php endif; ?>

        <form action="../actions/auth_action.php?action=login" method="POST" class="space-y-6">
            <input type="hidden" name="csrf_token" value="<?= $token ?>">
            
            <div>
                <label class="block text-sm font-semibold mb-2 ml-1">Nombre de usuario</label>
                <input type="text" name="username" required 
                       class="w-full px-4 py-3 bg-gray-50 dark:bg-dark-900 border border-gray-200 dark:border-dark-700 rounded-2xl focus:outline-none focus:ring-2 focus:ring-brand-500 dark:focus:ring-dark-accent transition-all"
                       placeholder="Tu usuario">
            </div>

            <div>
                <label class="block text-sm font-semibold mb-2 ml-1">Contraseña</label>
                <input type="password" name="password" required 
                       class="w-full px-4 py-3 bg-gray-50 dark:bg-dark-900 border border-gray-200 dark:border-dark-700 rounded-2xl focus:outline-none focus:ring-2 focus:ring-brand-500 dark:focus:ring-dark-accent transition-all"
                       placeholder="••••••••">
            </div>

            <button type="submit" 
                    class="w-full px-6 py-3 bg-brand-500 hover:bg-brand-600 dark:bg-dark-accent dark:hover:bg-purple-600 text-white font-semibold rounded-full shadow-md hover:shadow-lg transition-all duration-300 active:scale-95 flex items-center justify-center gap-2">
                Iniciar Sesión
            </button>
        </form>

        <div class="mt-8 text-center text-sm">
            <span class="text-gray-500 dark:text-gray-400">¿No tienes cuenta?</span>
            <a href="register.php" class="text-brand-500 dark:text-dark-accent font-bold hover:underline ml-1">Regístrate ahora</a>
        </div>
    </div>
</body>
</html>
