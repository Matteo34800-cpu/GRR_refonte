// Rien n'est gardé hors connexion : un planning périmé ferait réserver un créneau déjà pris.
self.addEventListener('install', (event) => {
    event.waitUntil(self.skipWaiting());
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'GET' || event.request.mode !== 'navigate') {
        return;
    }

    event.respondWith(
        fetch(event.request).catch(() => new Response(
            'GRR nécessite une connexion réseau pour afficher les réservations.',
            {
                status: 503,
                headers: { 'Content-Type': 'text/plain; charset=utf-8' },
            },
        )),
    );
});
