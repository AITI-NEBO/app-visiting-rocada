<template>
  <div class="login-page">
    <div class="login-grid" aria-hidden="true"></div>

    <header class="login-top animate-fade-in-down">
      <img src="/logo.jpeg" alt="RocadaMed" class="login-logo" />
      <span class="login-brand">RocadaMed</span>
      <span class="login-tag">для выездных сотрудников</span>
    </header>

    <!-- Плавающие «превью» интерфейса -->
    <div class="login-art" aria-hidden="true">
      <div class="float-card fc-visit">
        <span class="fc-time num">10:00</span>
        <div class="fc-lines">
          <span class="fc-line w80"></span>
          <span class="fc-line w60"></span>
        </div>
        <span class="fc-pill">Сегодня</span>
      </div>
      <div class="float-card fc-ring">
        <svg viewBox="0 0 60 60"><circle cx="30" cy="30" r="24" class="t" /><circle cx="30" cy="30" r="24" class="f" /></svg>
        <span class="num">72%</span>
      </div>
      <div class="float-card fc-pin">
        <span class="material-symbols-rounded fill">location_on</span>
        <span>Вы на месте</span>
      </div>
      <div class="float-card fc-check">
        <span class="material-symbols-rounded">check</span>
      </div>
    </div>

    <section class="login-hero">
      <h1 class="login-title display animate-fade-in-up">
        Визиты.<br />
        <span class="hl">Маршруты.</span><br />
        Итоги.
      </h1>
      <p class="login-sub animate-fade-in-up" style="animation-delay: 80ms">
        Весь рабочий день в одном приложении — от плана до отчёта в CRM.
      </p>
    </section>

    <section class="auth-box animate-fade-in-up" style="animation-delay: 160ms">
      <div v-if="sessionExpired" class="banner banner-warn">
        <span class="material-symbols-rounded">schedule</span>
        <span>Срок действия сессии истёк. Авторизуйтесь снова.</span>
      </div>

      <div v-if="errorMsg" class="banner banner-error">
        <span class="material-symbols-rounded">error</span>
        <span>{{ errorMsg }}</span>
      </div>

      <button class="btn btn-ink btn-block oauth-btn" :disabled="loading" @click="handleOAuth">
        <template v-if="loading">
          <span class="material-symbols-rounded spin">progress_activity</span>
          Выполняется вход…
        </template>
        <template v-else>
          <span class="b24-badge">24</span>
          Войти через Битрикс24
          <span class="material-symbols-rounded">arrow_forward</span>
        </template>
      </button>

      <button v-if="isDemo" class="btn btn-lime btn-block" @click="handleDemo">
        <span class="material-symbols-rounded">play_circle</span>
        Демо-режим (без входа)
      </button>

      <p class="portal-hint">
        Портал <a href="https://office.rocadatech.ru" target="_blank" rel="noopener">office.rocadatech.ru</a>
        · <span class="material-symbols-rounded">lock</span> защищённое подключение
      </p>
    </section>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuth } from '../composables/useAuth'

const router = useRouter()
const route  = useRoute()
const auth   = useAuth()
const isDemo = auth.isDemo

const loading  = ref(false)
const errorMsg = ref('')

// Пользователь попал сюда после истечения токена (редирект из useApi по 401)
const sessionExpired = ref(route.query.expired === '1')

function handleOAuth() {
  errorMsg.value = ''
  loading.value  = true
  try {
    auth.loginOAuth()
    // loginOAuth делает window.location.href, дальше не выполняется
  } catch (err) {
    errorMsg.value = err.message
    loading.value  = false
  }
}

async function handleDemo() {
  await auth.loginDemo()
  router.replace(route.query.redirect || '/')
}
</script>

<style scoped>
.login-page {
  position: relative;
  min-height: 100dvh;
  display: flex;
  flex-direction: column;
  padding: calc(16px + var(--safe-area-top)) 17.5px calc(19px + var(--safe-area-bottom));
  background: var(--color-bg-primary);
  overflow: hidden;
  max-width: 560px;
  margin: 0 auto;
  width: 100%;
}
.login-grid {
  position: absolute;
  inset: 0;
  background-image: radial-gradient(rgba(19, 20, 23, 0.09) 1px, transparent 1px);
  background-size: 18px 18px;
  mask-image: radial-gradient(ellipse at 70% 25%, #000 10%, transparent 65%);
  -webkit-mask-image: radial-gradient(ellipse at 70% 25%, #000 10%, transparent 65%);
  pointer-events: none;
}

.login-top { position: relative; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.login-logo { width: 38.5px; height: 38.5px; border-radius: 12px; object-fit: cover; box-shadow: 0 8px 20px rgba(193, 18, 31, 0.28); }
.login-brand { font-family: var(--font-display); font-weight: 700; font-size: 15.5px; letter-spacing: -0.02em; }
.login-tag { font-size: 12px; color: var(--color-text-tertiary); width: 100%; margin-left: 43px; margin-top: -8px; }

/* Art */
.login-art { position: relative; height: 202.5px; margin: 8px 0 0; }
.float-card {
  position: absolute;
  background: var(--color-bg-card);
  border: 1px solid var(--color-border);
  box-shadow: var(--shadow-lg);
  border-radius: 19px;
  display: flex;
  align-items: center;
  gap: 8px;
  animation: drift 6s ease-in-out infinite;
}
.fc-visit { left: 0; top: 34px; padding: 11px 13px; width: 202.5px; transform: rotate(-4deg); animation-delay: -1s; }
.fc-time { font-size: 16.5px; font-weight: 700; }
.fc-lines { flex: 1; display: flex; flex-direction: column; gap: 7px; }
.fc-line { height: 7px; border-radius: 4px; background: var(--color-bg-elevated); }
.fc-line.w80 { width: 80%; } .fc-line.w60 { width: 55%; }
.fc-pill { font-size: 10px; font-weight: 700; padding: 4px 8px; border-radius: 999px; background: var(--lilac-soft); color: var(--lilac); }

.fc-ring { right: 6px; top: 0; width: 91.5px; height: 91.5px; justify-content: center; background: var(--hero-bg); border-color: transparent; border-radius: 26px; transform: rotate(6deg); animation-delay: -3s; }
.fc-ring svg { position: absolute; inset: 14px; width: calc(100% - 24.5px); height: calc(100% - 24.5px); transform: rotate(-90deg); }
.fc-ring circle { fill: none; stroke-width: 6; stroke-linecap: round; }
.fc-ring .t { stroke: rgba(255,255,255,0.12); }
.fc-ring .f { stroke: var(--lime); stroke-dasharray: 108 151; animation: ringFill 2.4s var(--ease-out) both; }
.fc-ring .num { color: #fff; font-size: 14.5px; font-weight: 600; }

.fc-pin { right: 30px; top: 150px; padding: 8px 13px 8px 8px; font-size: 13px; font-weight: 700; background: var(--lime); border-color: transparent; color: #131417; transform: rotate(-3deg); animation-delay: -2s; }
.fc-pin .material-symbols-rounded { width: 28px; height: 28px; border-radius: 50%; background: #131417; color: var(--lime); display: flex; align-items: center; justify-content: center; font-size: 16.5px; }

.fc-check { left: 40px; top: 150px; width: 46px; height: 46px; border-radius: 15.5px; justify-content: center; color: var(--mint); background: var(--mint-soft); border-color: transparent; transform: rotate(8deg); animation-delay: -4s; }

@keyframes drift {
  0%, 100% { translate: 0 0; }
  50% { translate: 0 -8px; }
}
@keyframes ringFill { from { stroke-dasharray: 0 151; } }

/* Hero */
.login-hero { position: relative; margin-top: auto; }
.login-title { font-size: 35.5px; line-height: 1.04; font-weight: 700; letter-spacing: -0.035em; }
.login-title .hl {
  background: linear-gradient(transparent 58%, var(--lime) 58%, var(--lime) 92%, transparent 92%);
  padding: 0 4px;
  margin: 0 -4px;
}
.login-sub { margin-top: 11px; font-size: 14.5px; color: var(--color-text-secondary); max-width: 320px; line-height: 1.5; }

.auth-box { position: relative; display: flex; flex-direction: column; gap: 8px; margin-top: 22.5px; }
.oauth-btn { --btn-h: 51px; justify-content: space-between; padding: 0 8px 0 8px; }
.b24-badge {
  width: 33.5px; height: 33.5px; border-radius: 50%;
  background: var(--lime); color: #131417;
  font-family: var(--font-display); font-weight: 800; font-size: 13px;
  display: flex; align-items: center; justify-content: center;
}
.oauth-btn > .material-symbols-rounded:last-child { width: 33.5px; }

.portal-hint {
  display: flex; align-items: center; justify-content: center; flex-wrap: wrap; gap: 4px;
  margin-top: 6px; font-size: 12px; color: var(--color-text-tertiary); text-align: center;
}
.portal-hint a { color: var(--color-text-secondary); font-weight: 600; }
.portal-hint .material-symbols-rounded { font-size: 13.5px; }
</style>
