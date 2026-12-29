/**
 * App Familia - Global Logic
 */

/**
 * Gestión de Modo Oscuro
 */
function initDarkMode() {
    const themeToggle = document.getElementById('theme-toggle');
    if (!themeToggle) return;

    // Aplicar preferencia guardada o del sistema
    if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
        document.documentElement.classList.add('dark');
    } else {
        document.documentElement.classList.remove('dark');
    }

    themeToggle.addEventListener('click', () => {
        if (document.documentElement.classList.contains('dark')) {
            document.documentElement.classList.remove('dark');
            localStorage.theme = 'light';
        } else {
            document.documentElement.classList.add('dark');
            localStorage.theme = 'dark';
        }
    });
}

/**
 * Muestra una notificación Toast
 */
function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    const bgClass = type === 'success' ? 'bg-emerald-500' : (type === 'error' ? 'bg-red-500' : 'bg-brand-500');
    
    toast.className = `fixed top-5 right-5 z-50 px-6 py-3 rounded-xl shadow-xl font-medium text-white transform transition-all duration-300 translate-y-[-100px] opacity-0 ${bgClass}`;
    toast.textContent = message;
    
    document.body.appendChild(toast);
    
    // Animación entrada
    setTimeout(() => {
        toast.classList.remove('translate-y-[-100px]', 'opacity-0');
        toast.classList.add('translate-y-0', 'opacity-100');
    }, 10);
    
    // Auto-eliminar
    setTimeout(() => {
        toast.classList.remove('translate-y-0', 'opacity-100');
        toast.classList.add('translate-y-[-100px]', 'opacity-0');
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

/**
 * Polling de Notificaciones
 */
function startNotificationPolling() {
    setInterval(async () => {
        try {
            const response = await fetch('../actions/check_notifications.php');
            const data = await response.json();
            
            const badge = document.querySelector('.relative.p-2 .absolute');
            if (data.unread_count > 0) {
                if (!badge) {
                    const parent = document.querySelector('.relative.p-2');
                    if (parent) {
                        const newBadge = document.createElement('span');
                        newBadge.className = 'absolute top-2 right-2 w-2 h-2 bg-red-500 rounded-full border-2 border-white dark:border-dark-800';
                        parent.appendChild(newBadge);
                    }
                }
            } else if (badge) {
                badge.remove();
            }
        } catch (err) {
            console.error("Error polling notifications:", err);
        }
    }, 60000);
}

/**
 * Gestión de Notificaciones Push
 */
async function initPushNotifications() {
    if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
        console.log("Push no soportado en este navegador");
        return;
    }

    try {
        const registration = await navigator.serviceWorker.ready;
        
        // Comprobar si ya existe suscripción
        let subscription = await registration.pushManager.getSubscription();
        
        // Si no hay suscripción, pedir permiso al hacer click en algún sitio o al cargar
        // Para este MVP, lo pedimos al cargar si el usuario no ha denegado
        if (!subscription && Notification.permission !== 'denied') {
            try {
                // Clave pública VAPID (Placeholder - Debe coincidir con la del servidor)
                const publicKey = 'BC9H8x6_y_Kq8uN8Lq6P3Z4Y6vG_G7J5K9p3H_Lq6P3Z4Y6vG_G7J5K9p3H_Lq6P3Z'; 
                const convertedKey = urlBase64ToUint8Array(publicKey);

                subscription = await registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: convertedKey
                });
                
                await fetch('../actions/push_action.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(subscription)
                });
                console.log("Suscrito a Push con éxito");
            } catch (e) {
                console.log("El usuario rechazó las notificaciones o error:", e);
            }
        }
    } catch (err) {
        console.error("Error inicializando push:", err);
    }
}

function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - base64String.length % 4) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);
    for (let i = 0; i < rawData.length; ++i) {
        outputArray[i] = rawData.charCodeAt(i);
    }
    return outputArray;
}

document.addEventListener('DOMContentLoaded', () => {
    initDarkMode();
    startNotificationPolling();
    initPushNotifications();
});
