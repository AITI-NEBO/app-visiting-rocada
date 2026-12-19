import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import { VitePWA } from 'vite-plugin-pwa'
import basicSsl from '@vitejs/plugin-basic-ssl'

export default defineConfig({
  plugins: [
    basicSsl(),
    vue(),
    VitePWA({
      registerType: 'autoUpdate',
      includeAssets: ['logo.jpeg', 'fonts/*.woff2'],
      workbox: {
        // По умолчанию прекешируются только js/css/html — шрифты не попадали
        // в кеш SW, из-за чего на плохой сети иконки отображались текстом.
        globPatterns: ['**/*.{js,css,html,woff2,svg,jpeg}'],
        // ttf оставляем вне прекеша (1.2 МБ, дублирует woff2)
        globIgnores: ['**/*.ttf'],
        // API-запросы никогда не кешируем
        navigateFallbackDenylist: [/^\/b24api/, /^\/b24oauth/, /^\/b24rest/],
        // Показ push-уведомлений и переход по нажатию (см. src/composables/usePush.js)
        importScripts: ['push-sw.js'],
      },
      manifest: {
        name: 'RocadaMed — Выездные сотрудники',
        short_name: 'RocadaMed',
        description: 'Приложение для выездных сотрудников RocadaMed',
        theme_color: '#F7F7F7',
        background_color: '#1E1E1E',
        display: 'standalone',
        scope: '/',
        start_url: '/',
        icons: [
          {
            src: 'logo.jpeg',
            sizes: '192x192',
            type: 'image/jpeg'
          },
          {
            src: 'logo.jpeg',
            sizes: '512x512',
            type: 'image/jpeg',
            purpose: 'any maskable'
          }
        ]
      }
    })
  ],
  server: {
    host: true,
    port: 5173,
    proxy: {
      // Наш модуль API (для визитов, данных CRM и т.д.)
      '/b24api': {
        target: 'https://office.rocadatech.ru',
        changeOrigin: true,
        secure: false,
        rewrite: (path) => {
          const [pathname, qs] = path.split('?')
          const route = pathname.replace(/^\/b24api\/?/, '')
          const query = qs ? `route=${route}&${qs}` : `route=${route}`
          return `/local/modules/rocada.visits/lib/router.php?${query}`
        }
      },
      // OAuth2 token exchange → центральный сервер Битрикс (НЕ портал!)
      '/b24oauth': {
        target: 'https://oauth.bitrix.info',
        changeOrigin: true,
        secure: false,
        rewrite: (path) => path.replace(/^\/b24oauth/, '/oauth')
      },
      // REST API Битрикс24 — для получения профиля пользователя
      '/b24rest': {
        target: 'https://office.rocadatech.ru',
        changeOrigin: true,
        secure: false,
        rewrite: (path) => path.replace(/^\/b24rest/, '/rest')
      }
    }
  }
})
