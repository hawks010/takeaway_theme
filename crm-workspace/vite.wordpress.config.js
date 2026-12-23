import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vite';

// Two builds share this file. VENDOR=1 builds React once into manager-vendor.js;
// the default build makes manager.js (app code only) and reads React from that global.
const vendor = process.env.VENDOR === '1';
const care = process.env.CARE === '1';
const dining = process.env.DINING === '1';
const globals = {
  react: 'TakeawayManagerVendor.React',
  'react-dom/client': 'TakeawayManagerVendor.ReactDOMClient',
  'react/jsx-runtime': 'TakeawayManagerVendor.JSXRuntime',
};

export default defineConfig({
  define: { 'process.env.NODE_ENV': JSON.stringify('production') },
  publicDir: false,
  build: {
    outDir: fileURLToPath(new URL('../takeaway-os/assets/manager-preview/', import.meta.url)),
    emptyOutDir: false,
    lib: {
      entry: fileURLToPath(new URL(care ? './src/account-care.jsx' : vendor ? './src/vendor.js' : dining ? './src/dining.jsx' : './src/wordpress.jsx', import.meta.url)),
      name: care ? 'TakeawayCare' : vendor ? 'TakeawayManagerVendorBuild' : dining ? 'TakeawayDining' : 'TakeawayManager',
      formats: ['iife'],
      fileName: () => (care ? 'care.js' : vendor ? 'manager-vendor.js' : dining ? 'dining.js' : 'manager.js'),
      cssFileName: care ? 'care' : 'manager',
    },
    rollupOptions: vendor ? {} : { external: Object.keys(globals), output: { globals } },
  },
});
