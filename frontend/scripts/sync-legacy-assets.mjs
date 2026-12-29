// Copie dans public/ les feuilles de style et images de l'ancienne version, encore source unique de l'apparence.
// public/legacy est généré : ne rien y modifier.
import { cpSync, rmSync } from 'node:fs';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../../', import.meta.url));
const target = fileURLToPath(new URL('../public/legacy/', import.meta.url));

rmSync(target, { recursive: true, force: true });
for (const path of [
  'css/themes',
  'css/grr-header.css',
  'images/drapeaux',
  'jslib/bootstrap/css/bootstrap.min.css',
  'jslib/fontawesome-free/css/all.min.css',
  'jslib/fontawesome-free/webfonts',
  'favicon.ico',
]) {
  cpSync(root + path, target + path, { recursive: true, filter: (source) => !source.endsWith('.php') });
}
