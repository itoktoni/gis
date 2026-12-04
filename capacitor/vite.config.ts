import { defineConfig } from 'vite';
import { svelte } from '@sveltejs/vite-plugin-svelte';

export default defineConfig({
  root: './src',
  plugins: [svelte()],
  build: {
    outDir: '../dist',
    minify: false,
    emptyOutDir: true,
  },
  server: {
    proxy: {
      '/api': { target: 'https://kalteng2.test', changeOrigin: true, secure: false },
    },
  },
});
