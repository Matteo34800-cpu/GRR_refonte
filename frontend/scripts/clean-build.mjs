// Le frontend est compilé à côté de index.php : on n'enlève que les fichiers de la compilation précédente.
import { rmSync } from 'node:fs';
import { fileURLToPath } from 'node:url';

rmSync(fileURLToPath(new URL('../../backend/public/assets', import.meta.url)), { recursive: true, force: true });
