<template>
  <div class="page dashboard-page">
    <AppHeader title="RocadaMed" />

    <div class="page-content">
      <!-- Greeting -->
      <section class="greeting animate-fade-in-up">
        <p class="greeting-date">{{ todayLong }}</p>
        <h2 class="greeting-title display">{{ greeting }}, {{ firstName }}</h2>
      </section>

      <div class="grid-2 home-grid animate-fade-in-up" style="animation-delay: 60ms">
        <!-- План дня -->
        <router-link to="/visits" class="tile-card day-card">
          <span class="day-top">
            <span class="ring-wrap">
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
              <span class="ring-pct"><CountUp :value="progressPercent" />%</span>
            </span>
            <span class="day-chips">
              <span class="day-chip ok" :aria-label="`Успешно: ${successCount}`"><Icon name="check" />{{ successCount }}</span>
              <span class="day-chip bad" :aria-label="`Неуспешно: ${failCount}`"><Icon name="close" />{{ failCount }}</span>
            </span>
          </span>
          <span>
            <span class="day-big"><CountUp class="day-done num" :value="doneCount" /> из {{ planTotal }} сегодня</span>
            <span class="day-caption">{{ dayCaption }}</span>
          </span>
        </router-link>

        <!-- Следующий визит -->
        <div v-if="nextVisit" class="tile-card next-card">
          <span>
            <span class="next-top">
              <span class="next-time num">{{ nextTime || '—' }}</span>
              <a v-if="nextRoute" :href="nextRoute" target="_blank" rel="noopener" class="next-route" aria-label="Маршрут">
                <Icon name="directions_car" />
              </a>
            </span>
            <span class="next-rel">{{ nextRelative || nextDay }}</span>
          </span>
          <span>
            <router-link :to="`/visits/${nextVisit.id}`" class="next-name">{{ nextParts.name }}</router-link>
            <span v-if="nextVisit.company_address" class="next-addr">{{ nextVisit.company_address }}</span>
          </span>
        </div>
        <div v-else-if="loading" class="skeleton next-skeleton"></div>
        <div v-else class="tile-card done-card">
          <Icon :name="planTotal > 0 ? 'celebration' : 'beach_access'" />
          <span>
            <span class="done-title">{{ planTotal > 0 ? 'Всё готово' : 'Свободный день' }}</span>
            <span class="done-text">{{ planTotal > 0 ? 'Визиты на сегодня завершены' : 'На сегодня визитов нет' }}</span>
          </span>
        </div>

        <!-- Карта -->
        <router-link to="/map" class="tile-card map-card">
          <svg class="map-art" viewBox="0 0 170 80" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
            <rect width="170" height="80" class="m-land" />
            <path d="M80 -4 C 90 16, 116 22, 126 42 S 154 64, 174 62 V 84 H 138 C 130 66, 102 58, 94 42 S 70 14, 66 -4 Z" class="m-water" />
            <path d="M136 -4 H 174 V 24 L 141 18 Z M-4 48 L 25 44 L 33 84 H -4 Z" class="m-park" />
            <path d="M-4 30 L 174 8 M-4 66 L 61 53 L 174 78 M21 -4 L 38 84 M54 -4 L 65 84 M134 -4 L 119 84" class="m-road" />
            <path d="M33 59 L 58 54 Q 61.5 53 61 50 L 58.5 27 Q 58 23 62 22.5 L 96 18 L 125 42" class="m-route" />
            <circle cx="33" cy="59" r="4.5" class="m-stop" />
            <circle cx="96" cy="18" r="4.5" class="m-stop" />
            <path d="M125 44 C 117 34, 115 30, 115 26 A 10 10 0 0 1 135 26 C 135 30, 133 34, 125 44 Z" class="m-pin" />
            <circle cx="125" cy="26" r="3.6" class="m-pin-dot" />
          </svg>
          <span class="map-title">Карта клиентов</span>
        </router-link>

        <!-- Завтра и завершённые -->
        <div class="stats">
          <router-link to="/visits?tab=tomorrow" class="tile-card stat">
            <Icon name="event_upcoming" style="color: var(--sky)" />
            <span class="stat-label">Завтра</span>
            <span class="stat-num"><CountUp :value="tomorrowTotal" /></span>
          </router-link>
          <router-link to="/visits?tab=completed" class="tile-card stat">
            <Icon name="task_alt" style="color: var(--mint)" />
            <span class="stat-label">Завершено</span>
            <span class="stat-num"><CountUp :value="completedTotal" /></span>
          </router-link>
        </div>
      </div>

      <!-- Остальные визиты дня; если их нет — визиты на завтра. Занимает остаток экрана и прокручивается внутри -->
      <section v-if="agenda.list.length" class="agenda animate-fade-in-up" style="animation-delay: 120ms">
        <div class="section-head">
          <h3>{{ agenda.title }}</h3>
          <router-link :to="agenda.link">Все {{ agenda.total }}<Icon name="chevron_right" style="font-size: 16px" /></router-link>
        </div>
        <ol class="timeline">
          <li v-for="v in agenda.list" :key="v.id">
            <router-link :to="`/visits/${v.id}`" class="tl-row">
              <span class="tl-time">{{ fmtTime(v.visit_date || v.date) || '—' }}</span>
              <span class="tl-dot" :style="{ background: stageTone(v.stage_id, v.stage_name).color }"></span>
              <span class="tl-body">
                <span class="tl-name">{{ splitTitle(v.title).name }}</span>
                <span v-if="v.company_address" class="tl-addr">{{ v.company_address }}</span>
              </span>
              <Icon name="chevron_right" class="tl-chev" />
            </router-link>
          </li>
        </ol>
      </section>
      <div v-else-if="loading" class="skeleton agenda agenda-skeleton"></div>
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
const { visitsToday, visitsTomorrow, todayTotal, tomorrowTotal, completedTotal, successCount, failCount, loadVisits, loading } = useVisits()

onMounted(() => loadVisits())

// «Сейчас» обновляется раз в минуту — для обратного отсчёта
const now = ref(new Date())
const timer = setInterval(() => { now.value = new Date() }, 60000)
onBeforeUnmount(() => clearInterval(timer))

const user = computed(() => {
  const u = auth.user.value || {}
  return { name: u.fullName || 'Пользователь', first: u.firstName || '' }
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
  if (!planTotal.value) return 'Визитов нет'
  if (!todayTotal.value) return 'Все завершены'
  return `Осталось ${todayTotal.value} ${plural(todayTotal.value, 'визит', 'визита', 'визитов')}`
})

// Визиты по времени
function byTime(list) {
  const at = v => toDate(v.visit_date || v.date)?.getTime() ?? Infinity
  return [...list].sort((a, b) => at(a) - at(b))
}
const sortedToday = computed(() => byTime(visitsToday.value))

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

const agenda = computed(() => {
  const rest = sortedToday.value.filter(v => v.id !== nextVisit.value?.id)
  return rest.length || nextVisit.value
    ? { title: 'Ещё сегодня', list: rest, total: todayTotal.value, link: '/visits' }
    : { title: 'Завтра', list: byTime(visitsTomorrow.value), total: tomorrowTotal.value, link: '/visits?tab=tomorrow' }
})
</script>

<style scoped>
/* Greeting */
.greeting-date { font-size: 12.5px; color: var(--color-text-secondary); }
.greeting-title { font-size: 17px; line-height: 1.25; font-weight: 600; margin-top: 2px; }

/* Плитки */
.tile-card {
  position: relative;
  min-width: 0;
  border-radius: var(--radius-xl);
  background: var(--color-bg-card);
  border: 1px solid var(--color-border);
  color: var(--color-text-primary);
  text-decoration: none;
  overflow: hidden;
}

/* План дня */
.day-card { display: flex; flex-direction: column; justify-content: space-between; gap: 8px; min-height: clamp(142px, 20dvh, 180px); padding: 12px; background: var(--hero-bg); border-color: transparent; color: #fff; }
.day-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.ring-wrap { position: relative; width: 66px; height: 66px; flex-shrink: 0; display: grid; place-items: center; }
.ring { position: absolute; inset: 0; width: 100%; height: 100%; transform: rotate(-90deg); }
.ring circle { fill: none; stroke-width: 11; transition: stroke-dasharray 1.2s var(--ease-out), stroke-dashoffset 1.2s var(--ease-out); }
.ring-track { stroke: rgba(255, 255, 255, 0.16); }
.ring-done { stroke: #40C94E; }
.ring-fail { stroke: #FF6B6B; }
.ring-pct { position: relative; font-size: 16px; font-weight: 700; font-variant-numeric: tabular-nums; }
.day-chips { display: flex; flex-direction: column; gap: 6px; }
.day-chip {
  display: inline-flex; align-items: center; justify-content: center; gap: 4px;
  min-width: 46px; height: 27px; padding: 0 8px 0 6px; border-radius: 7px;
  font-size: 13.5px; font-weight: 700; font-variant-numeric: tabular-nums;
  background: rgba(255, 255, 255, 0.1);
}
.day-chip .icon { font-size: 16px; }
.day-chip.ok .icon { color: #40C94E; }
.day-chip.bad .icon { color: #FF8A8D; }
.day-big { display: block; font-size: 14px; font-weight: 600; line-height: 1.2; white-space: nowrap; }
.day-done { font-size: 20px; font-weight: 700; margin-right: 2px; }
.day-caption { display: block; font-size: 13px; line-height: 1.35; margin-top: 2px; color: rgba(255, 255, 255, 0.75); }

/* Следующий визит */
.next-card { display: flex; flex-direction: column; justify-content: space-between; gap: 8px; padding: 12px; background: var(--lime); border-color: transparent; color: var(--on-lime); }
.next-top { display: flex; align-items: center; justify-content: space-between; gap: 6px; min-height: 34px; }
.next-time { display: block; font-size: 21px; font-weight: 700; line-height: 1.1; letter-spacing: -0.04em; }
.next-rel { display: block; font-size: 13px; font-weight: 600; line-height: 1.3; }
.next-route { position: relative; z-index: 1; width: 42px; height: 36px; margin: -3px -3px 0 0; flex-shrink: 0; border-radius: 9px; display: grid; place-items: center; background: #fff; color: #1E1E1E; }
.next-route .icon { font-size: 20px; }
.next-name { display: block; font-size: 14.5px; font-weight: 700; line-height: 1.25; color: inherit; text-decoration: none; overflow-wrap: anywhere; }
.next-name::after { content: ''; position: absolute; inset: 0; } /* нажатие на всю плитку открывает визит */
.next-addr { font-size: 13px; line-height: 1.3; margin-top: 3px; display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden; }
.next-skeleton { border-radius: var(--radius-xl); }

.done-card { display: flex; flex-direction: column; justify-content: space-between; gap: 8px; padding: 12px; background: var(--mint-soft); border-color: transparent; }
.done-card .icon { font-size: 30px; color: var(--mint); }
.done-title,
.done-text { display: block; line-height: 1.35; }
.done-title { font-size: 14.5px; font-weight: 700; }
.done-text { font-size: 13px; color: var(--color-text-secondary); }

/* Карта */
.map-card { min-height: clamp(94px, 13dvh, 120px); }
.map-art { position: absolute; top: 0; left: 0; width: 100%; height: calc(100% - 27px); }
.map-title { position: absolute; left: 0; right: 0; bottom: 0; height: 27px; padding: 0 12px; font-size: 13.5px; font-weight: 600; line-height: 25px; background: var(--color-bg-card); }
.m-land { fill: var(--map-land); }
.m-water { fill: var(--map-water); }
.m-park { fill: var(--map-park); }
.m-road { fill: none; stroke: var(--map-road); stroke-width: 4; }
.m-route { fill: none; stroke: var(--lime); stroke-width: 3; stroke-linecap: round; stroke-linejoin: round; }
.m-stop { fill: #fff; stroke: var(--lime); stroke-width: 2.5; }
.m-pin { fill: #1E1E1E; }
.m-pin-dot { fill: #fff; }
[data-theme="dark"] .m-pin { fill: #fff; }
[data-theme="dark"] .m-pin-dot { fill: #1E1E1E; }

/* Завтра и завершённые */
.stats { display: grid; grid-template-rows: 1fr 1fr; gap: 8px; min-width: 0; }
.stat { display: flex; align-items: center; gap: 7px; padding: 0 12px 0 10px; }
.stat .icon { font-size: 21px; }
.stat-label { flex: 1; min-width: 0; font-size: 13.5px; font-weight: 600; }
.stat-num { font-size: 16px; font-weight: 700; font-variant-numeric: tabular-nums; }

/* Timeline */
.timeline {
  display: flex;
  flex-direction: column;
  background: var(--color-bg-card);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-xl);
  box-shadow: var(--shadow-sm);
  padding: 4px 0;
}
.timeline li { display: flex; flex: 1 0 auto; min-height: 50px; max-height: 84px; }
.tl-row {
  flex: 1;
  min-width: 0;
  display: flex;
  align-items: center;
  gap: 9px;
  padding: 7px 10px 7px 13px;
  text-decoration: none;
  color: var(--color-text-primary);
  position: relative;
}
/* Линия между точками: 13 (отступ) + 40 (время) + 9 (зазор) + 4 (половина точки) − 1 */
.timeline li + li .tl-row::before {
  content: '';
  position: absolute;
  left: 65px;
  top: 0;
  height: calc(50% - 7px);
  width: 2px;
  background: var(--color-border-light);
}
.timeline li:not(:last-child) .tl-row::after {
  content: '';
  position: absolute;
  left: 65px;
  bottom: 0;
  height: calc(50% - 7px);
  width: 2px;
  background: var(--color-border-light);
}
.tl-time { width: 40px; font-size: 13.5px; font-weight: 600; font-variant-numeric: tabular-nums; color: var(--color-text-secondary); flex-shrink: 0; }
.tl-dot { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }
.tl-body { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.tl-name { font-size: 14px; font-weight: 600; line-height: 1.3; display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden; }
.tl-addr { font-size: 12.5px; line-height: 1.35; color: var(--color-text-secondary); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.tl-chev { color: var(--color-text-tertiary); font-size: 17px; }

.agenda-skeleton { min-height: 200px; border-radius: var(--radius-xl); }

/* Телефон: весь экран без прокрутки страницы, листается только расписание.
   Если места совсем мало (крупный шрифт, низкий экран), прокручивается всё содержимое. */
@media (max-width: 767px) and (min-height: 600px) {
  .dashboard-page { height: 100dvh; min-height: 0; }
  .dashboard-page .page-content {
    min-height: 0;
    overflow-y: auto;
    gap: 14px;
    padding-bottom: calc(var(--bottom-nav-height) + var(--safe-area-bottom) + 12px);
  }
  .greeting,
  .home-grid { flex-shrink: 0; }
  .agenda { flex: 1 0 172px; min-height: 0; display: flex; flex-direction: column; }
  .timeline { flex: 1 1 0; min-height: 0; overflow-y: auto; overscroll-behavior: contain; }
}

@media (min-width: 768px) {
  .greeting-title { font-size: 24px; }
}
@media (min-width: 1000px) {
  .home-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
}
</style>
