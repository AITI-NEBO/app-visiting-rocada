// src/composables/useAuth.js
// Авторизация через Битрикс24 OAuth2 — без нашего серверного модуля

import { ref, computed } from 'vue'

// ── Константы из .env ──────────────────────────────────────────────────────
const CLIENT_ID = import.meta.env.VITE_B24_CLIENT_ID || ''
const REDIRECT = import.meta.env.VITE_B24_REDIRECT_URI || (window.location.origin + '/auth/callback')
// Модуль rocada.visits — тот же адрес, что в useApi
const API_BASE = import.meta.env.VITE_API_BASE_URL || '/b24api'

// ── Хранилище ─────────────────────────────────────────────────────────────
const STORAGE_TOKEN = 'rocadamed_token'
const STORAGE_USER = 'rocadamed_user'

// ── Реактивное состояние ──────────────────────────────────────────────────
const token = ref(localStorage.getItem(STORAGE_TOKEN) || null)
const user = ref(JSON.parse(localStorage.getItem(STORAGE_USER) || 'null'))

export function useAuth() {
  const isAuthenticated = computed(() => !!token.value)
  const hasOAuth = computed(() => !!CLIENT_ID)
  const isDemo = import.meta.env.VITE_DEMO === '1'

  // ── Демо-вход (только в сборке npm run demo) ────────────────────────────
  async function loginDemo() {
    if (!isDemo) return
    const { DEMO_USER } = await import('../demo/mockApi.js')
    persist('demo-token', DEMO_USER)
  }

  // ── Сохранение ──────────────────────────────────────────────────────────
  function persist(accessToken, userData) {
    token.value = accessToken
    user.value = userData
    localStorage.setItem(STORAGE_TOKEN, accessToken)
    localStorage.setItem(STORAGE_USER, JSON.stringify(userData))
    localStorage.setItem('rocadamed_auth', 'true')
  }

  // ── Очистка ─────────────────────────────────────────────────────────────
  function clear() {
    token.value = null
    user.value = null
    localStorage.removeItem(STORAGE_TOKEN)
    localStorage.removeItem(STORAGE_USER)
    localStorage.removeItem('rocadamed_auth')
  }

  // ── ① OAuth2: редирект на страницу входа Б24 ────────────────────────────
  function loginOAuth() {
    if (!CLIENT_ID) {
      throw new Error('OAuth не настроен: VITE_B24_CLIENT_ID не задан')
    }
    // Очищаем старые токены — иначе роутер пускает на главную без авторизации
    clear()
    const params = new URLSearchParams({
      client_id: CLIENT_ID,
      response_type: 'code',
      redirect_uri: REDIRECT,
    })
    window.location.href = `https://office.rocadatech.ru/oauth/authorize/?${params}`
  }

  // ── Fetch с таймаутом и ретраями ────────────────────────────────────────
  // «Failed to fetch» на мобильных сетях/VPN часто временный — пробуем ещё раз.
  async function fetchWithRetry(url, { retries = 2, timeoutMs = 15000 } = {}) {
    let lastErr = null
    for (let attempt = 0; attempt <= retries; attempt++) {
      const ctrl = new AbortController()
      const timer = setTimeout(() => ctrl.abort(), timeoutMs)
      try {
        return await fetch(url, { signal: ctrl.signal })
      } catch (e) {
        lastErr = e
        // пауза перед повтором: 1с, 2с
        if (attempt < retries) {
          await new Promise(r => setTimeout(r, 1000 * (attempt + 1)))
        }
      } finally {
        clearTimeout(timer)
      }
    }
    throw new Error(
      'Нет связи с сервером. Проверьте интернет-соединение (или VPN) и попробуйте авторизоваться снова.\n' +
      `Техническая причина: ${lastErr?.message || 'network error'}`
    )
  }

  // ── ② OAuth2 callback: code → access_token (через Vite proxy, без CORS) ─
  async function handleOAuthCallback(code) {
    if (!CLIENT_ID) throw new Error('OAuth не настроен')

    // Шаг 1: код → токен на сервере модуля (api/app/token): ключ приложения Б24
    // хранится в настройках модуля, а не в коде PWA
    let tokenRes
    try {
      tokenRes = await fetch(`${API_BASE}/api/app/token`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ code, redirect_uri: REDIRECT, client_id: CLIENT_ID }),
      })
    } catch (e) {
      throw new Error(
        'Нет связи с сервером. Проверьте интернет-соединение (или VPN) и попробуйте авторизоваться снова.\n' +
        `Техническая причина: ${e?.message || 'network error'}`
      )
    }

    const rawText = await tokenRes.text()
    let json = null
    try { json = JSON.parse(rawText) } catch { /* не JSON */ }
    if (!tokenRes.ok || !json?.success || !json?.data?.access_token) {
      if (!json) console.error('[OAuth] Сервер вернул не-JSON:', rawText.slice(0, 500))
      throw new Error(json?.error || `Ошибка обмена кода на токен (HTTP ${tokenRes.status})`)
    }
    const tokenData = json.data

    const accessToken = tokenData.access_token

    // Шаг 2: профиль пользователя через прокси /b24rest → office.rocadatech.ru/rest
    const profileRes = await fetchWithRetry(`/b24rest/user.current.json?auth=${accessToken}`)
    const profileData = await profileRes.json()

    if (!profileData.result) {
      throw new Error('Не удалось получить профиль пользователя')
    }

    const p = profileData.result
    const userData = {
      id: p.ID,
      fullName: [p.LAST_NAME, p.NAME].filter(Boolean).join(' '),
      firstName: p.NAME || '',
      lastName: p.LAST_NAME || '',
      email: p.EMAIL || '',
      phone: p.PERSONAL_PHONE || '',
      position: p.WORK_POSITION || '',
      photo: p.PERSONAL_PHOTO || null,
    }

    persist(accessToken, userData)
    return { token: accessToken, user: userData }
  }

  // ── ③ Выход ──────────────────────────────────────────────────────────────
  function logout() {
    clear()
  }

  return {
    token,
    user,
    isAuthenticated,
    hasOAuth,
    isDemo,
    loginDemo,
    loginOAuth,
    handleOAuthCallback,
    logout,
    clear,
  }
}
