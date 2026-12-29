// Le frontend est compilé à côté des fichiers de Symfony : on n'enlève que ceux de la compilation précédente.
import { readdirSync, rmSync } from 'node:fs';

const target = new URL('../../backend/public/', import.meta.url);
const KEPT = ['.htaccess', 'index.php', 'bundles'];

for (const name of readdirSync(target).filter((file) => !KEPT.includes(file))) {
  rmSync(new URL(name, target), { recursive: true, force: true });
}
