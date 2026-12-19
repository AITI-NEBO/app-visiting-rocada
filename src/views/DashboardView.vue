<template>
  <div class="page dashboard-page">
    <AppHeader title="RocadaMed" />

    <div class="page-content">
      <!-- Greeting -->
      <section class="greeting animate-fade-in-up">
        <p class="eyebrow">{{ todayLong }}</p>
        <h2 class="greeting-title display">
          {{ greeting }},<br />
          <span class="greeting-name">{{ firstName }}</span>
        </h2>
        <p v-if="user.role" class="greeting-role">{{ user.role }}</p>
      </section>

      <!-- Day progress -->
      <section class="hero-card day-card animate-fade-in-up" style="animation-delay: 60ms">
        <div class="ring-wrap">
          <svg class="ring" viewBox="0 0 120 120" aria-hidden="true">
            <circle class="ring-track" cx="60" cy="60" r="50" />
            <circle
              class="ring-fail"
              cx="60" cy="60" r="50"
              :style="{ strokeDasharray: `${failArc} ${CIRC}`, strokeDashoffset: -successArc }"
            />
            <circle
              class="ring-done"
              cx="60" cy="60" r="50"
              :style="{ strokeDasharray: `${successArc} ${CIRC}` }"
            />
          </svg>
          <div class="ring-center">
            <span class="ring-pct num"><CountUp :value="progressPercent" />%</span>
            <span class="ring-sub">дня</span>
          </div>
        </div>

        <div class="day-info">
          <span class="day-eyebrow">План на сегодня</span>
          <p class="day-big">
            <CountUp class="day-done" :value="doneCount" />
            <span class="day-of">из {{ planTotal }}</span>
          </p>
          <p class="day-caption">{{ dayCaption }}</p>
          <div class="day-chips">
            <span class="day-chip ok"><span class="material-symbols-rounded">check</span>{{ successCount }}</span>
            <span class="day-chip bad"><span class="material-symbols-rounded">close</span>{{ failCount }}</span>
            <span class="day-chip left"><span class="material-symbols-rounded">schedule</span>{{ todayTotal }}</span>
          </div>
        </div>
      </section>

      <!-- Next visit -->
      <section v-if="nextVisit" class="animate-fade-in-up" style="animation-delay: 120ms">
        <div class="section-head">
          <h3>Следующий визит</h3>
          <router-link to="/visits">Все визиты<span class="material-symbols-rounded" style="font-size:18px">chevron_right</span></router-link>
        </div>

        <div class="next-card">
          <div class="next-top">
            <div class="next-when">
              <span class="next-time num">{{ nextTime || '—' }}</span>
              <span class="next-day">{{ nextDay }}</span>
            </div>
            <span v-if="nextRelative" class="next-rel">
              <span class="pulse-dot"></span>{{ nextRelative }}
            </span>
          </div>

          <h4 class="next-name">{{ nextParts.name }}</h4>
          <p v-if="nextVisit.company_address" class="next-addr">
            <span class="material-symbols-rounded">location_on</span>{{ nextVisit.company_address }}
          </p>

          <div class="next-actions">
            <router-link :to="`/visits/${nextVisit.id}`" class="btn btn-ink btn-sm next-open">
              Открыть визит
              <span class="material-symbols-rounded">arrow_forward</span>
            </router-link>
            <a v-if="nextRoute" :href="nextRoute" target="_blank" rel="noopener" class="icon-btn next-route" aria-label="Маршрут">
              <span class="material-symbols-rounded">directions_car</span>
            </a>
          </div>
        </div>
      </section>

      <!-- Skeleton while first load -->
      <section v-else-if="loading" class="next-skeleton">
        <div class="skeleton" style="height: 18px; width: 40%; margin-bottom: 14px"></div>
        <div class="skeleton" style="height: 190px; border-radius: 28px"></div>
      </section>

      <!-- All done -->
      <section v-else-if="planTotal > 0" class="all-done animate-fade-in-up">
        <span class="material-symbols-rounded">celebration</span>
        <div>
          <p class="all-done-title">Все визиты на сегодня завершены</p>
          <p class="all-done-text">Отличная работа! Загляните в визиты на завтра.</p>
        </div>
      </section>

      <!-- Bento actions -->
      <section class="animate-fade-in-up" style="animation-delay: 180ms">
        <div class="section-head"><h3>Быстрые действия</h3></div>
        <div class="bento">
          <router-link to="/visits" class="bento-item b-today action-card">
            <span class="tile tile-lilac"><span class="material-symbols-rounded">today</span></span>
            <span class="bento-num num"><CountUp :value="todayTotal" /></span>
            <span class="bento-label">Визиты сегодня</span>
          </router-link>
          <router-link to="/visits?tab=tomorrow" class="bento-item b-tomorrow action-card">
            <span class="tile tile-sky"><span class="material-symbols-rounded">event_upcoming</span></span>
            <span class="bento-num num"><CountUp :value="tomorrowTotal" /></span>
            <span class="bento-label">Завтра</span>
          </router-link>
          <router-link to="/map" class="bento-item b-map action-card">
            <div class="b-map-art" aria-hidden="true">
              <span class="pin p1"></span><span class="pin p2"></span><span class="pin p3"></span>
              <svg viewBox="0 0 200 80" preserveAspectRatio="none"><path d="M10 60 C 50 10, 80 70, 120 30 S 180 20, 190 40" fill="none" stroke="currentColor" stroke-width="3" stroke-dasharray="2 8" stroke-linecap="round" /></svg>
            </div>
            <div class="b-map-text">
              <span class="bento-label strong">Карта клиентов</span>
              <span class="bento-hint">Маршрут по визитам дня</span>
            </div>
            <span class="icon-btn lime b-map-go"><span class="material-symbols-rounded">arrow_outward</span></span>
          </router-link>
          <router-link to="/visits?tab=completed" class="bento-item b-done action-card">
            <span class="tile tile-mint"><span class="material-symbols-rounded">task_alt</span></span>
            <span class="bento-num num"><CountUp :value="completedTotal" /></span>
            <span class="bento-label">Завершено</span>
          </router-link>
          <router-link to="/plan" class="bento-item b-plan action-card">
            <span class="tile tile-ink"><span class="material-symbols-rounded">calendar_add_on</span></span>
            <span class="bento-label strong">Запланировать</span>
            <span class="bento-hint">Новый визит</span>
          </router-link>
        </div>
      </section>

      <!-- Today timeline -->
      <section v-if="restOfDay.length" class="animate-fade-in-up" style="animation-delay: 240ms">
        <div class="section-head">
          <h3>Расписание дня</h3>
          <span class="link">{{ todayTotal }} {{ plural(todayTotal, 'визит', 'визита', 'визитов') }}</span>
        </div>
        <ol class="timeline">
          <li v-for="v in restOfDay" :key="v.id">
            <router-link :to="`/visits/${v.id}`" class="tl-row">
              <span class="tl-time num">{{ fmtTime(v.visit_date || v.date) || '—' }}</span>
              <span class="tl-dot" :style="{ background: stageTone(v.stage_id, v.stage_name).color }"></span>
              <span class="tl-body">
                <span class="tl-name">{{ splitTitle(v.title).name }}</span>
                <span v-if="v.company_address" class="tl-addr">{{ v.company_address }}</span>
              </span>
              <span class="material-symbols-rounded tl-chev">chevron_right</span>
            </router-link>
          </li>
        </ol>
      </section>

      <!-- Empty day -->
      <section v-if="!loading && planTotal === 0" class="empty-state animate-fade-in-up">
        <div class="empty-art"><span class="material-symbols-rounded">beach_access</span></div>
        <p class="empty-title">На сегодня визитов нет</p>
        <p class="empty-text">Запланируйте визит или посмотрите, что ждёт завтра.</p>
        <router-link to="/plan" class="btn btn-lime btn-sm" style="margin-top: 8px">
          <span class="material-symbols-rounded">add</span>Запланировать
        </router-link>
      </section>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, onBeforeUnmount, ref } from 'vue'
import AppHeader from '../components/AppHeader.vue'
import CountUp from '../components/CountUp.vue'
import { useAuth } from '../composables/useAuth'
import { useVisits } from '../composables/useVisits'
import { splitTitle, stageTone, fmtTime, dayLabel, relativeTo, plural, mapsLink, toDate } from '../data/visitFormat'

const auth = useAuth()
const { visitsToday, todayTotal, tomorrowTotal, completedTotal, successCount, failCount, loadVisits, loading } = useVisits()

onMounted(() => loadVisits())

// «Сейчас» обновляется раз в минуту — для обратного отсчёта
const now = ref(new Date())
const timer = setInterval(() => { now.value = new Date() }, 60000)
onBeforeUnmount(() => clearInterval(timer))

const user = computed(() => {
  const u = auth.user.value || {}
  return { name: u.fullName || 'Пользователь', first: u.firstName || '', role: u.position || '' }
})
const firstName = computed(() => user.value.first || user.value.name)

const greeting = computed(() => {
  const h = now.value.getHours()
  if (h < 5) return 'Доброй ночи'
  if (h < 12) return 'Доброе утро'
  if (h < 18) return 'Добрый день'
  return 'Добрый вечер'
})

const todayLong = computed(() => {
  const s = now.value.toLocaleDateString('ru-RU', { weekday: 'long', day: 'numeric', month: 'long' })
  return s.charAt(0).toUpperCase() + s.slice(1)
})

// План дня = оставшиеся визиты на сегодня + уже завершённые сегодня (успешно и нет)
const doneCount = computed(() => successCount.value + failCount.value)
const planTotal = computed(() => todayTotal.value + doneCount.value)
const progressPercent = computed(() => planTotal.value ? Math.round((doneCount.value / planTotal.value) * 100) : 0)

const CIRC = 2 * Math.PI * 50
const successArc = computed(() => planTotal.value ? (successCount.value / planTotal.value) * CIRC : 0)
const failArc = computed(() => planTotal.value ? (failCount.value / planTotal.value) * CIRC : 0)

const dayCaption = computed(() => {
  if (!planTotal.value) return 'Визитов на сегодня нет'
  if (!todayTotal.value) return 'Все визиты завершены 🎉'
  return `Осталось ${todayTotal.value} ${plural(todayTotal.value, 'визит', 'визита', 'визитов')}`
})

// Визиты дня по времени
const sortedToday = computed(() =>
  [...visitsToday.value].sort((a, b) => {
    const da = toDate(a.visit_date || a.date)?.getTime() ?? Infinity
    const db = toDate(b.visit_date || b.date)?.getTime() ?? Infinity
    return da - db
  })
)

// Ближайший: первый, который ещё не прошёл больше чем на 30 минут; иначе первый в списке
const nextVisit = computed(() => {
  const list = sortedToday.value
  const soon = list.find(v => {
    const d = toDate(v.visit_date || v.date)
    return d && d.getTime() > now.value.getTime() - 30 * 60000
  })
  return soon || list[0] || null
})
const nextParts = computed(() => splitTitle(nextVisit.value?.title))
const nextTime = computed(() => fmtTime(nextVisit.value?.visit_date || nextVisit.value?.date))
const nextDay = computed(() => dayLabel(nextVisit.value?.visit_date || nextVisit.value?.date))
const nextRelative = computed(() => relativeTo(nextVisit.value?.visit_date || nextVisit.value?.date, now.value))
const nextRoute = computed(() => nextVisit.value ? mapsLink(nextVisit.value.lat, nextVisit.value.lng) : '')

const restOfDay = computed(() => sortedToday.value.filter(v => v.id !== nextVisit.value?.id).slice(0, 6))
</script>

<style scoped>
/* Greeting */
.greeting { padding-top: 4px; }
.greeting .eyebrow { margin-bottom: 8px; }
.greeting-title {
  font-size: 22px;
  line-height: 1.08;
  font-weight: 500;
  color: var(--color-text-secondary);
}
.greeting-name { color: var(--color-text-primary); font-weight: 700; }
.greeting-role { margin-top: 8px; font-size: 13px; color: var(--color-text-tertiary); }

/* Day card */
.day-card { display: flex; align-items: center; gap: 16px; }
.ring-wrap { position: relative; width: 90px; height: 90px; flex-shrink: 0; }
.ring { width: 100%; height: 100%; transform: rotate(-90deg); }
.ring circle { fill: none; stroke-width: 12; stroke-linecap: round; transition: stroke-dasharray 1.2s var(--ease-out), stroke-dashoffset 1.2s var(--ease-out); }
.ring-track { stroke: rgba(255, 255, 255, 0.1); }
.ring-done { stroke: var(--lime); filter: drop-shadow(0 0 6px rgba(201, 242, 77, 0.6)); }
.ring-fail { stroke: #FF6B6F; }
.ring-center { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; }
.ring-pct { font-size: 18px; font-weight: 600; color: #fff; }
.ring-sub { font-size: 11px; color: rgba(255, 255, 255, 0.5); margin-top: 2px; }

.day-info { flex: 1; min-width: 0; }
.day-eyebrow { font-size: 11px; font-weight: 600; letter-spacing: 0.08em; text-transform: uppercase; color: rgba(255, 255, 255, 0.5); }
.day-big { display: flex; align-items: baseline; gap: 8px; margin-top: 4px; }
.day-done { font-size: 33.5px; font-weight: 700; color: #fff; line-height: 1; }
.day-of { font-size: 14.5px; color: rgba(255, 255, 255, 0.6); font-weight: 500; }
.day-caption { font-size: 13px; color: rgba(255, 255, 255, 0.7); margin-top: 6px; }
.day-chips { display: flex; gap: 6px; margin-top: 9.5px; flex-wrap: wrap; }
.day-chip {
  display: inline-flex; align-items: center; gap: 3px;
  height: 23px; padding: 0 9px 0 6px; border-radius: 999px;
  font-size: 12px; font-weight: 700;
  background: rgba(255, 255, 255, 0.08); color: #fff;
}
.day-chip .material-symbols-rounded { font-size: 14.5px; }
.day-chip.ok .material-symbols-rounded { color: var(--lime); }
.day-chip.bad .material-symbols-rounded { color: #FF8A8D; }
.day-chip.left .material-symbols-rounded { color: rgba(255, 255, 255, 0.6); }

/* Next visit — лаймовая карточка */
.next-card {
  position: relative;
  overflow: hidden;
  padding: 16px;
  border-radius: var(--radius-2xl);
  background: var(--lime);
  color: #131417;
  box-shadow: 0 16px 36px rgba(160, 210, 20, 0.35);
  isolation: isolate;
}
.next-card::after {
  content: '';
  position: absolute;
  right: -40px;
  bottom: -60px;
  width: 176px;
  height: 176px;
  border-radius: 50%;
  border: 28px solid rgba(255, 255, 255, 0.28);
  z-index: -1;
}
.next-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 8px; }
.next-when { display: flex; align-items: baseline; gap: 8px; }
.next-time { font-size: 28px; font-weight: 700; line-height: 1; letter-spacing: -0.04em; }
.next-day { font-size: 13px; font-weight: 600; opacity: 0.6; }
.next-rel {
  display: inline-flex; align-items: center; gap: 6px;
  height: 26.5px; padding: 0 9.5px; border-radius: 999px;
  background: #131417; color: #fff; font-size: 12px; font-weight: 600; white-space: nowrap;
}
.pulse-dot { position: relative; width: 7px; height: 7px; border-radius: 50%; background: var(--lime); }
.pulse-dot::after { content: ''; position: absolute; inset: 0; border-radius: 50%; background: var(--lime); animation: ping 1.6s ease-out infinite; }
.next-name { font-size: 17.5px; font-weight: 700; line-height: 1.25; margin-top: 13px; letter-spacing: -0.015em; }
.next-addr { display: flex; gap: 6px; font-size: 13.5px; margin-top: 8px; opacity: 0.72; line-height: 1.4; }
.next-addr .material-symbols-rounded { font-size: 16.5px; }
.next-actions { display: flex; gap: 8px; margin-top: 14.5px; }
.next-open { flex: 1; --btn-h: 42px; background: #131417; color: #fff; }
.next-route { width: 42px; height: 42px; background: rgba(255, 255, 255, 0.55); border-color: transparent; color: #131417; }

.all-done {
  display: flex; align-items: center; gap: 11px;
  padding: 14.5px; border-radius: var(--radius-xl);
  background: var(--mint-soft); color: var(--mint);
}
.all-done .material-symbols-rounded { font-size: 27px; }
.all-done-title { font-weight: 700; color: var(--color-text-primary); }
.all-done-text { font-size: 13px; color: var(--color-text-secondary); }

/* Bento */
.bento {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 8px;
}
.bento-item {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding: 13px;
  min-height: 116px;
  border-radius: var(--radius-xl);
  background: var(--color-bg-card);
  border: 1px solid var(--color-border);
  box-shadow: var(--shadow-sm);
  text-decoration: none;
  color: var(--color-text-primary);
  transition: transform var(--transition-fast), box-shadow var(--transition-base);
}
.bento-item:active { transform: scale(0.97); }
.bento-num { font-size: 22px; font-weight: 600; margin-top: auto; line-height: 1; }
.bento-label { font-size: 13px; font-weight: 600; color: var(--color-text-secondary); }
.bento-label.strong { color: var(--color-text-primary); font-size: 14.5px; margin-top: auto; }
.bento-hint { font-size: 12px; color: var(--color-text-tertiary); }

.b-map {
  grid-column: span 2;
  min-height: 105.5px;
  flex-direction: row;
  align-items: flex-end;
  background: var(--hero-bg);
  color: #fff;
  overflow: hidden;
}
.b-map .bento-label.strong { color: #fff; }
.b-map .bento-hint { color: rgba(255, 255, 255, 0.55); }
.b-map-text { display: flex; flex-direction: column; gap: 2px; flex: 1; position: relative; z-index: 1; }
.b-map-go { position: relative; z-index: 1; }
.b-map-art { position: absolute; inset: 0; color: rgba(201, 242, 77, 0.55); background-image: linear-gradient(rgba(255,255,255,0.05) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,0.05) 1px, transparent 1px); background-size: 22px 22px; }
.b-map-art svg { position: absolute; inset: 10px 0 30px; width: 100%; height: 60%; }
.pin { position: absolute; width: 12px; height: 12px; border-radius: 50%; background: var(--lime); box-shadow: 0 0 0 5px rgba(201, 242, 77, 0.2); }
.pin.p1 { left: 8%; top: 58%; }
.pin.p2 { left: 58%; top: 30%; background: #fff; box-shadow: 0 0 0 5px rgba(255,255,255,0.15); }
.pin.p3 { right: 6%; top: 42%; }

.b-plan { background: var(--color-bg-card); }

/* Timeline */
.timeline {
  background: var(--color-bg-card);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-xl);
  box-shadow: var(--shadow-sm);
  padding: 6px 0;
}
.tl-row {
  display: flex;
  align-items: center;
  gap: 9.5px;
  padding: 9.5px 11px 9.5px 13px;
  text-decoration: none;
  color: var(--color-text-primary);
  position: relative;
}
.timeline li + li .tl-row::before {
  content: '';
  position: absolute;
  left: 76px;
  top: -12px;
  height: 21px;
  width: 2px;
  background: var(--color-border-light);
}
.tl-time { width: 40.5px; font-size: 13.5px; font-weight: 600; color: var(--color-text-secondary); flex-shrink: 0; }
.tl-dot { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; box-shadow: 0 0 0 4px var(--color-bg-card); position: relative; z-index: 1; }
.tl-body { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.tl-name { font-size: 14px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.tl-addr { font-size: 12.5px; color: var(--color-text-tertiary); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.tl-chev { color: var(--color-text-tertiary); font-size: 18.5px; }

@media (min-width: 768px) {
  .bento { grid-template-columns: repeat(4, 1fr); }
  .b-map { grid-column: span 2; grid-row: span 1; }
  .greeting-title { font-size: 30px; }
}
</style>
