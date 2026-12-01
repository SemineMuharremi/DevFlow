import path from 'node:path'
import tailwindcss from '@tailwindcss/vite'
import react from '@vitejs/plugin-react'
import { defineConfig } from 'vitest/config'

export default defineConfig({
  plugins: [react(), tailwindcss()],
  resolve: {
    alias: {
      '@': path.resolve(import.meta.dirname, './src'),
    },
  },
  server: {
    port: 5173,
  },
  test: {
    environment: 'jsdom',
    globals: true,
    css: true,
    pool: 'forks', // worker_threads under OneDrive's virtualized filesystem produced flaky/corrupt worker state here.
    setupFiles: ['./src/test/setup.ts'],
    testTimeout: 10000, // OneDrive-adjacent filesystem can be slow under parallel load; avoids flaky timeouts.
  },
})
