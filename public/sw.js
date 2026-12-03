// Service worker: só mostra os avisos do dia. Não guarda dados em cache (são dados financeiros).
self.addEventListener('push', (e) => {
  const d = e.data ? e.data.json() : {};
  e.waitUntil(self.registration.showNotification(d.titulo || 'Conta Boletos', {
    body: d.texto || 'Você tem boletos para pagar hoje.',
    icon: '/assets/icone-192.png',
  }));
});

self.addEventListener('notificationclick', (e) => {
  e.notification.close();
  e.waitUntil(clients.openWindow('/'));
});
