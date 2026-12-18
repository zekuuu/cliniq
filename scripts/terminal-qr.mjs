// Prints the text on stdin as a QR code for the terminal, using the frontend's qrcode package.
// Used by cliniq:dev-key-install so the authenticator secret never appears in a command line.
import { createRequire } from 'node:module';

const require = createRequire(new URL('../frontend/package.json', import.meta.url));
const QRCode = require('qrcode');

let text = '';
for await (const chunk of process.stdin) text += chunk;
process.stdout.write(await QRCode.toString(text.trim(), { type: 'terminal', small: true, errorCorrectionLevel: 'L' }));
