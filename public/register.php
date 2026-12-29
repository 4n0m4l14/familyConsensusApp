<?php
require_once __DIR__ . '/../includes/csrf.php';
$token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="es" class="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - App Familia</title>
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
            <h1 class="text-3xl font-bold text-brand-500 dark:text-dark-accent mb-2">Crear Cuenta</h1>
            <p class="text-gray-500 dark:text-gray-400">Únete a tu familia y empieza a decidir</p>
        </div>

        <form action="../actions/auth_action.php?action=register" method="POST" class="space-y-5" onsubmit="return validatePasswords()">
            <input type="hidden" name="csrf_token" value="<?= $token ?>">
            
            <?php if (isset($_GET['error']) && $_GET['error'] === 'passwords_dont_match'): ?>
                <div class="p-4 mb-4 text-sm text-red-800 rounded-2xl bg-red-50 dark:bg-red-900/30 dark:text-red-400 font-bold border border-red-100 dark:border-red-800">
                    ⚠️ Las contraseñas no coinciden. Por favor, revísalas.
                </div>
            <?php elseif (isset($_GET['error']) && $_GET['error'] === 'user_exists'): ?>
                <div class="p-4 mb-4 text-sm text-red-800 rounded-2xl bg-red-50 dark:bg-red-900/30 dark:text-red-400 font-bold border border-red-100 dark:border-red-800">
                    ⚠️ El nombre de usuario o el email ya están en uso.
                </div>
            <?php endif; ?>
            
            <div>
                <label class="block text-sm font-semibold mb-2 ml-1">Nombre Completo</label>
                <input type="text" name="name" required 
                       class="w-full px-4 py-3 bg-gray-50 dark:bg-dark-900 border border-gray-200 dark:border-dark-700 rounded-2xl focus:outline-none focus:ring-2 focus:ring-brand-500 dark:focus:ring-dark-accent transition-all"
                       placeholder="Ej. Juan Pérez">
            </div>

            <div>
                <label class="block text-sm font-semibold mb-2 ml-1">Nombre de usuario</label>
                <input type="text" name="username" required 
                       class="w-full px-4 py-3 bg-gray-50 dark:bg-dark-900 border border-gray-200 dark:border-dark-700 rounded-2xl focus:outline-none focus:ring-2 focus:ring-brand-500 dark:focus:ring-dark-accent transition-all"
                       placeholder="juanperez88">
            </div>

            <div>
                <label class="block text-sm font-semibold mb-2 ml-1">Correo Electrónico</label>
                <input type="email" name="email" required 
                       class="w-full px-4 py-3 bg-gray-50 dark:bg-dark-900 border border-gray-200 dark:border-dark-700 rounded-2xl focus:outline-none focus:ring-2 focus:ring-brand-500 dark:focus:ring-dark-accent transition-all"
                       placeholder="juan@ejemplo.com">
            </div>

            <div class="relative">
                <label class="block text-sm font-semibold mb-2 ml-1">Contraseña</label>
                <div class="relative">
                    <input type="password" name="password" id="password" required 
                           class="w-full px-4 py-3 bg-gray-50 dark:bg-dark-900 border border-gray-200 dark:border-dark-700 rounded-2xl focus:outline-none focus:ring-2 focus:ring-brand-500 dark:focus:ring-dark-accent transition-all"
                           placeholder="••••••••">
                    <button type="button" onclick="togglePassword('password')" class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-brand-500 transition-colors">
                        👁️
                    </button>
                </div>
            </div>

            <div class="relative">
                <label class="block text-sm font-semibold mb-2 ml-1">Confirmar Contraseña</label>
                <div class="relative">
                    <input type="password" name="confirm_password" id="confirm_password" required 
                           class="w-full px-4 py-3 bg-gray-50 dark:bg-dark-900 border border-gray-200 dark:border-dark-700 rounded-2xl focus:outline-none focus:ring-2 focus:ring-brand-500 dark:focus:ring-dark-accent transition-all"
                           placeholder="••••••••">
                    <button type="button" onclick="togglePassword('confirm_password')" class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-brand-500 transition-colors">
                        👁️
                    </button>
                </div>
            </div>

            <button type="submit" 
                    class="w-full px-6 py-4 bg-brand-500 hover:bg-brand-600 dark:bg-dark-accent dark:hover:bg-purple-600 text-white font-black rounded-2xl shadow-lg shadow-brand-500/20 transition-all duration-300 active:scale-95 flex items-center justify-center gap-2 mt-4">
                Registrarse
            </button>
        </form>

        <script>
            function togglePassword(id) {
                const input = document.getElementById(id);
                input.type = input.type === 'password' ? 'text' : 'password';
            }

            function validatePasswords() {
                const pass = document.getElementById('password').value;
                const confirm = document.getElementById('confirm_password').value;
                if (pass !== confirm) {
                    alert('⚠️ Las contraseñas no coinciden.');
                    return false;
                }
                return true;
            }
        </script>

        <div class="mt-8 text-center text-sm">
            <span class="text-gray-500 dark:text-gray-400">¿Ya tienes cuenta?</span>
            <a href="login.php" class="text-brand-500 dark:text-dark-accent font-bold hover:underline ml-1">Inicia sesión</a>
        </div>
    </div>
</body>
</html>
