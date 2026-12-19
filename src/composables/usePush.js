// src/composables/usePush.js
// Push-уведомления в PWA через Firebase Cloud Messaging.
//
// Модуль rocada.visits не меняется: браузер регистрируется тем же запросом, что и
// Android-приложение (POST api/app/device, platform=fcm), поэтому робот
// «Отправить push в приложение RocadaMed» и тестовый push из настроек модуля
// приходят и в браузер. Показ уведомления и переход по нажатию — public/push-sw.js.
//
// Настройки — в .env (веб-приложение в том же проекте Firebase, что и ключ в модуле):
//   VITE_FIREBASE_API_KEY, VITE_FIREBASE_PROJECT_ID, VITE_FIREBASE_SENDER_ID,
//   VITE_FIREBASE_APP_ID, VITE_FIREBASE_VAPID_KEY

import { ref } from 'vue'
import { useAuth } from './useAuth'

const env = import.meta.env
// Значения по умолчанию — веб-приложение в проекте test-app-rocada. Они не секретные
// (всё равно видны в коде страницы); .env нужен, только если проект Firebase другой.
const FIREBASE = {
    apiKey: env.VITE_FIREBASE_API_KEY || 'AIzaSyArGQ0349WOg_yRitqz3rLuNoeyMBn0wFw',
    projectId: env.VITE_FIREBASE_PROJECT_ID || 'test-app-rocada',
    messagingSenderId: env.VITE_FIREBASE_SENDER_ID || '9153281570',
    appId: env.VITE_FIREBASE_APP_ID || '1:9153281570:web:f8735010fa574203bf547b',
}
const VAPID_KEY = env.VITE_FIREBASE_VAPID_KEY || 'BL-rioRKtqNe4p_NkLTiiOzqjQsZquFQ5x-6k8kMvioQIydNsyz1Fhn_GcoVVsRsqY9QCpcTjrvCjlni_gUrqC0'
const API_BASE = env.VITE_API_BASE_URL || '/b24api'

const STORAGE_TOKEN = 'rocadamed_web_push_token'
const STORAGE_OFF = 'rocadamed_push_off'      // сотрудник сам выключил уведомления
const STORAGE_ASKED = 'rocadamed_push_asked'  // приглашение включить уже показывали

/** Настроено ли (есть ли ключи Firebase в сборке) */
export const pushConfigured = !!(FIREBASE.apiKey && FIREBASE.projectId && FIREBASE.messagingSenderId && FIREBASE.appId && VAPID_KEY)

const isIos = /iPad|iPhone|iPod/.test(navigator.userAgent)
    || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)
const isStandalone = window.matchMedia?.('(display-mode: standalone)').matches || window.navigator.standalone === true
const browserSupports = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window

/**
 * Состояние для экрана профиля:
 *  hidden      — не настроено в сборке, пункт не показываем
 *  unsupported — браузер не умеет push
 *  ios-install — iPhone: push работает только у приложения, добавленного на экран «Домой»
 *  off         — выключены
 *  denied      — запрещены в настройках браузера
 *  on          — включены
 *  busy        — включаем/выключаем
 *  error       — не получилось (текст в pushError)
 */
export const pushState = ref(initialState())
export const pushError = ref('')

function initialState() {
    if (!pushConfigured) return 'hidden'
    if (isIos && !isStandalone) return 'ios-install'
    if (!browserSupports) return 'unsupported'
    if (Notification.permission === 'denied') return 'denied'
    if (Notification.permission === 'granted' && localStorage.getItem(STORAGE_TOKEN) && !localStorage.getItem(STORAGE_OFF)) return 'on'
    return 'off'
}

/** Показать приглашение включить уведомления (один раз) */
export function shouldAskPush() {
    return pushState.value === 'off'
        && Notification.permission === 'default'
        && !localStorage.getItem(STORAGE_ASKED)
        && !localStorage.getItem(STORAGE_OFF)
}

export function markPushAsked() {
    localStorage.setItem(STORAGE_ASKED, '1')
}

let messagingPromise = null
async function messaging() {
    if (!messagingPromise) {
        messagingPromise = (async () => {
            const [{ initializeApp }, fm] = await Promise.all([import('firebase/app'), import('firebase/messaging')])
            if (!(await fm.isSupported())) throw new Error('Этот браузер не поддерживает уведомления')
            const app = initializeApp(FIREBASE, 'rocadamed-push')
            return { fm, messaging: fm.getMessaging(app) }
        })()
        messagingPromise.catch(() => { messagingPromise = null })
    }
    return messagingPromise
}

async function fcmToken() {
    const { fm, messaging: m } = await messaging()
    const registration = await withTimeout(navigator.serviceWorker.ready, 15000, 'Приложение ещё загружается, попробуйте через минуту')
    const token = await fm.getToken(m, { vapidKey: VAPID_KEY, serviceWorkerRegistration: registration })
    if (!token) throw new Error('Не удалось получить адрес для уведомлений')
    return token
}

function deviceName() {
    const ua = navigator.userAgent
    const os = /Android/.test(ua) ? 'Android' : isIos ? 'iOS' : /Windows/.test(ua) ? 'Windows' : /Mac/.test(ua) ? 'macOS' : /Linux/.test(ua) ? 'Linux' : ''
    const br = /YaBrowser/.test(ua) ? 'Яндекс Браузер' : /Edg\//.test(ua) ? 'Edge' : /Firefox\//.test(ua) ? 'Firefox'
        : /SamsungBrowser/.test(ua) ? 'Samsung Internet' : /Chrome\//.test(ua) ? 'Chrome' : /Safari\//.test(ua) ? 'Safari' : 'браузер'
    return `Веб-версия: ${br}${os ? ', ' + os : ''}`
}

async function post(route, body, authToken) {
    const res = await fetch(`${API_BASE}/${route}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Authorization: `Bearer ${authToken}` },
        body: JSON.stringify(body),
    })
    let json = null
    try { json = await res.json() } catch { /* не JSON */ }
    if (!res.ok || !json?.success) throw new Error(json?.error || `Ошибка сервера (${res.status})`)
    return json.data
}

function withTimeout(promise, ms, message) {
    return Promise.race([promise, new Promise((_, reject) => setTimeout(() => reject(new Error(message)), ms))])
}

async function register(authToken) {
    const token = await fcmToken()
    await post('api/app/device', { token, platform: 'fcm', app_version: 'PWA', device: deviceName() }, authToken)
    localStorage.setItem(STORAGE_TOKEN, token)
    return token
}

/** Включить (по нажатию: разрешение браузер спрашивает только в ответ на действие сотрудника) */
export async function enablePush() {
    if (!pushConfigured || !browserSupports) return
    if (env.VITE_DEMO === '1') { markPushAsked(); pushState.value = 'on'; return }
    pushError.value = ''
    markPushAsked()
    // Запрос разрешения — первым действием, до любых await: иначе iPhone откажет
    const permission = await Notification.requestPermission()
    if (permission !== 'granted') {
        pushState.value = permission === 'denied' ? 'denied' : 'off'
        return
    }
    const { token: auth } = useAuth()
    if (!auth.value) return
    pushState.value = 'busy'
    try {
        await register(auth.value)
        localStorage.removeItem(STORAGE_OFF)
        pushState.value = 'on'
    } catch (e) {
        pushError.value = e?.message || String(e)
        pushState.value = 'error'
    }
}

/** Выключить: модуль больше не шлёт на этот браузер */
export async function disablePush() {
    if (env.VITE_DEMO === '1') { pushState.value = 'off'; return }
    localStorage.setItem(STORAGE_OFF, '1')
    pushState.value = 'busy'
    await unregister()
    pushState.value = Notification.permission === 'denied' ? 'denied' : 'off'
}

/** При выходе из аккаунта: чтобы уведомления другого сотрудника сюда не приходили */
export async function pushLogout() {
    await withTimeout(unregister(), 5000, 'timeout').catch(() => {})
    synced = false // после входа другого сотрудника — зарегистрировать заново
    if (pushState.value === 'on') pushState.value = 'off'
}

async function unregister() {
    const token = localStorage.getItem(STORAGE_TOKEN)
    const { token: auth } = useAuth()
    localStorage.removeItem(STORAGE_TOKEN)
    if (!token) return
    try {
        if (auth.value) await post('api/app/device-off', { token }, auth.value)
    } catch { /* сервер недоступен — токен удалится при первой неудачной отправке */ }
    try {
        const { fm, messaging: m } = await messaging()
        await fm.deleteToken(m)
    } catch { /* не страшно */ }
}

let synced = false
/**
 * При запуске и после входа: если уведомления уже разрешены — тихо обновить
 * регистрацию (токен мог смениться, или вошёл другой сотрудник).
 */
export async function syncPush() {
    if (synced || !pushConfigured || !browserSupports || (isIos && !isStandalone)) return
    if (Notification.permission !== 'granted' || localStorage.getItem(STORAGE_OFF)) return
    const { token: auth } = useAuth()
    if (!auth.value) return
    synced = true
    try {
        await register(auth.value)
        pushState.value = 'on'
    } catch (e) {
        synced = false
        console.warn('[push]', e)
    }
}

/** Переход по нажатию на уведомление, когда приложение уже открыто */
export function listenPushClicks(router) {
    if (!('serviceWorker' in navigator)) return
    navigator.serviceWorker.addEventListener('message', event => {
        if (event.data?.type === 'rocadamed-push-open' && event.data.path) {
            router.push(event.data.path)
        }
    })
}
