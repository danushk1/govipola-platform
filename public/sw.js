const CACHE_NAME = 'govipola-static-v6';
const OFFLINE_URL = '/offline.html';

// Static assets whitelist (strictly never bid or transaction data)
const STATIC_ASSETS = [
    OFFLINE_URL,
    '/favicon.ico',
    '/apple-touch-icon.png',
    '/images/icons/apple-touch-icon-180.png',
    '/images/icons/icon-192.png',
    '/images/icons/icon-512.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return Promise.all(
                STATIC_ASSETS.map((asset) => cache.add(asset).catch(() => null))
            );
        }).then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((cacheNames) => {
            return Promise.all(
                cacheNames.map((cache) => {
                    if (cache !== CACHE_NAME) {
                        return caches.delete(cache);
                    }
                })
            );
        }).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    // Only handle GET requests
    if (request.method !== 'GET') {
        return;
    }

    // STRICT SPEC SECURITY: Never cache dynamic bidding, ledger, OTP, or admin data
    const bypassPaths = [
        '/bids',
        '/farmer',
        '/admin',
        '/points',
        '/api',
        '/otp',
        '/auth',
        '/login',
        '/register',
        '/logout',
    ];

    if (bypassPaths.some((path) => url.pathname.startsWith(path))) {
        return; // Always passthrough to live network
    }

    // Handle static build assets (/build/...)
    if (url.pathname.startsWith('/build/')) {
        event.respondWith(
            caches.match(request).then((cachedResponse) => {
                if (cachedResponse) {
                    return cachedResponse;
                }
                return fetch(request).then((networkResponse) => {
                    if (networkResponse && networkResponse.status === 200) {
                        const responseClone = networkResponse.clone();
                        caches.open(CACHE_NAME).then((cache) => {
                            cache.put(request, responseClone);
                        });
                    }
                    return networkResponse;
                });
            })
        );
        return;
    }

    // Navigation / HTML requests: network-first with offline fallback
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => {
                return caches.match(OFFLINE_URL);
            })
        );
    }
});
