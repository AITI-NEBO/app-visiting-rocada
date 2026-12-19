<template>
  <div class="geo-access">
    <!-- Местоположение определено: карта, «Определить заново» и «Далее» -->
    <template v-if="pos">
      <div class="ga-map-wrap">
        <div ref="mapEl" class="ga-map"></div>
        <div v-if="busy" class="ga-map-overlay">
          <span class="material-symbols-rounded spin ga-icon">my_location</span>
        </div>
      </div>
      <p class="ga-ok"><span class="material-symbols-rounded fill" style="font-size:18px">check_circle</span>Местоположение определено</p>
      <p class="ga-hint num">
        {{ pos.lat.toFixed(6) }}, {{ pos.lng.toFixed(6) }}<template v-if="pos.accuracy"> · ±{{ Math.round(pos.accuracy) }} м</template>
      </p>
      <div class="ga-legend">
        <span><i style="background:#EB5757"></i>Вы</span>
        <span v-if="hasPoint"><i style="background:#0386FF"></i>Точка визита</span>
      </div>
      <p class="ga-hint">Если метка стоит не там, нажмите «Определить заново».</p>
      <p v-if="relocateError" class="ga-err">Не удалось обновить: {{ relocateError }}</p>

      <button class="btn btn-ink ga-btn" type="button" :disabled="busy" @click="emit('ready')">
        Далее
        <span class="material-symbols-rounded">arrow_forward</span>
      </button>
      <button class="btn btn-soft ga-btn-secondary" type="button" :disabled="busy" @click="locate">
        <span class="material-symbols-rounded" :class="{ spin: busy }">{{ busy ? 'progress_activity' : 'my_location' }}</span>
        {{ busy ? 'Определяем…' : 'Определить заново' }}
      </button>
    </template>

    <div v-else-if="state === 'checking' || busy" class="ga-checking">
      <span class="ga-radar"><span class="material-symbols-rounded">my_location</span></span>
      <p class="ga-title">{{ busy ? 'Определяем местоположение…' : 'Проверяем доступ к геолокации…' }}</p>
      <p class="ga-text">Место и время фиксируются в момент завершения визита</p>
    </div>

    <!-- Не удалось: что и где включить -->
    <template v-else>
      <span class="material-symbols-rounded ga-icon-bad">location_off</span>
      <h3 class="ga-title">{{ title }}</h3>
      <p class="ga-text">
        Без геолокации завершить визит нельзя: место и время фиксируются в момент сохранения итога.
        Включите геолокацию по инструкции и нажмите «Проверить снова».
      </p>
      <GeoHelp v-if="state !== 'unsupported'" />
      <button class="btn btn-ink ga-btn" type="button" @click="check">
        <span class="material-symbols-rounded">refresh</span>
        Проверить снова
      </button>
    </template>
  </div>
</template>


<script setup>
import { ref, computed, onMounted, nextTick } from 'vue'
import GeoHelp from './GeoHelp.vue'
import { checkGeoAccess, getSaveLocation } from '../composables/useGeolocation'

const props = defineProps({
  // Координаты точки визита — синяя метка на карте (если известны)
  pointLat: { type: Number, default: null },
  pointLng: { type: Number, default: null },
})
const emit = defineEmits(['ready'])

const state = ref('checking') // checking | denied | unavailable | unsupported | failed
const busy  = ref(false)
const pos   = ref(null)       // { lat, lng, accuracy }
const relocateError = ref('')
const mapEl = ref(null)

const hasPoint = computed(() => Number.isFinite(props.pointLat) && Number.isFinite(props.pointLng))

const title = computed(() => ({
  denied: 'Нет доступа к геолокации',
  unavailable: 'Геолокация на телефоне выключена',
  unsupported: 'Браузер не поддерживает геолокацию. Откройте приложение в Safari или Chrome',
  failed: 'Не удалось определить местоположение',
}[state.value] || ''))

async function check() {
  state.value = 'checking'
  const res = await checkGeoAccess()
  if (res !== 'granted') {
    state.value = res
    return
  }
  await locate()
}

async function locate() {
  busy.value = true
  relocateError.value = ''
  try {
    const loc = await getSaveLocation()
    if (loc.ok) {
      pos.value = { lat: loc.lat, lng: loc.lng, accuracy: loc.accuracy }
      await nextTick()
      renderMap()
    } else if (pos.value) {
      // Уже есть точка на карте — оставляем её и пишем, почему не обновилось
      relocateError.value = loc.error
    } else {
      state.value = loc.code === 1 ? 'denied' : loc.code === 2 ? 'unavailable' : 'failed'
    }
  } finally {
    busy.value = false
  }
}

// ── Карта (Яндекс) ──
let map = null
let meMark = null

function loadYmaps() {
  return new Promise(resolve => {
    if (window.ymaps) return window.ymaps.ready(resolve)
    const script = document.createElement('script')
    script.src = 'https://api-maps.yandex.ru/2.1/?lang=ru_RU'
    script.onload = () => window.ymaps.ready(resolve)
    script.onerror = () => resolve() // без карты шаг всё равно работает
    document.head.appendChild(script)
  })
}

async function renderMap() {
  await loadYmaps()
  if (!window.ymaps || !mapEl.value || !pos.value) return
  const me = [pos.value.lat, pos.value.lng]

  if (!map) {
    map = new window.ymaps.Map(mapEl.value, { center: me, zoom: 16, controls: ['zoomControl'] }, { suppressMapOpenBlock: true })
    if (hasPoint.value) {
      map.geoObjects.add(new window.ymaps.Placemark([props.pointLat, props.pointLng], { hintContent: 'Точка визита' }, { preset: 'islands#blueDotIcon' }))
    }
  }
  if (meMark) map.geoObjects.remove(meMark)
  meMark = new window.ymaps.Placemark(me, { hintContent: 'Вы здесь' }, { preset: 'islands#redDotIcon' })
  map.geoObjects.add(meMark)

  const bounds = hasPoint.value ? map.geoObjects.getBounds() : null
  if (bounds) {
    map.setBounds(bounds, { checkZoomRange: true, zoomMargin: 30 })
  } else {
    map.setCenter(me, 16)
  }
}

onMounted(check)
</script>

<style scoped>
.geo-access {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 9.5px;
  padding: 14.5px;
  text-align: center;
  border-radius: var(--radius-xl);
  background: var(--color-bg-card);
  border: 1px solid var(--color-border);
  box-shadow: var(--shadow-sm);
  animation: fadeInUp 480ms var(--ease-out) both;
}
.ga-checking { display: flex; flex-direction: column; align-items: center; gap: 13px; padding: 29px 0 19px; }
.ga-radar {
  position: relative;
  width: 84.5px; height: 84.5px; border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  background: var(--lime); color: var(--on-lime)
}
.ga-radar::before, .ga-radar::after {
  content: ''; position: absolute; inset: 0; border-radius: 50%;
  border: 2px solid var(--lime-strong);
  animation: ping 2s ease-out infinite;
}
.ga-radar::after { animation-delay: 1s; }
.ga-radar .material-symbols-rounded { font-size: 33.5px; color: var(--on-lime); }
.ga-icon { font-size: 37px; color: var(--color-text-primary); }
.ga-icon-bad {
  width: 74px; height: 74px; border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  background: var(--rose-soft); color: var(--rose); font-size: 33.5px;
}
.ga-title { font-family: var(--font-display); font-size: 15.5px; font-weight: 600; line-height: 1.3; }
.ga-text { font-size: 13.5px; color: var(--color-text-secondary); max-width: 340px; line-height: 1.5; }
.ga-ok {
  display: inline-flex; align-items: center; gap: 6px;
  font-size: 13.5px; color: var(--mint); font-weight: 700;
  background: var(--mint-soft); padding: 6px 9.5px; border-radius: 6px;
}
.ga-hint { font-size: 12.5px; color: var(--color-text-tertiary); max-width: 340px; line-height: 1.5; }
.ga-err { font-size: 12.5px; color: var(--rose); }
.ga-map-wrap { position: relative; width: 100%; }
.ga-map { width: 100%; height: 190px; border-radius: 8px; overflow: hidden; background: var(--color-bg-elevated); }
.ga-map :deep([class*="ground-pane"]) { filter: grayscale(1) contrast(1.05); }
.ga-map-overlay {
  position: absolute; inset: 0;
  background: color-mix(in srgb, var(--color-bg-card) 70%, transparent);
  display: flex; align-items: center; justify-content: center;
  border-radius: 8px; z-index: 10;
}
.ga-legend { display: flex; gap: 11px; justify-content: center; font-size: 12px; color: var(--color-text-secondary); }
.ga-legend i { display: inline-block; width: 10px; height: 10px; border-radius: 50%; margin-right: 5px; vertical-align: -1px; }
.ga-btn, .ga-btn-secondary { width: 100%; }
</style>
