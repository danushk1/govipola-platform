/**
 * Govipola WhatsApp Gateway (wa-gateway)
 * Lightweight Multi-Device WhatsApp Web driver via @whiskeysockets/baileys
 * Exposes signed internal endpoints for status, start, qr, logout and send.
 */

import express from 'express';
import crypto from 'crypto';
import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';
import pino from 'pino';
import QRCode from 'qrcode';
import makeWASocket, {
    useMultiFileAuthState,
    DisconnectReason,
    fetchLatestBaileysVersion,
} from '@whiskeysockets/baileys';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

const app = express();
app.use(express.json({
    verify: (req, _res, buf) => {
        req.rawBody = buf.toString('utf8');
    },
}));

const PORT = process.env.WA_GATEWAY_PORT || 3000;
const SECRET = process.env.WA_GATEWAY_SECRET || 'govipola-wa-secret-token-32-chars';
const AUTH_DIR = path.join(__dirname, '.baileys_auth');

let sock = null;
let currentQrRaw = null;
let currentQrDataUrl = null;
let clientStatus = 'disconnected';
let connectedPhone = null;
let connectedAt = null;
let isStarting = false;

// Signed Request Verification Middleware (HMAC-SHA256, 60s window)
function verifyHmac(req, res, next) {
    const timestamp = req.headers['x-gateway-timestamp'];
    const signature = req.headers['x-gateway-signature'];

    if (!timestamp || !signature) {
        return res.status(401).json({ error: 'Missing security signature headers.' });
    }

    if (Math.abs(Date.now() / 1000 - parseInt(timestamp, 10)) > 60) {
        return res.status(401).json({ error: 'Signature expired (timestamp window > 60s).' });
    }

    const body = typeof req.rawBody === 'string' && req.rawBody.length > 0
        ? req.rawBody
        : (req.body && Object.keys(req.body).length > 0 ? JSON.stringify(req.body) : '');
    const expected = crypto.createHmac('sha256', SECRET).update(`${timestamp}.${body}`).digest('hex');

    try {
        if (crypto.timingSafeEqual(Buffer.from(expected), Buffer.from(signature))) {
            return next();
        }
    } catch (_) {
        // Length mismatch
    }

    return res.status(403).json({ error: 'Invalid HMAC signature.' });
}

async function initClient() {
    if (isStarting || (sock && (clientStatus === 'connected' || clientStatus === 'waiting_qr'))) {
        return;
    }

    isStarting = true;
    clientStatus = 'connecting';

    try {
        const { state, saveCreds } = await useMultiFileAuthState(AUTH_DIR);
        const { version } = await fetchLatestBaileysVersion();

        sock = makeWASocket({
            version,
            auth: state,
            logger: pino({ level: 'silent' }),
            printQRInTerminal: false,
            browser: ['Govipola Platform', 'Chrome', '120.0.0'],
            syncFullHistory: false,
        });

        sock.ev.on('creds.update', saveCreds);

        sock.ev.on('connection.update', async (update) => {
            const { connection, lastDisconnect, qr } = update;

            if (qr) {
                // Only regenerate DataURL if WhatsApp actually issued a new QR token
                if (qr !== currentQrRaw) {
                    currentQrRaw = qr;
                    currentQrDataUrl = await QRCode.toDataURL(qr, {
                        width: 260,
                        margin: 2,
                        errorCorrectionLevel: 'M',
                    });
                    console.log('[wa-gateway] Authentic WhatsApp QR updated');
                }
                clientStatus = 'waiting_qr';
                isStarting = false;
            }

            if (connection === 'open') {
                console.log('[wa-gateway] WhatsApp Client Connected!');
                clientStatus = 'connected';
                currentQrRaw = null;
                currentQrDataUrl = null;
                const rawWid = sock.user?.id || '';
                connectedPhone = rawWid.split(':')[0].split('@')[0] || 'Connected';
                connectedAt = new Date().toISOString();
                isStarting = false;
            }

            if (connection === 'close') {
                const statusCode = lastDisconnect?.error?.output?.statusCode;
                const loggedOut = statusCode === DisconnectReason.loggedOut;
                console.log('[wa-gateway] Connection closed. code:', statusCode, 'loggedOut:', loggedOut);

                sock = null;
                isStarting = false;

                if (loggedOut) {
                    clientStatus = 'disconnected';
                    currentQrRaw = null;
                    currentQrDataUrl = null;
                    connectedPhone = null;
                    connectedAt = null;
                    fs.rmSync(AUTH_DIR, { recursive: true, force: true });
                } else {
                    // Auto-reconnect (e.g. after QR scan handshake restart stream)
                    setTimeout(() => initClient(), 1500);
                }
            }
        });
    } catch (err) {
        console.error('[wa-gateway] Initialization error:', err);
        clientStatus = 'disconnected';
        sock = null;
        isStarting = false;
    }
}

// 1. Status endpoint
app.get('/status', verifyHmac, (req, res) => {
    res.json({
        online: true,
        status: clientStatus,
        connected_phone: connectedPhone,
        connected_at: connectedAt,
        has_qr: Boolean(currentQrDataUrl),
        last_heartbeat_at: new Date().toISOString(),
    });
});

// 2. Start session / Generate real WhatsApp QR
app.post('/start', verifyHmac, async (req, res) => {
    if (!sock && !isStarting) {
        initClient();
    }

    // Wait briefly up to 4s for initial QR or ready state so UI shows immediately
    let waited = 0;
    while (!currentQrDataUrl && clientStatus !== 'connected' && waited < 4000) {
        await new Promise((r) => setTimeout(r, 250));
        waited += 250;
    }

    res.json({
        online: true,
        status: clientStatus,
        qr: currentQrDataUrl,
    });
});

// 3. Get current authentic QR image Data URL (only changes when WhatsApp rotates QR)
app.get('/qr', verifyHmac, (req, res) => {
    res.json({
        online: true,
        status: clientStatus,
        qr: currentQrDataUrl,
    });
});

// 4. Logout session
app.post('/logout', verifyHmac, async (req, res) => {
    if (sock) {
        try {
            await sock.logout();
        } catch (_) {
            try {
                sock.end();
            } catch (_) {}
        }
        sock = null;
    }
    fs.rmSync(AUTH_DIR, { recursive: true, force: true });
    clientStatus = 'disconnected';
    currentQrRaw = null;
    currentQrDataUrl = null;
    connectedPhone = null;
    connectedAt = null;
    isStarting = false;
    res.json({ success: true, status: 'disconnected' });
});

// 5. Send transactional message
app.post('/send', verifyHmac, async (req, res) => {
    const { phone, message } = req.body;
    if (!phone || !message) {
        return res.status(400).json({ error: 'Phone and message are required.' });
    }

    if (clientStatus !== 'connected' || !sock) {
        return res.status(503).json({ error: 'WhatsApp client is not connected.' });
    }

    try {
        let cleanDigits = String(phone).replace(/\D/g, '');
        if (cleanDigits.startsWith('0')) {
            if (cleanDigits.length !== 10) {
                return res.status(422).json({
                    error: `Invalid Sri Lankan mobile number (${cleanDigits.length} digits). Enter full 10 digits (e.g. 0771234567).`,
                });
            }
            cleanDigits = '94' + cleanDigits.slice(1);
        } else if (cleanDigits.startsWith('7') && cleanDigits.length === 9) {
            cleanDigits = '94' + cleanDigits;
        } else if (cleanDigits.length < 10) {
            return res.status(422).json({
                error: 'Invalid phone number. Enter a valid 10-digit Sri Lankan number (e.g. 0771234567) or +94771234567.',
            });
        }
        const jid = `${cleanDigits}@s.whatsapp.net`;

        const [result] = await sock.onWhatsApp(jid);
        if (!result || !result.exists) {
            console.warn(`[wa-gateway] Number not registered on WhatsApp: ${jid}`);
            return res.status(422).json({ error: 'Recipient phone number is not registered on WhatsApp.' });
        }

        const targetJid = result.jid || jid;
        await sock.sendMessage(targetJid, { text: message });
        console.log(`[wa-gateway] Message delivered to ${targetJid}`);
        res.json({ success: true });
    } catch (err) {
        console.error('Error sending WhatsApp message:', err);
        res.status(500).json({ error: err.message });
    }
});

app.listen(PORT, '127.0.0.1', () => {
    console.log(`[wa-gateway] Baileys service running on 127.0.0.1:${PORT}`);
    // Auto-resume saved WhatsApp session if credentials already exist
    if (fs.existsSync(AUTH_DIR)) {
        initClient();
    }
});
