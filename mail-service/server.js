'use strict';

require('dotenv').config({ quiet: true });

const crypto = require('node:crypto');
const http = require('node:http');
const { createTransport } = require('./smtp');

const BODY_LIMIT = 2 * 1024 * 1024;
const ATTACHMENT_LIMIT = 1024 * 1024;
const SENDS_PER_WINDOW = 30;
const RATE_WINDOW_MS = 60 * 1000;

function safeTokenMatch(provided, expected) {
  if (typeof provided !== 'string' || !expected) return false;

  const providedDigest = crypto.createHash('sha256').update(provided).digest();
  const expectedDigest = crypto.createHash('sha256').update(expected).digest();
  return crypto.timingSafeEqual(providedDigest, expectedDigest);
}

function validAddress(value) {
  if (typeof value !== 'string' || value.length > 254 || /[\r\n\0]/.test(value)) return false;
  return /^[A-Z0-9.!#$%&'*+/=?^_`{|}~-]+@[A-Z0-9](?:[A-Z0-9-]{0,61}[A-Z0-9])?(?:\.[A-Z0-9](?:[A-Z0-9-]{0,61}[A-Z0-9])?)+$/i.test(value);
}

function hasOnlyKeys(value, allowed) {
  return value && typeof value === 'object' && !Array.isArray(value)
    && Object.keys(value).every((key) => allowed.includes(key));
}

function validatePayload(payload) {
  if (!hasOnlyKeys(payload, ['from', 'to', 'subject', 'html', 'text', 'attachments'])) return false;
  if (!hasOnlyKeys(payload.from, ['name', 'address'])) return false;
  if (typeof payload.from.name !== 'string' || payload.from.name.length > 120 || /[\r\n\0]/.test(payload.from.name)) return false;
  if (!validAddress(payload.from.address)) return false;
  if (!Array.isArray(payload.to) || payload.to.length < 1 || payload.to.length > 5 || !payload.to.every(validAddress)) return false;
  if (typeof payload.subject !== 'string' || !payload.subject.trim() || payload.subject.length > 998 || /[\r\n\0]/.test(payload.subject)) return false;
  if (typeof payload.html !== 'string' && typeof payload.text !== 'string') return false;
  if (payload.html !== undefined && typeof payload.html !== 'string') return false;
  if (payload.text !== undefined && typeof payload.text !== 'string') return false;

  const attachments = payload.attachments === undefined ? [] : payload.attachments;
  if (!Array.isArray(attachments) || attachments.length > 5) return false;

  for (const attachment of attachments) {
    if (!hasOnlyKeys(attachment, ['filename', 'contentBase64', 'cid', 'contentType'])) return false;
    if (typeof attachment.filename !== 'string' || !attachment.filename.trim() || attachment.filename.length > 255 || /[\r\n\0/\\]/.test(attachment.filename)) return false;
    if (typeof attachment.contentBase64 !== 'string' || !/^(?:[A-Za-z0-9+/]{4})*(?:[A-Za-z0-9+/]{2}==|[A-Za-z0-9+/]{3}=)?$/.test(attachment.contentBase64)) return false;

    const content = Buffer.from(attachment.contentBase64, 'base64');
    if (content.length > ATTACHMENT_LIMIT || content.toString('base64') !== attachment.contentBase64) return false;
    if (attachment.cid !== undefined && (typeof attachment.cid !== 'string' || attachment.cid.length > 255 || /[\r\n\0]/.test(attachment.cid))) return false;
    if (attachment.contentType !== undefined && (typeof attachment.contentType !== 'string' || !/^[a-z0-9][a-z0-9!#$&^_.+-]*\/[a-z0-9][a-z0-9!#$&^_.+-]*$/i.test(attachment.contentType))) return false;
  }

  return true;
}

function createRateLimiter({ limit = SENDS_PER_WINDOW, windowMs = RATE_WINDOW_MS, now = Date.now } = {}) {
  const buckets = new Map();

  return function allow(key) {
    const time = now();
    let bucket = buckets.get(key);
    if (!bucket || time - bucket.startedAt >= windowMs) {
      bucket = { startedAt: time, count: 0 };
      buckets.set(key, bucket);
    }
    bucket.count += 1;

    if (buckets.size > 1000) {
      for (const [bucketKey, value] of buckets) {
        if (time - value.startedAt >= windowMs) buckets.delete(bucketKey);
      }
    }

    return bucket.count <= limit;
  };
}

function smtpMode(env = process.env) {
  const host = (env.SMTP_HOST || '127.0.0.1').toLowerCase();
  const port = Number.parseInt(env.SMTP_PORT || '1025', 10);

  if (port === 1025) return 'Mailpit';
  if (host === 'smtp.gmail.com' && (port === 465 || port === 587)) return 'Gmail SMTP';
  return 'SMTP';
}

function sendJson(response, status, body) {
  response.writeHead(status, {
    'content-type': 'application/json; charset=utf-8',
    'cache-control': 'no-store',
    'x-content-type-options': 'nosniff',
  });
  response.end(JSON.stringify(body));
}

function readJson(request, response) {
  return new Promise((resolve, reject) => {
    const chunks = [];
    let length = 0;
    let oversized = Number(request.headers['content-length']) > BODY_LIMIT;

    request.on('data', (chunk) => {
      length += chunk.length;
      if (length > BODY_LIMIT) oversized = true;
      if (!oversized) chunks.push(chunk);
    });
    request.on('end', () => {
      if (oversized) {
        sendJson(response, 413, { ok: false, error: 'Request body is too large.' });
        reject(new Error('body-too-large'));
        return;
      }

      try {
        resolve(JSON.parse(Buffer.concat(chunks).toString('utf8')));
      } catch {
        reject(new Error('invalid-json'));
      }
    });
    request.on('error', () => reject(new Error('request-error')));
  });
}

function createServer({ transporter, token, logger = console, limiter = createRateLimiter(), smtpReady = () => false, mailMode = 'SMTP' }) {
  return http.createServer(async (request, response) => {
    if (request.method === 'GET' && request.url === '/health') {
      const smtp = Boolean(smtpReady());
      sendJson(response, 200, { ok: smtp, smtp, mode: mailMode });
      return;
    }

    if (request.method !== 'POST' || request.url !== '/send') {
      sendJson(response, 404, { ok: false, error: 'Not found.' });
      return;
    }

    const authorization = request.headers.authorization || '';
    const match = /^Bearer (.+)$/i.exec(authorization);
    if (!match || !safeTokenMatch(match[1], token)) {
      request.resume();
      sendJson(response, 401, { ok: false, error: 'Unauthorized.' });
      return;
    }

    const address = request.socket.remoteAddress || 'unknown';
    if (!limiter(address)) {
      request.resume();
      sendJson(response, 429, { ok: false, error: 'Rate limit exceeded.' });
      return;
    }

    if (!/^application\/json(?:\s*;|$)/i.test(request.headers['content-type'] || '')) {
      request.resume();
      sendJson(response, 400, { ok: false, error: 'Content-Type must be application/json.' });
      return;
    }

    let payload;
    try {
      payload = await readJson(request, response);
    } catch (error) {
      if (error.message === 'body-too-large') return;
      sendJson(response, 400, { ok: false, error: 'Invalid JSON payload.' });
      return;
    }

    if (!validatePayload(payload)) {
      sendJson(response, 400, { ok: false, error: 'Invalid email payload.' });
      return;
    }

    const start = Date.now();
    try {
      const attachments = (payload.attachments || []).map((item) => ({
        filename: item.filename,
        content: Buffer.from(item.contentBase64, 'base64'),
        ...(item.cid ? { cid: item.cid } : {}),
        ...(item.contentType ? { contentType: item.contentType } : {}),
      }));
      const result = await transporter.sendMail({
        from: { name: payload.from.name, address: payload.from.address },
        to: payload.to,
        subject: payload.subject,
        ...(payload.html !== undefined ? { html: payload.html } : {}),
        ...(payload.text !== undefined ? { text: payload.text } : {}),
        attachments,
      });
      const duration = Date.now() - start;
      const recipientDomains = payload.to.map((recipient) => recipient.split('@').pop().toLowerCase());
      logger.info(`Mail sent messageId=${String(result.messageId || '').replace(/[\r\n]/g, '')} recipientDomains=${recipientDomains.join(',')} durationMs=${duration}`);
      sendJson(response, 200, { ok: true, messageId: String(result.messageId || '') });
    } catch {
      logger.error('SMTP delivery failed. Check the SMTP host and credentials in the local service environment.');
      sendJson(response, 502, { ok: false, error: 'SMTP delivery failed.' });
    }
  });
}

function start() {
  const token = process.env.MAIL_SERVICE_TOKEN;
  if (typeof token !== 'string' || Buffer.byteLength(token) < 32) {
    console.error('MAIL_SERVICE_TOKEN must be configured with at least 32 characters.');
    process.exitCode = 1;
    return;
  }

  const host = process.env.SMTP_HOST || '127.0.0.1';
  const port = Number.parseInt(process.env.SMTP_PORT || '1025', 10);
  const listenPort = Number.parseInt(process.env.MAIL_SERVICE_PORT || '3001', 10);
  if (!Number.isInteger(listenPort) || listenPort < 1 || listenPort > 65535) {
    console.error('MAIL_SERVICE_PORT must be a valid TCP port.');
    process.exitCode = 1;
    return;
  }

  let transport;
  try {
    transport = createTransport(process.env);
  } catch {
    console.error('SMTP configuration is invalid. Check SMTP_HOST and SMTP_PORT.');
    process.exitCode = 1;
    return;
  }

  let ready = false;
  const server = createServer({ transporter: transport, token, smtpReady: () => ready, mailMode: smtpMode(process.env) });
  server.listen(listenPort, '127.0.0.1', () => {
    transport.verify().then(() => {
      ready = true;
      console.log(`SMTP ready: ${host}:${port}`);
    }).catch(() => {
      ready = false;
      console.error('SMTP unavailable: connection or authentication check failed.');
    });
  });
  server.on('error', () => {
    console.error('Mail service could not start its local HTTP listener.');
    process.exitCode = 1;
  });
}

if (require.main === module) start();

module.exports = { BODY_LIMIT, ATTACHMENT_LIMIT, createRateLimiter, createServer, safeTokenMatch, smtpMode, validatePayload };
