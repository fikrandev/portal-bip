/**
 * WA Gateway Keuangan BIP - Server WhatsApp Mandiri Khusus Modul Pembayaran Siswa
 * Berjalan pada Port 8002 dengan sesi auth terpisah (auth_info_keuangan),
 * sepenuhnya independen dari WA Gateway Pengaturan Sistem (Port 8001).
 */

const path = require('path');
const fs = require('fs');

// Otomatis dukung node_modules lokal ATAU berbagi node_modules dari ../wa-server agar tidak perlu npm install ganda
const sharedNodeModules = path.resolve(__dirname, '..', 'wa-server', 'node_modules');
if (fs.existsSync(sharedNodeModules) && !module.paths.includes(sharedNodeModules)) {
    module.paths.push(sharedNodeModules);
}

const express = require('express');
const cors = require('cors');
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
    const localPkg = path.join(__dirname, 'node_modules', '@whiskeysockets', 'baileys', 'package.json');
    const sharedPkg = path.resolve(__dirname, '..', 'wa-server', 'node_modules', '@whiskeysockets', 'baileys', 'package.json');
    const pkgPath = fs.existsSync(localPkg) ? localPkg : (fs.existsSync(sharedPkg) ? sharedPkg : null);
    if (pkgPath) {
        try {
            loadedBaileysVersion = JSON.parse(fs.readFileSync(pkgPath, 'utf8')).version || 'unknown';
        } catch (e) {}
    }

    const candidates = [
        path.join(__dirname, 'node_modules', '@whiskeysockets', 'baileys', 'lib', 'index.js'),
        path.resolve(__dirname, '..', 'wa-server', 'node_modules', '@whiskeysockets', 'baileys', 'lib', 'index.js'),
    ];
    for (const entry of candidates) {
        if (fs.existsSync(entry)) {
            try {
                mod = await import(pathToFileURL(entry).href);
                break;
            } catch (e) {}
        }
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
const PORT = Number(process.env.PORT || 8002);
const SERVER_NAME = process.env.WA_SERVER_NAME || 'WA Gateway Keuangan BIP';
const AUTH_DIR = path.join(__dirname, 'auth_info_keuangan');
const SENT_CACHE_PATH = path.join(__dirname, 'sent_messages_cache.json');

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
        del(key) { store.delete(String(key)); },
        flushAll() { store.clear(); }
    };
}

const msgRetryCounterCache = createTtlCache(30 * 60 * 1000, 4000);
const jidLookupCache = createTtlCache(12 * 60 * 60 * 1000, 5000);
const SENT_STORE_MAX = 2000;
const SENT_STORE_TTL_MS = 7 * 24 * 60 * 60 * 1000;
const sentMessageStore = new Map();
let sentStoreSaveTimer = null;

function normalizeJidSafe(jid) {
    if (!jid) return '';
    if (typeof jidNormalizedUser === 'function') {
        try { return jidNormalizedUser(jid); } catch (e) {}
    }
    return String(jid).replace(/:\d+@/, '@');
}

function loadSentMessageStore() {
    try {
        if (!fs.existsSync(SENT_CACHE_PATH)) return;
        const parsed = JSON.parse(
            fs.readFileSync(SENT_CACHE_PATH, 'utf8'),
            BufferJSON && BufferJSON.reviver ? BufferJSON.reviver : undefined
        );
        if (!Array.isArray(parsed)) return;
        const cutoff = Date.now() - SENT_STORE_TTL_MS;
        for (const entry of parsed) {
            if (entry && entry.id && entry.message && (!entry.ts || entry.ts >= cutoff)) {
                sentMessageStore.set(String(entry.id), { message: entry.message, ts: entry.ts || Date.now() });
            }
        }
        while (sentMessageStore.size > SENT_STORE_MAX) {
            const firstKey = sentMessageStore.keys().next().value;
            if (firstKey !== undefined) sentMessageStore.delete(firstKey);
        }
    } catch (e) {}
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
        } catch (e) {}
    }, 1500);
}

function rememberSentMessage(key, message) {
    if (!key || !key.id || !message) return;
    sentMessageStore.set(String(key.id), { message, ts: Date.now() });
    while (sentMessageStore.size > SENT_STORE_MAX) {
        const firstKey = sentMessageStore.keys().next().value;
        if (firstKey !== undefined) sentMessageStore.delete(firstKey);
    }
    scheduleSaveSentMessageStore();
}

function getStoredMessage(key) {
    if (!key || !key.id) return undefined;
    const entry = sentMessageStore.get(String(key.id));
    return entry && entry.message ? entry.message : undefined;
}

function clearSentMessageStore() {
    sentMessageStore.clear();
    msgRetryCounterCache.flushAll();
    jidLookupCache.flushAll();
    try { if (fs.existsSync(SENT_CACHE_PATH)) fs.unlinkSync(SENT_CACHE_PATH); } catch (e) {}
}

// loadSentMessageStore() dipanggil di bootstrap() setelah loadBaileys() memuat BufferJSON

app.use(cors());
app.use(express.json({ limit: '10mb' }));
app.use(express.urlencoded({ extended: true, limit: '10mb' }));

let sock = null;
let currentQrRaw = null;
let currentQrImage = null;
let connectionStatus = 'initializing';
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
let consecutiveSendTimeouts = 0;

const VERSION_CACHE_TTL_MS = 6 * 60 * 60 * 1000;
const CONNECTING_STUCK_TIMEOUT_MS = 75 * 1000;
const HARD_RESTART_DISCONNECTED_MS = 6 * 60 * 1000;

if (!fs.existsSync(AUTH_DIR)) {
    fs.mkdirSync(AUTH_DIR, { recursive: true });
}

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
    if (!ws) return true;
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
        if (isSocketHealthy()) return resolve(true);
        const start = Date.now();
        const iv = setInterval(() => {
            if (isSocketHealthy()) {
                clearInterval(iv);
                return resolve(true);
            }
            if (Date.now() - start >= timeoutMs || connectionStatus === 'qr_ready') {
                clearInterval(iv);
                return resolve(false);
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

function forceReconnect(reason = 'manual', delayMs = 1000) {
    if (isLoggingOut) return;
    console.warn(`[${SERVER_NAME}] Force reconnect (${reason})...`);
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

function formatToJid(number) {
    let clean = (number || '').toString().replace(/[^0-9]/g, '');
    if (!clean) return null;
    if (clean.startsWith('0')) {
        clean = '62' + clean.slice(1);
    } else if (clean.startsWith('8')) {
        clean = '62' + clean;
    }
    return clean.endsWith('@s.whatsapp.net') ? clean : `${clean}@s.whatsapp.net`;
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
    } catch (e) {}
    return cachedBaileysVersion || [2, 3000, 1057620564];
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

function isStandardPnJid(jidStr) {
    return typeof jidStr === 'string' && /^\d{8,16}@s\.whatsapp\.net$/.test(jidStr);
}

function clearAuthDir() {
    try {
        if (fs.existsSync(AUTH_DIR)) {
            fs.rmSync(AUTH_DIR, { recursive: true, force: true });
        }
        fs.mkdirSync(AUTH_DIR, { recursive: true });
        clearSentMessageStore();
    } catch (err) {
        console.error(`[${SERVER_NAME}] Gagal bersihkan auth:`, err.message);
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
                // WAJIB hanya terima JID nomor telepon standar (@s.whatsapp.net), JANGAN pernah kirim ke @lid di Baileys 6.x (memicu 400 bad-request)
                if (isStandardPnJid(normalized)) {
                    jidLookupCache.set(cleanNum, normalized);
                    return normalized;
                }
            }
        }
    } catch (e) {}
    return rawJid;
}

async function connectToWhatsApp() {
    if (isLoggingOut) return;
    if (isConnecting) {
        const stuckMs = Date.now() - connectingStartedAt;
        if (connectingStartedAt > 0 && stuckMs > CONNECTING_STUCK_TIMEOUT_MS) {
            isConnecting = false;
        } else {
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
        if (sock) {
            const oldSock = sock;
            sock = null;
            cleanupSocket(oldSock);
        }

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
            auth: { creds: state.creds, keys: cachedKeys },
            browser: browserTuple,
            msgRetryCounterCache,
            getMessage: async (key) => getStoredMessage(key),
            syncFullHistory: false,
            markOnlineOnConnect: false,
            generateHighQualityLinkPreview: false,
            keepAliveIntervalMs: 25000,
            connectTimeoutMs: 45000,
            defaultQueryTimeoutMs: 45000,
            retryRequestDelayMs: 1500,
            maxMsgRetryCount: 5
        });
        sock = currentSock;

        try {
            if (currentSock.ws && typeof currentSock.ws.on === 'function') {
                currentSock.ws.on('error', (wsErr) => {
                    if (sock !== currentSock) return;
                    lastConnectionError = `WS error: ${wsErr?.message || 'unknown'}`;
                });
            }
        } catch (e) {}

        currentSock.ev.on('creds.update', async () => {
            if (sock !== currentSock || isLoggingOut) return;
            try { await saveCreds(); } catch (e) {}
        });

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

        currentSock.ev.on('connection.update', async (update) => {
            if (sock !== currentSock) return;
            const { connection, lastDisconnect, qr } = update;
            lastActivityAt = Date.now();

            if (qr) {
                currentQrRaw = qr;
                setConnectionStatus('qr_ready');
                connectedPhone = null;
                connectedName = null;
                disconnectedSinceAt = 0;
                isConnecting = false;
                connectingStartedAt = 0;
                try {
                    currentQrImage = await QRCode.toDataURL(qr, {
                        width: 300,
                        margin: 2,
                        color: { dark: '#0f172a', light: '#ffffff' }
                    });
                } catch (e) {}
            }

            if (connection === 'open') {
                setConnectionStatus('connected');
                currentQrRaw = null;
                currentQrImage = null;
                reconnectAttempts = 0;
                consecutiveSendTimeouts = 0;
                disconnectedSinceAt = 0;
                lastConnectionError = null;
                lastOpenAt = Date.now();
                isConnecting = false;
                connectingStartedAt = 0;

                const userJid = currentSock.user?.id || '';
                connectedPhone = userJid.split(':')[0].split('@')[0] || null;
                connectedName = currentSock.user?.name || SERVER_NAME;
                console.log(`[${SERVER_NAME}] TERHUBUNG: +${connectedPhone || '-'} (${connectedName})`);
            }

            if (connection === 'close') {
                isConnecting = false;
                connectingStartedAt = 0;
                const statusCode = lastDisconnect?.error?.output?.statusCode || lastDisconnect?.error?.statusCode || 0;
                lastConnectionError = lastDisconnect?.error?.message || `Disconnect code ${statusCode}`;
                setConnectionStatus('disconnected');
                connectedPhone = null;
                connectedName = null;
                if (!disconnectedSinceAt) disconnectedSinceAt = Date.now();

                if (isLoggingOut) return;

                if (statusCode === DisconnectReason.loggedOut || statusCode === 401) {
                    clearAuthDir();
                    reconnectAttempts = 0;
                    scheduleReconnect(1500);
                } else {
                    reconnectAttempts++;
                    const delay = Math.min(30000, 1500 * Math.min(reconnectAttempts, 10));
                    scheduleReconnect(delay);
                }
            }
        });
    } catch (err) {
        isConnecting = false;
        connectingStartedAt = 0;
        lastConnectionError = err?.message || String(err);
        setConnectionStatus('disconnected');
        if (!disconnectedSinceAt) disconnectedSinceAt = Date.now();
        reconnectAttempts++;
        scheduleReconnect(Math.min(30000, 2000 * reconnectAttempts));
    }
}

setInterval(() => {
    if (isLoggingOut) return;
    const now = Date.now();
    if (connectionStatus === 'connected' && (!sock || !isSocketWsOpen(sock))) {
        forceReconnect('watchdog_ws_closed', 1000);
        return;
    }
    if (connectionStatus === 'connecting' && connectingStartedAt > 0 && (now - connectingStartedAt) > CONNECTING_STUCK_TIMEOUT_MS) {
        forceReconnect('watchdog_connecting_stuck', 1000);
        return;
    }
    if (connectionStatus === 'disconnected' && !reconnectTimer && !isConnecting) {
        scheduleReconnect(1000);
        return;
    }
    if (
        hasSavedAuthSession() &&
        connectionStatus !== 'qr_ready' &&
        disconnectedSinceAt > 0 &&
        (now - disconnectedSinceAt) > HARD_RESTART_DISCONNECTED_MS &&
        reconnectAttempts >= 8
    ) {
        process.exit(1);
    }
}, 30000);

process.on('unhandledRejection', (reason) => {
    const msg = reason && reason.message ? reason.message : String(reason);
    if (/Connection Closed|Stream Errored|Timed Out|WebSocket/i.test(msg) && connectionStatus === 'connected' && !isSocketWsOpen(sock)) {
        forceReconnect('unhandled_ws_rejection', 1500);
    }
});

process.on('uncaughtException', (err) => {
    console.error(`[${SERVER_NAME}] Uncaught Exception:`, err?.stack || err);
    if (err && /EADDRINUSE/i.test(String(err.code || err.message))) {
        process.exit(1);
    }
});

// REST API
app.get('/health', (req, res) => {
    res.json({ ok: true, server_name: SERVER_NAME, port: PORT, status: isSocketHealthy() ? 'connected' : connectionStatus });
});

app.get('/api/status', (req, res) => {
    const healthy = isSocketHealthy();
    if (connectionStatus === 'connected' && !healthy) {
        forceReconnect('status_check_zombie', 1000);
    }
    res.json({
        success: true,
        status: healthy ? 'connected' : connectionStatus,
        server_name: SERVER_NAME,
        port: PORT,
        connected: healthy,
        phone: connectedPhone,
        name: connectedName || SERVER_NAME,
        has_qr: Boolean(currentQrImage),
        reconnect_attempts: reconnectAttempts,
        last_open_at: lastOpenAt ? new Date(lastOpenAt).toISOString() : null,
        last_error: lastConnectionError
    });
});

app.get('/api/qr', (req, res) => {
    if (isSocketHealthy()) {
        return res.json({
            success: true,
            status: 'connected',
            server_name: SERVER_NAME,
            phone: connectedPhone,
            message: 'Perangkat WA Keuangan sudah terhubung.'
        });
    }
    if (!currentQrImage) {
        return res.json({
            success: false,
            status: connectionStatus,
            server_name: SERVER_NAME,
            message: 'QR Code sedang disiapkan, silakan tunggu sebentar...'
        });
    }
    res.json({
        success: true,
        status: 'qr_ready',
        server_name: SERVER_NAME,
        qr_image: currentQrImage,
        qr_raw: currentQrRaw
    });
});

app.post('/api/send', async (req, res) => {
    try {
        const number = req.body.number || req.body.phone || req.body.target;
        const message = req.body.message || req.body.text;

        if (!number) {
            return res.status(400).json({ success: false, message: 'Nomor WhatsApp tujuan wajib diisi.' });
        }
        if (!message) {
            return res.status(400).json({ success: false, message: 'Isi pesan tidak boleh kosong.' });
        }

        if (!isSocketHealthy()) {
            if (connectionStatus === 'connected' && !isSocketWsOpen(sock)) {
                forceReconnect('send_zombie_ws', 500);
            } else if (connectionStatus === 'disconnected' && hasSavedAuthSession() && !reconnectTimer && !isConnecting) {
                scheduleReconnect(500);
            }
            if (hasSavedAuthSession() && connectionStatus !== 'qr_ready') {
                await waitForConnected(4000);
            }
        }

        if (!isSocketHealthy()) {
            return res.status(503).json({
                success: false,
                status: connectionStatus,
                message: `${SERVER_NAME} belum terhubung. Silakan scan QR Code di tab WA Gateway Pembayaran Siswa.`
            });
        }

        const jid = formatToJid(number);
        if (!jid) {
            return res.status(400).json({ success: false, message: `Format nomor tidak valid: ${number}` });
        }

        const targetClean = jid.replace('@s.whatsapp.net', '');
        const isSelf = Boolean(connectedPhone && targetClean === connectedPhone);
        const selfCandidate = (isSelf && sock.user && sock.user.id) ? (normalizeJidSafe(sock.user.id) || jid) : jid;
        let targetJid = isSelf
            ? (isStandardPnJid(selfCandidate) ? selfCandidate : jid)
            : (await resolveCanonicalJid(sock, jid));
        if (!isStandardPnJid(targetJid)) {
            targetJid = jid;
        }

        const textBody = String(message);
        const sendWithTimeout = (destJid) => Promise.race([
            sock.sendMessage(destJid, { text: textBody }),
            new Promise((_, reject) => setTimeout(() => reject(new Error('Send message timed out (20s)')), 20000))
        ]);

        let sendRes;
        try {
            sendRes = await sendWithTimeout(targetJid);
        } catch (firstErr) {
            const firstMsg = firstErr?.message || String(firstErr);
            const isBadReq = /bad-request/i.test(firstMsg) || Number(firstErr?.output?.statusCode || firstErr?.data) === 400;
            console.error(`[${SERVER_NAME}] Send attempt 1 failed (${targetJid}):`, firstMsg, firstErr?.output?.payload || firstErr?.data || '');
            if (!isBadReq) {
                throw firstErr;
            }

            // Auto-recovery saat WhatsApp mengembalikan 400 bad-request:
            // 1. Bersihkan cache JID & file session kontak yang mungkin korup
            jidLookupCache.del(targetClean);
            clearContactSessionFiles(targetClean);

            // 2. Refresh session Signal secara paksa jika method tersedia, lalu retry dengan JID standar @s.whatsapp.net
            try {
                if (typeof sock.assertSessions === 'function') {
                    await Promise.race([
                        sock.assertSessions([jid], true),
                        new Promise((_, reject) => setTimeout(() => reject(new Error('assertSessions_timeout')), 4000))
                    ]);
                }
            } catch (assertErr) {
                console.warn(`[${SERVER_NAME}] assertSessions retry skipped:`, assertErr?.message || assertErr);
            }

            sendRes = await sendWithTimeout(jid);
        }

        if (sendRes && sendRes.key && sendRes.key.id) {
            // Simpan payload teks murni { conversation } agar re-enkripsi Signal retry di Baileys v7 selalu valid (bebas error 'Menunggu pesan ini')
            rememberSentMessage(sendRes.key, { conversation: textBody });
        }

        consecutiveSendTimeouts = 0;
        lastActivityAt = Date.now();

        return res.json({
            success: true,
            status: 'success',
            server_name: SERVER_NAME,
            target: targetClean,
            message_id: sendRes?.key?.id || null
        });
    } catch (err) {
        const errMsg = err?.message || String(err);
        const isBadReq = /bad-request/i.test(errMsg) || Number(err?.output?.statusCode || err?.data) === 400;
        console.error(`[${SERVER_NAME}] /api/send error:`, errMsg, err?.output?.payload || err?.data || '');
        if (/timed out|Connection Closed|Stream Errored/i.test(errMsg)) {
            consecutiveSendTimeouts++;
            if (consecutiveSendTimeouts >= 2) {
                forceReconnect('consecutive_send_timeout', 800);
            }
        }
        const friendlyMsg = isBadReq
            ? `bad-request [Baileys ${loadedBaileysVersion}] (WhatsApp menolak stanza pengiriman). Pastikan Baileys sudah v7.1.1+ ('npm install'), lalu klik Putuskan Koneksi & Scan QR ulang.`
            : errMsg;
        return res.status(500).json({ success: false, message: friendlyMsg, raw_error: errMsg, baileys_version: loadedBaileysVersion });
    }
});

app.post('/api/logout', async (req, res) => {
    isLoggingOut = true;
    try {
        if (reconnectTimer) {
            clearTimeout(reconnectTimer);
            reconnectTimer = null;
        }
        if (sock) {
            try { await sock.logout(); } catch (e) {}
            const oldSock = sock;
            sock = null;
            cleanupSocket(oldSock);
        }
        clearAuthDir();
        currentQrRaw = null;
        currentQrImage = null;
        connectedPhone = null;
        connectedName = null;
        reconnectAttempts = 0;
        setConnectionStatus('disconnected');
    } finally {
        isLoggingOut = false;
    }
    scheduleReconnect(1000);
    return res.json({ success: true, message: 'Sesi WhatsApp Keuangan diputuskan. QR Code baru sedang disiapkan.' });
});

async function bootstrap() {
    await loadBaileys();
    loadSentMessageStore();
    app.listen(PORT, '127.0.0.1', () => {
        console.log(`[${SERVER_NAME}] Listening on http://127.0.0.1:${PORT} (Node ${process.version}, Baileys ${loadedBaileysVersion})`);
        connectToWhatsApp();
    });
}

bootstrap().catch((err) => {
    console.error(`[${SERVER_NAME}] Fatal startup error:`, err);
    process.exit(1);
});
