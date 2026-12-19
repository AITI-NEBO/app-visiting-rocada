<template>
  <div
    class="ptr"
    :class="{ 'ptr-active': pull > 0 || refreshing, 'ptr-ready': pull >= THRESHOLD }"
    :style="{ transform: `translate(-50%, ${indicatorY}px)` }"
    aria-hidden="true"
  >
    <span
      class="material-symbols-rounded"
      :class="{ spin: refreshing }"
      :style="refreshing ? null : { transform: `rotate(${pull * 3}deg)` }"
    >refresh</span>
  </div>
</template>

<script setup>
// Обновление списка визитов без перезапуска приложения:
//   1. смахивание вниз в начале страницы;
//   2. при возврате в приложение (свернули и развернули);
//   3. тихо по таймеру, пока приложение открыто.
// Визиты, добавленные в CRM, появляются сами.

import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import { useRoute } from 'vue-router'
import { useVisits } from '../composables/useVisits'
import { useAuth } from '../composables/useAuth'

const THRESHOLD = 70             // на сколько потянуть, px
const MAX_PULL = 110
const POLL_MS = 2 * 60 * 1000    // фоновая проверка, пока приложение на экране
const RESUME_MIN_GAP_MS = 30 * 1000

const route = useRoute()
const { refreshVisits } = useVisits()
const { isAuthenticated } = useAuth()

const pull = ref(0)
const refreshing = ref(false)
let lastRefresh = Date.now()

// Индикатор выезжает сверху вслед за пальцем
const indicatorY = computed(() => refreshing.value ? THRESHOLD - 20 : Math.min(pull.value, MAX_PULL) - 50)

// Где смахивание не работает: вход, карта (там жест двигает карту)
const enabled = computed(() => isAuthenticated.value && route.path !== '/login' && !route.path.startsWith('/map'))

async function refresh({ silent = false } = {}) {
  if (!isAuthenticated.value || refreshing.value) return
  lastRefresh = Date.now()
  if (silent) {
    await refreshVisits()
    return
  }
  refreshing.value = true
  try {
    // Не прячем индикатор мгновенно — иначе непонятно, что обновление было
    await Promise.all([refreshVisits(), new Promise(r => setTimeout(r, 600))])
  } finally {
    refreshing.value = false
  }
}

// ── Смахивание вниз ──
let startY = null

// Жест внутри карты или прокрученного блока — не наш
function blockedTarget(el) {
  for (let n = el; n && n !== document.body; n = n.parentElement) {
    if (n.dataset?.noPtr !== undefined) return true
    if (typeof n.className === 'string' && n.className.includes('ymaps')) return true
    if (n.scrollTop > 0) return true
  }
  return false
}

function onTouchStart(e) {
  startY = null
  if (!enabled.value || refreshing.value || e.touches.length !== 1) return
  if (window.scrollY > 0 || blockedTarget(e.target)) return
  startY = e.touches[0].clientY
}

function onTouchMove(e) {
  if (startY === null) return
  const dy = e.touches[0].clientY - startY
  if (dy <= 0 || window.scrollY > 0) {
    pull.value = 0
    return
  }
  // Тянется с сопротивлением, как в обычных приложениях
  pull.value = Math.min(dy * 0.5, MAX_PULL)
  if (e.cancelable) e.preventDefault()
}

function onTouchEnd() {
  if (startY === null) return
  startY = null
  const ready = pull.value >= THRESHOLD
  pull.value = 0
  if (ready) refresh()
}

// ── Возврат в приложение и таймер ──
function onVisibility() {
  if (document.visibilityState === 'visible' && Date.now() - lastRefresh > RESUME_MIN_GAP_MS) {
    refresh({ silent: true })
  }
}

let timer = null

onMounted(() => {
  window.addEventListener('touchstart', onTouchStart, { passive: true })
  window.addEventListener('touchmove', onTouchMove, { passive: false })
  window.addEventListener('touchend', onTouchEnd, { passive: true })
  window.addEventListener('touchcancel', onTouchEnd, { passive: true })
  document.addEventListener('visibilitychange', onVisibility)
  timer = setInterval(() => {
    if (document.visibilityState === 'visible') refresh({ silent: true })
  }, POLL_MS)
})

onBeforeUnmount(() => {
  window.removeEventListener('touchstart', onTouchStart)
  window.removeEventListener('touchmove', onTouchMove)
  window.removeEventListener('touchend', onTouchEnd)
  window.removeEventListener('touchcancel', onTouchEnd)
  document.removeEventListener('visibilitychange', onVisibility)
  clearInterval(timer)
})
</script>

<style scoped>
.ptr {
  position: fixed; top: calc(env(safe-area-inset-top) + 6px); left: 50%;
  z-index: var(--z-toast);
  width: 38.5px; height: 38.5px; border-radius: 50%;
  display: grid; place-items: center;
  background: var(--ink); color: var(--lime);
  box-shadow: 0 10px 26px rgba(0, 0, 0, 0.22);
  opacity: 0; pointer-events: none;
  transition: opacity 0.2s ease, background 0.2s ease;
}
.ptr .material-symbols-rounded { font-size: 20px; transition: color 0.2s ease; }
.ptr-active { opacity: 1; }
.ptr-ready { background: var(--lime); color: var(--on-lime); }
.ptr-ready .material-symbols-rounded { color: var(--on-lime); }
.spin { animation: spin 0.8s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
</style>
