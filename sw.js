/**
 * THE GRAND ANTIGRAVITY RESORT - PWA Service Worker
 */
const CACHE_NAME = 'antigravity-resort-v1';
const ASSETS_TO_CACHE = [
    'assets/css/style.css',
    'assets/css/responsive.css',
    'assets/js/script.js',
    'assets/js/theme.js',
    'assets/js/translation.js',
    'assets/js/currency.js',
    'assets/js/wishlist.js',
    'assets/js/chat.js'
];

self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(CACHE_NAME).then(cache => {
            return cache.addAll(ASSETS_TO_CACHE);
        })
    );
});

self.addEventListener('activate', event => {
    // Clear old service worker caches
    event.waitUntil(
        caches.keys().then(cacheNames => {
            return Promise.all(
                cacheNames.map(cacheName => {
                    if (cacheName !== CACHE_NAME) {
                        return caches.delete(cacheName);
                    }
                })
            );
        })
    );
});

self.addEventListener('fetch', event => {
    // Only intercept GET requests
    if (event.request.method !== 'GET') {
        return;
    }

    const url = new URL(event.request.url);
    const pathname = url.pathname;

    // Define regex for static files
    const staticExtensionRegex = /\.(css|js|png|jpg|jpeg|gif|webp|svg|ico|woff|woff2|ttf|otf|eot|json)$/i;
    // Do not cache PHP scripts or pages. Only cache static visual/functional assets.
    const isStaticAsset = staticExtensionRegex.test(pathname) && !pathname.endsWith('.php');

    if (isStaticAsset) {
        // Cache-first strategy for static assets
        event.respondWith(
            caches.match(event.request).then(cachedResponse => {
                if (cachedResponse) {
                    return cachedResponse;
                }
                return fetch(event.request).then(response => {
                    // Cache newly requested resources if valid
                    if (response && response.status === 200) {
                        const responseClone = response.clone();
                        caches.open(CACHE_NAME).then(cache => {
                            cache.put(event.request, responseClone);
                        });
                    }
                    return response;
                }).catch(() => {
                    // Fail silently for static assets
                });
            })
        );
    } else {
        // Network-first strategy for dynamic pages/APIs
        // Never cache PHP pages, authenticated content, booking requests, or admin forms.
        event.respondWith(
            fetch(event.request).catch(() => {
                // Return a friendly message when network is unavailable for dynamic requests
                return new Response(
                    `<!DOCTYPE html>
                    <html lang="en">
                    <head>
                        <meta charset="UTF-8">
                        <title>Offline - The Grand Antigravity Resort</title>
                        <style>
                            body { font-family: sans-serif; text-align: center; padding: 50px; background-color: #051611; color: #fff; }
                            h1 { color: #e2f784; }
                        </style>
                    </head>
                    <body>
                        <h1>You are Offline</h1>
                        <p>Booking operations and real-time updates are unavailable offline. Please check your internet connection.</p>
                    </body>
                    </html>`,
                    {
                        headers: { 'Content-Type': 'text/html' }
                    }
                );
            })
        );
    }
});
