<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/dal.php';
require_once __DIR__ . '/csrf.php';

$unread_count = get_unread_notifications_count();
$user_name = $_SESSION['name'] ?? 'Usuario';
$avatar = $_SESSION['avatar_icon'] ?? '👤';
?>
<!DOCTYPE html>
<html lang="es" class="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>App Familia</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="manifest" href="manifest.json">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        // PWA Service Worker Registration
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('service-worker.js')
                    .then(reg => console.log('SW Registered'))
                    .catch(err => console.log('SW Failed', err));
            });
        }
        
        tailwind.config = {
          darkMode: 'class',
          theme: {
            extend: {
              colors: {
                brand: {
                  DEFAULT: 'rgb(var(--color-brand) / <alpha-value>)',
                  50: 'rgb(var(--color-brand-50) / <alpha-value>)',
                  500: 'rgb(var(--color-brand) / <alpha-value>)',
                  600: 'rgb(var(--color-brand-dark) / <alpha-value>)',
                },
                secondary: 'rgb(var(--color-secondary) / <alpha-value>)',
                dark: { 900: '#0f172a', 800: '#1e293b', 700: '#334155' },
                status: { debating: '#f59e0b', voting: '#3b82f6', completed: '#10b981', danger: '#ef4444' }
              },
              fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] }
            }
          }
        }
    </script>
    <?php require_once __DIR__ . '/localization_script.php'; ?>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap');
    </style>
</head>
<body class="bg-brand-50 dark:bg-dark-900 text-gray-800 dark:text-gray-100 min-h-screen pb-24 md:pb-8 transition-colors duration-300">
    
    <!-- Navbar Superior -->
    <nav class="sticky top-0 z-40 bg-white/80 dark:bg-dark-800/80 backdrop-blur-md border-b border-gray-100 dark:border-dark-700">
        <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <a href="dashboard.php" class="text-xl font-black tracking-tight text-brand-500 dark:text-dark-accent">
                    FAMILIA<span class="text-gray-400 font-light">APP</span>
                </a>
            </div>

            <div class="flex items-center gap-3">
                <!-- Theme Toggle -->
                <button id="theme-toggle" class="p-2 rounded-xl hover:bg-gray-100 dark:hover:bg-dark-700 transition-colors">
                    <span class="dark:hidden">🌙</span>
                    <span class="hidden dark:inline">☀️</span>
                </button>

                <!-- Panel de Admin (Solo si es ADMIN) -->
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'ADMIN'): ?>
                    <a href="admin.php" title="Administración" class="p-2 rounded-xl hover:bg-gray-100 dark:hover:bg-dark-700 transition-colors">
                        🛡️
                    </a>
                <?php endif; ?>

                <!-- Delegación de Voto -->
                <a href="delegation.php" title="Delegación de Voto" class="p-2 rounded-xl hover:bg-gray-100 dark:hover:bg-dark-700 transition-colors">
                    🤝
                </a>

                <!-- Campana Notificaciones -->
                <a href="notifications.php" class="relative p-2 rounded-xl hover:bg-gray-100 dark:hover:bg-dark-700 transition-colors">
                    🔔
                    <?php if ($unread_count > 0): ?>
                        <span class="absolute top-2 right-2 w-2 h-2 bg-red-500 rounded-full border-2 border-white dark:border-dark-800"></span>
                    <?php endif; ?>
                </a>

                <!-- Avatar/Perfil -->
                <div class="flex items-center gap-2 pl-2 border-l border-gray-100 dark:border-dark-700">
                    <a href="profile.php" class="flex items-center gap-2 hover:opacity-80 transition-opacity">
                        <div class="w-8 h-8 rounded-full bg-brand-100 dark:bg-dark-accent/20 flex items-center justify-center text-lg">
                            <?= $avatar ?>
                        </div>
                        <span class="hidden sm:inline text-sm font-bold"><?= htmlspecialchars($user_name) ?></span>
                    </a>
                    
                    <!-- Botón Cerrar Sesión -->
                    <a href="../actions/logout_action.php" title="Cerrar Sesión" 
                       class="ml-2 p-2 text-gray-400 hover:text-red-500 transition-colors">
                        <span class="text-2xl">⏻</span>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Contenedor Principal -->
    <main class="max-w-6xl mx-auto px-4 sm:px-6 pt-6">
