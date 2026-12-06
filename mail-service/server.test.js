'use strict';

const assert = require('node:assert/strict');
const path = require('node:path');
const { spawnSync } = require('node:child_process');
const test = require('node:test');
const nodemailer = require('nodemailer');
const { createRateLimiter, createServer } = require('./server');

const TOKEN = 'stage-six-test-token-that-is-not-a-real-secret';

async function startServer(t, { limit = 30 } = {}) {
  const jsonTransport = nodemailer.createTransport({ jsonTransport: true });
  const delivered = [];
  const logEntries = [];
  const transporter = {
    async sendMail(message) {
      delivered.push(message);
      return jsonTransport.sendMail(message);
    },
  };
  const server = createServer({
    transporter,
    token: TOKEN,
    limiter: createRateLimiter({ limit }),
    smtpReady: () => true,
    mailMode: 'Mailpit',
    logger: {
      info: (message) => logEntries.push(message),
      error: (message) => logEntries.push(message),
    },
  });

  await new Promise((resolve, reject) => {
    server.once('error', reject);
    server.listen(0, '127.0.0.1', resolve);
  });

  t.after(async () => {
    server.closeAllConnections();
    await new Promise((resolve) => server.close(resolve));
    jsonTransport.close();
  });

  return {
    url: `http://127.0.0.1:${server.address().port}`,
    delivered,
    logEntries,
  };
}

function validMessage(overrides = {}) {
  return {
    from: { name: 'KONEKTA', address: 'seitichia@gmail.com' },
    to: ['student@example.test'],
    subject: 'KONEKTA smoke message',
    html: '<p>Rendered HTML body</p>',
    text: 'Rendered plain text body',
    ...overrides,
  };
}

async function postSend(url, body, { token = TOKEN, headers = {} } = {}) {
  return fetch(`${url}/send`, {
    method: 'POST',
    headers: {
      'content-type': 'application/json',
      ...(token ? { authorization: `Bearer ${token}` } : {}),
      ...headers,
    },
    body: typeof body === 'string' ? body : JSON.stringify(body),
  });
}

test('health reports SMTP state and mode without credentials', async (t) => {
  const app = await startServer(t);
  const response = await fetch(`${app.url}/health`);

  assert.equal(response.status, 200);
  assert.deepEqual(await response.json(), { ok: true, smtp: true, mode: 'Mailpit' });
});

test('send requires a valid bearer token', async (t) => {
  const app = await startServer(t);

  assert.equal((await postSend(app.url, validMessage(), { token: '' })).status, 401);
  assert.equal((await postSend(app.url, validMessage(), { token: 'wrong-test-token' })).status, 401);
});

test('send rejects invalid payloads and header injection', async (t) => {
  const app = await startServer(t);

  assert.equal((await postSend(app.url, { ...validMessage(), to: ['not-an-address'] })).status, 400);
  assert.equal((await postSend(app.url, validMessage({ subject: 'Safe\r\nBcc:attacker@example.test' }))).status, 400);
  assert.equal((await postSend(app.url, validMessage({ to: Array(6).fill('student@example.test') }))).status, 400);
});

test('send rejects attachment content larger than 1 MB', async (t) => {
  const app = await startServer(t);
  const contentBase64 = Buffer.alloc(1024 * 1024 + 1).toString('base64');

  const response = await postSend(app.url, validMessage({
    attachments: [{ filename: 'large.bin', contentBase64, contentType: 'application/octet-stream' }],
  }));

  assert.equal(response.status, 400);
});

test('send returns 413 when the JSON request exceeds 2 MB', async (t) => {
  const app = await startServer(t);

  const response = await postSend(app.url, validMessage({ text: 'x'.repeat(2 * 1024 * 1024 + 10) }));

  assert.equal(response.status, 413);
});

test('successful delivery uses Nodemailer jsonTransport and logs only delivery metadata', async (t) => {
  const app = await startServer(t);
  const message = validMessage({ attachments: [{
    filename: 'logo.png',
    contentBase64: Buffer.from('logo-bytes').toString('base64'),
    cid: 'logo@example.test',
    contentType: 'image/png',
  }] });

  const response = await postSend(app.url, message);
  const body = await response.json();

  assert.equal(response.status, 200);
  assert.equal(body.ok, true);
  assert.match(body.messageId, /@/);
  assert.equal(app.delivered[0].from.address, 'seitichia@gmail.com');
  assert.deepEqual(app.delivered[0].to, ['student@example.test']);
  assert.equal(app.delivered[0].subject, message.subject);
  assert.equal(app.delivered[0].attachments[0].cid, 'logo@example.test');
  assert.deepEqual(app.delivered[0].attachments[0].content, Buffer.from('logo-bytes'));
  assert.doesNotMatch(app.logEntries.join('\n'), /Rendered HTML body|Rendered plain text body|KONEKTA smoke message|student@example\.test/);
  assert.match(app.logEntries.join('\n'), /recipientDomains=example\.test/);
});

test('send is rate limited per client', async (t) => {
  const app = await startServer(t, { limit: 2 });

  assert.equal((await postSend(app.url, validMessage())).status, 200);
  assert.equal((await postSend(app.url, validMessage())).status, 200);
  assert.equal((await postSend(app.url, validMessage())).status, 429);
});

test('service refuses to start without a sufficiently long token', () => {
  const result = spawnSync(process.execPath, [path.join(__dirname, 'server.js')], {
    cwd: __dirname,
    encoding: 'utf8',
    env: { ...process.env, MAIL_SERVICE_TOKEN: '' },
  });

  assert.equal(result.status, 1);
  assert.match(result.stderr, /MAIL_SERVICE_TOKEN must be configured with at least 32 characters/);
});
