'use strict';

const nodemailer = require('nodemailer');

function createSmtpConfig(env = process.env) {
  const host = env.SMTP_HOST || '127.0.0.1';
  const port = Number.parseInt(env.SMTP_PORT || '1025', 10);
  const isMailpit = port === 1025;
  const isStartTls = port === 587;

  if (!Number.isInteger(port) || port < 1 || port > 65535) {
    throw new Error('SMTP_PORT must be a valid TCP port.');
  }

  const config = {
    host,
    port,
    secure: port === 465 || (!isMailpit && !isStartTls && env.SMTP_SECURE === 'true'),
    connectionTimeout: 5000,
    greetingTimeout: 5000,
    socketTimeout: 10000,
    pool: true,
    maxConnections: 5,
    maxMessages: 100,
  };

  if (isStartTls) config.requireTLS = true;

  if (!isMailpit && env.SMTP_USER && env.SMTP_PASS) {
    config.auth = { user: env.SMTP_USER, pass: env.SMTP_PASS };
  }

  return config;
}

function createTransport(env = process.env) {
  return nodemailer.createTransport(createSmtpConfig(env));
}

module.exports = { createSmtpConfig, createTransport };
