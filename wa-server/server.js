/**
 * WA Gateway eportal - Server WhatsApp Mandiri (Self-Hosted QR Scan)
 * Portal BIP - Yayasan Bina Insan Palu
 * 
 * Menggunakan @whiskeysockets/baileys untuk koneksi multi-device WhatsApp langsung
 * tanpa memerlukan browser Chromium / pihak ketiga.
 */

const express = require('express');
const cors = require('cors');
const path = require('path');
const fs = require('fs');
const http = require('http');
const https = require('https');
const { execFile } = require('child_process');
const QRCode = require('qrcode');
const pino = require('pino');
const { pathToFileURL } = require('url');

// Baileys v7+ menggunakan ESM-only; muat secara dinamis (kompatibel penuh dengan v7.1.1+ maupun v6.x)
let makeWASocket;
let useMultiFileAuthState;
let DisconnectReason;
let fetchLatestBaileysVersion;
let fetchLatestWaWebVersion;
let makeCacheableSignalKeyStore;
let jidNormalizedUser;
let Browsers;
let BufferJSON;
let loadedBaileysVersion = 'unknown';

async function loadBaileys() {
    if (makeWASocket) return;
    let mod = null;
    const pkgPath = path.join(__dirname, 'node_modules', '@whiskeysockets', 'baileys', 'package.json');
    if (fs.existsSync(pkgPath)) {
        try {
            loadedBaileysVersion = JSON.parse(fs.readFileSync(pkgPath, 'utf8')).version || 'unknown';
        } catch (e) {}
    }

    const localEntry = path.join(__dirname, 'node_modules', '@whiskeysockets', 'baileys', 'lib', 'index.js');
    if (fs.existsSync(localEntry)) {
        try {
            mod = await import(pathToFileURL(localEntry).href);
        } catch (e) {}
    }
    if (!mod) {
        try {
            mod = await import('@whiskeysockets/baileys');
        } catch (e) {
            mod = require('@whiskeysockets/baileys');
        }
    }

    const root = (mod && mod.default && typeof mod.default === 'object' && typeof mod.default.makeWASocket === 'function')
        ? mod.default
        : mod;
    makeWASocket = root.makeWASocket || (typeof mod.default === 'function' ? mod.default : mod.default?.default);
    useMultiFileAuthState = root.useMultiFileAuthState || mod.useMultiFileAuthState;
    DisconnectReason = root.DisconnectReason || mod.DisconnectReason;
    fetchLatestBaileysVersion = root.fetchLatestBaileysVersion || mod.fetchLatestBaileysVersion;
    fetchLatestWaWebVersion = root.fetchLatestWaWebVersion || mod.fetchLatestWaWebVersion;
    makeCacheableSignalKeyStore = root.makeCacheableSignalKeyStore || mod.makeCacheableSignalKeyStore;
    jidNormalizedUser = root.jidNormalizedUser || mod.jidNormalizedUser;
    Browsers = root.Browsers || mod.Browsers;
    BufferJSON = root.BufferJSON || mod.BufferJSON;

    if (typeof makeWASocket !== 'function') {
        throw new Error('Gagal memuat makeWASocket dari @whiskeysockets/baileys');
    }
}

const app = express();
const PORT = process.env.PORT || 8001;
const AUTH_DIR = path.join(__dirname, 'auth_info_baileys');
const SENT_CACHE_PATH = path.join(__dirname, 'sent_messages_cache.json');
const SCHEDULER_CONFIG_PATH = path.join(__dirname, 'scheduler-config.json');

// Zero-dependency TTL cache kompatibel dengan CacheStore Baileys (msgRetryCounterCache)
function createTtlCache(defaultTtlMs = 15 * 60 * 1000, maxEntries = 3000) {
    const store = new Map();
    return {
        get(key) {
            const k = String(key);
            const item = store.get(k);
            if (!item) return undefined;
            if (item.exp && Date.now() > item.exp) {
                store.delete(k);
                return undefined;
            }
            return item.val;
        },
        set(key, val, ttlSec) {
            const k = String(key);
            const ttlMs = typeof ttlSec === 'number' && ttlSec > 0 ? ttlSec * 1000 : defaultTtlMs;
            store.set(k, { val, exp: Date.now() + ttlMs });
            if (store.size > maxEntries) {
                const oldestKey = store.keys().next().value;
                if (oldestKey !== undefined) store.delete(oldestKey);
            }
        },
        del(key) {
            store.delete(String(key));
        },
        flushAll() {
            store.clear();
        }
    };
}

const msgRetryCounterCache = createTtlCache(30 * 60 * 1000, 4000);
const jidLookupCache = createTtlCache(12 * 60 * 60 * 1000, 5000);

// Penyimpanan pesan terkirim (in-memory + file JSON) agar callback getMessage(key) Baileys
// selalu bisa menjawab Signal Retry Receipt dan mencegah "Menunggu pesan ini" di perangkat penerima
const SENT_STORE_MAX = 2000;
const SENT_STORE_TTL_MS = 7 * 24 * 60 * 60 * 1000; // 7 hari
const sentMessageStore = new Map();
let sentStoreSaveTimer = null;

function normalizeJidSafe(jid) {
    if (!jid) return '';
    if (typeof jidNormalizedUser === 'function') {
        try {
            return jidNormalizedUser(jid);
        } catch (e) {}
    }
    return String(jid).replace(/:\d+@/, '@');
}

function loadSentMessageStore() {
    try {
        if (!fs.existsSync(SENT_CACHE_PATH)) return;
        const raw = fs.readFileSync(SENT_CACHE_PATH, 'utf8');
        const parsed = JSON.parse(raw, BufferJSON && BufferJSON.reviver ? BufferJSON.reviver : undefined);
        if (!Array.isArray(parsed)) return;
        const cutoff = Date.now() - SENT_STORE_TTL_MS;
        for (const entry of parsed) {
            if (entry && entry.id && entry.message && (!entry.ts || entry.ts >= cutoff)) {
                sentMessageStore.set(String(entry.id), {
                    message: entry.message,
                    ts: entry.ts || Date.now()
                });
            }
        }
        while (sentMessageStore.size > SENT_STORE_MAX) {
            const firstKey = sentMessageStore.keys().next().value;
            if (firstKey !== undefined) sentMessageStore.delete(firstKey);
        }
    } catch (e) {
        console.warn('[WA Gateway eportal] Gagal memuat sent_messages_cache:', e.message);
    }
}

function scheduleSaveSentMessageStore() {
    if (sentStoreSaveTimer) return;
    sentStoreSaveTimer = setTimeout(() => {
        sentStoreSaveTimer = null;
        try {
            const cutoff = Date.now() - SENT_STORE_TTL_MS;
            const out = [];
            for (const [id, entry] of sentMessageStore.entries()) {
                if (entry && entry.message && (!entry.ts || entry.ts >= cutoff)) {
                    out.push({ id, message: entry.message, ts: entry.ts || Date.now() });
                }
            }
            const tmpPath = `${SENT_CACHE_PATH}.tmp`;
            const jsonText = JSON.stringify(out, BufferJSON && BufferJSON.replacer ? BufferJSON.replacer : undefined);
            fs.writeFileSync(tmpPath, jsonText, 'utf8');
            fs.renameSync(tmpPath, SENT_CACHE_PATH);
        } catch (e) {
            console.warn('[WA Gateway eportal] Gagal menyimpan sent_messages_cache:', e.message);
        }
    }, 1500);
}

function rememberSentMessage(key, message) {
    if (!key || !key.id || !message) return;
    const msgId = String(key.id);
    sentMessageStore.set(msgId, { message, ts: Date.now() });
    while (sentMessageStore.size > SENT_STORE_MAX) {
        const firstKey = sentMessageStore.keys().next().value;
        if (firstKey !== undefined) sentMessageStore.delete(firstKey);
    }
    scheduleSaveSentMessageStore();
}

function getStoredMessage(key) {
    if (!key || !key.id) return undefined;
    const entry = sentMessageStore.get(String(key.id));
    if (!entry || !entry.message) return undefined;
    return entry.message;
}

function clearSentMessageStore() {
    sentMessageStore.clear();
    msgRetryCounterCache.flushAll();
    jidLookupCache.flushAll();
    try {
        if (fs.existsSync(SENT_CACHE_PATH)) {
            fs.unlinkSync(SENT_CACHE_PATH);
        }
    } catch (e) {}
}

// loadSentMessageStore() dipanggil di bootstrap() setelah loadBaileys() memuat BufferJSON

// Built-in Reminder Scheduler State
const lastTriggeredSlots = new Set();
let lastIbadahMinuteKey = '';
let schedulerLastResult = null;
let schedulerIntervalHandle = null;

// Middleware
app.use(cors());
app.use(express.json({ limit: '10mb' }));
app.use(express.urlencoded({ extended: true, limit: '10mb' }));

// Global State
let sock = null;
let currentQrRaw = null;
let currentQrImage = null;
let connectionStatus = 'initializing'; // initializing, qr_ready, connecting, connected, disconnected
let connectedPhone = null;
let connectedName = null;
let reconnectAttempts = 0;
let isConnecting = false;
let isLoggingOut = false;
let reconnectTimer = null;
let cachedBaileysVersion = null;
let cachedBaileysVersionAt = 0;
let lastConnectionError = null;
let lastStatusChangeAt = Date.now();
let lastOpenAt = 0;
let lastActivityAt = Date.now();
let connectingStartedAt = 0;
let disconnectedSinceAt = 0;
let watchdogIntervalHandle = null;
let consecutiveSendTimeouts = 0;

const VERSION_CACHE_TTL_MS = 6 * 60 * 60 * 1000; // 6 jam
const CONNECTING_STUCK_TIMEOUT_MS = 75 * 1000;   // Jika stuck di 'connecting' > 75 detik -> paksa reconnect
const HARD_RESTART_DISCONNECTED_MS = 6 * 60 * 1000; // Jika punya auth & gagal konek > 6 menit -> exit(1) agar PM2 auto-restart bersih

// Pastikan direktori auth ada
if (!fs.existsSync(AUTH_DIR)) {
    fs.mkdirSync(AUTH_DIR, { recursive: true });
}

// Logger silent untuk pino agar tidak spam di console
const logger = pino({ level: 'silent' });

function setConnectionStatus(nextStatus) {
    if (connectionStatus !== nextStatus) {
        connectionStatus = nextStatus;
        lastStatusChangeAt = Date.now();
    }
}

function hasSavedAuthSession() {
    try {
        return fs.existsSync(path.join(AUTH_DIR, 'creds.json'));
    } catch (e) {
        return false;
    }
}

function isSocketWsOpen(targetSock = sock) {
    if (!targetSock) return false;
    const ws = targetSock.ws;
    if (!ws) return true; // beberapa versi Baileys membungkus ws berbeda
    if (typeof ws.isOpen === 'boolean') return ws.isOpen;
    if (typeof ws.readyState === 'number') return ws.readyState === 1;
    if (ws.socket && typeof ws.socket.readyState === 'number') return ws.socket.readyState === 1;
    return true;
}

function isSocketHealthy() {
    return connectionStatus === 'connected' && Boolean(sock) && isSocketWsOpen(sock);
}

function waitForConnected(timeoutMs = 8000) {
    return new Promise((resolve) => {
        if (isSocketHealthy()) {
            resolve(true);
            return;
        }
        const start = Date.now();
        const iv = setInterval(() => {
            if (isSocketHealthy()) {
                clearInterval(iv);
                resolve(true);
                return;
            }
            if (Date.now() - start >= timeoutMs || connectionStatus === 'qr_ready') {
                clearInterval(iv);
                resolve(false);
            }
        }, 350);
    });
}

function cleanupSocket(targetSock) {
    if (!targetSock) return;
    try { targetSock.ev.removeAllListeners('connection.update'); } catch (e) {}
    try { targetSock.ev.removeAllListeners('creds.update'); } catch (e) {}
    try { targetSock.ev.removeAllListeners('messages.upsert'); } catch (e) {}
    try {
        if (targetSock.ws && typeof targetSock.ws.close === 'function') {
            targetSock.ws.close();
        }
    } catch (e) {}
    try { targetSock.end(new Error('Reconnecting socket')); } catch (e) {}
}

function forceReconnect(reason = 'manual', delayMs = 1000) {
    if (isLoggingOut) return;
    console.warn(`[WA Gateway eportal] Memicu reconnect paksa (alasan: ${reason})...`);
    lastConnectionError = `Force reconnect: ${reason}`;
    const oldSock = sock;
    sock = null;
    cleanupSocket(oldSock);
    isConnecting = false;
    connectingStartedAt = 0;
    if (!disconnectedSinceAt) disconnectedSinceAt = Date.now();
    setConnectionStatus('disconnected');
    connectedPhone = null;
    connectedName = null;
    cachedBaileysVersion = null;
    cachedBaileysVersionAt = 0;
    scheduleReconnect(delayMs);
}

/**
 * Format nomor telepon ke format JID WhatsApp (e.g. 628123456789@s.whatsapp.net)
 */
function formatToJid(number) {
    let clean = (number || '').toString().replace(/[^0-9]/g, '');
    if (!clean) return null;

    if (clean.startsWith('0')) {
        clean = '62' + clean.slice(1);
    } else if (clean.startsWith('8')) {
        clean = '62' + clean;
    }

    if (!clean.endsWith('@s.whatsapp.net')) {
        clean = clean + '@s.whatsapp.net';
    }

    return clean;
}

function scheduleReconnect(delayMs = 1500) {
    if (isLoggingOut) return;
    if (reconnectTimer) {
        clearTimeout(reconnectTimer);
        reconnectTimer = null;
    }
    const safeDelay = Math.max(500, Number(delayMs) || 1500);
    reconnectTimer = setTimeout(() => {
        reconnectTimer = null;
        connectToWhatsApp();
    }, safeDelay);
}

async function getBaileysVersionSafe(forceRefresh = false) {
    if (!forceRefresh && cachedBaileysVersion && (Date.now() - cachedBaileysVersionAt < VERSION_CACHE_TTL_MS)) {
        return cachedBaileysVersion;
    }
    try {
        if (typeof fetchLatestWaWebVersion === 'function') {
            const webRes = await Promise.race([
                fetchLatestWaWebVersion({}),
                new Promise((_, reject) => setTimeout(() => reject(new Error('timeout')), 5000))
            ]);
            if (webRes && Array.isArray(webRes.version) && webRes.version.length === 3) {
                cachedBaileysVersion = webRes.version;
                cachedBaileysVersionAt = Date.now();
                return webRes.version;
            }
        }
    } catch (e) {}
    try {
        const res = await Promise.race([
            fetchLatestBaileysVersion(),
            new Promise((_, reject) => setTimeout(() => reject(new Error('timeout')), 5000))
        ]);
        if (res && Array.isArray(res.version) && res.version.length === 3) {
            cachedBaileysVersion = res.version;
            cachedBaileysVersionAt = Date.now();
            return res.version;
        }
    } catch (e) {
        console.warn('[WA Gateway eportal] fetchLatestBaileysVersion fallback:', e.message);
    }
    return cachedBaileysVersion || [2, 3000, 1057620564];
}

function isStandardPnJid(jidStr) {
    return typeof jidStr === 'string' && /^\d{8,16}@s\.whatsapp\.net$/.test(jidStr);
}

function clearContactSessionFiles(cleanPhone) {
    if (!cleanPhone) return;
    try {
        if (!fs.existsSync(AUTH_DIR)) return;
        const files = fs.readdirSync(AUTH_DIR);
        for (const f of files) {
            if (f.startsWith(`session-${cleanPhone}.`) || f === `session-${cleanPhone}.json`) {
                try { fs.unlinkSync(path.join(AUTH_DIR, f)); } catch (e) {}
            }
        }
    } catch (e) {}
}

/**
 * Inisialisasi Koneksi WhatsApp Baileys
 */
async function connectToWhatsApp() {
    if (isLoggingOut) return;
    if (isConnecting) {
        const stuckMs = Date.now() - connectingStartedAt;
        if (connectingStartedAt > 0 && stuckMs > CONNECTING_STUCK_TIMEOUT_MS) {
            console.warn(`[WA Gateway eportal] Deteksi isConnecting macet selama ${Math.round(stuckMs / 1000)}s, reset lock...`);
            isConnecting = false;
        } else {
            console.log('[WA Gateway eportal] Koneksi sedang diinisialisasi, melewati duplikat...');
            return;
        }
    }
    isConnecting = true;
    connectingStartedAt = Date.now();

    try {
        if (reconnectTimer) {
            clearTimeout(reconnectTimer);
            reconnectTimer = null;
        }

        // Bersihkan socket lama agar event dari socket lama tidak mengganggu socket baru
        if (sock) {
            const oldSock = sock;
            sock = null;
            cleanupSocket(oldSock);
        }

        console.log('[WA Gateway eportal] Menginisialisasi session WhatsApp...');
        setConnectionStatus('connecting');
        currentQrRaw = null;
        currentQrImage = null;

        if (!fs.existsSync(AUTH_DIR)) {
            fs.mkdirSync(AUTH_DIR, { recursive: true });
        }

        const { state, saveCreds } = await useMultiFileAuthState(AUTH_DIR);
        const version = await getBaileysVersionSafe(reconnectAttempts >= 3);
        const cachedKeys = typeof makeCacheableSignalKeyStore === 'function'
            ? makeCacheableSignalKeyStore(state.keys, logger)
            : state.keys;

        const browserTuple = (Browsers && typeof Browsers.ubuntu === 'function')
            ? Browsers.ubuntu('Chrome')
            : ['Ubuntu', 'Chrome', '20.0.04'];

        const currentSock = makeWASocket({
            version,
            logger,
            auth: {
                creds: state.creds,
                keys: cachedKeys
            },
            browser: browserTuple,
            msgRetryCounterCache,
            getMessage: async (key) => getStoredMessage(key),
            syncFullHistory: false,
            markOnlineOnConnect: false,
            generateHighQualityLinkPreview: false,
            keepAliveIntervalMs: 25000, // Ping rutin setiap 25 detik agar koneksi tidak diam-diam diputus NAT/VPS
            connectTimeoutMs: 45000,
            defaultQueryTimeoutMs: 45000,
            retryRequestDelayMs: 1500,
            maxMsgRetryCount: 5
        });
        sock = currentSock;

        // Tangkap event error langsung pada WebSocket agar tidak jadi uncaught / zombie socket
        try {
            if (currentSock.ws && typeof currentSock.ws.on === 'function') {
                currentSock.ws.on('error', (wsErr) => {
                    if (sock !== currentSock) return;
                    console.error('[WA Gateway eportal] WebSocket error:', wsErr?.message || wsErr);
                    lastConnectionError = `WS error: ${wsErr?.message || 'unknown'}`;
                });
            }
        } catch (e) {}

        // Event: Update Kredensial
        currentSock.ev.on('creds.update', async () => {
            if (sock !== currentSock || isLoggingOut) return;
            try {
                await saveCreds();
            } catch (err) {
                console.error('[WA Gateway eportal] Gagal menyimpan creds:', err.message);
            }
        });

        // Event: Aktivitas masuk (tandai socket sehat/hidup & simpan pesan keluar untuk Signal retry)
        currentSock.ev.on('messages.upsert', (upsert) => {
            if (sock !== currentSock) return;
            lastActivityAt = Date.now();
            const msgs = Array.isArray(upsert?.messages) ? upsert.messages : [];
            for (const m of msgs) {
                if (m && m.key && m.key.id && m.message && m.key.fromMe) {
                    rememberSentMessage(m.key, m.message);
                }
            }
        });

        // Event: Update Status Koneksi & QR Code
        currentSock.ev.on('connection.update', async (update) => {
            // Abaikan event dari socket lama yang sudah digantikan
            if (sock !== currentSock) return;

            const { connection, lastDisconnect, qr } = update;
            lastActivityAt = Date.now();

            // Jika menerima QR Code baru
            if (qr) {
                isConnecting = false;
                connectingStartedAt = 0;
                disconnectedSinceAt = 0;
                currentQrRaw = qr;
                try {
                    currentQrImage = await QRCode.toDataURL(qr, {
                        width: 320,
                        margin: 2,
                        color: {
                            dark: '#0f172a',
                            light: '#ffffff'
                        }
                    });
                    setConnectionStatus('qr_ready');
                    console.log('[WA Gateway eportal] QR Code baru siap di-scan.');
                } catch (err) {
                    console.error('[WA Gateway eportal] Gagal generate gambar QR:', err.message);
                }
            }

            // Jika status koneksi berubah
            if (connection === 'close') {
                isConnecting = false;
                connectingStartedAt = 0;
                if (isLoggingOut) return;

                const statusCode = lastDisconnect?.error?.output?.statusCode || lastDisconnect?.error?.statusCode;
                const errMsg = lastDisconnect?.error?.message || 'closed';
                const isLoggedOut = statusCode === DisconnectReason.loggedOut;
                const isRestartRequired = statusCode === DisconnectReason.restartRequired || statusCode === 515;
                const isReplaced = statusCode === DisconnectReason.connectionReplaced || statusCode === 440;
                const shouldReconnect = !isLoggedOut;
                lastConnectionError = `Disconnect code: ${statusCode || 'unknown'} (${errMsg})`;
                
                console.log(`[WA Gateway eportal] Koneksi ditutup. Alasan: ${statusCode || 'unknown'} (${errMsg}), Reconnect: ${shouldReconnect}`);
                
                if (!disconnectedSinceAt) disconnectedSinceAt = Date.now();
                setConnectionStatus('disconnected');
                currentQrRaw = null;
                currentQrImage = null;
                connectedPhone = null;
                connectedName = null;

                // Bersihkan referensi socket mati
                sock = null;
                cleanupSocket(currentSock);

                if (shouldReconnect) {
                    reconnectAttempts++;
                    // Segarkan versi WA Web jika terjadi kegagalan berulang atau kode 405
                    if (statusCode === 405 || reconnectAttempts >= 3) {
                        cachedBaileysVersion = null;
                        cachedBaileysVersionAt = 0;
                    }
                    let delay;
                    if (isRestartRequired) {
                        delay = 800; // Baileys 515 (restartRequired) harus langsung reconnect cepat
                    } else if (isReplaced) {
                        delay = 15000; // Beri jeda jika sesi sempat digantikan
                    } else {
                        delay = Math.min(2000 * Math.pow(1.4, Math.min(reconnectAttempts - 1, 6)), 15000);
                    }
                    console.log(`[WA Gateway eportal] Mencoba menghubungkan kembali (percobaan #${reconnectAttempts}) dalam ${(delay / 1000).toFixed(1)} detik...`);
                    scheduleReconnect(delay);
                } else {
                    console.log('[WA Gateway eportal] Device ter-logout (401). Membersihkan auth...');
                    clearAuthDir();
                    reconnectAttempts = 0;
                    scheduleReconnect(1500);
                }
            } else if (connection === 'open') {
                isConnecting = false;
                connectingStartedAt = 0;
                reconnectAttempts = 0;
                consecutiveSendTimeouts = 0;
                lastConnectionError = null;
                lastOpenAt = Date.now();
                lastActivityAt = Date.now();
                disconnectedSinceAt = 0;
                setConnectionStatus('connected');
                currentQrRaw = null;
                currentQrImage = null;

                // Ambil nomor telepon dari akun yang tertaut
                if (currentSock.user) {
                    const rawId = currentSock.user.id || '';
                    connectedPhone = rawId.split(':')[0] || rawId.split('@')[0];
                    connectedName = currentSock.user.name || 'WA Gateway eportal';
                }

                console.log('========================================================');
                console.log(' [WA Gateway eportal] BERHASIL TERHUBUNG (CONNECTED)!');
                console.log(` Perangkat: WA Gateway eportal`);
                console.log(` Nomor WA: +${connectedPhone}`);
                console.log('========================================================');
            }
        });

    } catch (error) {
        console.error('[WA Gateway eportal] Gagal inisialisasi socket:', error);
        lastConnectionError = `Init error: ${error?.message || String(error)}`;
        if (!disconnectedSinceAt) disconnectedSinceAt = Date.now();
        setConnectionStatus('disconnected');
        reconnectAttempts++;
        isConnecting = false;
        connectingStartedAt = 0;
        scheduleReconnect(Math.min(3000 * reconnectAttempts, 15000));
    } finally {
        // Lepas lock inisialisasi (state tetap dilacak melalui connectionStatus & watchdog)
        isConnecting = false;
    }
}

/**
 * Watchdog Koneksi Mandiri (berjalan setiap 30 detik):
 * 1. Mendeteksi zombie socket (status 'connected' tapi WebSocket sebenarnya sudah putus/close)
 * 2. Mendeteksi status 'connecting' atau 'disconnected' yang macet tanpa timer aktif
 * 3. Melakukan ping aktif ringan setiap beberapa menit agar koneksi tetap hidup
 * 4. Jika tetap gagal tersambung > 6 menit padahal creds tersimpan -> exit(1) agar PM2 auto-restart bersih
 */
function startConnectionWatchdog() {
    if (watchdogIntervalHandle) {
        clearInterval(watchdogIntervalHandle);
    }

    watchdogIntervalHandle = setInterval(async () => {
        if (isLoggingOut) return;
        const now = Date.now();

        // 1. Cek zombie socket saat status masih mengklaim 'connected'
        if (connectionStatus === 'connected') {
            if (!sock || !isSocketWsOpen(sock)) {
                console.warn('[WA Watchdog] Zombie socket terdeteksi (status connected tapi WS tertutup)! Memicu reconnect...');
                forceReconnect('zombie_ws_closed', 1000);
                return;
            }

            // Active keepalive presence ping ringan setiap >= 4 menit agar koneksi VPS tidak tidur
            if (now - lastActivityAt >= 4 * 60 * 1000) {
                try {
                    await Promise.race([
                        sock.sendPresenceUpdate('unavailable'),
                        new Promise((_, reject) => setTimeout(() => reject(new Error('presence_timeout')), 12000))
                    ]);
                    lastActivityAt = Date.now();
                } catch (e) {
                    console.warn('[WA Watchdog] Keepalive ping gagal/timeout:', e.message);
                    forceReconnect('keepalive_timeout', 1500);
                }
            }
            return;
        }

        // 2. Cek macet di status 'connecting' terlalu lama (tidak kunjung open / qr_ready / close)
        if (connectionStatus === 'connecting') {
            const elapsed = now - lastStatusChangeAt;
            if (elapsed > CONNECTING_STUCK_TIMEOUT_MS) {
                console.warn(`[WA Watchdog] Koneksi macet di 'connecting' selama ${Math.round(elapsed / 1000)}s. Memaksa reconnect ulang...`);
                forceReconnect('connecting_stuck', 1000);
                return;
            }
        }

        // 3. Cek status 'disconnected' tanpa reconnectTimer aktif
        if (connectionStatus === 'disconnected' && !reconnectTimer && !isConnecting) {
            console.warn('[WA Watchdog] Status disconnected tanpa jadwal reconnect. Memicu reconnect sekarang...');
            scheduleReconnect(1000);
            return;
        }

        // 4. Last-resort self-heal: jika punya session tersimpan tapi tetap gagal terhubung > 6 menit -> biarkan PM2 restart bersih
        if (
            hasSavedAuthSession() &&
            connectionStatus !== 'qr_ready' &&
            disconnectedSinceAt > 0 &&
            (now - disconnectedSinceAt) > HARD_RESTART_DISCONNECTED_MS &&
            reconnectAttempts >= 8
        ) {
            console.error('[WA Watchdog] Gagal pulih lebih dari 6 menit meski session tersimpan. Restart proses via PM2...');
            process.exit(1);
        }
    }, 30000);
}

// Tangkap unhandled rejection / uncaught exception agar Baileys timeout tidak membuat proses macet diam-diam
process.on('unhandledRejection', (reason) => {
    const msg = reason && reason.message ? reason.message : String(reason);
    console.error('[WA Gateway eportal] Unhandled Rejection:', msg);
    if (/Connection Closed|Stream Errored|Timed Out|WebSocket/i.test(msg) && connectionStatus === 'connected' && !isSocketWsOpen(sock)) {
        forceReconnect('unhandled_ws_rejection', 1500);
    }
});

process.on('uncaughtException', (err) => {
    console.error('[WA Gateway eportal] Uncaught Exception:', err?.stack || err);
    if (err && /EADDRINUSE/i.test(String(err.code || err.message))) {
        process.exit(1);
    }
});

/**
 * Hapus berkas session auth saat logout
 */
function clearAuthDir() {
    try {
        if (fs.existsSync(AUTH_DIR)) {
            fs.rmSync(AUTH_DIR, { recursive: true, force: true });
        }
        fs.mkdirSync(AUTH_DIR, { recursive: true });
        clearSentMessageStore();
        console.log('[WA Gateway eportal] Folder auth session berhasil dibersihkan.');
    } catch (err) {
        console.error('[WA Gateway eportal] Gagal membersihkan auth dir:', err.message);
    }
}

async function resolveCanonicalJid(activeSock, rawJid) {
    const cleanNum = String(rawJid || '').replace('@s.whatsapp.net', '');
    if (!cleanNum) return rawJid;
    const cached = jidLookupCache.get(cleanNum);
    if (cached && isStandardPnJid(cached)) return cached;
    try {
        if (activeSock && typeof activeSock.onWhatsApp === 'function') {
            const res = await Promise.race([
                activeSock.onWhatsApp(cleanNum),
                new Promise((_, reject) => setTimeout(() => reject(new Error('onWhatsApp_timeout')), 3000))
            ]);
            if (Array.isArray(res) && res[0] && res[0].exists && res[0].jid) {
                const normalized = normalizeJidSafe(res[0].jid) || res[0].jid;
                if (isStandardPnJid(normalized)) {
                    jidLookupCache.set(cleanNum, normalized);
                    return normalized;
                }
            }
        }
    } catch (e) {}
    return rawJid;
}

// =============================================================================
// REST API ENDPOINTS UNTUK PORTAL BIP (PHP & WEB)
// =============================================================================

/**
 * GET /api/status
 * Cek status server, apakah terhubung, sedang menunggu scan, atau disconnect
 */
app.get('/api/status', (req, res) => {
    const healthy = isSocketHealthy();
    if (connectionStatus === 'connected' && !healthy) {
        forceReconnect('status_check_zombie', 1000);
    }
    res.json({
        success: true,
        status: healthy ? 'connected' : connectionStatus,
        server_name: 'WA Gateway eportal',
        connected: healthy,
        phone: connectedPhone,
        name: connectedName || 'WA Gateway eportal',
        has_qr: Boolean(currentQrImage),
        reconnect_attempts: reconnectAttempts,
        last_open_at: lastOpenAt ? new Date(lastOpenAt).toISOString() : null,
        last_error: lastConnectionError
    });
});

/**
 * GET /api/qr
 * Ambil QR Code data URL PNG untuk ditampilkan langsung di browser
 */
app.get('/api/qr', (req, res) => {
    if (connectionStatus === 'connected') {
        return res.json({
            success: true,
            status: 'connected',
            server_name: 'WA Gateway eportal',
            phone: connectedPhone,
            message: 'Perangkat sudah terhubung.'
        });
    }

    if (!currentQrImage) {
        return res.json({
            success: false,
            status: connectionStatus,
            server_name: 'WA Gateway eportal',
            message: 'QR Code sedang disiapkan, silakan refresh beberapa saat lagi...'
        });
    }

    res.json({
        success: true,
        status: 'qr_ready',
        server_name: 'WA Gateway eportal',
        qr_image: currentQrImage,
        qr_raw: currentQrRaw
    });
});

/**
 * POST /api/send
 * Kirim pesan WhatsApp ke nomor tujuan
 * Body: { number: '0812...', message: 'Halo...' }
 */
app.post('/api/send', async (req, res) => {
    try {
        const number = req.body.number || req.body.phone || req.body.target;
        const message = req.body.message || req.body.text;

        if (!number) {
            return res.status(400).json({
                success: false,
                message: 'Nomor WhatsApp tujuan wajib diisi.'
            });
        }

        if (!message) {
            return res.status(400).json({
                success: false,
                message: 'Isi pesan tidak boleh kosong.'
            });
        }

        // Jika socket sempat putus/sedang reconnect singkat, tunggu maksimal 8 detik agar kirim pesan tidak langsung gagal
        if (!isSocketHealthy()) {
            if (connectionStatus === 'connected' && !isSocketWsOpen(sock)) {
                forceReconnect('send_zombie_ws', 500);
            } else if (connectionStatus === 'disconnected' && hasSavedAuthSession() && !reconnectTimer && !isConnecting) {
                scheduleReconnect(500);
            }
            if (hasSavedAuthSession() && connectionStatus !== 'qr_ready') {
                await waitForConnected(8000);
            }
        }

        if (!isSocketHealthy()) {
            return res.status(503).json({
                success: false,
                status: connectionStatus,
                message: 'Server WA Gateway eportal belum terhubung. Silakan tunggu reconnect otomatis atau scan QR Code.'
            });
        }

        const jid = formatToJid(number);
        if (!jid) {
            return res.status(400).json({
                success: false,
                message: `Format nomor telepon tidak valid: ${number}`
            });
        }

        const targetClean = jid.replace('@s.whatsapp.net', '');
        const isSelf = Boolean(connectedPhone && targetClean === connectedPhone);

        console.log(`[WA Gateway eportal] Mengirim pesan ke ${jid} [Self: ${isSelf}] (${message.length} karakter)...`);

        let targetJid = jid;
        if (isSelf && sock.user && sock.user.id) {
            const selfCandidate = normalizeJidSafe(sock.user.id) || jid;
            targetJid = isStandardPnJid(selfCandidate) ? selfCandidate : jid;
        } else {
            targetJid = await resolveCanonicalJid(sock, jid);
        }
        if (!isStandardPnJid(targetJid)) {
            targetJid = jid;
        }

        // Kirim pesan dengan timeout 25 detik + auto-recovery jika terjadi 400 bad-request
        const textBody = String(message);
        const sendWithTimeout = (destJid) => Promise.race([
            sock.sendMessage(destJid, { text: textBody }),
            new Promise((_, reject) => setTimeout(() => reject(new Error('Send message timed out (25s)')), 25000))
        ]);

        let sent;
        try {
            sent = await sendWithTimeout(targetJid);
        } catch (firstErr) {
            const firstMsg = firstErr?.message || String(firstErr);
            const isBadReq = /bad-request/i.test(firstMsg) || Number(firstErr?.output?.statusCode || firstErr?.data) === 400;
            console.error(`[WA Gateway eportal] Send attempt 1 failed (${targetJid}):`, firstMsg, firstErr?.output?.payload || firstErr?.data || '');
            if (!isBadReq) {
                throw firstErr;
            }
            jidLookupCache.del(targetClean);
            clearContactSessionFiles(targetClean);
            try {
                if (typeof sock.assertSessions === 'function') {
                    await Promise.race([
                        sock.assertSessions([jid], true),
                        new Promise((_, reject) => setTimeout(() => reject(new Error('assertSessions_timeout')), 4000))
                    ]);
                }
            } catch (assertErr) {}
            sent = await sendWithTimeout(jid);
        }
        if (sent && sent.key && sent.key.id) {
            // Simpan payload teks murni { conversation } agar re-enkripsi Signal retry di Baileys v7 selalu valid (bebas error 'Menunggu pesan ini')
            rememberSentMessage(sent.key, { conversation: textBody });
        }
        lastActivityAt = Date.now();
        consecutiveSendTimeouts = 0;
        console.log(`[WA Gateway eportal] Pesan berhasil dikirim. Target: ${targetJid}, ID: ${sent?.key?.id}`);

        return res.json({
            success: true,
            message: 'Pesan berhasil dikirim via WA Gateway eportal.' + (isSelf ? ' (Catatan: Pesan dikirim ke nomor sendiri/Notes).' : ''),
            target: targetClean,
            is_self: isSelf,
            message_id: sent?.key?.id || null,
            timestamp: sent?.messageTimestamp || Date.now()
        });

    } catch (error) {
        const errMsg = error?.message || 'Kesalahan internal server gateway.';
        console.error('[WA Gateway eportal] Gagal mengirim pesan:', error);

        // Jika gagal karena koneksi socket putus/timeout, segera pulihkan koneksi otomatis!
        if (/Connection Closed|Stream Errored|Timed Out|timed out|WebSocket|not open|ECONNRESET|ETIMEDOUT/i.test(errMsg)) {
            consecutiveSendTimeouts++;
            if (consecutiveSendTimeouts >= 1) {
                forceReconnect(`send_failed:${errMsg.slice(0, 60)}`, 1000);
            }
        }

        return res.status(500).json({
            success: false,
            message: 'Gagal mengirim pesan: ' + errMsg,
            error: errMsg
        });
    }
});

/**
 * POST /api/reconnect
 * Soft-reconnect koneksi WA tanpa menghapus sesi auth (tidak perlu scan QR ulang)
 */
app.post('/api/reconnect', (req, res) => {
    if (isLoggingOut) {
        return res.status(409).json({ success: false, message: 'Sedang proses logout.' });
    }
    reconnectAttempts = 0;
    forceReconnect('api_reconnect', 500);
    return res.json({
        success: true,
        message: 'Proses reconnect WA Gateway eportal sedang dijalankan tanpa menghapus sesi.'
    });
});

/**
 * POST /api/logout
 * Putuskan koneksi WhatsApp dan minta generate QR Code baru
 */
app.post('/api/logout', async (req, res) => {
    try {
        console.log('[WA Gateway eportal] Memproses logout perangkat...');
        isLoggingOut = true;
        if (reconnectTimer) {
            clearTimeout(reconnectTimer);
            reconnectTimer = null;
        }
        const oldSock = sock;
        sock = null;
        if (oldSock) {
            try {
                await Promise.race([
                    oldSock.logout(),
                    new Promise((resolve) => setTimeout(resolve, 3000))
                ]);
            } catch (e) {}
            cleanupSocket(oldSock);
        }
        clearAuthDir();
        reconnectAttempts = 0;
        disconnectedSinceAt = 0;
        setConnectionStatus('connecting');
        currentQrRaw = null;
        currentQrImage = null;
        connectedPhone = null;
        connectedName = null;
        isLoggingOut = false;

        // Inisialisasi ulang sekali saja untuk generate QR baru
        scheduleReconnect(1000);

        return res.json({
            success: true,
            message: 'Perangkat berhasil diputuskan. QR Code baru sedang disiapkan.'
        });
    } catch (error) {
        isLoggingOut = false;
        return res.status(500).json({
            success: false,
            message: 'Gagal logout: ' + error.message
        });
    }
});

/**
 * GET /api/health
 * Ping cek status hidup web server Node.js
 */
app.get('/api/health', (req, res) => {
    const healthy = isSocketHealthy();
    res.json({
        status: 'ok',
        server: 'WA Gateway eportal',
        uptime: process.uptime(),
        connected: healthy,
        wa_status: healthy ? 'connected' : connectionStatus,
        reconnect_attempts: reconnectAttempts
    });
});

// =============================================================================
// AUTO-SCHEDULER PENGINGAT WA JURNAL STAFF (WITA / Asia/Makassar)
// =============================================================================

function getWitaDateParts() {
    const now = new Date();
    const fmt = new Intl.DateTimeFormat('en-GB', {
        timeZone: 'Asia/Makassar',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        weekday: 'short',
        hourCycle: 'h23'
    });
    const parts = {};
    for (const p of fmt.formatToParts(now)) {
        parts[p.type] = p.value;
    }
    const hh = parts.hour === '24' ? '00' : parts.hour;
    const weekdayMap = { Mon: 1, Tue: 2, Wed: 3, Thu: 4, Fri: 5, Sat: 6, Sun: 7 };
    return {
        date: `${parts.year}-${parts.month}-${parts.day}`,
        time: `${hh}:${parts.minute}`,
        isoDay: weekdayMap[parts.weekday] || 1
    };
}

function loadSchedulerConfig() {
    if (!fs.existsSync(SCHEDULER_CONFIG_PATH)) {
        return null;
    }
    try {
        const raw = fs.readFileSync(SCHEDULER_CONFIG_PATH, 'utf8');
        const parsed = JSON.parse(raw);
        return parsed && typeof parsed === 'object' ? parsed : null;
    } catch (e) {
        console.error('[Scheduler Jurnal Staff] Gagal membaca scheduler-config.json:', e.message);
        return null;
    }
}

function triggerCronEndpoint(baseEndpointUrl, cronKey, slotLabel) {
    return new Promise((resolve) => {
        try {
            const urlObj = new URL(baseEndpointUrl);
            urlObj.searchParams.set('key', cronKey || '');
            urlObj.searchParams.set('slot', slotLabel);
            urlObj.searchParams.set('source', 'wa_server');

            const isHttps = urlObj.protocol === 'https:';
            const client = isHttps ? https : http;
            const reqOptions = {
                hostname: urlObj.hostname,
                port: urlObj.port || (isHttps ? 443 : 80),
                path: urlObj.pathname + urlObj.search,
                method: 'GET',
                timeout: 180000
            };
            if (isHttps) {
                reqOptions.rejectUnauthorized = false;
            }

            const req = client.request(reqOptions, (res) => {
                let body = '';
                res.on('data', (chunk) => { body += chunk; });
                res.on('end', () => {
                    let parsed = null;
                    try { parsed = JSON.parse(body); } catch (e) {}
                    const result = {
                        triggered_at: new Date().toISOString(),
                        slot: slotLabel,
                        http_code: res.statusCode,
                        response: parsed || body.slice(0, 500)
                    };
                    schedulerLastResult = result;
                    console.log(`[Scheduler Jurnal Staff] Slot ${slotLabel} selesai (HTTP ${res.statusCode}):`, parsed ? (parsed.message || parsed.reason || 'OK') : body.slice(0, 180));
                    resolve(result);
                });
            });

            req.on('timeout', () => {
                req.destroy(new Error('Request timeout (180s)'));
            });

            req.on('error', (err) => {
                schedulerLastResult = {
                    triggered_at: new Date().toISOString(),
                    slot: slotLabel,
                    http_code: 0,
                    error: err.message
                };
                console.error(`[Scheduler Jurnal Staff] Error memanggil endpoint slot ${slotLabel}:`, err.message);
                resolve(schedulerLastResult);
            });

            req.end();
        } catch (err) {
            schedulerLastResult = {
                triggered_at: new Date().toISOString(),
                slot: slotLabel,
                http_code: 0,
                error: err.message
            };
            console.error(`[Scheduler Jurnal Staff] URL tidak valid:`, err.message);
            resolve(schedulerLastResult);
        }
    });
}

function triggerCliFallback(slotLabel) {
    return new Promise((resolve) => {
        const scriptPath = path.resolve(__dirname, '..', 'cron', 'jurnal_staff_reminder.php');
        if (!fs.existsSync(scriptPath)) {
            resolve({ http_code: 0, response: null, error: 'cron script not found' });
            return;
        }
        const args = [scriptPath];
        if (slotLabel) {
            args.push(`--slot=${slotLabel}`);
        }
        execFile('php', args, { timeout: 120000 }, (err, stdout, stderr) => {
            let parsed = null;
            try {
                if (stdout) parsed = JSON.parse(stdout.trim());
            } catch (e) {}
            const ok = !err && parsed && parsed.success !== false;
            const result = {
                triggered_at: new Date().toISOString(),
                slot: slotLabel || 'auto',
                http_code: ok ? 200 : 0,
                via: 'cli_fallback',
                response: parsed || (stdout ? stdout.slice(0, 400) : null),
                error: err ? (stderr || err.message) : null
            };
            schedulerLastResult = result;
            console.log(`[Scheduler Jurnal Staff][CLI] Slot ${slotLabel || 'auto'} selesai:`, parsed ? (parsed.message || parsed.reason || 'OK') : (result.error || 'Done'));
            resolve(result);
        });
    });
}

function triggerIbadahCliFallback() {
    return new Promise((resolve) => {
        const scriptPath = path.resolve(__dirname, '..', 'cron', 'ibadah_reminder.php');
        if (!fs.existsSync(scriptPath)) {
            resolve({ ok: false });
            return;
        }
        execFile('php', [scriptPath], { timeout: 90000 }, (err, stdout) => {
            let parsed = null;
            try {
                if (stdout) parsed = JSON.parse(stdout.trim());
            } catch (e) {}
            if (parsed && (parsed.sent || 0) > 0) {
                console.log(`[Scheduler Ibadah][CLI]`, parsed.message || 'Terkirim');
            }
            resolve({ ok: !err && parsed && parsed.success !== false });
        });
    });
}

function triggerIbadahCron(cfg, wita) {
    const minuteKey = `${wita.date}_${wita.time}`;
    if (lastIbadahMinuteKey === minuteKey || wita.time < '04:00' || wita.time > '22:30') {
        return;
    }
    lastIbadahMinuteKey = minuteKey;

    if (cfg && cfg.portal_url && cfg.cron_key) {
        const ibadahEndpoint = String(cfg.portal_url).replace(/\/+$/, '') + '/cron/ibadah-reminder';
        triggerCronEndpoint(ibadahEndpoint, cfg.cron_key, wita.time).then((res) => {
            const httpOk = res && res.http_code === 200 && (!res.response || res.response.success !== false);
            if (!httpOk) {
                triggerIbadahCliFallback();
            }
        });
    } else {
        triggerIbadahCliFallback();
    }
}

function startReminderScheduler() {
    if (schedulerIntervalHandle) {
        clearInterval(schedulerIntervalHandle);
    }

    const tick = () => {
        const cfg = loadSchedulerConfig();
        const wita = getWitaDateParts();

        // Jalankan pengecekan Ibadah Harian (Sholat -10m, Dzikir, Tilawah, Tadabbur) setiap menit
        triggerIbadahCron(cfg, wita);

        if (cfg && cfg.enabled === false && cfg.push_enabled === false) {
            return;
        }

        const activeDays = (cfg && Array.isArray(cfg.active_days)) ? cfg.active_days.map(Number) : [1, 2, 3, 4, 5, 6];
        const schedules = (cfg && Array.isArray(cfg.schedules))
            ? cfg.schedules.map((s) => String(s).trim()).filter(Boolean).sort()
            : ['09:00', '13:00', '17:00'];

        if (!activeDays.includes(wita.isoDay)) {
            return;
        }
        if (wita.time > '22:30' || schedules.length === 0) {
            return;
        }

        // Cari slot jadwal terakhir yang sudah tiba hari ini (mendukung catch-up jika server baru terhubung setelah menit ke-00)
        let dueSlot = null;
        for (const sc of schedules) {
            if (wita.time >= sc) {
                dueSlot = sc;
            }
        }
        if (!dueSlot) {
            return;
        }

        const slotKey = `${wita.date}_${dueSlot}`;
        if (lastTriggeredSlots.has(slotKey)) {
            return;
        }

        // Bersihkan cache slot lama agar memori tetap ringan
        if (lastTriggeredSlots.size > 30) {
            for (const existingKey of lastTriggeredSlots) {
                if (!existingKey.startsWith(wita.date + '_')) {
                    lastTriggeredSlots.delete(existingKey);
                }
            }
        }

        lastTriggeredSlots.add(slotKey);
        const modeLabel = connectionStatus === 'connected' ? 'WA & Push' : 'Push Notification';
        console.log(`[Scheduler Jurnal Staff] Memicu pengingat otomatis (${modeLabel}) untuk slot ${dueSlot} WITA (${wita.date}, waktu sekarang ${wita.time})...`);

        const runDispatch = (cfg && cfg.cron_endpoint && cfg.cron_key)
            ? triggerCronEndpoint(cfg.cron_endpoint, cfg.cron_key, dueSlot).then((res) => {
                const httpOk = res && res.http_code === 200 && (!res.response || res.response.success !== false);
                if (httpOk) {
                    return res;
                }
                console.warn(`[Scheduler Jurnal Staff] HTTP cron gagal/tidak merespon (HTTP ${res ? res.http_code : 0}), menjalankan fallback CLI PHP...`);
                return triggerCliFallback(dueSlot);
            })
            : triggerCliFallback(dueSlot);

        runDispatch.then((res) => {
            const ok = res && res.http_code === 200 && (!res.response || res.response.success !== false);
            if (!ok) {
                setTimeout(() => {
                    lastTriggeredSlots.delete(slotKey);
                }, 120000);
            }
        });
    };

    schedulerIntervalHandle = setInterval(tick, 25000);
    setTimeout(tick, 4000);
}

/**
 * GET /api/scheduler-status
 * Cek status auto-scheduler pengingat Jurnal Staff pada wa-server
 */
app.get('/api/scheduler-status', (req, res) => {
    const cfg = loadSchedulerConfig();
    res.json({
        success: true,
        wita_now: getWitaDateParts(),
        wa_connected: isSocketHealthy(),
        config_loaded: Boolean(cfg),
        enabled: cfg ? Boolean(cfg.enabled) : false,
        schedules: cfg ? (cfg.schedules || []) : [],
        active_days: cfg ? (cfg.active_days || []) : [],
        cron_endpoint: cfg ? (cfg.cron_endpoint || null) : null,
        last_result: schedulerLastResult
    });
});

// Jalankan HTTP Server (default bind 127.0.0.1 agar tidak terekspos langsung ke internet publik)
const BIND_HOST = process.env.HOST || '127.0.0.1';
async function bootstrap() {
    await loadBaileys();
    loadSentMessageStore();
    app.listen(PORT, BIND_HOST, () => {
        console.log(`========================================================`);
        console.log(` [WA Gateway eportal] Server REST API Berjalan`);
        console.log(` Port: ${PORT} | Node ${process.version} | Baileys ${loadedBaileysVersion}`);
        console.log(` URL : http://127.0.0.1:${PORT}`);
        console.log(`========================================================`);
        connectToWhatsApp();
        startConnectionWatchdog();
        startReminderScheduler();
    });
}

bootstrap().catch((err) => {
    console.error('[WA Gateway eportal] Fatal startup error:', err);
    process.exit(1);
});
