/**
 * EhrenSache - Anwesenheitserfassung fürs Ehrenamt
 *
 * Copyright (c) 2026 Martin Maier
 *
 * Dieses Programm ist freie Software unter der GNU Affero General
 * Public License, Version 3 (AGPL-3.0). Siehe LICENSE für Details.
 */

// Service Worker der Station: nur fuer die Installierbarkeit. Kein Cache —
// der Kiosk zeigt ohne Verbindung bewusst keinen Code und nimmt keine
// Stempel an (kein Offline-Betrieb, docs/OPEN-ITEMS.md "Bewusst entschieden").

self.addEventListener('install', () => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(clients.claim());
});

self.addEventListener('fetch', (event) => {
    event.respondWith(fetch(event.request));
});
