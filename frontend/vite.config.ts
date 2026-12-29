import react from '@vitejs/plugin-react';
import { defineConfig } from 'vitest/config';

/** Le reste est servi par l'application React. Les deux scripts sont ceux que lance le planificateur du serveur. */
const BACKEND_PATHS = ['/api', '/verif_auto_grr.php', '/admin/admin_save_mysql.php'];

export default defineConfig({
  plugins: [react()],
  server: {
    port: 5173,
    proxy: Object.fromEntries(BACKEND_PATHS.map((path) => [path, process.env.API_URL ?? 'http://127.0.0.1:8000'])),
  },
  // Symfony sert le résultat : un seul site à mettre en ligne
  build: { outDir: '../backend/public', emptyOutDir: false },
  test: {
    environment: 'jsdom',
    globals: true,
    setupFiles: './src/shared/test/setup.ts',
  },
});
