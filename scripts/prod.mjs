// Build the frontend for Apache and copy it into backend/public (see COMMANDS.md).
// Keeps backend/public's own files (index.php, .htaccess, favicon.ico, robots.txt).
import { execSync } from 'node:child_process';
import { cpSync, rmSync } from 'node:fs';

const root = new URL('../', import.meta.url);
const frontend = new URL('frontend/', root);
const pub = new URL('backend/public/', root);

execSync('npm run build', {
  cwd: frontend,
  stdio: 'inherit',
  env: { ...process.env, VITE_API_URL: '/api' },
});

// Old hashed chunks would otherwise pile up in assets/.
rmSync(new URL('assets/', pub), { recursive: true, force: true });
cpSync(new URL('dist/', frontend), pub, { recursive: true });
console.log('Copied frontend/dist into backend/public.');
