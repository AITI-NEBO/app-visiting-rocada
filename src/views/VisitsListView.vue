<template>
  <div class="page visits-page">
    <AppHeader title="Визиты" />

    <div class="page-content">
      <!-- Title + summary -->
      <section class="list-head animate-fade-in-up">
        <h2 class="list-title display">{{ tabMeta.title }}</h2>
        <p class="list-sub">{{ summary }}</p>
      </section>

      <!-- Переключатель направлений -->
      <div v-if="hasMultiple" class="direction-bar animate-fade-in-down">
        <button
          v-for="dir in directions"
          :key="dir.id"
          class="chip"
          :class="{ active: currentDirection?.id === dir.id }"
          @click="switchDirection(dir.id)"
        >
          <span class="material-symbols-rounded">{{ dirIcon(dir.icon) }}</span>
          {{ dir.name }}
        </button>
      </div>

      <!-- Segmented tabs -->
      <div class="segmented animate-fade-in-down" role="tablist" :style="{ '--idx': tabIndex }">
        <span class="seg-indicator" aria-hidden="true"></span>
        <button
          v-for="t in tabs"
          :key="t.key"
          class="seg-btn"
          :class="{ active: activeTab === t.key }"
          role="tab"
          :aria-selected="activeTab === t.key"
          @click="activeTab = t.key"
        >
          {{ t.label }}
          <span class="seg-count">{{ t.count }}</span>
        </button>
      </div>

      <!-- Search -->
      <div v-if="currentVisits.length > 2 || query" class="search animate-fade-in-up">
        <span class="material-symbols-rounded">search</span>
        <input v-model="query" type="search" placeholder="Поиск по имени, адресу, клинике" inputmode="search" />
        <button v-if="query" class="search-clear" aria-label="Очистить" @click="query = ''">
          <span class="material-symbols-rounded">close</span>
        </button>
      </div>

      <!-- Visit list -->
      <transition name="fade" mode="out-in">
        <div :key="activeTab + (currentDirection?.id || '')" class="visits-list stagger-children">
          <VisitCard v-for="visit in filteredVisits" :key="visit.id" :visit="visit" />

          <button v-if="currentHasMore && !query" class="btn btn-soft btn-block" :disabled="loadingMore" @click="loadMore">
            <span v-if="loadingMore" class="material-symbols-rounded spin">progress_activity</span>
            <template v-else>
              <span class="material-symbols-rounded">expand_more</span>
              Показать ещё · {{ currentVisits.length }} из {{ currentTotal }}
            </template>
          </button>
        </div>
      </transition>

      <!-- Skeletons -->
      <div v-if="(loading || loadingMore) && !currentVisits.length" class="visits-list">
        <div v-for="n in 3" :key="n" class="skel-card">
          <div class="skeleton" style="width: 52px; height: 40px"></div>
          <div style="flex: 1">
            <div class="skeleton skeleton-text" style="width: 40%"></div>
            <div class="skeleton skeleton-text" style="width: 85%; height: 18px"></div>
            <div class="skeleton skeleton-text short"></div>
          </div>
        </div>
      </div>

      <!-- Empty -->
      <div v-if="!loading && !loadingMore && !filteredVisits.length" class="empty-state animate-fade-in-up">
        <div class="empty-art"><span class="material-symbols-rounded">{{ query ? 'search_off' : tabMeta.emptyIcon }}</span></div>
        <p class="empty-title">{{ query ? 'Ничего не нашлось' : tabMeta.emptyTitle }}</p>
        <p class="empty-text">{{ query ? 'Попробуйте другое имя или адрес.' : tabMeta.emptyText }}</p>
        <router-link v-if="!query && activeTab !== 'completed'" to="/plan" class="btn btn-lime btn-sm" style="margin-top: 8px">
          <span class="material-symbols-rounded">add</span>Запланировать визит
        </router-link>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useRoute } from 'vue-router'
import AppHeader from '../components/AppHeader.vue'
import VisitCard from '../components/VisitCard.vue'
import { useVisits } from '../composables/useVisits'
import { useDirections } from '../composables/useDirections'
import { plural, toDate, fmtTime } from '../data/visitFormat'

const route = useRoute()
const {
  visitsToday, visitsTomorrow, visitsCompleted,
  todayTotal, tomorrowTotal, completedTotal,
  loadVisits, loadNextPage, hasMore,
  loading,
} = useVisits()

const {
  directions, currentDirection, hasMultiple,
  loadDirections, setDirection,
} = useDirections()

onMounted(async () => {
  await loadDirections()
  loadVisits()
})

async function switchDirection(id) {
  setDirection(id)
  await loadVisits(true)
}

// Иконки направлений из настроек модуля (briefcase и т.п.) → Material Symbols
function dirIcon(icon) {
  const map = { briefcase: 'work', build: 'build', service: 'build', sales: 'storefront', truck: 'local_shipping', star: 'star' }
  return map[icon] || 'work'
}

const activeTab = ref(route.query.tab === 'tomorrow' ? 'tomorrow' : (route.query.tab === 'completed' ? 'completed' : 'today'))
const loadingMore = ref(false)
const query = ref('')

const tabs = computed(() => [
  { key: 'today', label: 'Сегодня', count: todayTotal.value },
  { key: 'tomorrow', label: 'Завтра', count: tomorrowTotal.value },
  { key: 'completed', label: 'Завершено', count: completedTotal.value },
])
const tabIndex = computed(() => tabs.value.findIndex(t => t.key === activeTab.value))

const tabMeta = computed(() => ({
  today: { title: 'Сегодня', emptyIcon: 'event_available', emptyTitle: 'На сегодня визитов нет', emptyText: 'Новые визиты из CRM появятся здесь сами — потяните экран вниз, чтобы обновить.' },
  tomorrow: { title: 'Завтра', emptyIcon: 'event_upcoming', emptyTitle: 'На завтра пока пусто', emptyText: 'Запланируйте визиты заранее — так проще построить маршрут.' },
  completed: { title: 'Завершённые', emptyIcon: 'task_alt', emptyTitle: 'Сегодня ещё нет завершённых', emptyText: 'Завершите визит — он появится в этом списке.' },
}[activeTab.value]))

const currentVisits = computed(() =>
  activeTab.value === 'today' ? visitsToday.value : (activeTab.value === 'completed' ? visitsCompleted.value : visitsTomorrow.value)
)

const currentTotal = computed(() =>
  activeTab.value === 'today' ? todayTotal.value : (activeTab.value === 'completed' ? completedTotal.value : tomorrowTotal.value)
)

// Сортировка по времени визита + поиск по имени/адресу/названию
const filteredVisits = computed(() => {
  const q = query.value.trim().toLowerCase()
  const list = [...currentVisits.value].sort((a, b) =>
    (toDate(a.visit_date || a.date)?.getTime() ?? Infinity) - (toDate(b.visit_date || b.date)?.getTime() ?? Infinity))
  if (!q) return list
  return list.filter(v => [v.title, v.company_address, v.stage_name, v.comments].filter(Boolean).join(' ').toLowerCase().includes(q))
})

const summary = computed(() => {
  const n = currentTotal.value
  if (!n) return 'Пока ничего нет'
  const word = `${n} ${plural(n, 'визит', 'визита', 'визитов')}`
  if (activeTab.value === 'completed') return `${word} за сегодня`
  const first = filteredVisits.value[0]
  const t = first ? fmtTime(first.visit_date || first.date) : ''
  return t ? `${word} · первый в ${t}` : word
})

const currentHasMore = computed(() => hasMore(activeTab.value))

async function loadMore() {
  loadingMore.value = true
  try {
    await loadNextPage(activeTab.value)
  } finally {
    loadingMore.value = false
  }
}

// При переключении таба — если ещё не загружено, подгрузить первую страницу
watch(activeTab, async (tab) => {
  query.value = ''
  if (!currentVisits.value.length && hasMore(tab)) {
    loadingMore.value = true
    try { await loadNextPage(tab) }
    finally { loadingMore.value = false }
  }
})
</script>

<style scoped>
.list-head { padding-top: 2px; }
.list-title { font-size: 25px; font-weight: 700; letter-spacing: -0.03em; line-height: 1.1; }
.list-sub { font-size: 13.5px; color: var(--color-text-secondary); margin-top: 4px; }

.direction-bar { display: flex; gap: 8px; overflow-x: auto; scrollbar-width: none; margin: -8px -13px 0; padding: 0 13px; }
.direction-bar::-webkit-scrollbar { display: none; }

/* Segmented control */
.segmented {
  position: relative;
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  padding: 5px;
  border-radius: 8px;
  background: var(--color-bg-elevated);
  margin-top: -6px;
}
.seg-indicator {
  position: absolute;
  top: 5px;
  bottom: 5px;
  left: 5px;
  width: calc((100% - 10px) / 3);
  border-radius: 6px;
  background: var(--ink);
  box-shadow: 0 6px 16px rgba(30, 30, 30, 0.2);
  transform: translateX(calc(var(--idx) * 100%));
  transition: transform 420ms var(--ease-spring);
}
.seg-btn {
  position: relative;
  z-index: 1;
  height: 38.5px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  font-size: 13.5px;
  font-weight: 600;
  color: var(--color-text-secondary);
  transition: color 250ms;
}
.seg-btn.active { color: var(--on-ink); }
.seg-count {
  min-width: 20px;
  height: 20px;
  padding: 0 6px;
  border-radius: 6px;
  font-size: 11px;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: var(--color-bg-card);
  color: var(--color-text-primary);
  transition: background 250ms, color 250ms;
}
.seg-btn.active .seg-count { background: var(--lime); color: var(--on-lime); }

/* Search */
.search {
  display: flex;
  align-items: center;
  gap: 8px;
  height: 44px;
  padding: 0 8px 0 13px;
  border-radius: var(--radius-md);
  background: var(--color-bg-card);
  border: 1px solid var(--color-border);
  box-shadow: var(--shadow-sm);
  color: var(--color-text-tertiary);
  margin-top: -6px;
}
.search input { flex: 1; min-width: 0; background: transparent; height: 100%; font-size: 14.5px; }
.search input::-webkit-search-cancel-button { display: none; }
.search-clear { width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center; background: var(--color-bg-primary); color: var(--color-text-secondary); }
.search-clear .material-symbols-rounded { font-size: 16.5px; }

.visits-list { display: flex; flex-direction: column; gap: 9.5px; }

.skel-card {
  display: flex;
  gap: 11px;
  padding: 14.5px;
  border-radius: var(--radius-xl);
  background: var(--color-bg-card);
  border: 1px solid var(--color-border);
}
</style>
