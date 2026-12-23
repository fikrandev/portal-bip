/**
 * Portal Guru BIP - Service Worker (WebAPK & PWA Installer Engine)
 * Enables PWA offline capabilities, pre-caching, WebAPK installation compliance, and background sync.
 */

const CACHE_NAME = 'portal-bip-pwa-v24';
const STATIC_ASSETS = [
  './mobile/manifest.json',
  './manifest.json',
  './public/manifest.json',
  './public/images/pwa/icon-192.png',
  './public/images/pwa/icon-512.png',
  './public/images/pwa/icon-maskable-192.png',
  './public/images/pwa/icon-maskable-512.png',
  './public/images/pwa/apple-touch-icon.png',
  './public/css/app.css',
  './public/css/mobile/app-animations.css',
  './public/js/mobile/android-ui.js',
  './public/js/mobile/mobile-api.js',
  './public/js/mobile/lazy-load.js',
  './public/js/pwa.js',
  './public/audio/grow-one.mp3',
  './public/js/mobile/mobile-app.js'
];

// Install Event - Pre-cache critical core shell
self.addEventListener('install', (event) => {
  self.skipWaiting();
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => {
      console.log('[SW] Pre-caching static assets for WebAPK PWA Installer');
      return cache.addAll(STATIC_ASSETS).catch((err) => {
        console.warn('[SW] Some assets failed to pre-cache (non-fatal):', err);
      });
    })
  );
});

// Activate Event - Clean up obsolete caches (strictly scoped to Portal BIP only)
self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((cacheNames) => {
      return Promise.all(
        cacheNames
          .filter((name) => name.startsWith('portal-bip-pwa-') && name !== CACHE_NAME)
          .map((name) => {
            console.log('[SW Portal BIP] Clearing outdated portal cache:', name);
            return caches.delete(name);
          })
      );
    }).then(() => self.clients.claim())
  );
});

// Fetch Event - Stale-While-Revalidate for UI / Network-First for dynamic views
self.addEventListener('fetch', (event) => {
  const request = event.request;

  // Skip non-GET requests and cross-origin schemes (e.g. chrome-extension:)
  if (request.method !== 'GET' || !request.url.startsWith('http')) {
    return;
  }

  // Never intercept cross-origin CDN requests (Tailwind CDN, jsDelivr, Google Fonts, etc.)
  try {
    if (new URL(request.url).origin !== self.location.origin) {
      return;
    }
  } catch (_) {
    return;
  }

  // Never intercept requests for Sarpras Mobile, Sarpras icons, SW, or live API endpoints
  if (request.url.includes('/mobile-sarpras') || request.url.includes('sarpras-') || request.url.includes('sw-sarpras') || request.url.includes('/api/')) {
    return;
  }

  const isCodeAsset = request.destination === 'script' ||
    request.destination === 'style';

  const isMediaAsset = request.destination === 'image' ||
    request.destination === 'font' ||
    request.destination === 'audio';

  if (isCodeAsset) {
    // Network-First for same-origin JS & CSS so updates take effect immediately without stale scripts
    event.respondWith(
      fetch(request).then((networkResponse) => {
        if (networkResponse && networkResponse.status === 200) {
          const responseClone = networkResponse.clone();
          caches.open(CACHE_NAME).then((cache) => cache.put(request, responseClone));
        }
        return networkResponse;
      }).catch(async () => {
        const cached = await caches.match(request);
        return cached || Response.error();
      })
    );
  } else if (isMediaAsset) {
    // Cache First with Network Fallback & update for images/fonts
    event.respondWith(
      caches.match(request).then((cachedResponse) => {
        if (cachedResponse) {
          // Fetch update in background (Stale-While-Revalidate)
          fetch(request).then((networkResponse) => {
            if (networkResponse && networkResponse.status === 200) {
              caches.open(CACHE_NAME).then((cache) => cache.put(request, networkResponse));
            }
          }).catch(() => { });
          return cachedResponse;
        }

        return fetch(request).then((networkResponse) => {
          if (networkResponse && networkResponse.status === 200) {
            const responseClone = networkResponse.clone();
            caches.open(CACHE_NAME).then((cache) => cache.put(request, responseClone));
          }
          return networkResponse;
        }).catch(() => {
          // Fallback image for offline missing icons
          if (request.destination === 'image') {
            return caches.match('./public/images/pwa/icon-192.png');
          }
        });
      })
    );
  }
  // Dynamic HTML routes bypass Cache Storage to avoid stale auth/CSRF/data & write overhead
});

// Message Event - Handle client requests for cache status or updates
self.addEventListener('message', (event) => {
  if (!event.data) return;

  if (event.data.action === 'SKIP_WAITING') {
    self.skipWaiting();
  }

  if (event.data.action === 'CLEAR_CACHE') {
    caches.delete(CACHE_NAME).then(() => {
      if (event.ports && event.ports[0]) {
        event.ports[0].postMessage({ success: true, message: 'Cache dibersihkan' });
      }
    });
  }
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

// Push Event - Real-time notification dengan suara default perangkat (silent: false)
self.addEventListener('push', (event) => {
  const defaultIcon = new URL('/public/images/pwa/icon-192.png', self.location.origin).href;
  const defaultBadge = new URL('/public/images/pwa/badge-96.png', self.location.origin).href;
  let payload = {
    title: 'GrowOne',
    body: 'Anda memiliki pemberitahuan baru.',
    url: '/mobile/jurnal',
    tag: 'portal-bip-push',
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
  const seenKey = notifId > 0 ? (String(notifId) + '_' + sentAt) : String(payload.tag || 'portal-bip-push');

  const isSilent = (payload.pakai_suara === false || payload.pakai_suara === 0 || payload.pakai_suara === '0');
  const uniqueTag = payload.tag
    ? (sentAt ? `${payload.tag}-${sentAt}` : `${payload.tag}-${Date.now()}`)
    : ('portal-bip-push-' + Date.now());
  const options = {
    body: payload.body,
    icon: payload.icon || defaultIcon,
    badge: payload.badge || defaultBadge,
    tag: uniqueTag,
    timestamp: Date.now(),
    data: {
      url: payload.url || '/mobile/jurnal',
      notif_id: notifId,
      sent_at: sentAt,
      platform: 'mobile'
    }
  };
  // Pada iOS Safari & Android PWA, hindari properti `silent: false` agar OS selalu membunyikan notifikasi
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
      self.registration.showNotification(payload.title || 'GrowOne', options).catch(() =>
        self.registration.showNotification(payload.title || 'GrowOne', {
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

// Notification Click Event - Tandai klik/dibaca lalu buka halaman tujuan
self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const data = (event.notification && event.notification.data) ? event.notification.data : {};
  const rawUrl = data.url || '/mobile/jurnal';
  const notifId = Number(data.notif_id || 0);
  const platform = data.platform || 'mobile';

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
          if (focused && 'navigate' in focused && focused.url !== targetUrl) {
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

