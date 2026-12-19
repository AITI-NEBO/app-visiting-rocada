// src/composables/useApi.js
// API-обёртка для вызовов к модулю rocada.visits с B24 access_token

import { useAuth } from './useAuth'
import { useRouter } from 'vue-router'

const API_BASE = import.meta.env.VITE_API_BASE_URL || '/b24api'
// Демо-режим (npm run demo): ответы из src/demo/mockApi.js вместо сервера
const DEMO = import.meta.env.VITE_DEMO === '1'
async function demo(method, route, query, body) {
    const { mockRequest } = await import('../demo/mockApi.js')
    return mockRequest(method, route, query, body)
}

export function useApi() {
    const { token, clear } = useAuth()
    const router = useRouter()

    /**
     * GET-запрос к модулю API
     * @param {string} route — путь типа 'api/visits', 'api/config'
     * @param {Object} queryParams — параметры запроса
     */
    async function apiGet(route, queryParams = {}) {
        if (DEMO) return demo('GET', route, queryParams)
        const qs = new URLSearchParams(queryParams).toString()
        const url = `${API_BASE}/${route}${qs ? '?' + qs : ''}`

        const res = await fetch(url, {
            method: 'GET',
            headers: buildHeaders(),
        })
        return handleResponse(res)
    }

    /**
     * POST-запрос к модулю API
     */
    async function apiPost(route, body = {}) {
        if (DEMO) return demo('POST', route, {}, body)
        const res = await fetch(`${API_BASE}/${route}`, {
            method: 'POST',
            headers: { ...buildHeaders(), 'Content-Type': 'application/json' },
            body: JSON.stringify(body),
        })
        return handleResponse(res)
    }

    /**
     * POST multipart/form-data (запросы с файлами).
     * Content-Type не задаём — браузер сам проставит boundary.
     */
    async function apiPostForm(route, formData) {
        if (DEMO) return demo('POST', route, {}, formData)
        const res = await fetch(`${API_BASE}/${route}`, {
            method: 'POST',
            headers: buildHeaders(),
            body: formData,
        })
        return handleResponse(res)
    }

    /**
     * DELETE-запрос к модулю API
     */
    async function apiDelete(route) {
        if (DEMO) return demo('DELETE', route)
        const res = await fetch(`${API_BASE}/${route}`, {
            method: 'DELETE',
            headers: buildHeaders(),
        })
        return handleResponse(res)
    }

    function buildHeaders() {
        const headers = {}
        if (token.value) {
            headers['Authorization'] = `Bearer ${token.value}`
        }
        return headers
    }

    async function handleResponse(res) {
        const text = await res.text()

        let json
        try {
            json = JSON.parse(text)
        } catch {
            console.error('[API] Не-JSON ответ:', text.slice(0, 300))
            throw new Error(`Ошибка сервера (${res.status}): получен не-JSON ответ`)
        }

        // Токен невалидный/истёк → разлогиниваем и просим авторизоваться заново.
        // Refresh-токен не используем намеренно (требование безопасности заказчика):
        // по окончании срока действия токена авторизация проходит заново.
        if (res.status === 401) {
            clear()
            router.push({ name: 'Login', query: { expired: '1' } })
            throw new Error('Сессия истекла. Авторизуйтесь снова.')
        }

        if (!json.success) {
            throw new Error(json.error || `HTTP ${res.status}: Ошибка сервера`)
        }

        return json.data
    }

    return { apiGet, apiPost, apiPostForm, apiDelete }
}
