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
const {
    default: makeWASocket,
    useMultiFileAuthState,
    DisconnectReason,
    fetchLatestBaileysVersion
} = require('@whiskeysockets/baileys');

const app = express();
const PORT = process.env.PORT || 8001;
const AUTH_DIR = path.join(__dirname, 'auth_info_baileys');
const SCHEDULER_CONFIG_PATH = path.join(__dirname, 'scheduler-config.json');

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
let lastConnectionError = null;

// Pastikan direktori auth ada
if (!fs.existsSync(AUTH_DIR)) {
    fs.mkdirSync(AUTH_DIR, { recursive: true });
}

// Logger silent untuk pino agar tidak spam di console
const logger = pino({ level: 'silent' });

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
    if (reconnectTimer) {
        clearTimeout(reconnectTimer);
        reconnectTimer = null;
    }
    reconnectTimer = setTimeout(() => {
        reconnectTimer = null;
        connectToWhatsApp();
    }, delayMs);
}

async function getBaileysVersionSafe() {
    if (cachedBaileysVersion) {
        return cachedBaileysVersion;
    }
    try {
        const res = await Promise.race([
            fetchLatestBaileysVersion(),
            new Promise((_, reject) => setTimeout(() => reject(new Error('timeout')), 5000))
        ]);
        if (res && res.version) {
            cachedBaileysVersion = res.version;
            return res.version;
        }
    } catch (e) {
        console.warn('[WA Gateway eportal] fetchLatestBaileysVersion fallback:', e.message);
    }
    return [2, 3000, 1023223821];
}

/**
 * Inisialisasi Koneksi WhatsApp Baileys
 */
async function connectToWhatsApp() {
    if (isConnecting) {
        console.log('[WA Gateway eportal] Koneksi sedang diinisialisasi, melewati duplikat...');
        return;
    }
    isConnecting = true;

    try {
        if (reconnectTimer) {
            clearTimeout(reconnectTimer);
            reconnectTimer = null;
        }

        // Bersihkan socket lama agar event dari socket lama tidak mengganggu socket baru
        if (sock) {
            try { sock.ev.removeAllListeners('connection.update'); } catch (e) {}
            try { sock.ev.removeAllListeners('creds.update'); } catch (e) {}
            try { sock.end(); } catch (e) {}
            sock = null;
        }

        console.log('[WA Gateway eportal] Menginisialisasi session WhatsApp...');
        connectionStatus = 'connecting';
        currentQrRaw = null;
        currentQrImage = null;

        if (!fs.existsSync(AUTH_DIR)) {
            fs.mkdirSync(AUTH_DIR, { recursive: true });
        }

        const { state, saveCreds } = await useMultiFileAuthState(AUTH_DIR);
        const version = await getBaileysVersionSafe();

        const currentSock = makeWASocket({
            version,
            logger,
            printQRInTerminal: true, // Tampilkan juga di console terminal jika dibuka manual
            auth: state,
            browser: ['WA Gateway eportal', 'Chrome', '1.0.0'], // Nama perangkat tertaut di WhatsApp HP
            syncFullHistory: false,
            generateHighQualityLinkPreview: false,
            connectTimeoutMs: 60000,
            defaultQueryTimeoutMs: 60000
        });
        sock = currentSock;

        // Event: Update Kredensial
        currentSock.ev.on('creds.update', () => {
            if (sock !== currentSock || isLoggingOut) return;
            saveCreds();
        });

        // Event: Update Status Koneksi & QR Code
        currentSock.ev.on('connection.update', async (update) => {
            // Abaikan event dari socket lama yang sudah digantikan
            if (sock !== currentSock) return;

            const { connection, lastDisconnect, qr } = update;

            // Jika menerima QR Code baru
            if (qr) {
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
                    connectionStatus = 'qr_ready';
                    console.log('[WA Gateway eportal] QR Code baru siap di-scan.');
                } catch (err) {
                    console.error('[WA Gateway eportal] Gagal generate gambar QR:', err.message);
                }
            }

            // Jika status koneksi berubah
            if (connection === 'close') {
                if (isLoggingOut) return;

                const statusCode = lastDisconnect?.error?.output?.statusCode;
                const shouldReconnect = statusCode !== DisconnectReason.loggedOut;
                lastConnectionError = `Disconnect code: ${statusCode || 'unknown'} (${lastDisconnect?.error?.message || 'closed'})`;
                
                console.log(`[WA Gateway eportal] Koneksi ditutup. Alasan: ${statusCode}, Reconnect: ${shouldReconnect}`);
                
                connectionStatus = 'disconnected';
                currentQrRaw = null;
                currentQrImage = null;
                connectedPhone = null;
                connectedName = null;

                if (shouldReconnect) {
                    reconnectAttempts++;
                    const delay = Math.min(reconnectAttempts * 2000, 10000);
                    console.log(`[WA Gateway eportal] Mencoba menghubungkan kembali dalam ${delay / 1000} detik...`);
                    scheduleReconnect(delay);
                } else {
                    console.log('[WA Gateway eportal] Device ter-logout. Membersihkan auth...');
                    clearAuthDir();
                    reconnectAttempts = 0;
                    scheduleReconnect(1500);
                }
            } else if (connection === 'open') {
                reconnectAttempts = 0;
                lastConnectionError = null;
                connectionStatus = 'connected';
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
        connectionStatus = 'disconnected';
        scheduleReconnect(5000);
    } finally {
        isConnecting = false;
    }
}

/**
 * Hapus berkas session auth saat logout
 */
function clearAuthDir() {
    try {
        if (fs.existsSync(AUTH_DIR)) {
            fs.rmSync(AUTH_DIR, { recursive: true, force: true });
        }
        fs.mkdirSync(AUTH_DIR, { recursive: true });
        console.log('[WA Gateway eportal] Folder auth session berhasil dibersihkan.');
    } catch (err) {
        console.error('[WA Gateway eportal] Gagal membersihkan auth dir:', err.message);
    }
}

// =============================================================================
// REST API ENDPOINTS UNTUK PORTAL BIP (PHP & WEB)
// =============================================================================

/**
 * GET /api/status
 * Cek status server, apakah terhubung, sedang menunggu scan, atau disconnect
 */
app.get('/api/status', (req, res) => {
    res.json({
        success: true,
        status: connectionStatus,
        server_name: 'WA Gateway eportal',
        connected: connectionStatus === 'connected',
        phone: connectedPhone,
        name: connectedName || 'WA Gateway eportal',
        has_qr: Boolean(currentQrImage),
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

        if (connectionStatus !== 'connected' || !sock) {
            return res.status(503).json({
                success: false,
                status: connectionStatus,
                message: 'Server WA Gateway eportal belum terhubung. Silakan lakukan scan QR Code terlebih dahulu.'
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
            targetJid = sock.user.id;
        }

        // Kirim pesan
        const sent = await sock.sendMessage(targetJid, { text: message });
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
        console.error('[WA Gateway eportal] Gagal mengirim pesan:', error);
        return res.status(500).json({
            success: false,
            message: 'Gagal mengirim pesan: ' + (error.message || 'Kesalahan internal server gateway.'),
            error: error.message
        });
    }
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
            try { oldSock.ev.removeAllListeners('connection.update'); } catch (e) {}
            try { oldSock.ev.removeAllListeners('creds.update'); } catch (e) {}
            try {
                await Promise.race([
                    oldSock.logout(),
                    new Promise((resolve) => setTimeout(resolve, 3000))
                ]);
            } catch (e) {}
            try { oldSock.end(); } catch (e) {}
        }
        clearAuthDir();
        reconnectAttempts = 0;
        connectionStatus = 'connecting';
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
    res.json({
        status: 'ok',
        server: 'WA Gateway eportal',
        uptime: process.uptime(),
        connected: connectionStatus === 'connected'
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
        wa_connected: connectionStatus === 'connected',
        config_loaded: Boolean(cfg),
        enabled: cfg ? Boolean(cfg.enabled) : false,
        schedules: cfg ? (cfg.schedules || []) : [],
        active_days: cfg ? (cfg.active_days || []) : [],
        cron_endpoint: cfg ? (cfg.cron_endpoint || null) : null,
        last_result: schedulerLastResult
    });
});

// Jalankan HTTP Server
app.listen(PORT, '0.0.0.0', () => {
    console.log(`========================================================`);
    console.log(` [WA Gateway eportal] Server REST API Berjalan`);
    console.log(` Port: ${PORT}`);
    console.log(` URL : http://127.0.0.1:${PORT}`);
    console.log(`========================================================`);
    connectToWhatsApp();
    startReminderScheduler();
});
