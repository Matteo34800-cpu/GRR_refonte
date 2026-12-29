// Copie dans public/ les feuilles de style et images de l'ancienne version, encore source unique de l'apparence.
// public/legacy est généré : ne rien y modifier. On ne le vide pas : un serveur de développement ouvert perdrait ses fichiers.
import { cpSync } from 'node:fs';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../../', import.meta.url));
const target = fileURLToPath(new URL('../public/legacy/', import.meta.url));

for (const path of [
  'css/themes',
  'css/grr-header.css',
  'css/adminlte/adminlte.min.css',
  'admin/ressources',
  'images/drapeaux',
  'images/templatelogin1.png',
  'images/templatelogin2.png',
  'jslib/bootstrap/css/bootstrap.min.css',
  'jslib/fontawesome-free/css/all.min.css',
  'jslib/fontawesome-free/webfonts',
  'jslib/select2/css/select2.min.css',
  'jslib/toastr/toastr.min.css',
  'jslib/summernote/summernote-lite.min.css',
  'jslib/summernote/font',
  'jslib/ace-editor',
  'favicon.ico',
]) {
  cpSync(root + path, target + path, { recursive: true, filter: (source) => !source.endsWith('.php') });
}
