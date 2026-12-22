#!/usr/bin/env node
/**
 * Gateway WhatsApp mandiri berbasis Baileys (tanpa layanan pihak ketiga).
 *
 * Cara menjalankan:
 *   npm install
 *   npm run whatsapp          (atau: node server.js)
 *
 * Endpoint yang disediakan (sama dengan yang dipakai Laravel):
 *   GET  /health
 *   GET  /status/{deviceId}
 *   GET  /qr/{deviceId}?force=true
 *   POST /send
 *   POST /disconnect/{deviceId}
 *
 * Konfigurasi lewat environment variable (opsional):
 *   WA_PORT        Port server (default 3000, fallback ke PORT)
 *   WA_HOST        Alamat bind (default 0.0.0.0)
 *   WA_AUTH_DIR    Folder penyimpanan sesi (default storage/app/whatsapp)
 *   WA_API_KEY     Jika diisi, semua endpoint kecuali /health wajib
 *                  menyertakan header X-API-Key atau Authorization: Bearer
 *   WA_DEVICE_ID   Device ID bawaan jika payload /send tidak menyebutkan
 *   WA_LOG_LEVEL   Level log Baileys: silent|error|warn|info|debug (default silent)
 */

import http from 'node:http';
import path from 'node:path';
import dns from 'node:dns/promises';
import { timingSafeEqual } from 'node:crypto';
import { fileURLToPath } from 'node:url';
import { existsSync } from 'node:fs';
import { mkdir, readdir, rm } from 'node:fs/promises';
import QRCode from 'qrcode';
import pino from 'pino';
import makeWASocket, {
    Browsers,
    DisconnectReason,
    useMultiFileAuthState,
} from 'baileys';

const __dirname = path.dirname(fileURLToPath(import.meta.url));

const PORT = parsePositiveInt(process.env.WA_PORT || process.env.PORT, 3000);
const HOST = (process.env.WA_HOST || '0.0.0.0').trim();
const API_KEY = (process.env.WA_API_KEY || '').trim();
const AUTH_ROOT = path.resolve(
    process.env.WA_AUTH_DIR || path.join(__dirname, 'storage', 'app', 'whatsapp')
);
const DEVICE_ID_PATTERN = /^[A-Za-z0-9_-]{1,60}$/;
const SESSION_DIR_FILE = 'creds.json';
const DEFAULT_DEVICE_ID = DEVICE_ID_PATTERN.test(String(process.env.WA_DEVICE_ID || 'absenpegawai').trim())
    ? String(process.env.WA_DEVICE_ID || 'absenpegawai').trim()
    : 'absenpegawai';
const LOG_LEVEL = process.env.WA_LOG_LEVEL || 'silent';

function parsePositiveInt(value, fallback) {
    const number = Number.parseInt(String(value ?? ''), 10);
    return Number.isFinite(number) && number > 0 ? number : fallback;
}

function normalizeDeviceId(value) {
    const deviceId = String(value ?? '').trim();
    return DEVICE_ID_PATTERN.test(deviceId) ? deviceId : null;
}

function normalizePhone(value) {
    let digits = String(value ?? '').replace(/\D+/g, '');

    if (!digits) return '';

    if (digits.startsWith('00')) {
        digits = digits.slice(2);
    }

    if (digits.startsWith('620')) {
        digits = `62${digits.slice(3)}`;
    } else if (digits.startsWith('0')) {
        digits = `62${digits.slice(1)}`;
    } else if (digits.startsWith('8')) {
        digits = `62${digits}`;
    }

    return digits;
}

function phoneFromContact(contact) {
    if (!contact) return null;

    const candidates = [contact.phoneNumber, contact.id].filter(Boolean);

    for (const candidate of candidates) {
        const raw = String(candidate);
        if (raw.includes('@lid')) continue;

        const user = raw.split('@')[0].split(':')[0];
        const digits = user.replace(/\D+/g, '');
        if (digits) return digits;
    }

    return null;
}

function safeEqual(a, b) {
    const left = Buffer.from(String(a));
    const right = Buffer.from(String(b));

    if (left.length !== right.length) return false;

    return timingSafeEqual(left, right);
}

function withTimeout(promise, ms) {
    let timer;
    return Promise.race([
        promise,
        new Promise((_, reject) => {
            timer = setTimeout(() => reject(new Error('Waktu habis.')), ms);
        }),
    ]).finally(() => clearTimeout(timer));
}

async function resolveWhatsAppDns() {
    let timer;
    try {
        await Promise.race([
            dns.lookup('web.whatsapp.com'),
            new Promise((_, reject) => {
                timer = setTimeout(() => reject(new Error('timeout')), 2500);
            }),
        ]);
        return 'Connected';
    } catch {
        return 'Disconnected';
    } finally {
        if (timer) clearTimeout(timer);
    }
}

/**
 * Satu sesi WhatsApp per device ID. Sesi disimpan di
 * storage/app/whatsapp/{deviceId}/ sehingga tetap tertaut setelah restart.
 */
class WhatsAppDevice {
    constructor(deviceId) {
        this.deviceId = deviceId;
        this.dir = path.join(AUTH_ROOT, deviceId);
        this.sock = null;
        this.status = 'disconnected';
        this.qrDataUrl = null;
        this.phoneNumber = null;
        this.lastError = null;
        this.paused = false;
        this.starting = false;
        this.generation = 0;
        this.reconnectTimer = null;
        this.reconnectAttempt = 0;
        this.listeners = new Set();
    }

    hasStoredCredentials() {
        return existsSync(path.join(this.dir, SESSION_DIR_FILE));
    }

    setStatus(status) {
        if (this.status === status) return;

        this.status = status;
        for (const listener of [...this.listeners]) {
            try {
                listener();
            } catch {
                // Abaikan error listener.
            }
        }
    }

    messageForStatus() {
        switch (this.status) {
            case 'connected':
                return 'Nomor sudah tertaut. Pesan siap dikirim lewat WhatsApp.';
            case 'pending':
                return 'Pindai QR dari WhatsApp di HP: Perangkat tertaut → Tautkan perangkat.';
            case 'connecting':
            case 'initializing':
                return 'Menyiapkan koneksi WhatsApp…';
            case 'error':
                return this.lastError || 'Gateway gagal terhubung. Muat ulang QR untuk mencoba lagi.';
            default:
                return 'Belum terhubung. Tekan Muat ulang QR untuk menautkan perangkat.';
        }
    }

    snapshot() {
        return {
            success: true,
            status: this.status,
            phone_number: this.phoneNumber,
            qr: this.qrDataUrl,
            message: this.messageForStatus(),
        };
    }

    startIfNeeded() {
        if (this.sock || this.starting || this.paused || this.reconnectTimer) return;

        this.starting = true;
        this.connect()
            .catch((error) => {
                console.error(`[WA:${this.deviceId}] Gagal memulai sesi: ${error?.message || error}`);
                this.sock = null;
                this.qrDataUrl = null;
                this.lastError = `Gagal memulai sesi WhatsApp: ${error?.message || error}`;
                this.paused = true;
                this.setStatus('error');
            })
            .finally(() => {
                this.starting = false;
            });
    }

    async connect() {
        const generation = ++this.generation;

        this.lastError = null;
        this.qrDataUrl = null;
        this.setStatus('initializing');

        await mkdir(this.dir, { recursive: true });
        const { state, saveCreds } = await useMultiFileAuthState(this.dir);

        if (generation !== this.generation || this.paused) return;

        const storedPhone = phoneFromContact(state.creds?.me);
        if (storedPhone) this.phoneNumber = storedPhone;

        if (state.creds?.registered) {
            this.setStatus('connecting');
        }

        const sock = makeWASocket({
            auth: state,
            logger: pino({ level: LOG_LEVEL }),
            browser: Browsers.ubuntu('Chrome'),
            syncFullHistory: false,
            shouldSyncHistoryMessage: () => false,
            markOnlineOnConnect: true,
            generateHighQualityLinkPreview: false,
        });

        if (generation !== this.generation || this.paused) {
            try {
                await sock.end(undefined);
            } catch {
                // Abaikan.
            }
            return;
        }

        this.sock = sock;

        sock.ev.on('creds.update', () => {
            if (this.sock !== sock) return;

            saveCreds().catch((error) => {
                console.error(`[WA:${this.deviceId}] Gagal menyimpan kredensial: ${error?.message || error}`);
            });
        });

        sock.ev.on('connection.update', (update) => {
            if (this.sock !== sock) return;

            this.handleConnectionUpdate(sock, update).catch((error) => {
                console.error(`[WA:${this.deviceId}] Error connection.update: ${error?.message || error}`);
            });
        });
    }

    async handleConnectionUpdate(sock, update) {
        const { connection, lastDisconnect, qr } = update || {};

        if (qr) {
            try {
                const dataUrl = await QRCode.toDataURL(qr, {
                    errorCorrectionLevel: 'L',
                    margin: 1,
                    width: 320,
                });

                if (this.sock !== sock || this.paused) return;

                this.qrDataUrl = dataUrl;
                this.phoneNumber = null;
                this.lastError = null;
                this.setStatus('pending');
            } catch (error) {
                this.lastError = `Gagal membuat QR: ${error?.message || error}`;
                this.setStatus('error');
                return;
            }
        }

        if (connection === 'connecting') {
            if (this.status !== 'pending') this.setStatus('connecting');
            return;
        }

        if (connection === 'open') {
            this.reconnectAttempt = 0;
            this.qrDataUrl = null;
            this.lastError = null;
            this.phoneNumber = phoneFromContact(sock.user) || this.phoneNumber;
            this.setStatus('connected');
            console.log(`[WA:${this.deviceId}] Terhubung sebagai ${this.phoneNumber || '(nomor tidak diketahui)'}.`);
            return;
        }

        if (connection === 'close') {
            await this.handleClose(sock, lastDisconnect);
        }
    }

    async handleClose(sock, lastDisconnect) {
        if (this.sock === sock) this.sock = null;

        this.qrDataUrl = null;

        if (this.paused) return;

        const error = lastDisconnect?.error;
        const statusCode = error?.output?.statusCode ?? error?.statusCode;

        if (statusCode === DisconnectReason.loggedOut) {
            this.paused = true;
            this.phoneNumber = null;
            this.lastError = 'Sesi WhatsApp keluar. Pindai QR kembali untuk menautkan perangkat.';
            await rm(this.dir, { recursive: true, force: true });
            this.setStatus('disconnected');
            console.warn(`[WA:${this.deviceId}] Sesi keluar (logged out).`);
            return;
        }

        if (statusCode === DisconnectReason.connectionReplaced) {
            this.paused = true;
            this.phoneNumber = null;
            this.lastError = 'Sesi digantikan oleh perangkat lain. Muat ulang QR untuk menautkan ulang.';
            this.setStatus('error');
            console.warn(`[WA:${this.deviceId}] Sesi digantikan perangkat lain.`);
            return;
        }

        if (
            statusCode === DisconnectReason.forbidden ||
            statusCode === DisconnectReason.multideviceMismatch
        ) {
            this.paused = true;
            this.phoneNumber = null;
            this.lastError = `Koneksi WhatsApp ditolak (kode ${statusCode}). Muat ulang QR untuk menautkan ulang.`;
            this.setStatus('error');
            console.warn(`[WA:${this.deviceId}] Koneksi ditolak (kode ${statusCode}).`);
            return;
        }

        this.reconnectAttempt += 1;
        const delay = statusCode === DisconnectReason.restartRequired
            ? 1000
            : Math.min(30000, 1500 * 2 ** Math.min(this.reconnectAttempt - 1, 4));

        this.lastError = null;
        this.setStatus('connecting');

        if (this.reconnectTimer) clearTimeout(this.reconnectTimer);
        this.reconnectTimer = setTimeout(() => {
            this.reconnectTimer = null;
            if (!this.paused) this.startIfNeeded();
        }, delay);

        console.warn(
            `[WA:${this.deviceId}] Koneksi terputus (kode ${statusCode ?? '?'}); mencoba lagi dalam ${Math.round(delay / 1000)} detik.`
        );
    }

    waitUntilConnected(timeoutMs = 15000) {
        return new Promise((resolve) => {
            let settled = false;
            let timer = null;

            const finish = (ok) => {
                if (settled) return;
                settled = true;
                if (timer) clearTimeout(timer);
                this.listeners.delete(listener);
                resolve(ok);
            };

            const listener = () => {
                if (this.status === 'connected') finish(true);
                else if (['pending', 'error', 'disconnected'].includes(this.status)) finish(false);
            };

            this.listeners.add(listener);
            timer = setTimeout(() => finish(false), timeoutMs);
            listener();
        });
    }

    waitForQr(timeoutMs = 10000) {
        return new Promise((resolve) => {
            let settled = false;
            let timer = null;

            const finish = (ok) => {
                if (settled) return;
                settled = true;
                if (timer) clearTimeout(timer);
                this.listeners.delete(listener);
                resolve(ok);
            };

            const listener = () => {
                if (this.qrDataUrl) finish(true);
                else if (['connected', 'error', 'disconnected'].includes(this.status)) finish(false);
            };

            this.listeners.add(listener);
            timer = setTimeout(() => finish(false), timeoutMs);
            listener();
        });
    }

    async sendMessage(phone, message) {
        if ((this.status !== 'connected' || !this.sock) && this.hasStoredCredentials() && !this.paused) {
            this.startIfNeeded();
            await this.waitUntilConnected(15000);
        }

        if (this.status !== 'connected' || !this.sock) {
            throw new Error(`Device ${this.deviceId} not connected.`);
        }

        const jid = `${phone}@s.whatsapp.net`;

        return this.sock.sendMessage(jid, { text: message });
    }

    async reset() {
        this.paused = false;
        this.reconnectAttempt = 0;
        this.lastError = null;
        this.qrDataUrl = null;

        if (this.reconnectTimer) {
            clearTimeout(this.reconnectTimer);
            this.reconnectTimer = null;
        }

        const sock = this.sock;
        const wasConnected = this.status === 'connected';
        this.sock = null;
        this.generation += 1;
        this.phoneNumber = null;

        if (sock) {
            if (wasConnected) {
                try {
                    await withTimeout(sock.logout(), 5000);
                } catch {
                    // Abaikan; tetap paksa tutup socket di bawah.
                }
            }

            try {
                await sock.end(undefined);
            } catch {
                // Abaikan.
            }
        }

        await rm(this.dir, { recursive: true, force: true });
        this.setStatus('disconnected');
    }

    async disconnect() {
        this.paused = true;
        this.lastError = null;
        this.qrDataUrl = null;

        if (this.reconnectTimer) {
            clearTimeout(this.reconnectTimer);
            this.reconnectTimer = null;
        }

        const sock = this.sock;
        const wasConnected = this.status === 'connected';
        this.sock = null;
        this.generation += 1;
        this.phoneNumber = null;

        if (sock) {
            if (wasConnected) {
                try {
                    await withTimeout(sock.logout(), 5000);
                } catch {
                    // Abaikan.
                }
            }

            try {
                await sock.end(undefined);
            } catch {
                // Abaikan.
            }
        }

        await rm(this.dir, { recursive: true, force: true });
        this.setStatus('disconnected');
    }

    async shutdown() {
        this.paused = true;

        if (this.reconnectTimer) {
            clearTimeout(this.reconnectTimer);
            this.reconnectTimer = null;
        }

        const sock = this.sock;
        this.sock = null;
        this.generation += 1;

        if (sock) {
            try {
                await withTimeout(sock.end(undefined), 3000);
            } catch {
                // Abaikan saat shutdown.
            }
        }
    }
}

const sessions = new Map();

function getSession(deviceId) {
    if (!sessions.has(deviceId)) {
        sessions.set(deviceId, new WhatsAppDevice(deviceId));
    }

    return sessions.get(deviceId);
}

function isAuthorized(req) {
    if (!API_KEY) return true;

    const headerKey = String(req.headers['x-api-key'] || '').trim();
    if (headerKey && safeEqual(headerKey, API_KEY)) return true;

    const authorization = String(req.headers.authorization || '');
    if (authorization.toLowerCase().startsWith('bearer ')) {
        const token = authorization.slice(7).trim();
        if (token && safeEqual(token, API_KEY)) return true;
    }

    return false;
}

function sendJson(res, statusCode, payload) {
    if (res.writableEnded) return;

    const body = JSON.stringify(payload ?? {});

    res.writeHead(statusCode, {
        'Content-Type': 'application/json; charset=utf-8',
        'Cache-Control': 'no-store, no-cache, must-revalidate',
        'Content-Length': Buffer.byteLength(body),
    });
    res.end(body);
}

function readJsonBody(req, maxBytes = 1024 * 1024) {
    return new Promise((resolve, reject) => {
        const chunks = [];
        let size = 0;

        req.on('data', (chunk) => {
            size += chunk.length;

            if (size > maxBytes) {
                const error = new Error('Body permintaan terlalu besar.');
                error.statusCode = 413;
                reject(error);
                req.destroy();
                return;
            }

            chunks.push(chunk);
        });

        req.on('end', () => {
            const raw = Buffer.concat(chunks).toString('utf8').trim();

            if (!raw) {
                resolve({});
                return;
            }

            try {
                const parsed = JSON.parse(raw);

                if (parsed === null || typeof parsed !== 'object' || Array.isArray(parsed)) {
                    const error = new Error('Body harus berupa objek JSON.');
                    error.statusCode = 400;
                    reject(error);
                    return;
                }

                resolve(parsed);
            } catch {
                const error = new Error('Body JSON tidak valid.');
                error.statusCode = 400;
                reject(error);
            }
        });

        req.on('error', reject);
    });
}

function safeDecode(value) {
    try {
        return decodeURIComponent(value);
    } catch {
        return '';
    }
}

async function handleRequest(req, res) {
    const method = String(req.method || 'GET').toUpperCase();
    const url = new URL(req.url || '/', `http://${req.headers.host || 'localhost'}`);
    const pathname = url.pathname.replace(/\/+$/, '') || '/';

    if (pathname !== '/health' && !isAuthorized(req)) {
        sendJson(res, 401, { success: false, error: 'Unauthorized: API key tidak valid.' });
        return;
    }

    if (pathname === '/health' && method === 'GET') {
        const activeSessions = [...sessions.values()].filter((session) =>
            session.sock || ['connected', 'connecting', 'pending', 'initializing'].includes(session.status)
        ).length;

        sendJson(res, 200, {
            status: 'ok',
            success: true,
            engine: 'Baileys',
            dns: await resolveWhatsAppDns(),
            activeSessions,
            uptime: Math.round(process.uptime()),
            timestamp: new Date().toISOString(),
        });
        return;
    }

    if (pathname === '/send' && method === 'POST') {
        const body = await readJsonBody(req);
        const deviceId = normalizeDeviceId(body.device_id ?? DEFAULT_DEVICE_ID);

        if (!deviceId) {
            sendJson(res, 400, { success: false, error: 'device_id tidak valid.' });
            return;
        }

        const phone = normalizePhone(body.nomor_penerima ?? body.phone ?? '');
        if (!phone) {
            sendJson(res, 400, {
                success: false,
                phone_number: null,
                error: 'Nomor WhatsApp tidak valid atau belum diisi.',
            });
            return;
        }

        const message = String(body.pesan ?? body.message ?? '').trim();
        if (!message) {
            sendJson(res, 400, {
                success: false,
                phone_number: phone,
                error: 'Isi pesan tidak boleh kosong.',
            });
            return;
        }

        const session = getSession(deviceId);

        const requestedSender = normalizePhone(body.nomor_pengirim ?? '');
        if (requestedSender && session.phoneNumber && requestedSender !== session.phoneNumber) {
            console.warn(
                `[WA:${deviceId}] nomor_pengirim ${requestedSender} berbeda dengan nomor tertaut ${session.phoneNumber}; pesan tetap dikirim dari nomor tertaut.`
            );
        }

        try {
            const result = await session.sendMessage(phone, message);

            sendJson(res, 200, {
                success: true,
                status: 'connected',
                phone_number: phone,
                messageId: result?.key?.id ?? null,
                message: `Pesan terkirim ke ${phone}.`,
            });
        } catch (error) {
            const reason = error?.message || 'Gagal mengirim pesan.';
            const notConnected = /not connected/i.test(reason);

            sendJson(res, notConnected ? 400 : 502, {
                success: false,
                status: 'error',
                phone_number: phone,
                error: reason,
            });
        }
        return;
    }

    const statusMatch = pathname.match(/^\/status\/([^/]+)$/);
    if (statusMatch && method === 'GET') {
        const deviceId = normalizeDeviceId(safeDecode(statusMatch[1]));

        if (!deviceId) {
            sendJson(res, 400, { success: false, status: 'error', error: 'Device ID tidak valid.' });
            return;
        }

        const session = getSession(deviceId);
        session.startIfNeeded();
        sendJson(res, 200, session.snapshot());
        return;
    }

    const qrMatch = pathname.match(/^\/qr\/([^/]+)$/);
    if (qrMatch && method === 'GET') {
        const deviceId = normalizeDeviceId(safeDecode(qrMatch[1]));

        if (!deviceId) {
            sendJson(res, 400, { success: false, status: 'error', error: 'Device ID tidak valid.' });
            return;
        }

        const force = ['true', '1'].includes(String(url.searchParams.get('force') || '').toLowerCase());
        const session = getSession(deviceId);

        if (force) {
            await session.reset();
        }

        session.startIfNeeded();

        if (force) {
            await session.waitForQr(10000);
        }

        sendJson(res, 200, session.snapshot());
        return;
    }

    const disconnectMatch = pathname.match(/^\/disconnect\/([^/]+)$/);
    if (disconnectMatch && method === 'POST') {
        const deviceId = normalizeDeviceId(safeDecode(disconnectMatch[1]));

        if (!deviceId) {
            sendJson(res, 400, { success: false, status: 'error', error: 'Device ID tidak valid.' });
            return;
        }

        const session = getSession(deviceId);
        await session.disconnect();

        sendJson(res, 200, {
            success: true,
            status: 'disconnected',
            phone_number: null,
            message: 'Sesi WhatsApp diputus. Pindai QR kembali untuk menautkan perangkat.',
        });
        return;
    }

    sendJson(res, 404, { success: false, error: 'Endpoint tidak ditemukan.' });
}

const server = http.createServer((req, res) => {
    handleRequest(req, res).catch((error) => {
        console.error(`[WA] Request gagal: ${error?.message || error}`);

        if (!res.headersSent) {
            sendJson(res, error?.statusCode || 500, {
                success: false,
                error: error?.message || 'Terjadi kesalahan pada gateway WhatsApp.',
            });
        } else if (!res.writableEnded) {
            res.end();
        }
    });
});

async function bootstrapExistingSessions() {
    try {
        await mkdir(AUTH_ROOT, { recursive: true });
        const entries = await readdir(AUTH_ROOT, { withFileTypes: true });

        for (const entry of entries) {
            if (!entry.isDirectory()) continue;

            const deviceId = normalizeDeviceId(entry.name);
            if (!deviceId) continue;

            const session = getSession(deviceId);
            if (session.hasStoredCredentials()) {
                session.startIfNeeded();
            }
        }
    } catch (error) {
        console.warn(`[WA] Gagal memuat sesi tersimpan: ${error?.message || error}`);
    }
}

let shuttingDown = false;

async function shutdown(signal) {
    if (shuttingDown) return;
    shuttingDown = true;

    console.log(`\n[WA] Menutup gateway (${signal})...`);

    await Promise.all([...sessions.values()].map((session) => session.shutdown()));

    server.close(() => process.exit(0));
    setTimeout(() => process.exit(0), 3000).unref();
}

process.on('SIGINT', () => void shutdown('SIGINT'));
process.on('SIGTERM', () => void shutdown('SIGTERM'));

bootstrapExistingSessions().finally(() => {
    server.listen(PORT, HOST, () => {
        const displayHost = HOST === '0.0.0.0' || HOST === '::' ? '127.0.0.1' : HOST;
        console.log(`[WA] Gateway Baileys mandiri aktif di http://${displayHost}:${PORT}`);
        console.log(`[WA] Folder sesi: ${AUTH_ROOT}`);
        if (API_KEY) {
            console.log('[WA] API key aktif (X-API-Key / Authorization: Bearer).');
        }
    });
});

server.on('error', (error) => {
    console.error(`[WA] Server error: ${error.message}`);
    process.exitCode = 1;
});
