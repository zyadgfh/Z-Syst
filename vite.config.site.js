import { defineConfig } from 'vite';

// The marketing site's build: one HTML shell plus src/main.js and src/style.css,
// with vercel-public/ as publicDir so _headers and manus-routes.json ship to
// dist/ alongside the bundle. Nothing here is Laravel-side: the Dockerfile has
// no node step and the Blade layouts load static assets directly.
export default defineConfig({
  publicDir: 'vercel-public',
  build: {
    outDir: 'dist',
    emptyOutDir: true,
  },
});
