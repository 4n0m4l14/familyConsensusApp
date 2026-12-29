const CACHE_NAME = 'familia-app-v1';
const ASSETS = [
  '/',
  '/public/css/style.css',
  '/public/js/app.js',
  'https://cdn.tailwindcss.com'
];

// Install
self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE_NAME).then(cache => cache.addAll(ASSETS))
  );
});

// Fetch (Network First)
self.addEventListener('fetch', event => {
  event.respondWith(
    fetch(event.request).catch(() => caches.match(event.request))
  );
});

// Push Notifications
self.addEventListener('push', event => {
  const data = event.data ? event.data.json() : { title: 'Familia App', body: 'Nueva notificación' };
  
  const options = {
    body: data.body,
    icon: '/public/icons/icon-192x192.png', // Ajustar si existe
    badge: '/public/icons/badge-72x72.png',
    data: {
      url: data.url || '/'
    }
  };

  event.waitUntil(
    self.registration.showNotification(data.title, options)
  );
});

// Click en notificación
self.addEventListener('notificationclick', event => {
  event.notification.close();
  event.waitUntil(
    clients.openWindow(event.notification.data.url)
  );
});
