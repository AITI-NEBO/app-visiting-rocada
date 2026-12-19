<template>
  <div class="page profile-page">
    <AppHeader title="Профиль" />

    <div class="page-content">
      <!-- Profile card -->
      <section class="hero-card profile-card animate-fade-in-up">
        <div class="pc-top">
          <div class="profile-avatar">
            <span class="avatar-text">{{ user.initials }}</span>
            <span class="profile-status-dot"></span>
          </div>
          <span class="pc-online"><span class="dot"></span>В сети</span>
        </div>
        <h2 class="profile-name display">{{ user.name }}</h2>
        <p class="profile-role">{{ user.role }}</p>

        <div class="pc-stats">
          <div class="pc-stat">
            <span class="num pc-val"><CountUp :value="successCount" /></span>
            <span class="pc-lbl">успешно</span>
          </div>
          <div class="pc-stat">
            <span class="num pc-val"><CountUp :value="failCount" /></span>
            <span class="pc-lbl">неуспешно</span>
          </div>
          <div class="pc-stat">
            <span class="num pc-val"><CountUp :value="todayTotal" /></span>
            <span class="pc-lbl">в плане</span>
          </div>
        </div>
      </section>

      <!-- Contacts -->
      <section class="animate-fade-in-up" style="animation-delay: 60ms">
        <div class="section-head"><h3>Контакты</h3></div>
        <div class="list-group">
          <div class="list-row">
            <span class="tile tile-mint"><span class="material-symbols-rounded">call</span></span>
            <div class="row-body"><span class="row-label">Телефон</span><span class="row-value">{{ user.phone }}</span></div>
          </div>
          <div class="list-row">
            <span class="tile tile-sky"><span class="material-symbols-rounded">mail</span></span>
            <div class="row-body"><span class="row-label">Email</span><span class="row-value">{{ user.email }}</span></div>
          </div>
          <div class="list-row">
            <span class="tile tile-lilac"><span class="material-symbols-rounded">work</span></span>
            <div class="row-body"><span class="row-label">Должность</span><span class="row-value">{{ user.department }}</span></div>
          </div>
        </div>
      </section>

      <!-- Settings -->
      <section class="animate-fade-in-up" style="animation-delay: 120ms">
        <div class="section-head"><h3>Настройки</h3></div>
        <div class="list-group">
          <div v-if="pushState !== 'hidden'" class="list-row setting-push">
            <span class="tile tile-peach"><span class="material-symbols-rounded">notifications</span></span>
            <div class="row-body">
              <span class="row-value">Уведомления</span>
              <span v-if="pushHint" class="row-label setting-hint">{{ pushHint }}</span>
            </div>
            <button
              v-if="pushToggleable"
              class="toggle"
              :class="{ on: pushState === 'on', busy: pushState === 'busy' }"
              role="switch"
              :aria-checked="pushState === 'on'"
              @click="togglePush"
            >
              <span class="toggle-thumb"></span>
            </button>
          </div>
          <div class="list-row">
            <span class="tile tile-slate"><span class="material-symbols-rounded">{{ isDarkTheme ? 'dark_mode' : 'light_mode' }}</span></span>
            <div class="row-body"><span class="row-value">Тёмная тема</span></div>
            <button class="toggle" :class="{ on: isDarkTheme }" role="switch" :aria-checked="isDarkTheme" @click="toggleTheme()">
              <span class="toggle-thumb"></span>
            </button>
          </div>
          <div class="list-row">
            <span class="tile tile-sky"><span class="material-symbols-rounded">language</span></span>
            <div class="row-body"><span class="row-value">Язык</span></div>
            <span class="setting-value">Русский</span>
          </div>
          <button class="list-row" @click="replayOnboarding">
            <span class="tile tile-lime"><span class="material-symbols-rounded">school</span></span>
            <div class="row-body"><span class="row-value">Как пользоваться</span></div>
            <span class="material-symbols-rounded row-chevron">chevron_right</span>
          </button>
          <div class="list-row">
            <span class="tile tile-slate"><span class="material-symbols-rounded">info</span></span>
            <div class="row-body"><span class="row-value">Версия</span></div>
            <span class="setting-value">beta 1.0.0</span>
          </div>
        </div>
      </section>

      <!-- Logout -->
      <section class="animate-fade-in-up" style="animation-delay: 180ms">
        <button class="btn btn-danger-soft btn-block logout-btn" @click="handleLogout">
          <span class="material-symbols-rounded">logout</span>
          Выйти из аккаунта
        </button>
        <p class="made-by">RocadaMed · выездные визиты</p>
      </section>
    </div>
  </div>
</template>


<script setup>
import { ref, computed, inject } from 'vue'
import { useRouter } from 'vue-router'
import AppHeader from '../components/AppHeader.vue'
import { useAuth } from '../composables/useAuth'
import { useVisits } from '../composables/useVisits'
import CountUp from '../components/CountUp.vue'
import { pushState, pushError, enablePush, disablePush, pushLogout } from '../composables/usePush'

const router = useRouter()
const auth   = useAuth()

// Push-уведомления в браузере
const pushToggleable = computed(() => ['on', 'off', 'busy', 'error'].includes(pushState.value))
const pushHint = computed(() => ({
  on:          'Новые визиты и напоминания придут, даже когда приложение закрыто',
  off:         'Включите, чтобы получать новые визиты и напоминания',
  denied:      'Запрещены в настройках браузера. Разрешите уведомления для этого сайта (значок слева от адреса) и обновите страницу',
  unsupported: 'Этот браузер не поддерживает уведомления. Откройте приложение в Chrome',
  'ios-install': 'На iPhone уведомления работают, если добавить приложение на экран «Домой»: «Поделиться» → «На экран Домой», и открывать его оттуда',
  busy:        'Подождите…',
  error:       'Не получилось включить: ' + pushError.value,
}[pushState.value] || ''))

function togglePush() {
  if (pushState.value === 'busy') return
  if (pushState.value === 'on') disablePush()
  else enablePush()
}

const { isDarkTheme, toggleTheme } = inject('theme')

// Итоги дня в карточке профиля
const { successCount, failCount, todayTotal, loadVisits } = useVisits()
loadVisits()

// Повторный показ знакомства с приложением
const replayOnboarding = inject('replayOnboarding', () => {})

// Реальные данные пользователя из OAuth
const user = computed(() => {
  const u = auth.user.value || {}
  const firstName = u.firstName || ''
  const lastName  = u.lastName  || ''
  const initials  = (firstName[0] || '') + (lastName[0] || '')
  return {
    name:       u.fullName || 'Пользователь',
    initials:   initials.toUpperCase() || 'U',
    role:       u.position || 'Сотрудник',
    region:     '',
    phone:      u.phone    || '—',
    email:      u.email    || '—',
    department: u.position || '—',
    stats: {
      today: { completed: 0, visits: 0, orders: 0, revenue: 0 },
      week:  { completed: 0, visits: 0, orders: 0, revenue: 0 },
      month: { completed: 0, visits: 0, orders: 0, revenue: 0 },
    }
  }
})

const todayPercent = computed(() => {
  const s = user.value.stats.today
  return s.visits ? Math.round((s.completed / s.visits) * 100) : 0
})
const weekPercent = computed(() => {
  const s = user.value.stats.week
  return s.visits ? Math.round((s.completed / s.visits) * 100) : 0
})
const monthPercent = computed(() => {
  const s = user.value.stats.month
  return s.visits ? Math.round((s.completed / s.visits) * 100) : 0
})

function formatCurrency(val) {
  return new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'RUB', maximumFractionDigits: 0 }).format(val || 0)
}

async function handleLogout() {
  // До выхода: этот браузер больше не получает уведомления сотрудника
  await pushLogout()
  auth.logout()
  router.push('/login')
}
</script>

<style scoped>
.profile-card { padding: 17.5px; }
.pc-top { display: flex; align-items: flex-start; justify-content: space-between; }
.profile-avatar {
  position: relative;
  width: 54px; height: 54px; border-radius: 10px;
  background: var(--lime);
  display: flex; align-items: center; justify-content: center;
  transform: rotate(-4deg);
  box-shadow: 0 10px 24px rgba(245, 0, 0, 0.35); color: var(--on-lime)
}
.avatar-text { font-family: var(--font-display); font-size: 17px; font-weight: 700; color: var(--on-lime); transform: rotate(4deg); }
.profile-status-dot { position: absolute; bottom: -3px; right: -3px; width: 18px; height: 18px; border-radius: 50%; background: var(--color-success); border: 3px solid var(--hero-bg); }
.pc-online { display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 600; color: rgba(255,255,255,0.7); background: rgba(255,255,255,0.08); padding: 6px 8px; border-radius: 6px; }
.pc-online .dot { width: 7px; height: 7px; border-radius: 50%; background: #40C94E; }
.profile-name { font-size: 20px; font-weight: 700; color: #fff; margin-top: 14.5px; line-height: 1.15; }
.profile-role { font-size: 13.5px; color: rgba(255, 255, 255, 0.6); margin-top: 4px; }
.pc-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-top: 16px; }
.pc-stat { display: flex; flex-direction: column; gap: 2px; padding: 9.5px; border-radius: 8px; background: rgba(255, 255, 255, 0.07); }
.pc-val { font-size: 18.5px; font-weight: 600; color: #fff; }
.pc-stat:first-child .pc-val { color: #40C94E; }
.pc-lbl { font-size: 11px; color: rgba(255, 255, 255, 0.55); font-weight: 500; }

.setting-push { align-items: flex-start; }
.setting-push .toggle { margin-top: 8px; }
.setting-hint { line-height: 1.4; margin-top: 2px; }
.setting-value { font-size: 13.5px; color: var(--color-text-tertiary); font-weight: 500; }
.row-chevron { color: var(--color-text-tertiary); }

.toggle {
  position: relative;
  width: 46px; height: 28px; border-radius: 8px; flex-shrink: 0;
  background: var(--color-bg-elevated);
  transition: background 260ms var(--ease-out);
  cursor: pointer;
}
.toggle-thumb {
  position: absolute; top: 3px; left: 3px;
  width: 23px; height: 23px; border-radius: 50%;
  background: #fff;
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.18);
  transition: transform 320ms var(--ease-spring);
}
.toggle.on { background: var(--lime); }
.toggle.on .toggle-thumb { transform: translateX(20px); background: #fff; }
.toggle.busy { opacity: 0.5; pointer-events: none; }

.logout-btn { --btn-h: 47.5px; }
.made-by { text-align: center; font-size: 12px; color: var(--color-text-tertiary); margin-top: 11px; }
</style>
