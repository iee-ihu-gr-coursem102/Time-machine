import process from 'node:process';
import { loadEnv } from 'vite';
import { defineConfig } from 'vitest/config';
import react from '@vitejs/plugin-react';

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '');
  const backendUrl = env.BACKEND_URL || 'http://127.0.0.1:8000';

  return {
    base: env.APP_BASE || '/',
    plugins: [react()],
    server: {
      port: 5173,
      watch: { usePolling: env.VITE_USE_POLLING === 'true' },
      proxy: { '/api': backendUrl },
    },
    test: { environment: 'jsdom', globals: true },
  };
});
