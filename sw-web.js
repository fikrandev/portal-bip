/**
 * Portal BIP Web Push Service Worker (Portal Web: Laptop, Tablet, iPad)
 * Zero fetch caching so dynamic PHP sessions/HTML never go stale.
 */
self.addEventListener('install', (event) => {
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(self.clients.claim());
});

// Helper IndexedDB agar status push terkirim diketahui halaman web/PWA saat aplikasi dibuka kembali
function recordPushDeliveryInDb(key) {
  if (!key || typeof indexedDB === 'undefined') return Promise.resolve();
  return new Promise((resolve) => {
    try {
      const req = indexedDB.open('bip_push_delivery_db', 1);
      req.onupgradeneeded = (e) => {
        const db = e.target.result;
        if (!db.objectStoreNames.contains('delivered')) {
          db.createObjectStore('delivered', { keyPath: 'key' });
        }
      };
      req.onsuccess = (e) => {
        try {
          const db = e.target.result;
          const tx = db.transaction('delivered', 'readwrite');
          tx.objectStore('delivered').put({ key: String(key), ts: Date.now() });
          tx.oncomplete = () => { db.close(); resolve(); };
          tx.onerror = () => { db.close(); resolve(); };
        } catch (err) {
          resolve();
        }
      };
      req.onerror = () => resolve();
    } catch (err) {
      resolve();
    }
  });
}

self.addEventListener('push', (event) => {
  const defaultIcon = new URL('/public/images/pwa/icon-192.png', self.location.origin).href;
  const defaultBadge = new URL('/public/images/pwa/badge-96.png', self.location.origin).href;
  let payload = {
    title: 'Portal BIP',
    body: 'Anda memiliki notifikasi baru.',
    url: '/dashboard',
    tag: 'pusat-notif-web',
    notif_id: 0,
    sent_at: '',
    pakai_suara: true,
    icon: defaultIcon,
    badge: defaultBadge
  };

  if (event.data) {
    try {
      const parsed = event.data.json();
      if (parsed && typeof parsed === 'object') {
        payload = Object.assign(payload, parsed);
      }
    } catch (e) {
      const txt = event.data.text();
      if (txt) payload.body = txt;
    }
  }

  const notifId = Number(payload.notif_id || 0);
  const sentAt = String(payload.sent_at || '');
  const seenKey = notifId > 0 ? (String(notifId) + '_' + sentAt) : String(payload.tag || 'pusat-notif-web');

  const isSilent = (payload.pakai_suara === false || payload.pakai_suara === 0 || payload.pakai_suara === '0');
  const uniqueTag = payload.tag
    ? (sentAt ? `${payload.tag}-${sentAt}` : `${payload.tag}-${Date.now()}`)
    : ('pusat-notif-web-' + Date.now());
  const options = {
    body: payload.body,
    icon: payload.icon || defaultIcon,
    badge: payload.badge || defaultBadge,
    tag: uniqueTag,
    timestamp: Date.now(),
    data: {
      url: payload.url || '/dashboard',
      notif_id: notifId,
      sent_at: sentAt,
      platform: 'web'
    }
  };
  // Hilangkan properti `silent` saat berbunyi agar iOS/Safari tidak membisukan nada notifikasi sistem
  if (isSilent) {
    options.silent = true;
  } else {
    options.renotify = true;
    options.vibrate = [200, 100, 200];
  }

  const pushMsg = {
    type: 'BIP_PUSH_RECEIVED',
    notif_id: notifId,
    sent_at: sentAt,
    seen_key: seenKey,
    tag: options.tag,
    pakai_suara: !isSilent
  };

  try {
    if (typeof BroadcastChannel !== 'undefined') {
      const bc = new BroadcastChannel('bip_notif_push');
      bc.postMessage(pushMsg);
      bc.close();
    }
  } catch (err) {}

  event.waitUntil(
    Promise.all([
      self.registration.showNotification(payload.title || 'Portal BIP', options).catch(() =>
        self.registration.showNotification(payload.title || 'Portal BIP', {
          body: payload.body || 'Anda memiliki pemberitahuan baru.',
          tag: uniqueTag,
          data: options.data
        })
      ),
      notifId > 0 ? recordPushDeliveryInDb(seenKey) : Promise.resolve(),
      self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clients) => {
        clients.forEach((client) => {
          try {
            client.postMessage(pushMsg);
          } catch (err) {}
        });
      }).catch(() => {})
    ])
  );
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const data = (event.notification && event.notification.data) ? event.notification.data : {};
  const rawUrl = data.url || '/dashboard';
  const notifId = Number(data.notif_id || 0);
  const platform = data.platform || 'web';
  const targetUrl = new URL(rawUrl, self.location.origin).href;

  const clickTrackPromise = notifId > 0
    ? fetch(new URL('/api/notifikasi/click', self.location.origin).href, {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify({ notifikasi_id: notifId, platform: platform })
      }).catch(() => {})
    : Promise.resolve();

  const navPromise = self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
    for (const client of clientList) {
      if (client.url && client.url.startsWith(self.location.origin) && 'focus' in client) {
        return client.focus().then((focused) => {
          if (focused && 'navigate' in focused) {
            return focused.navigate(targetUrl).catch(() => focused);
          }
          return focused;
        });
      }
    }
    if (self.clients.openWindow) {
      return self.clients.openWindow(targetUrl);
    }
    return null;
  });

  event.waitUntil(Promise.all([clickTrackPromise, navPromise]));
});

self.addEventListener('message', (event) => {
  if (event.data && event.data.action === 'SKIP_WAITING') {
    self.skipWaiting();
  }
});

// Auto-renew subscription jika browser memutar/memperbarui token Web Push di background
self.addEventListener('pushsubscriptionchange', (event) => {
  event.waitUntil(
    (async () => {
      try {
        const subOpts = (event.oldSubscription && event.oldSubscription.options)
          ? event.oldSubscription.options
          : { userVisibleOnly: true };
        const newSub = await self.registration.pushManager.subscribe(subOpts);
        if (!newSub) return;
        await fetch(new URL('/api/notifikasi/push/subscribe', self.location.origin).href, {
          method: 'POST',
          credentials: 'include',
          headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
          body: JSON.stringify(newSub.toJSON())
        });
      } catch (err) {}
    })()
  );
});
