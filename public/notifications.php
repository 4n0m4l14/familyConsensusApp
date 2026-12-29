<?php
require_once __DIR__ . '/../includes/header.php';

$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
$stmt->execute([$_SESSION['user_id']]);
$notifications = $stmt->fetchAll();
?>

<div class="flex flex-col gap-8 pb-12">
    <div class="flex justify-between items-end">
        <div>
            <h2 class="text-3xl font-black text-gray-900 dark:text-white">Notificaciones</h2>
            <p class="text-gray-500 dark:text-gray-400">Mantente al día con tu familia</p>
        </div>
        <a href="../actions/mark_notifications_read.php" class="text-sm font-bold text-brand-500 hover:underline">Marcar todo como leído</a>
    </div>

    <div class="grid gap-4">
        <?php if (empty($notifications)): ?>
            <div class="flex flex-col items-center justify-center py-20 text-center">
                <span class="text-6xl mb-4 grayscale opacity-30">📭</span>
                <p class="text-gray-400">No tienes notificaciones por ahora</p>
            </div>
        <?php else: ?>
            <?php foreach ($notifications as $n): ?>
                <div class="relative group">
                    <a href="../actions/mark_notifications_read.php?id=<?= $n['id'] ?>&redirect=<?= urlencode($n['link'] ?: 'notifications.php') ?>" 
                       class="block bg-white dark:bg-dark-800 p-5 rounded-3xl border <?= $n['is_read'] ? 'border-gray-100 dark:border-dark-700' : 'border-brand-200 dark:border-dark-accent/30 shadow-md bg-brand-50/10' ?> transition-all hover:scale-[1.01]">
                        <div class="flex justify-between items-start mb-1 pr-8">
                            <h4 class="font-bold <?= $n['is_read'] ? 'text-gray-700 dark:text-gray-300' : 'text-gray-900 dark:text-white' ?>">
                                <?= htmlspecialchars($n['title']) ?>
                            </h4>
                            <span class="text-[10px] text-gray-400 font-bold uppercase tracking-widest"><?= date('d M, H:i', strtotime($n['created_at'])) ?></span>
                        </div>
                        <p class="text-sm text-gray-500 dark:text-gray-400"><?= htmlspecialchars($n['message']) ?></p>
                        
                        <?php if (!$n['is_read']): ?>
                            <div class="absolute left-[-4px] top-1/2 -translate-y-1/2 w-2 h-8 bg-brand-500 rounded-full shadow-lg shadow-brand-500/50"></div>
                        <?php endif; ?>
                    </a>
                    
                    <a href="../actions/delete_notification.php?id=<?= $n['id'] ?>" 
                       onclick="return confirm('¿Eliminar esta notificación?')"
                       title="Eliminar"
                       class="absolute top-4 right-4 w-8 h-8 flex items-center justify-center bg-red-50 dark:bg-red-900/20 text-red-500 rounded-xl opacity-0 group-hover:opacity-100 transition-all hover:bg-red-500 hover:text-white z-10">
                        🗑️
                    </a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
