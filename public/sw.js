'use strict';
// V10: no Cache Storage, no academic content, no background submissions.
self.addEventListener('install', event => event.waitUntil(self.skipWaiting()));
self.addEventListener('activate', event => event.waitUntil(self.clients.claim()));
self.addEventListener('fetch', event => {
    const request = event.request;
    if (request.method !== 'GET' || request.mode !== 'navigate' || new URL(request.url).origin !== self.location.origin) return;
    event.respondWith(fetch(request, {cache: 'no-store'}).catch(() => new Response(
        '<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>EvaluaEdu sin conexión</title><body style="font:16px system-ui;padding:2rem;max-width:32rem;margin:auto"><h1>Sin conexión</h1><p>EvaluaEdu necesita internet para acceder a tus clases y evaluaciones. Comprueba tu conexión y vuelve a intentarlo.</p><p><a href="/">Volver al inicio</a></p></body></html>',
        {status:503,headers:{'Content-Type':'text/html; charset=utf-8','Cache-Control':'no-store'}}
    )));
});
