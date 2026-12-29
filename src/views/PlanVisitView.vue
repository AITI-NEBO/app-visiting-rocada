<template>
  <div class="page plan-page">
    <AppHeader title="Новый визит" />

    <div class="page-content">
      <!-- Поиск сделки -->
      <div v-if="step === 'search'" class="search-section">
        <p class="plan-sub animate-fade-in-up">Найдите сделку и выберите адрес и время.</p>

        <div class="search-box animate-fade-in-up" style="animation-delay: 60ms">
          <Icon name="search" />
          <input
            v-model="query"
            class="search-input"
            type="text"
            placeholder="ID сделки или компания…"
            inputmode="search"
            @keydown.enter="search"
          />
          <button class="icon-btn ink search-btn" :disabled="searching || !query.trim()" @click="search" aria-label="Найти">
            <Icon v-if="searching" name="progress_activity" class="spin" />
            <Icon v-else name="arrow_forward" />
          </button>
        </div>

        <div v-if="searchError" class="banner banner-warn animate-fade-in-up">
          <Icon name="search_off" />
          {{ searchError }}
        </div>

        <!-- Результаты поиска -->
        <div v-if="results.length" class="results">
          <p class="eyebrow">Найдено сделок: {{ results.length }}</p>
          <div class="results-list stagger-children">
            <button v-for="deal in results" :key="deal.ID" class="deal-item" @click="selectDeal(deal)">
              <span class="tile tile-lilac"><Icon name="handshake" /></span>
              <span class="deal-info">
                <span class="deal-title">{{ splitTitle(deal.TITLE).name }}</span>
                <span v-if="splitTitle(deal.TITLE).tail" class="deal-tail">{{ splitTitle(deal.TITLE).tail }}</span>
                <span class="deal-id">ID {{ deal.ID }}</span>
              </span>
              <span class="icon-btn deal-go"><Icon name="arrow_forward" /></span>
            </button>
          </div>
        </div>

        <!-- Подсказки -->
        <div v-else-if="!searching && !searchError" class="grid-2 animate-fade-in-up" style="animation-delay: 120ms">
          <div class="cell">
            <span class="cell-label">По ID сделки</span>
            <span class="cell-value">например, 4512</span>
          </div>
          <div class="cell">
            <span class="cell-label">По компании</span>
            <span class="cell-value">часть названия</span>
          </div>
          <router-link to="/map" class="cell wide tip-map">
            <Icon name="map" /><span class="cell-value">Выбрать клиента на карте</span><Icon name="chevron_right" />
          </router-link>
        </div>
      </div>

      <!-- Форма планирования -->
      <div v-else-if="step === 'plan'" class="plan-form animate-fade-in-up">
        <div class="selected-deal">
          <div class="sd-info">
            <p class="sd-title">{{ splitTitle(selectedDeal.TITLE).name }}</p>
            <p v-if="splitTitle(selectedDeal.TITLE).tail" class="deal-tail">{{ splitTitle(selectedDeal.TITLE).tail }}</p>
            <p class="sd-id">ID {{ selectedDeal.ID }}</p>
          </div>
          <button class="btn btn-soft btn-sm" @click="step = 'search'">
            Изменить
          </button>
        </div>

        <section class="form-block">
          <h3 class="fb-title"><Icon name="local_shipping" />Пункт разгрузки</h3>
          <div v-if="loadingPoints" class="loading-hint">
            <Icon name="progress_activity" class="spin" />
            Загрузка адресов…
          </div>
          <div v-else-if="!unloadPoints.length" class="banner banner-warn">
            <Icon name="warning" />
            Адреса не найдены для компании этой сделки
          </div>
          <div v-else class="points">
            <button
              v-for="pt in unloadPoints"
              :key="pt.id"
              type="button"
              class="point"
              :class="{ selected: planPointId === pt.id }"
              @click="planPointId = pt.id"
            >
              <span class="point-radio"></span>
              <span class="point-name">{{ pt.name }}</span>
            </button>
          </div>
        </section>

        <section class="form-block">
          <h3 class="fb-title"><Icon name="calendar_today" />Дата и время</h3>
          <div class="chips-row">
            <button
              v-for="d in dateChips"
              :key="d.value"
              type="button"
              class="day-chip"
              :class="{ active: planDate === d.value }"
              @click="planDate = d.value"
            >
              <span class="dc-top">{{ d.label }}</span>
              <span class="dc-num">{{ d.day }}</span>
              <span class="dc-bot">{{ d.week }}</span>
            </button>
          </div>
          <div class="time-grid">
            <button
              v-for="t in timeChips"
              :key="t"
              type="button"
              class="time-chip"
              :class="{ active: planTime === t }"
              @click="planTime = t"
            >{{ t }}</button>
          </div>
          <div class="grid-2">
            <label class="field"><span class="field-label">Другая дата</span><input type="date" v-model="planDate" class="input field-input" /></label>
            <label class="field"><span class="field-label">Другое время</span><input type="time" v-model="planTime" class="input field-input" /></label>
          </div>
        </section>

        <div v-if="planError" class="banner banner-error">
          <Icon name="error" />
          {{ planError }}
        </div>

        <button
          class="btn btn-lime btn-block plan-submit"
          :disabled="isPlanning || !planPointId || !planDate || !planTime"
          @click="confirmPlan"
        >
          <Icon v-if="isPlanning" name="progress_activity" class="spin" />
          <Icon v-else name="event_available" />
          {{ isPlanning ? 'Сохранение…' : 'Запланировать визит' }}
        </button>
      </div>

      <!-- Успех -->
      <div v-else-if="step === 'done'" class="done-screen animate-fade-in-up">
        <div class="done-ticket">
          <span class="done-icon"><Icon name="event_available" /></span>
          <h2 class="done-title display">Визит запланирован!</h2>
          <p class="done-text">{{ splitTitle(selectedDeal.TITLE).name }}</p>
          <div class="done-when">
            <span><Icon name="calendar_today" />{{ prettyDate }}</span>
            <span><Icon name="schedule" />{{ planTime }}</span>
          </div>
        </div>
        <router-link to="/visits" class="btn btn-ink btn-block">Перейти к визитам</router-link>
        <button class="btn btn-soft btn-block" @click="reset">
          <Icon name="add" />Запланировать ещё
        </button>
      </div>
    </div>

    <transition name="toast">
      <div v-if="toastMsg" class="toast">
        <Icon name="info" />
        {{ toastMsg }}
      </div>
    </transition>
  </div>
</template>


<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import AppHeader from '../components/AppHeader.vue'
import { useVisits } from '../composables/useVisits'
import { useApi } from '../composables/useApi'
import { splitTitle } from '../data/visitFormat'

const route = useRoute()

const api = useApi()
const { fetchUnloadPoints, planVisitApi, loadVisits } = useVisits()

const step = ref('search')
const query = ref('')
const searching = ref(false)
const searchError = ref('')
const results = ref([])
const selectedDeal = ref(null)

const loadingPoints = ref(false)
const unloadPoints = ref([])
const planPointId = ref('')
const planDate = ref('')
const planTime = ref('10:00')
const isPlanning = ref(false)
const planError = ref('')
const toastMsg = ref('')

function showToast(msg) {
  toastMsg.value = msg
  setTimeout(() => { toastMsg.value = '' }, 3000)
}

// Дата в формате YYYY-MM-DD по местному времени (toISOString дал бы UTC и мог сдвинуть день)
function localYmd(d) {
  const p = n => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`
}

// Дата по умолчанию — завтра
const tomorrow = new Date()
tomorrow.setDate(tomorrow.getDate() + 1)
planDate.value = localYmd(tomorrow)

// Быстрый выбор: сегодня, завтра и ещё два дня
const dateChips = computed(() => {
  const labels = ['Сегодня', 'Завтра']
  return [0, 1, 2, 3].map(i => {
    const d = new Date()
    d.setDate(d.getDate() + i)
    return {
      value: localYmd(d),
      label: labels[i] || d.toLocaleDateString('ru-RU', { month: 'short' }).replace('.', ''),
      day: d.getDate(),
      week: d.toLocaleDateString('ru-RU', { weekday: 'short' }),
    }
  })
})
const timeChips = ['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00']

const prettyDate = computed(() => {
  if (!planDate.value) return ''
  const d = new Date(planDate.value + 'T00:00:00')
  return isNaN(d) ? planDate.value : d.toLocaleDateString('ru-RU', { weekday: 'short', day: 'numeric', month: 'long' })
})

onMounted(() => {
  if (route.query.q) {
    query.value = route.query.q;
    search();
  }
})

async function search() {
  if (!query.value.trim()) return
  searching.value = true
  searchError.value = ''
  results.value = []

  try {
    const res = await api.apiGet('api/deals/search', { q: query.value.trim() })
    results.value = res.deals || []
    if (!results.value.length) {
      searchError.value = 'Сделки не найдены. Попробуйте другой запрос.'
    }
  } catch (e) {
    console.error('[PlanView] search error:', e)
    searchError.value = 'Ошибка поиска: ' + (e.message || 'попробуйте снова')
  } finally {
    searching.value = false
  }
}

async function selectDeal(deal) {
  selectedDeal.value = deal
  step.value = 'plan'
  loadingPoints.value = true
  unloadPoints.value = []
  planPointId.value = ''

  try {
    const res = await fetchUnloadPoints(deal.ID)
    unloadPoints.value = res.points || []
    if (unloadPoints.value.length) {
      planPointId.value = unloadPoints.value[0].id
    }
  } catch (e) {
    console.error('[PlanView] unload points error:', e)
    showToast('Ошибка загрузки адресов: ' + e.message)
  } finally {
    loadingPoints.value = false
  }
}

async function confirmPlan() {
  if (!planPointId.value || !planDate.value || !planTime.value) {
    showToast('Заполните все поля')
    return
  }

  isPlanning.value = true
  planError.value = ''

  try {
    await planVisitApi(selectedDeal.value.ID, {
      point_id: planPointId.value,
      visit_date: planDate.value,
      visit_time: planTime.value,
    })
    await loadVisits(true) // сразу подгружаем визиты, чтобы они обновились в кэше
    step.value = 'done'
  } catch (e) {
    console.error('[PlanView] plan error:', e)
    planError.value = e.message || 'Ошибка при планировании визита'
  } finally {
    isPlanning.value = false
  }
}

function reset() {
  step.value = 'search'
  query.value = ''
  results.value = []
  selectedDeal.value = null
  planPointId.value = ''
  planError.value = ''
  searchError.value = ''
}
</script>

<style scoped>
.search-section, .plan-form { display: flex; flex-direction: column; gap: 10px; }
.plan-sub { font-size: 14px; line-height: 1.45; color: var(--color-text-secondary); }

.search-box {
  display: flex; align-items: center; gap: 8px;
  height: 48px; padding: 0 4px 0 12px;
  border-radius: var(--radius-xl);
  background: var(--color-bg-card);
  border: 1px solid var(--color-border-light);
  color: var(--color-text-secondary);
  transition: border-color var(--transition-base), box-shadow var(--transition-base);
}
.search-box:focus-within { border-color: var(--ink); box-shadow: 0 0 0 4px rgba(245, 0, 0, 0.12); }
.search-input { flex: 1; min-width: 0; height: 100%; background: transparent; font-size: 14.5px; }
.search-btn { width: 40px; height: 38px; }
.search-btn:disabled { background: transparent; color: var(--color-text-tertiary); }

.results { display: flex; flex-direction: column; gap: 8px; }
.results-list { display: flex; flex-direction: column; gap: 8px; }
.deal-item {
  display: flex; align-items: center; gap: 9.5px;
  width: 100%; padding: 9.5px 9.5px 9.5px 11px;
  border-radius: 10px;
  background: var(--color-bg-card);
  border: 1px solid var(--color-border);
  box-shadow: var(--shadow-sm);
  text-align: left;
  transition: transform var(--transition-fast);
}
.deal-item:active { transform: scale(0.98); }
.deal-info { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px; }
.deal-title { font-size: 14px; font-weight: 600; color: var(--color-text-primary); line-height: 1.35; }
.deal-id { font-size: 12px; color: var(--color-text-tertiary); }
.deal-go { width: 33.5px; height: 33.5px; background: var(--color-bg-primary); border: none; }

.tip-map { flex-direction: row; align-items: center; gap: 9px; min-height: 46px; }
.tip-map .cell-value { flex: 1; }
.tip-map .icon { font-size: 20px; color: var(--color-text-secondary); }

.selected-deal {
  display: flex; align-items: center; gap: 9.5px;
  padding: 11px; border-radius: var(--radius-xl);
  background: var(--color-bg-card); border: 1px solid var(--color-border); box-shadow: var(--shadow-sm);
}
.sd-info { flex: 1; min-width: 0; }
.sd-title { font-size: 14px; font-weight: 600; line-height: 1.35; }
.deal-tail { display: block; font-size: 12.5px; color: var(--color-text-secondary); margin-top: 2px; }
.sd-id { font-size: 12px; color: var(--color-text-tertiary); }

.form-block {
  display: flex; flex-direction: column; gap: 9.5px;
  padding: 12px; border-radius: var(--radius-xl);
  background: var(--color-bg-card); border: 1px solid var(--color-border);
}
.fb-title { font-family: var(--font-display); font-size: 14.5px; font-weight: 600; display: flex; align-items: center; gap: 8px; }
.fb-title .icon { font-size: 18.5px; }
.loading-hint { display: flex; align-items: center; gap: 8px; color: var(--color-text-secondary); font-size: 13.5px; }

.points { display: flex; flex-direction: column; gap: 8px; }
.point {
  display: flex; align-items: center; gap: 9.5px;
  width: 100%; min-height: 44px; padding: 8px 11px;
  border-radius: 8px; background: var(--color-bg-primary); border: 2px solid transparent;
  text-align: left; font-size: 13.5px; font-weight: 500; color: var(--color-text-primary);
  transition: all 220ms var(--ease-out);
}
.point.selected { border-color: var(--ink); background: var(--color-bg-card); }
.point-radio { width: 20px; height: 20px; border-radius: 50%; border: 2px solid var(--color-border-light); flex-shrink: 0; display: flex; align-items: center; justify-content: center; }
.point.selected .point-radio { border-color: var(--ink); background: var(--ink); box-shadow: inset 0 0 0 4px var(--color-bg-card); }
.point-name { flex: 1; line-height: 1.4; }

.chips-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
.day-chip {
  display: flex; flex-direction: column; align-items: center; gap: 2px;
  padding: 5px 4px 6px; border-radius: 8px;
  background: var(--color-bg-primary); border: 2px solid transparent;
  color: var(--color-text-primary);
  transition: all 260ms var(--ease-spring);
}
.day-chip:active { transform: scale(0.95); }
.day-chip.active { background: var(--ink); color: var(--on-ink); }
.dc-top { font-size: 12px; font-weight: 500; opacity: 0.75; }
.dc-num { font-size: 18.5px; font-weight: 700; line-height: 1.1; }
.dc-bot { font-size: 12px; font-weight: 500; opacity: 0.75; }

.time-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
.time-chip {
  height: 38.5px; border-radius: 6px;
  background: var(--color-bg-primary); border: 2px solid transparent;
  font-size: 13.5px; font-weight: 600; color: var(--color-text-primary);
  transition: all 220ms var(--ease-out);
}
.time-chip.active { background: var(--lime); color: var(--on-lime); }
.field-input { font-variant-numeric: tabular-nums; }

.plan-submit { --btn-h: 48px; }

.done-screen { display: flex; flex-direction: column; gap: 8px; }
.done-ticket {
  position: relative;
  display: flex; flex-direction: column; align-items: center; text-align: center; gap: 8px;
  padding: 24px 17.5px 19px; margin-bottom: 8px;
  border-radius: var(--radius-2xl);
  background: var(--lime); color: var(--on-lime);
}
.done-ticket::before, .done-ticket::after {
  content: ''; position: absolute; top: 62%; width: 23px; height: 23px; border-radius: 50%; background: var(--color-bg-primary);
}
.done-ticket::before { left: -13px; } .done-ticket::after { right: -13px; }
.done-icon { width: 63.5px; height: 63.5px; border-radius: 10px; background: #1E1E1E; color: var(--lime); display: flex; align-items: center; justify-content: center; animation: successBounce 700ms var(--ease-spring) both; }
.done-icon .icon { font-size: 30px; }
.done-title { font-size: 20px; font-weight: 700; margin-top: 6px; }
.done-text { font-size: 13.5px; opacity: 0.7; line-height: 1.4; }
.done-when { display: flex; gap: 8px; margin-top: 14.5px; padding-top: 14.5px; border-top: 2px dashed rgba(30, 30, 30, 0.2); width: 100%; justify-content: center; }
.done-when span { display: inline-flex; align-items: center; gap: 6px; font-weight: 700; font-size: 14.5px; background: rgba(255,255,255,0.55); padding: 8px 11px; border-radius: 6px; }
.done-when .icon { font-size: 16.5px; }
</style>
