const CACHE_NAME = 'garagon-sigop-pwa-v3';
const OFFLINE_URL = './offline.html';
const ASSETS_TO_CACHE = [
    './views/admin/login.php',
    './offline.html',
    './manifest.json',
    './assets/js/pwa.js',
    './assets/img/pwa-icon-192.png',
    './assets/img/pwa-icon-192-maskable.png',
    './assets/img/pwa-icon-512.png',
    './assets/img/pwa-icon-maskable-512.png',
    './assets/img/logo_GG_transparente.png'
];

// Install: precaching resiliente archivo por archivo (igual que RapiOrden)
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then(async (cache) => {
            for (const url of ASSETS_TO_CACHE) {
                try {
                    const response = await fetch(url, { cache: 'no-cache' });
                    if (response && response.ok) {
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

// Fetch: Network First para GET del mismo origen (excluyendo /controllers/)
self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;

    // Nunca interceptar APIs / controladores PHP (ventas, caja, login, logout, exports)
    if (url.pathname.includes('/controllers/')) return;

    event.respondWith(
        fetch(req)
            .then((networkResponse) => {
                if (
                    networkResponse &&
                    networkResponse.status === 200 &&
                    networkResponse.type === 'basic'
                ) {
                    const copia = networkResponse.clone();
                    caches.open(CACHE_NAME).then((cache) => cache.put(req, copia)).catch(() => {});
                }
                return networkResponse;
            })
            .catch(async () => {
                const cached = await caches.match(req);
                if (cached) return cached;

                if (req.mode === 'navigate') {
                    return (
                        (await caches.match(OFFLINE_URL)) ||
                        (await caches.match('./views/admin/login.php')) ||
                        new Response('Sin conexión a Internet', {
                            status: 503,
                            headers: { 'Content-Type': 'text/plain; charset=utf-8' }
                        })
                    );
                }

                return new Response('Sin conexión a Internet', {
                    status: 503,
                    headers: { 'Content-Type': 'text/plain; charset=utf-8' }
                });
            })
    );
});
