// Push-уведомления PWA. Подключается в service worker через workbox.importScripts (vite.config.js).
// Сообщения приходят из Firebase Cloud Messaging: их отправляет модуль rocada.visits
// (робот «Отправить push в приложение RocadaMed» и «Отправить тестовый push себе").
// В data модуль кладёт title, body, open ('deal' | 'today') и deal_id.

self.addEventListener('push', event => {
    let payload = {}
    try {
        payload = event.data ? event.data.json() : {}
    } catch (e) {
        payload = { notification: { body: event.data ? event.data.text() : '' } }
    }
    const data = payload.data || {}
    const n = payload.notification || {}
    const title = n.title || data.title || 'RocadaMed'
    const body = n.body || data.body || ''
    const dealId = Number(data.deal_id) || 0
    const url = data.open === 'today' || !dealId ? '/visits' : '/visits/' + dealId

    event.waitUntil(self.registration.showNotification(title, {
        body,
        icon: '/logo.jpeg',
        badge: '/logo.jpeg',
        data: { url },
    }))
})

self.addEventListener('notificationclick', event => {
    event.notification.close()
    const path = (event.notification.data && event.notification.data.url) || '/'
    const url = new URL(path, self.location.origin).href

    event.waitUntil((async () => {
        const list = await self.clients.matchAll({ type: 'window', includeUncontrolled: true })
        const client = list.find(c => new URL(c.url).origin === self.location.origin)
        if (client) {
            // Открытое приложение само перейдёт на нужный экран (без перезагрузки)
            client.postMessage({ type: 'rocadamed-push-open', path })
            return client.focus()
        }
        return self.clients.openWindow(url)
    })())
})
