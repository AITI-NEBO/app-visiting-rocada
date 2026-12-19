<template>
  <div class="cb">
    <div class="cb-card">
      <div class="cb-logo" :class="{ err: error }">
        <span v-if="!error" class="cb-ring"></span>
        <img src="/logo.jpeg" alt="RocadaMed" />
      </div>
      <template v-if="error">
        <h1 class="cb-title display">Ошибка входа</h1>
        <p class="cb-msg">{{ error }}</p>
        <button class="btn btn-ink btn-block" @click="retryAuth">
          <span class="material-symbols-rounded">refresh</span>Авторизоваться снова
        </button>
        <button class="btn btn-ghost btn-block" @click="goLogin">На страницу входа</button>
      </template>
      <template v-else>
        <h1 class="cb-title display">Завершаем вход</h1>
        <p class="cb-msg">Получаем доступ к Битрикс24…</p>
        <div class="cb-bar"><span></span></div>
      </template>
    </div>
  </div>
</template>


<script setup>
import { ref, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuth } from '../composables/useAuth.js'

const router = useRouter()
const route  = useRoute()
const { handleOAuthCallback, loginOAuth } = useAuth()

const error = ref(null)

onMounted(async () => {
  const code  = route.query.code
  const state = route.query.state
  const errParam = route.query.error

  // Bitrix24 вернул ошибку
  if (errParam) {
    error.value = `Авторизация отменена: ${errParam}`
    return
  }

  if (!code) {
    error.value = 'Отсутствует код авторизации. Попробуйте снова.'
    return
  }

  try {
    await handleOAuthCallback(code)
    // Если был redirect до входа — возвращаемся туда
    const redirect = route.query.redirect || route.query.state || '/'
    router.replace(decodeURIComponent(redirect))
  } catch (e) {
    error.value = e.message || 'Не удалось завершить авторизацию'
  }
})

function goLogin() {
  router.replace('/login')
}

// Перезапускаем OAuth-флоу с нуля: одноразовый code уже использован,
// повторный обмен невозможен — нужен новый редирект на авторизацию Б24
function retryAuth() {
  try {
    loginOAuth()
  } catch (e) {
    error.value = e.message
  }
}
</script>

<style scoped>
.cb { min-height: 100dvh; display: grid; place-items: center; padding: 19px; background: var(--color-bg-primary); }
.cb-card { width: 100%; max-width: 380px; text-align: center; display: flex; flex-direction: column; align-items: center; gap: 8px; animation: fadeInUp 0.5s var(--ease-out) both; }
.cb-logo { position: relative; width: 74px; height: 74px; margin-bottom: 11px; }
.cb-logo img { width: 74px; height: 74px; border-radius: 20.5px; object-fit: cover; position: relative; z-index: 1; box-shadow: 0 0 0 5px var(--lime), var(--shadow-md); }
.cb-logo.err img { box-shadow: 0 0 0 5px var(--rose-soft), var(--shadow-md); }
.cb-ring { position: absolute; inset: -12px; border-radius: 29px; border: 1.5px solid var(--lime-strong); animation: ping 2s var(--ease-out) infinite; }
.cb-title { font-size: 22px; }
.cb-msg { color: var(--color-text-secondary); font-size: 14.5px; line-height: 1.5; margin-bottom: 8px; }
.cb-bar { width: 123px; height: 4px; border-radius: 85px; background: var(--color-border); overflow: hidden; margin-top: 8px; }
.cb-bar span { display: block; width: 40%; height: 100%; border-radius: inherit; background: var(--ink); animation: cbLoad 1.1s ease-in-out infinite; }
@keyframes cbLoad { from { transform: translateX(-110%); } to { transform: translateX(260%); } }
</style>
