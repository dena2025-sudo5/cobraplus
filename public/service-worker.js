const CACHE_NAME = 'cobraplus-v1.0.4';
const DYNAMIC_CACHE = 'cobraplus-dynamic-v1.0.4';

const STATIC_ASSETS = [
  '/',
  '/favicon.ico',
  '/manifest.json',
  '/android-chrome-192x192.png',
  '/android-chrome-512x512.png',
  '/apple-touch-icon.png'
];

self.addEventListener('install', (event) => {
  console.log('[Service Worker] Instalando...');
  
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then((cache) => {
        console.log('[Service Worker] Cache aberto');
        return cache.addAll(STATIC_ASSETS);
      })
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  console.log('[Service Worker] Ativando...');
  
  event.waitUntil(
    caches.keys().then((cacheNames) => {
      return Promise.all(
        cacheNames
          .filter((cacheName) => {
            return cacheName.startsWith('cobraplus-') && 
                   cacheName !== CACHE_NAME && 
                   cacheName !== DYNAMIC_CACHE;
          })
          .map((cacheName) => {
            console.log('[Service Worker] Removendo cache antigo:', cacheName);
            return caches.delete(cacheName);
          })
      );
    }).then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const { request } = event;
  const url = new URL(request.url);
  
  if (request.method !== 'GET') {
    return;
  }

  // NUNCA cachear o próprio service worker - sempre buscar da rede
  if (url.pathname === '/service-worker.js') {
    event.respondWith(fetch(request));
    return;
  }

  // Ignorar navegações (Inertia/SPA) - deixar passar direto sem interceptar
  if (request.mode === 'navigate' || request.destination === 'document') {
    return;
  }

  if (url.pathname.startsWith('/api/') || 
      url.pathname.startsWith('/sanctum/') ||
      url.pathname.includes('csrf-token')) {
    event.respondWith(networkFirst(request));
    return;
  }

  if (request.destination === 'image' || 
      request.destination === 'font' ||
      request.destination === 'style' ||
      request.destination === 'script') {
    event.respondWith(cacheFirst(request));
    return;
  }

  event.respondWith(networkFirst(request));
});

async function cacheFirst(request) {
  const staticCache = await caches.open(CACHE_NAME);
  const dynamicCache = await caches.open(DYNAMIC_CACHE);
  
  let cachedResponse = await staticCache.match(request);
  if (!cachedResponse) {
    cachedResponse = await dynamicCache.match(request);
  }
  
  if (cachedResponse) {
    return cachedResponse;
  }

  try {
    const networkResponse = await fetch(request);
    
    if (networkResponse.ok && isCacheable(request)) {
      dynamicCache.put(request, networkResponse.clone());
    }
    
    return networkResponse;
  } catch (error) {
    console.log('[Service Worker] Falha na rede:', error);
    
    return new Response('Offline - Recurso não disponível', {
      status: 503,
      statusText: 'Service Unavailable',
      headers: new Headers({
        'Content-Type': 'text/plain'
      })
    });
  }
}

function isCacheable(request) {
  const url = new URL(request.url);
  
  return url.protocol === 'http:' || url.protocol === 'https:';
}

async function networkFirst(request) {
  const staticCache = await caches.open(CACHE_NAME);
  const dynamicCache = await caches.open(DYNAMIC_CACHE);
  
  try {
    const networkResponse = await fetch(request);
    
    if (networkResponse.ok && request.method === 'GET' && isCacheable(request)) {
      dynamicCache.put(request, networkResponse.clone());
    }
    
    return networkResponse;
  } catch (error) {
    console.log('[Service Worker] Rede falhou, tentando cache:', error);
    
    let cachedResponse = await dynamicCache.match(request);
    if (!cachedResponse) {
      cachedResponse = await staticCache.match(request);
    }
    
    if (cachedResponse) {
      return cachedResponse;
    }

    if (request.destination === 'document') {
      const offlineResponse = await staticCache.match('/') || await dynamicCache.match('/');
      if (offlineResponse) {
        return offlineResponse;
      }
    }
    
    return new Response('Offline - Sem conexão com a internet', {
      status: 503,
      statusText: 'Service Unavailable',
      headers: new Headers({
        'Content-Type': 'text/plain'
      })
    });
  }
}

self.addEventListener('message', (event) => {
  if (event.data && event.data.type === 'SKIP_WAITING') {
    self.skipWaiting();
  }
});
