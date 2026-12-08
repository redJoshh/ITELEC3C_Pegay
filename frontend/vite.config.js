import { resolve } from 'node:path'
import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'

// The Admin app is a separate HTML entry (admin.html) so its global CSS
// never mixes with the Pegay app's. Serve admin.html for /admin and /admin/*.
function adminEntry() {
  const rewrite = (req, _res, next) => {
    const path = (req.url || '').split('?')[0]
    const isAdminPage = /^\/admin(\/|$)/.test(path) && !/\.[a-z0-9]+$/i.test(path)
    if (isAdminPage) req.url = '/admin.html'
    next()
  }
  return {
    name: 'admin-entry',
    configureServer(server) {
      server.middlewares.use(rewrite)
    },
    configurePreviewServer(server) {
      server.middlewares.use(rewrite)
    },
  }
}

// https://vite.dev/config/
export default defineConfig({
  plugins: [react(), adminEntry()],
  build: {
    rollupOptions: {
      input: {
        main: resolve(import.meta.dirname, 'index.html'),
        admin: resolve(import.meta.dirname, 'admin.html'),
      },
    },
  },
})
