import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vite';

export default defineConfig({
  define: { 'process.env.NODE_ENV': JSON.stringify('production') },
  publicDir: false,
  build: {
    outDir: fileURLToPath(new URL('../takeaway-os/assets/manager-preview/', import.meta.url)),
    emptyOutDir: true,
    lib: {
      entry: fileURLToPath(new URL('./src/wordpress.jsx', import.meta.url)),
      name: 'TakeawayManager',
      formats: ['iife'],
      fileName: () => 'manager.js',
      cssFileName: 'manager',
    },
  },
});
