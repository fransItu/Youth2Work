/* Youth2Work progressive web app service worker.
 * Never cache authenticated HTML, API responses, POST requests, or user documents.
 */
'use strict';
const CACHE_VERSION = 'youth2work-static-v2';
const APP_SHELL = [
  './offline.html',
  './assets/style.css',
  './manifest.webmanifest',
  './assets/icons/icon-192.png',
  './assets/icons/icon-512.png',
  './assets/icons/icon-maskable-512.png'
];

self.addEventListener('install', event => {
  event.waitUntil(caches.open(CACHE_VERSION).then(cache => cache.addAll(APP_SHELL)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', event => {
  event.waitUntil(caches.keys().then(keys => Promise.all(keys.filter(key => key.startsWith('youth2work-') && key !== CACHE_VERSION).map(key => caches.delete(key)))).then(() => self.clients.claim()));
});

self.addEventListener('fetch', event => {
  const request = event.request;
  if (request.method !== 'GET') return;
  const url = new URL(request.url);
  if (url.origin !== self.location.origin) return;

  // Cache only known static app-shell assets. Do not cache dynamic PHP pages,
  // account dashboards, login responses, uploaded CVs, or query-string routes.
  const isStatic = url.pathname.endsWith('/assets/style.css') ||
    url.pathname.endsWith('/manifest.webmanifest') ||
    /\/assets\/icons\/icon-(192|512|maskable-512)\.png$/.test(url.pathname) ||
    url.pathname.endsWith('/offline.html');

  if (isStatic) {
    event.respondWith(caches.match(request).then(cached => cached || fetch(request).then(response => {
      if (response && response.ok) {
        const copy = response.clone();
        caches.open(CACHE_VERSION).then(cache => cache.put(request, copy));
      }
      return response;
    })));
    return;
  }

  if (request.mode === 'navigate') {
    event.respondWith(fetch(request).catch(() => caches.match('./offline.html').then(response => response || new Response('You are offline. Reconnect to use Youth2Work.', { status: 503, headers: { 'Content-Type': 'text/plain; charset=utf-8' } }))));
  }
});

self.addEventListener('message', event => {
  if (event.data && event.data.type === 'SKIP_WAITING') self.skipWaiting();
});
