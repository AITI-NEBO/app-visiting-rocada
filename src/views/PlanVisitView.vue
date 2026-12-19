<template>
  <div class="page plan-page">
    <AppHeader title="Планирование" />

    <div class="page-content">
      <!-- Поиск сделки -->
      <div v-if="step === 'search'" class="search-section">
        <section class="plan-head animate-fade-in-up">
          <h2 class="plan-title display">Новый<br />визит</h2>
          <p class="plan-sub">Найдите сделку по ID или названию компании — дальше выберите адрес, дату и время.</p>
        </section>

        <div class="search-box animate-fade-in-up" style="animation-delay: 60ms">
          <span class="material-symbols-rounded">search</span>
          <input
            v-model="query"
            class="search-input"
            type="text"
            placeholder="ID сделки или компания…"
            inputmode="search"
            @keydown.enter="search"
          />
          <button class="icon-btn ink search-btn" :disabled="searching || !query.trim()" @click="search" aria-label="Найти">
            <span v-if="searching" class="material-symbols-rounded spin">progress_activity</span>
            <span v-else class="material-symbols-rounded">arrow_forward</span>
          </button>
        </div>

        <div v-if="searchError" class="banner banner-warn animate-fade-in-up">
          <span class="material-symbols-rounded">search_off</span>
          {{ searchError }}
        </div>

        <!-- Результаты поиска -->
        <div v-if="results.length" class="results">
          <p class="eyebrow">Найдено сделок: {{ results.length }}</p>
          <div class="results-list stagger-children">
            <button v-for="deal in results" :key="deal.ID" class="deal-item" @click="selectDeal(deal)">
              <span class="tile tile-lilac"><span class="material-symbols-rounded">handshake</span></span>
              <span class="deal-info">
                <span class="deal-title">{{ splitTitle(deal.TITLE).name }}</span>
                <span v-if="splitTitle(deal.TITLE).tail" class="deal-tail">{{ splitTitle(deal.TITLE).tail }}</span>
                <span class="deal-id">ID {{ deal.ID }}</span>
              </span>
              <span class="icon-btn deal-go"><span class="material-symbols-rounded">arrow_forward</span></span>
            </button>
          </div>
        </div>

        <!-- Подсказки -->
        <div v-else-if="!searching && !searchError" class="tips animate-fade-in-up" style="animation-delay: 120ms">
          <div class="tip"><span class="tile tile-sky"><span class="material-symbols-rounded">tag</span></span><span><b>По ID</b> — например, 4512</span></div>
          <div class="tip"><span class="tile tile-mint"><span class="material-symbols-rounded">apartment</span></span><span><b>По компании</b> — часть названия клиники</span></div>
          <div class="tip"><span class="tile tile-peach"><span class="material-symbols-rounded">map</span></span><span>Или выберите клиента <router-link to="/map">на карте</router-link></span></div>
        </div>
      </div>

      <!-- Форма планирования -->
      <div v-else-if="step === 'plan'" class="plan-form animate-fade-in-up">
        <div class="selected-deal">
          <span class="tile tile-lime"><span class="material-symbols-rounded">handshake</span></span>
          <div class="sd-info">
            <p class="sd-title">{{ splitTitle(selectedDeal.TITLE).name }}</p>
            <p v-if="splitTitle(selectedDeal.TITLE).tail" class="deal-tail">{{ splitTitle(selectedDeal.TITLE).tail }}</p>
            <p class="sd-id">ID {{ selectedDeal.ID }}</p>
          </div>
          <button class="btn btn-soft btn-sm" @click="step = 'search'">
            <span class="material-symbols-rounded">edit</span>Изменить
          </button>
        </div>

        <section class="form-block">
          <h3 class="fb-title"><span class="material-symbols-rounded">local_shipping</span>Пункт разгрузки</h3>
          <div v-if="loadingPoints" class="loading-hint">
            <span class="material-symbols-rounded spin">progress_activity</span>
            Загрузка адресов…
          </div>
          <div v-else-if="!unloadPoints.length" class="banner banner-warn">
            <span class="material-symbols-rounded">warning</span>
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
          <h3 class="fb-title"><span class="material-symbols-rounded">calendar_today</span>Дата</h3>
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
              <span class="dc-num num">{{ d.day }}</span>
              <span class="dc-bot">{{ d.week }}</span>
            </button>
          </div>
          <input type="date" v-model="planDate" class="input field-input" />
        </section>

        <section class="form-block">
          <h3 class="fb-title"><span class="material-symbols-rounded">schedule</span>Время</h3>
          <div class="time-grid">
            <button
              v-for="t in timeChips"
              :key="t"
              type="button"
              class="time-chip num"
              :class="{ active: planTime === t }"
              @click="planTime = t"
            >{{ t }}</button>
          </div>
          <input type="time" v-model="planTime" class="input field-input" />
        </section>

        <div v-if="planError" class="banner banner-error">
          <span class="material-symbols-rounded">error</span>
          {{ planError }}
        </div>

        <button
          class="btn btn-lime btn-block plan-submit"
          :disabled="isPlanning || !planPointId || !planDate || !planTime"
          @click="confirmPlan"
        >
          <span v-if="isPlanning" class="material-symbols-rounded spin">progress_activity</span>
          <span v-else class="material-symbols-rounded">event_available</span>
          {{ isPlanning ? 'Сохранение…' : 'Запланировать визит' }}
        </button>
      </div>

      <!-- Успех -->
      <div v-else-if="step === 'done'" class="done-screen animate-fade-in-up">
        <div class="done-ticket">
          <span class="done-icon"><span class="material-symbols-rounded">event_available</span></span>
          <h2 class="done-title display">Визит запланирован!</h2>
          <p class="done-text">{{ splitTitle(selectedDeal.TITLE).name }}</p>
          <div class="done-when">
            <span><span class="material-symbols-rounded">calendar_today</span>{{ prettyDate }}</span>
            <span><span class="material-symbols-rounded">schedule</span>{{ planTime }}</span>
          </div>
        </div>
        <router-link to="/visits" class="btn btn-ink btn-block">Перейти к визитам</router-link>
        <button class="btn btn-soft btn-block" @click="reset">
          <span class="material-symbols-rounded">add</span>Запланировать ещё
        </button>
      </div>
    </div>

    <transition name="toast">
      <div v-if="toastMsg" class="toast">
        <span class="material-symbols-rounded">info</span>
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
.search-section, .plan-form { display: flex; flex-direction: column; gap: 14.5px; }
.plan-title { font-size: 25px; line-height: 1.05; font-weight: 700; letter-spacing: -0.035em; }
.plan-sub { font-size: 13.5px; color: var(--color-text-secondary); margin-top: 8px; max-width: 340px; line-height: 1.5; }

.search-box {
  display: flex; align-items: center; gap: 8px;
  height: 54.5px; padding: 0 8px 0 14.5px;
  border-radius: 999px;
  background: var(--color-bg-card);
  border: 2px solid var(--color-border);
  box-shadow: var(--shadow-md);
  color: var(--color-text-tertiary);
  transition: border-color var(--transition-base), box-shadow var(--transition-base);
}
.search-box:focus-within { border-color: var(--ink); box-shadow: 0 0 0 5px rgba(201, 242, 77, 0.45); }
.search-input { flex: 1; min-width: 0; height: 100%; background: transparent; font-size: 14.5px; }
.search-btn { width: 40.5px; height: 40.5px; }
.search-btn:disabled { opacity: 0.3; }

.results { display: flex; flex-direction: column; gap: 8px; }
.results-list { display: flex; flex-direction: column; gap: 8px; }
.deal-item {
  display: flex; align-items: center; gap: 9.5px;
  width: 100%; padding: 9.5px 9.5px 9.5px 11px;
  border-radius: 19px;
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

.tips { display: flex; flex-direction: column; gap: 8px; }
.tip { display: flex; align-items: center; gap: 9.5px; font-size: 13.5px; color: var(--color-text-secondary); padding: 8px 9.5px; border-radius: 15.5px; background: var(--color-bg-card); border: 1px solid var(--color-border); }
.tip b { color: var(--color-text-primary); }
.tip .tile { width: 31.5px; height: 31.5px; border-radius: 10.5px; }
.tip .tile .material-symbols-rounded { font-size: 17.5px; }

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
  padding: 14.5px; border-radius: var(--radius-xl);
  background: var(--color-bg-card); border: 1px solid var(--color-border); box-shadow: var(--shadow-sm);
}
.fb-title { font-family: var(--font-display); font-size: 14.5px; font-weight: 600; display: flex; align-items: center; gap: 8px; }
.fb-title .material-symbols-rounded { font-size: 18.5px; }
.loading-hint { display: flex; align-items: center; gap: 8px; color: var(--color-text-secondary); font-size: 13.5px; }

.points { display: flex; flex-direction: column; gap: 8px; }
.point {
  display: flex; align-items: center; gap: 9.5px;
  width: 100%; min-height: 47.5px; padding: 9.5px 11px;
  border-radius: 14px; background: var(--color-bg-primary); border: 2px solid transparent;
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
  padding: 8px 4px; border-radius: 15.5px;
  background: var(--color-bg-primary); border: 2px solid transparent;
  color: var(--color-text-primary);
  transition: all 260ms var(--ease-spring);
}
.day-chip:active { transform: scale(0.95); }
.day-chip.active { background: var(--ink); color: var(--on-ink); transform: translateY(-2px); box-shadow: var(--shadow-glow-primary); }
.dc-top { font-size: 11px; font-weight: 600; opacity: 0.65; }
.dc-num { font-size: 18.5px; font-weight: 700; line-height: 1.1; }
.dc-bot { font-size: 11px; font-weight: 600; opacity: 0.55; }
.day-chip.active .dc-num { color: var(--lime); }

.time-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
.time-chip {
  height: 38.5px; border-radius: 12px;
  background: var(--color-bg-primary); border: 2px solid transparent;
  font-size: 13.5px; font-weight: 600; color: var(--color-text-primary);
  transition: all 220ms var(--ease-out);
}
.time-chip.active { background: var(--lime); color: #131417; box-shadow: 0 6px 14px rgba(170, 220, 30, 0.35); }
.field-input { font-variant-numeric: tabular-nums; }

.plan-submit { --btn-h: 51px; }

.done-screen { display: flex; flex-direction: column; gap: 8px; }
.done-ticket {
  position: relative;
  display: flex; flex-direction: column; align-items: center; text-align: center; gap: 8px;
  padding: 24px 17.5px 19px; margin-bottom: 8px;
  border-radius: var(--radius-2xl);
  background: var(--lime); color: #131417;
  box-shadow: 0 18px 40px rgba(160, 210, 20, 0.35);
}
.done-ticket::before, .done-ticket::after {
  content: ''; position: absolute; top: 62%; width: 23px; height: 23px; border-radius: 50%; background: var(--color-bg-primary);
}
.done-ticket::before { left: -13px; } .done-ticket::after { right: -13px; }
.done-icon { width: 63.5px; height: 63.5px; border-radius: 20.5px; background: #131417; color: var(--lime); display: flex; align-items: center; justify-content: center; animation: successBounce 700ms var(--ease-spring) both; }
.done-icon .material-symbols-rounded { font-size: 30px; }
.done-title { font-size: 20px; font-weight: 700; margin-top: 6px; }
.done-text { font-size: 13.5px; opacity: 0.7; line-height: 1.4; }
.done-when { display: flex; gap: 8px; margin-top: 14.5px; padding-top: 14.5px; border-top: 2px dashed rgba(19, 20, 23, 0.2); width: 100%; justify-content: center; }
.done-when span { display: inline-flex; align-items: center; gap: 6px; font-weight: 700; font-size: 14.5px; background: rgba(255,255,255,0.55); padding: 8px 11px; border-radius: 999px; }
.done-when .material-symbols-rounded { font-size: 16.5px; }
</style>
