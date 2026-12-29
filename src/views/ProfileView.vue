<template>
  <div class="page profile-page">
    <AppHeader title="Профиль" />

    <div class="page-content">
      <!-- Profile card -->
      <section class="profile-card animate-fade-in-up">
        <div class="pc-top">
          <div class="profile-avatar">
            <span class="avatar-text">{{ user.initials }}</span>
            <span class="profile-status-dot"></span>
          </div>
          <div class="pc-who">
            <h2 class="profile-name display">{{ user.name }}</h2>
            <p class="profile-role">{{ user.role }}</p>
          </div>
        </div>

        <div class="pc-stats">
          <div class="pc-stat"><CountUp class="pc-val ok" :value="successCount" /><span class="pc-lbl">успешно</span></div>
          <div class="pc-stat"><CountUp class="pc-val" :value="failCount" /><span class="pc-lbl">неуспешно</span></div>
          <div class="pc-stat"><CountUp class="pc-val" :value="todayTotal" /><span class="pc-lbl">в плане</span></div>
        </div>
      </section>

      <!-- Contacts -->
      <section class="grid-2 animate-fade-in-up" style="animation-delay: 60ms">
        <div class="cell">
          <span class="cell-label">Телефон</span>
          <span class="cell-value">{{ user.phone }}</span>
        </div>
        <div class="cell">
          <span class="cell-label">Email</span>
          <span class="cell-value">{{ user.email }}</span>
        </div>
      </section>

      <!-- Settings -->
      <section class="animate-fade-in-up" style="animation-delay: 120ms">
        <div class="section-head"><h3>Настройки</h3></div>
        <div class="list-group">
          <div v-if="pushState !== 'hidden'" class="list-row setting-push">
            <span class="tile tile-peach"><Icon name="notifications" /></span>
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
            <span class="tile tile-slate"><Icon :name="isDarkTheme ? 'dark_mode' : 'light_mode'" /></span>
            <div class="row-body"><span class="row-value">Тёмная тема</span></div>
            <button class="toggle" :class="{ on: isDarkTheme }" role="switch" :aria-checked="isDarkTheme" @click="toggleTheme()">
              <span class="toggle-thumb"></span>
            </button>
          </div>
        </div>
      </section>

      <section class="grid-2 animate-fade-in-up" style="animation-delay: 150ms">
        <div class="cell">
          <span class="cell-label">Язык</span>
          <span class="cell-value">Русский</span>
        </div>
        <div class="cell">
          <span class="cell-label">Версия</span>
          <span class="cell-value">beta 1.0.0</span>
        </div>
        <button class="cell cell-link pf-btn" @click="replayOnboarding">
          <Icon name="school" /><span class="cell-value">Обучение</span>
        </button>
        <button class="cell cell-link pf-btn danger" @click="handleLogout">
          <Icon name="logout" /><span class="cell-value">Выйти</span>
        </button>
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
.profile-page .page-content { gap: 10px; }
.profile-card { padding: 13px; border-radius: var(--radius-xl); background: var(--hero-bg); color: #fff; }
.pc-top { display: flex; align-items: center; gap: 12px; }
.pc-who { min-width: 0; }
.profile-avatar {
  position: relative; flex-shrink: 0;
  width: 50px; height: 50px; border-radius: 50%;
  background: var(--lime); color: var(--on-lime);
  display: flex; align-items: center; justify-content: center;
}
.avatar-text { font-family: var(--font-display); font-size: 16px; font-weight: 700; }
.profile-status-dot { position: absolute; bottom: 0; right: 0; width: 14px; height: 14px; border-radius: 50%; background: #40C94E; border: 3px solid var(--hero-bg); }
.profile-name { font-size: 17px; font-weight: 700; line-height: 1.25; overflow-wrap: anywhere; }
.profile-role { font-size: 13.5px; color: rgba(255, 255, 255, 0.75); margin-top: 1px; }
.pc-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-top: 12px; }
.pc-stat { display: flex; flex-direction: column; padding: 8px 10px; border-radius: 8px; background: rgba(255, 255, 255, 0.09); }
.pc-val { font-size: 18px; font-weight: 700; line-height: 1.25; font-variant-numeric: tabular-nums; }
.pc-val.ok { color: #40C94E; }
.pc-lbl { font-size: 12px; color: rgba(255, 255, 255, 0.75); }
.pf-btn { min-height: 46px; }
.pf-btn.danger { color: var(--color-danger); }

.setting-push { align-items: flex-start; }
.setting-push .toggle { margin-top: 8px; }
.setting-hint { line-height: 1.4; margin-top: 2px; }
.toggle { margin-top: 8px; }
.setting-hint { line-height: 1.4; margin-top: 2px; }
.setting-value { font-size: 13.5px; color: var(--color-text-tertiary); font-weight: 500; }
.row-chevron { color: var(--color-text-tertiary); }

.toggle {
  position: relative;
  width: 46px; height: 28px; border-radius: 14px; flex-shrink: 0;
  background: var(--color-bg-elevated);
  transition: background 260ms var(--ease-out);
  cursor: pointer;
}
.toggle-thumb {
  position: absolute; top: 3px; left: 3px;
  width: 22px; height: 22px; border-radius: 50%;
  background: #fff;
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.18);
  transition: transform 320ms var(--ease-spring);
}
.toggle.on { background: var(--lime); }
.toggle.on .toggle-thumb { transform: translateX(18px); background: #fff; }
.toggle.busy { opacity: 0.5; pointer-events: none; }
</style>
