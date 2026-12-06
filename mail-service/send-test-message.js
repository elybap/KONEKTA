'use strict';

require('dotenv').config({ quiet: true });

const { createTransport } = require('./smtp');

async function main() {
  const recipient = process.argv[2];
  if (!recipient || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(recipient) || /[\r\n]/.test(recipient)) {
    console.error('Usage: npm run test-send -- recipient@example.com');
    process.exitCode = 2;
    return;
  }

  const transport = createTransport(process.env);
  try {
    const result = await transport.sendMail({
      from: {
        name: process.env.MAIL_FROM_NAME || 'KONEKTA',
        address: process.env.MAIL_FROM_ADDRESS || 'hello@example.com',
      },
      to: recipient,
      subject: 'KONEKTA mail service test',
      text: 'This is a short test message from the KONEKTA Nodemailer service.',
    });
    const domain = recipient.split('@').pop().toLowerCase();
    console.log(`Mail sent messageId=${String(result.messageId || '').replace(/[\r\n]/g, '')} recipientDomain=${domain}`);
  } catch {
    console.error('SMTP test failed. Check the local service SMTP configuration.');
    process.exitCode = 1;
  } finally {
    transport.close();
  }
}

main().catch(() => {
  console.error('SMTP test could not be completed.');
  process.exitCode = 1;
});
