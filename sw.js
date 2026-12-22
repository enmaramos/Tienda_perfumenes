const CACHE_NAME = 'garagon-sigop-pwa-v5';
const OFFLINE_URL = './offline.html';
const ASSETS_TO_CACHE = [
    './offline.html',
    './manifest.json',
    './assets/js/pwa.js',
    './assets/img/apple-touch-icon.png',
    './assets/img/pwa-icon-192.png',
    './assets/img/pwa-icon-192-maskable.png',
    './assets/img/pwa-icon-512.png',
    './assets/img/pwa-icon-maskable-512.png',
    './assets/img/logo_GG_transparente.png'
];

// Install: precaching resiliente archivo por archivo
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then(async (cache) => {
            for (const url of ASSETS_TO_CACHE) {
                try {
                    const response = await fetch(url, { cache: 'no-cache' });
                    if (response && response.ok && !response.redirected) {
                        await cache.put(url, response);
                    }
                } catch (err) {
                    // Continuar con los demás recursos
                }
            }
        }).then(() => self.skipWaiting())
    );
});

// Activate: limpiar cachés antiguas y tomar control inmediato
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(
                keys
                    .filter((key) => key !== CACHE_NAME)
                    .map((key) => caches.delete(key))
            )
        ).then(() => self.clients.claim())
    );
});

// Fetch: manejo compatible con iOS Safari (sin romper redirecciones PHP 302) y offline fallback
self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;

    // Nunca interceptar APIs / controladores PHP (ventas, caja, login, logout, exports)
    if (url.pathname.includes('/controllers/')) return;

    // Navegaciones PHP: siempre red primero y sin devolver respuestas "redirected" que rompen iOS Safari
    if (req.mode === 'navigate') {
        event.respondWith(
            fetch(req)
                .then((networkResponse) => {
                    if (networkResponse && networkResponse.redirected && networkResponse.url) {
                        return Response.redirect(networkResponse.url, 302);
                    }
                    return networkResponse;
                })
                .catch(async () => {
                    return (
                        (await caches.match(OFFLINE_URL)) ||
                        new Response('Sin conexión a Internet', {
                            status: 503,
                            headers: { 'Content-Type': 'text/plain; charset=utf-8' }
                        })
                    );
                })
        );
        return;
    }

    // Recursos estáticos (JS, CSS, imágenes, manifest): Network First con caché de respaldo
    event.respondWith(
        fetch(req)
            .then((networkResponse) => {
                if (
                    networkResponse &&
                    networkResponse.status === 200 &&
                    networkResponse.type === 'basic' &&
                    !networkResponse.redirected
                ) {
                    const copia = networkResponse.clone();
                    caches.open(CACHE_NAME).then((cache) => cache.put(req, copia)).catch(() => {});
                }
                return networkResponse;
            })
            .catch(async () => {
                const cached = await caches.match(req);
                if (cached) return cached;
                return new Response('Recurso no disponible sin conexión', {
                    status: 503,
                    headers: { 'Content-Type': 'text/plain; charset=utf-8' }
                });
            })
    );
});

// Clic en notificación PWA: enfocar pestaña/app abierta o abrir la ruta exacta
self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const targetPath = (event.notification && event.notification.data && event.notification.data.url)
        ? event.notification.data.url
        : './views/admin/dashboard.php';

    const targetUrl = new URL(targetPath, self.location.origin).href;

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windowClients) => {
            for (const client of windowClients) {
                if (client.url.startsWith(self.location.origin) && 'focus' in client) {
                    return client.navigate(targetUrl).then((navClient) => {
                        return (navClient || client).focus();
                    }).catch(() => client.focus());
                }
            }
            if (clients.openWindow) {
                return clients.openWindow(targetUrl);
            }
        })
    );
});
