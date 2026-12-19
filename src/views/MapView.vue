<template>
  <div class="map-page">
    <!-- Full-screen map -->
    <div ref="mapEl" class="map-fullscreen"></div>

    <!-- Overlay: Header -->
    <div v-show="!showRoutePanel" class="map-top">
      <div class="map-bar">
        <span class="map-bar-icon"><span class="material-symbols-rounded fill">map</span></span>
        <div class="map-bar-text">
          <h2 class="map-title">Карта клиентов</h2>
          <p class="map-sub">
            <template v-if="clientsLoading && !allClients.length">Загружаем точки…</template>
            <template v-else>{{ allClients.length }} {{ plural(allClients.length, 'клиент', 'клиента', 'клиентов') }} · {{ todayVisits.length }} сегодня</template>
          </p>
        </div>
        <span v-if="clientsLoading" class="material-symbols-rounded spin map-bar-spin">progress_activity</span>
      </div>

      <div class="map-legend">
        <span><i class="lg-planned"></i>Запланирован</span>
        <span><i class="lg-free"></i>Без визита</span>
      </div>

      <!-- Build Route Button -->
      <button
        v-if="Object.keys(groupedRouteVisits).length"
        class="route-btn"
        :disabled="routeLoading"
        @click="onBuildVisitsRoute"
        title="Сформировать маршрут"
      >
        <span class="material-symbols-rounded">{{ routeLoading ? 'progress_activity' : 'route' }}</span>
        {{ routeLoading ? 'Определяем местоположение…' : 'Маршрут визитов' }}
        <span class="route-count">{{ Object.keys(groupedRouteVisits).length }}</span>
      </button>
    </div>

    <!-- Map controls -->
    <div class="map-controls">
      <button class="ctrl" @click="zoomBy(1)" aria-label="Приблизить"><span class="material-symbols-rounded">add</span></button>
      <button class="ctrl" @click="zoomBy(-1)" aria-label="Отдалить"><span class="material-symbols-rounded">remove</span></button>
      <button class="ctrl ctrl-loc" @click="goToMyLocation" :class="{ locating: isLocating }" aria-label="Моё местоположение">
        <span class="material-symbols-rounded" :class="{ fill: isLocating }">{{ isLocating ? 'gps_fixed' : 'near_me' }}</span>
      </button>
    </div>

    <!-- Points Info Panel (Clusters) -->
    <transition name="fade">
      <div v-if="showPointsDialog" class="scrim" @click="showPointsDialog = false"></div>
    </transition>
    <transition name="sheet">
      <div v-if="showPointsDialog" class="sheet-panel" @touchstart="onSheetTouchStart" @touchmove="onSheetTouchMove" @touchend="onSheetTouchEnd">
        <div class="sheet-grip" @click="showPointsDialog = false"><span></span></div>

        <div class="sheet-body">
          <p v-if="Object.keys(pointsDialogGroups).length > 1" class="eyebrow sheet-eyebrow">
            {{ Object.keys(pointsDialogGroups).length }} точек в этом месте
          </p>
          <template v-for="(group, cid) in pointsDialogGroups" :key="cid">
            <div class="company-block">
              <div class="cb-head">
                <span class="tile" :class="group[0].is_planned ? 'tile-lime' : 'tile-ink'"><span class="material-symbols-rounded">apartment</span></span>
                <div class="cb-info">
                  <h3 class="cb-name">{{ group[0].company_name || group[0].deal_title || 'Без названия' }}</h3>
                  <p v-if="group[0].company_address" class="cb-addr">{{ group[0].company_address }}</p>
                  <p class="cb-id">Сделка #{{ group[0].deal_id }}</p>
                </div>
              </div>

              <div class="cb-quick">
                <a v-if="group[0].company_phone" :href="'tel:' + group[0].company_phone" class="quick">
                  <span class="material-symbols-rounded">call</span>Позвонить
                </a>
                <a v-if="group[0].lat" :href="`https://yandex.ru/maps/?rtext=~${group[0].lat},${group[0].lng}&rtt=auto`" target="_blank" rel="noopener" class="quick">
                  <span class="material-symbols-rounded">directions_car</span>Маршрут
                </a>
                <router-link v-if="group[0].company_id" :to="`/company/${group[0].company_id}`" class="quick">
                  <span class="material-symbols-rounded">apartment</span>Карточка
                </router-link>
              </div>

              <p class="cb-sub eyebrow">Активные визиты</p>
              <div v-if="companyVisitsLoading[cid]" class="cb-loading">
                <span class="material-symbols-rounded spin">progress_activity</span>
              </div>

              <template v-else>
                <div class="cb-visits">
                  <router-link v-for="v in companyVisits[cid] || []" :key="v.id" :to="`/visits/${v.id}`" class="cb-visit">
                    <div class="cbv-info">
                      <span class="cbv-title">{{ splitTitle(v.title || String(v.id)).name }}</span>
                      <span class="cbv-meta">
                        <span v-if="v.stage_name" class="cbv-stage">{{ v.stage_name }}</span>
                        <span v-if="v.visit_date" class="cbv-date">{{ fmtDayTime(v.visit_date) }}</span>
                      </span>
                    </div>
                    <span class="icon-btn ink cbv-go"><span class="material-symbols-rounded">arrow_forward</span></span>
                  </router-link>
                  <div v-if="!(companyVisits[cid] && companyVisits[cid].length)" class="cb-empty">
                    <span class="material-symbols-rounded">event_busy</span>Нет активных визитов
                  </div>
                </div>

                <button class="btn btn-lime btn-block" @click.stop="goToPlan(group[0])">
                  <span class="material-symbols-rounded">calendar_add_on</span> Запланировать визит
                </button>
              </template>
            </div>
          </template>
        </div>
      </div>
    </transition>

    <!-- Route Builder Panel -->
    <transition name="fade">
      <div v-if="showRoutePanel" class="scrim" @click="showRoutePanel = false"></div>
    </transition>
    <transition name="sheet">
      <div v-if="showRoutePanel" class="sheet-panel route-builder">
        <div class="sheet-grip" @click="showRoutePanel = false"><span></span></div>
        <div class="sheet-body">
          <div class="rb-head">
            <div>
              <h3 class="rb-title display">Маршрут визитов</h3>
              <p class="rb-sub">Порядок объезда — от ближайшей точки</p>
            </div>
            <button class="icon-btn" @click="showRoutePanel = false" aria-label="Закрыть"><span class="material-symbols-rounded">close</span></button>
          </div>

          <div v-if="Object.keys(groupedRouteVisits).length === 0" class="cb-empty">
            Нет визитов с координатами на сегодня
          </div>
          <div v-else class="rb-list">
            <label v-for="(group, cid) in groupedRouteVisits" :key="cid" class="rb-item" :class="{ on: selectedRouteGroups[cid] }">
              <input type="checkbox" :checked="selectedRouteGroups[cid]" @change="toggleRouteGroup(cid)" />
              <span class="rb-check"><span class="material-symbols-rounded">check</span></span>
              <span class="rb-info">
                <span class="rb-name">{{ group[0].company_name || splitTitle(group[0].title).name || 'Без названия ' + cid }}</span>
                <span class="rb-addr">{{ fmtTime(group[0].visit_date) }}<template v-if="group[0].company_address"> · {{ group[0].company_address }}</template></span>
              </span>
            </label>
          </div>
        </div>

        <div class="rb-footer" v-if="Object.keys(groupedRouteVisits).length > 0">
          <a v-if="isAndroid" :href="naviLink" class="btn btn-ink btn-block" :class="{ disabled: !naviLink }">
            <span class="material-symbols-rounded">navigation</span> Открыть в Навигаторе
          </a>
          <a :href="routeLink" target="_blank" class="btn btn-block" :class="[{ disabled: !routeLink }, isAndroid ? 'btn-soft' : 'btn-lime']">
            <span class="material-symbols-rounded">near_me</span> Открыть в Я.Картах
          </a>
        </div>
      </div>
    </transition>

    <!-- Plan visit modal -->
    <transition name="fade">
      <div v-if="showPlanModal" class="scrim" @click="showPlanModal = false"></div>
    </transition>
    <transition name="sheet">
      <div v-if="showPlanModal" class="sheet-panel">
        <div class="sheet-grip" @click="showPlanModal = false"><span></span></div>
        <div class="sheet-body modal-body">
          <h3 class="rb-title display">Запланировать визит</h3>
          <p class="rb-sub">{{ selectedClient?.company_name || selectedClient?.title || '' }}</p>
          <div class="field">
            <label class="field-label">Пункт разгрузки</label>
            <select v-model="planPointId" class="select">
              <option value="" disabled>Выберите пункт</option>
              <option v-for="pt in unloadPoints" :key="pt.id" :value="pt.id">{{ pt.name }}</option>
            </select>
          </div>
          <div class="modal-row">
            <div class="field">
              <label class="field-label">Дата</label>
              <input type="date" v-model="planDate" class="input" />
            </div>
            <div class="field">
              <label class="field-label">Время</label>
              <input type="time" v-model="planTime" class="input" />
            </div>
          </div>
          <div class="modal-actions">
            <button class="btn btn-soft" @click="showPlanModal = false" :disabled="isPlanning">Отмена</button>
            <button class="btn btn-lime" @click="confirmPlan" :disabled="isPlanning">
              <span class="material-symbols-rounded" v-if="!isPlanning">check</span>
              {{ isPlanning ? 'Отправка…' : 'Запланировать' }}
            </button>
          </div>
        </div>
      </div>
    </transition>

    <!-- Toast -->
    <transition name="toast">
      <div v-if="toastMsg" class="toast">
        <span class="material-symbols-rounded">check_circle</span>
        {{ toastMsg }}
      </div>
    </transition>
  </div>
</template>


<script setup>
import { ref, computed, onMounted, onUnmounted, watch, nextTick } from 'vue'
import { useRoute } from 'vue-router'
import { useVisits } from '../composables/useVisits'
import { useApi } from '../composables/useApi'
import { splitTitle, fmtTime, fmtDayTime, plural } from '../data/visitFormat'

const route = useRoute()
const api = useApi()

const { visitsToday, loadVisits, fetchUnloadPoints, planVisitApi } = useVisits()
import { useRouter } from 'vue-router'

const router = useRouter()
const activeTab = ref('clients')
const mapEl = ref(null)
const todayVisits = visitsToday
const allClients = ref([])  // все клиенты из API /api/clients
const clientsLoading = ref(false)

function stageColor(stageId) {
  if (!stageId) return '#94A3B8'
  const short = stageId.includes(':') ? stageId.split(':')[1] : stageId
  const map = { NEW: '#0386FF', PREPARATION: '#FFA203', PREPAYMENT_INVOICE: '#354052', EXECUTING: '#F50000', WON: '#40C94E', LOSE: '#EB5757' }
  return map[short] || '#0386FF'
}
const isLocating = ref(false)

const showPlanModal = ref(false)
const selectedClient = ref(null)
const planDate = ref('')
const planTime = ref('10:00')
const planPointId = ref('')
const unloadPoints = ref([])
const isPlanning = ref(false)
const toastMsg = ref('')

// Cluster and Route states
let mapInstance = null
let clusterer = null
let fittedToPoints = false
let userPosForRoute = null

const showPointsDialog = ref(false)
const selectedPointsRaw = ref([])
const expandedPointsGroups = ref({})
const companyVisits = ref({})
const companyVisitsLoading = ref({})

const routeLoading = ref(false)
const showRoutePanel = ref(false)
const routeLink = ref('')
// Яндекс Навигатор (на Android): маршрут от сотрудника через выбранные визиты.
// Если Навигатора нет, браузер откроет тот же маршрут в Яндекс Картах (browser_fallback_url).
const isAndroid = /android/i.test(navigator.userAgent)
const naviLink = ref('')
let routeFrom = null

function buildNaviLink(points) {
  if (!points.length) return ''
  const f = n => Number(n).toFixed(6)
  const to = points[points.length - 1]
  const q = [`lat_to=${f(to.lat)}`, `lon_to=${f(to.lng)}`]
  if (routeFrom) q.push(`lat_from=${f(routeFrom.lat)}`, `lon_from=${f(routeFrom.lng)}`)
  points.slice(0, -1).forEach((p, i) => q.push(`lat_via_${i}=${f(p.lat)}`, `lon_via_${i}=${f(p.lng)}`))
  const fallback = routeLink.value ? `S.browser_fallback_url=${encodeURIComponent(routeLink.value)};` : ''
  return `intent://build_route_on_map?${q.join('&')}#Intent;scheme=yandexnavi;package=ru.yandex.yandexnavi;${fallback}end`
}
const selectedRouteGroups = ref({})

const pointsDialogGroups = computed(() => {
  const groups = {}
  selectedPointsRaw.value.forEach(p => {
    const cid = p.company_id || 'undefined'
    if (!groups[cid]) groups[cid] = []
    groups[cid].push(p)
  })
  return groups
})

const groupedRouteVisits = computed(() => {
  const groups = {}
  visitsToday.value.forEach(v => {
    if (!v.geoLat && !v.lat) return // skip items without coords
    const cid = v.company_id || 'undefined'
    if (!groups[cid]) groups[cid] = []
    groups[cid].push(v)
  })
  return groups
})

// Touch handling for sheet
let touchStartY = 0
function onSheetTouchStart(e) { touchStartY = e.touches[0].clientY }
function onSheetTouchMove(e) { /* handled by CSS scroll */ }
function onSheetTouchEnd(e) {
  const delta = touchStartY - e.changedTouches[0].clientY
  if (Math.abs(delta) > 60) {
    if (delta < 0) {
       showPointsDialog.value = false
    }
  }
}

function showToast(msg) {
  toastMsg.value = msg
  setTimeout(() => { toastMsg.value = '' }, 2500)
}

function switchTab(tab) {
  activeTab.value = tab
  updateMarkers()
}

// Свои кнопки масштаба (стандартные элементы Яндекса скрыты)
function zoomBy(delta) {
  if (mapInstance) mapInstance.setZoom(mapInstance.getZoom() + delta, { duration: 250 })
}

function panTo(lat, lng, item) {
  if (mapInstance) {
    mapInstance.setCenter([lat, lng], 16, { duration: 400 })
  }
}

function goToMyLocation() {
  if (!navigator.geolocation) {
    showToast('Геолокация не поддерживается браузером')
    return
  }
  isLocating.value = true
  showToast('Определяем местоположение…')

  const applyPos = (pos) => {
    isLocating.value = false
    if (mapInstance) {
      mapInstance.setCenter([pos.coords.latitude, pos.coords.longitude], 15, { duration: 500 })
    }    
  }

  const onError = (err) => {
    // Фаза 2: попробовать без кэша и с высокой точностью
    if (err.code === 3) {
      navigator.geolocation.getCurrentPosition(
        applyPos,
        (err2) => {
          isLocating.value = false
          const msg = err2.code === 1
            ? 'Нет разрешения на геолокацию (разрешите в браузере)'
            : err2.code === 2
            ? 'Местоположение недоступно — включите GPS или Wi-Fi'
            : 'Не удалось определить местоположение'
          showToast(msg)
          console.warn('[MapView] geo error phase2:', err2.code, err2.message)
        },
        { timeout: 30000, enableHighAccuracy: true, maximumAge: 0 }
      )
    } else {
      isLocating.value = false
      const msg = err.code === 1
        ? 'Нет разрешения на геолокацию (разрешите в браузере)'
        : 'Местоположение недоступно — включите GPS или Wi-Fi'
      showToast(msg)
      console.warn('[MapView] geo error:', err.code, err.message)
    }
  }

  // Фаза 1: взять закэшированную позицию (мгновенно если есть)
  navigator.geolocation.getCurrentPosition(
    applyPos,
    onError,
    { timeout: 5000, enableHighAccuracy: false, maximumAge: 300000 }
  )
}

async function planVisit(client) {
  selectedClient.value = client
  const tomorrow = new Date()
  tomorrow.setDate(tomorrow.getDate() + 1)
  planDate.value = tomorrow.toISOString().split('T')[0]
  planTime.value = '10:00'
  planPointId.value = ''
  
  showToast('Загрузка пунктов разгрузки...')
  try {
    const dealId = client.deal_id || client.id
    const res = await fetchUnloadPoints(dealId)
    unloadPoints.value = res.points || []
    if (unloadPoints.value.length > 0) {
        planPointId.value = unloadPoints.value[0].id
    } else {
        showToast('Точки разгрузки не найдены для этой компании')
    }
  } catch (e) {
    console.error(e)
    showToast('Ошибка загрузки пунктов разгрузки')
    unloadPoints.value = []
  }

  showPlanModal.value = true
}

async function confirmPlan() {
  if (!planDate.value || !planTime.value || !planPointId.value) {
    showToast('Заполните все поля')
    return
  }

  isPlanning.value = true
  try {
    const dealId = selectedClient.value.deal_id || selectedClient.value.id
    await planVisitApi(dealId, {
      point_id: planPointId.value,
      visit_date: planDate.value,
      visit_time: planTime.value
    })
    
    showPlanModal.value = false
    if (selectedClient.value) {
      selectedClient.value.hasPlannedVisit = true
    }
    showToast('Визит запланирован!')
    updateMarkers()
  } catch (e) {
    console.error(e)
    showToast(e.message || 'Ошибка планирования визита')
  } finally {
    isPlanning.value = false
  }
}

function handleMessage(event) {
    if (event.data && event.data.type === 'scheduleVisit') {
        const dealId = event.data.dealId
        if (dealId) {
            const client = allClients.value.find(c => (c.deal_id == dealId || c.id == dealId))
            if (client) {
                planVisit(client)
            } else {
                planVisit({ id: dealId, title: `Сделка #${dealId}`, company_name: `Сделка #${dealId}` })
            }
        }
    }
}

function goToPlan(client) {
  const name = client.company_name || client.title || client.deal_title || '';
  if (name) {
    showPointsDialog.value = false;
    router.push(`/plan?q=${encodeURIComponent(name)}`);
  } else {
    router.push('/plan');
  }
}

function updateMarkers() {
  if (!mapInstance || !window.ymaps) return
  
  // Инициализация одного кластеризатора
  if (!clusterer) {
    clusterer = new window.ymaps.Clusterer({
      preset: 'islands#invertedBlackClusterIcons',
      groupByCoordinates: false,
      clusterDisableClickZoom: true,
      hasBalloon: false, // Отключаем стандартные баллуны
      hasHint: false
    })

    clusterer.events.add('click', (e) => {
      e.preventDefault();
      const target = e.get('target');
      let geoObjects = [];
      
      if (target.options.getName() === 'cluster') {
        geoObjects = target.getGeoObjects();
      } else {
        geoObjects = [target];
      }
      
      const items = geoObjects.map(obj => obj.properties.get('itemData'));
      openPointsDialog(items);
    });
    
    mapInstance.geoObjects.add(clusterer)
  }

  // Очистка старых данных
  clusterer.removeAll()

  const items = activeTab.value === 'today' ? todayVisits.value : allClients.value
  const placemarks = []

  items.forEach((item) => {
    const lat = item.geoLat || item.lat
    const lng = item.geoLng || item.lng
    if (!lat || !lng) return

    const isVisit = activeTab.value === 'today'
    const color = isVisit
      ? (item.stage_id?.includes('WON') ? '#40C94E' : item.stage_id?.includes('LOSE') ? '#EB5757' : '#0386FF')
      : (item.is_planned ? '#40C94E' : '#1E1E1E')

    const placemark = new window.ymaps.Placemark(
      [lat, lng],
      {
        itemData: item // Прокидываем сырые данные объекта туда
      },
      {
        preset: activeTab.value === 'today' ? 'islands#redIcon' : 'islands#dotIcon',
        iconColor: color,
        hasBalloon: false, // Обязательно выключить внутри
        hasHint: false
      }
    )

    placemarks.push(placemark)
  })

  clusterer.add(placemarks)

  // Первый показ: подстраиваем карту под точки (раньше центр брался по IP и точки могли быть за кадром)
  if (!fittedToPoints && placemarks.length) {
    fittedToPoints = true
    const bounds = clusterer.getBounds()
    if (bounds) mapInstance.setBounds(bounds, { checkZoomRange: true, zoomMargin: [170, 70, 130, 40] })
  }
}

async function openPointsDialog(items) {
  selectedPointsRaw.value = items
  expandedPointsGroups.value = {}
  showPointsDialog.value = true
  showRoutePanel.value = false

  Object.keys(pointsDialogGroups.value).forEach(async cid => {
    expandedPointsGroups.value[cid] = true
    if (cid === 'undefined') {
      companyVisits.value[cid] = pointsDialogGroups.value[cid].map(p => ({
        id: p.deal_id || p.id,
        title: p.deal_title || p.title,
        stage_id: p.stage_id,
        stage_name: p.stage_name,
        visit_date: p.visit_date
      }))
      return
    }
    
    if (!companyVisits.value[cid]) {
      companyVisitsLoading.value[cid] = true
      try {
        const data = await api.apiGet('api/visits', { period: 'all', company_id: cid, per_page: 50 })
        companyVisits.value[cid] = data.items || []
      } catch (e) {
         companyVisits.value[cid] = []
      } finally {
         companyVisitsLoading.value[cid] = false
      }
    }
  })
}

async function onBuildVisitsRoute() {
  if (routeLoading.value) return
  routeLoading.value = true
  
  try {
    const start = await getUserLocationAsync()
    userPosForRoute = start || [55.7950, 49.1221] // fallback to Kazan
    routeFrom = start ? { lat: start[0], lng: start[1] } : null
    
    // Select all by default
    const sel = {}
    Object.keys(groupedRouteVisits.value).forEach(cid => {
      sel[cid] = true
    })
    selectedRouteGroups.value = sel

    recalcRouteLink()
    showRoutePanel.value = true
    showPointsDialog.value = false
  } finally {
    routeLoading.value = false
  }
}

function getUserLocationAsync() {
  return new Promise(resolve => {
    if (!navigator.geolocation) return resolve(null)
    navigator.geolocation.getCurrentPosition(
      pos => resolve([pos.coords.latitude, pos.coords.longitude]),
      err => resolve(null),
      { enableHighAccuracy: true, timeout: 5000, maximumAge: 60000 }
    )
  })
}

function toggleRouteGroup(cid) {
  selectedRouteGroups.value[cid] = !selectedRouteGroups.value[cid]
  recalcRouteLink()
}

function recalcRouteLink() {
  let activeVisits = []
  
  // Extract ONE unique visit per companyId
  Object.keys(groupedRouteVisits.value).forEach(cid => {
    if (selectedRouteGroups.value[cid] && groupedRouteVisits.value[cid].length) {
      activeVisits.push(groupedRouteVisits.value[cid][0])
    }
  })

  if (activeVisits.length === 0) {
    routeLink.value = ''
    naviLink.value = ''
    return
  }

  const order = optimizeOrder(userPosForRoute, activeVisits)
  const orderedVisits = order.map(i => activeVisits[i])
  
  const toLatLon = (lat, lng) => `${lat},${lng}`
  const chain = [toLatLon(userPosForRoute[0], userPosForRoute[1])]
  orderedVisits.forEach(v => {
    const lat = v.geoLat || v.lat
    const lng = v.geoLng || v.lng
    chain.push(toLatLon(lat, lng))
  })
  
  const rtext = encodeURIComponent(chain.join('~'))
  routeLink.value = `https://yandex.ru/maps/?mode=routes&rtt=auto&rtext=${rtext}`
  naviLink.value = buildNaviLink(orderedVisits
    .map(v => ({ lat: Number(v.geoLat || v.lat), lng: Number(v.geoLng || v.lng) }))
    .filter(p => p.lat && p.lng))
}

function optimizeOrder(start, pts) {
  const remaining = pts.map((_, i) => i)
  let current = start
  const order = []

  while (remaining.length) {
    let bestIdx = -1
    let bestDist = Infinity
    for (const i of remaining) {
      const v = pts[i]
      const lat = parseFloat(v.geoLat || v.lat)
      const lng = parseFloat(v.geoLng || v.lng)
      
      const d = (lat - current[0]) ** 2 + (lng - current[1]) ** 2
      if (d < bestDist) {
        bestDist = d
        bestIdx = i
      }
    }
    order.push(bestIdx)
    current = [ parseFloat(pts[bestIdx].geoLat || pts[bestIdx].lat), parseFloat(pts[bestIdx].geoLng || pts[bestIdx].lng) ]
    remaining.splice(remaining.indexOf(bestIdx), 1)
  }
  return order
}

async function loadAllClients() {
  clientsLoading.value = true
  
  // 1. Попытка загрузить из кэша для быстрого старта
  try {
    const cached = localStorage.getItem('rocada_map_clients')
    if (cached) {
      allClients.value = JSON.parse(cached)
      if (activeTab.value === 'clients') {
        updateMarkers()
      }
    }
  } catch(e) {
    console.warn('[MapView] Cache read error:', e)
  }

  // 2. Фоновая загрузка актуальных данных
  try {
    let currentPage = 1
    let loadedItems = []
    
    while (true) {
      const data = await api.apiGet('api/clients', { per_page: 100, page: currentPage })
      if (!data.items || data.items.length === 0) break
      loadedItems = [...loadedItems, ...data.items]
      
      // Обновляем реактивно только если кэша нет, либо обновляем в конце
      if (!allClients.value.length) {
          allClients.value = loadedItems
          if (activeTab.value === 'clients') updateMarkers()
      }
      
      if (data.total < 100) break
      currentPage++
    }

    // Итоговое обновление
    allClients.value = loadedItems
    if (activeTab.value === 'clients') updateMarkers()

    // Сохраняем в кэш
    try {
      localStorage.setItem('rocada_map_clients', JSON.stringify(loadedItems))
    } catch(e) {
      console.warn('[MapView] Cache write error:', e)
    }

  } catch (e) {
    console.error('[MapView] loadAllClients error:', e)
  } finally {
    clientsLoading.value = false
  }
}

onMounted(async () => {
  window.addEventListener('message', handleMessage)
  await loadVisits()
  
  // Загружаем клиентов для вкладки «Клиенты»
  loadAllClients()

  if (route.query.planDealId) {
    planVisit({ 
      id: route.query.planDealId, 
      deal_id: route.query.planDealId,
      title: route.query.title || `Сделка #${route.query.planDealId}`,
    })
  }

  // Load Yandex Maps 2.1 (works without API key)
  await new Promise((resolve) => {
    if (window.ymaps) { resolve(); return }
    const script = document.createElement('script')
    script.src = 'https://api-maps.yandex.ru/2.1/?lang=ru_RU&apikey=99a2f189-c861-4b8a-90e7-34fa2c7add0e'
    script.onload = resolve
    document.head.appendChild(script)
  })

  ymaps.ready(() => {
    mapInstance = new ymaps.Map(mapEl.value, {
      center: [55.7950, 49.1221],
      zoom: 12,
      controls: []
    }, {
      suppressMapOpenBlock: true
    })

    // Точек нет — центр по IP, как раньше
    ymaps.geolocation.get({ provider: 'yandex', autoReverseGeocode: false })
      .then((result) => {
        if (fittedToPoints) return
        const coords = result.geoObjects.get(0).geometry.getCoordinates()
        mapInstance.setCenter(coords, 12)
      }).catch(() => {})

    updateMarkers()
  })
})

onUnmounted(() => {
  window.removeEventListener('message', handleMessage)
})

watch(activeTab, () => {
  showPointsDialog.value = false
  showRoutePanel.value = false
  nextTick(() => updateMarkers())
})
</script>

<style scoped>
.map-page { position: relative; height: 100dvh; overflow: hidden; background: var(--color-bg-elevated); }
.map-fullscreen { position: absolute; inset: 0; }
/* Монохромная подложка — метки остаются цветными */
.map-fullscreen :deep([class*="ground-pane"]) { filter: grayscale(1) contrast(1.06) brightness(1.03); }
.map-fullscreen :deep([class*="copyrights-pane"]) { bottom: calc(var(--bottom-nav-height) + var(--safe-area-bottom)) !important; }
[data-theme="dark"] .map-fullscreen :deep([class*="ground-pane"]) { filter: grayscale(1) invert(0.92) contrast(0.9); }

.map-top {
  position: absolute;
  top: calc(12px + var(--safe-area-top));
  left: 12px;
  right: 12px;
  z-index: 10;
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 8px;
  pointer-events: none;
}
.map-top > * { pointer-events: auto; }
.map-bar {
  width: 100%;
  display: flex;
  align-items: center;
  gap: 9.5px;
  padding: 8px 13px 8px 8px;
  border-radius: 10px;
  background: var(--color-bg-glass);
  backdrop-filter: saturate(1.8) blur(20px);
  -webkit-backdrop-filter: saturate(1.8) blur(20px);
  border: 1px solid var(--color-border);
  box-shadow: var(--shadow-lg);
  animation: fadeInDown 500ms var(--ease-out) both;
}
.map-bar-icon { width: 38.5px; height: 38.5px; border-radius: 8px; background: var(--ink); color: var(--lime); display: flex; align-items: center; justify-content: center; }
.map-bar-text { flex: 1; min-width: 0; }
.map-title { font-family: var(--font-display); font-size: 14.5px; font-weight: 700; letter-spacing: -0.02em; }
.map-sub { font-size: 12.5px; color: var(--color-text-secondary); }
.map-bar-spin { color: var(--color-text-tertiary); }

.map-legend {
  display: flex;
  gap: 9.5px;
  padding: 6px 9.5px;
  border-radius: 6px;
  background: var(--color-bg-glass);
  backdrop-filter: blur(16px);
  -webkit-backdrop-filter: blur(16px);
  border: 1px solid var(--color-border);
  font-size: 11.5px;
  font-weight: 600;
  color: var(--color-text-secondary);
  animation: fadeInDown 500ms var(--ease-out) both 80ms;
}
.map-legend i { display: inline-block; width: 9px; height: 9px; border-radius: 50%; margin-right: 5px; vertical-align: 0; }
.lg-planned { background: #40C94E; box-shadow: 0 0 0 3px rgba(127, 184, 0, 0.25); }
.lg-free { background: #1E1E1E; }

.route-btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  height: 40.5px;
  padding: 0 8px 0 13px;
  border-radius: 6px;
  background: var(--ink);
  color: var(--on-ink);
  font-size: 13.5px;
  font-weight: 600;
  box-shadow: var(--shadow-lg);
  animation: fadeInDown 500ms var(--ease-out) both 140ms;
}
.route-btn .material-symbols-rounded { color: var(--lime); font-size: 18.5px; }
.route-btn:disabled { opacity: 0.7; }
.route-count { min-width: 26.5px; height: 26.5px; padding: 0 8px; border-radius: 6px; background: var(--lime); color: var(--on-lime); font-size: 13px; font-weight: 800; display: flex; align-items: center; justify-content: center; }

.map-controls {
  position: absolute;
  right: 12px;
  bottom: calc(var(--bottom-nav-height) + var(--safe-area-bottom) + 12px);
  z-index: 10;
  display: flex;
  flex-direction: column;
  gap: 8px;
}
.ctrl {
  width: 44px;
  height: 44px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--color-bg-glass);
  backdrop-filter: blur(16px);
  -webkit-backdrop-filter: blur(16px);
  border: 1px solid var(--color-border);
  box-shadow: var(--shadow-md);
  color: var(--color-text-primary);
  transition: transform var(--transition-fast);
}
.ctrl:active { transform: scale(0.9); }
.ctrl-loc { margin-top: 6px; background: var(--lime); color: var(--on-lime); border-color: transparent; box-shadow: 0 8px 20px rgba(245, 0, 0, 0.4); }
.ctrl-loc.locating .material-symbols-rounded { animation: pulse 1s ease-in-out infinite; }

@media (min-width: 768px) {
  .map-page { height: 100dvh; }
  .map-controls { bottom: 24px; }
  .map-top { max-width: 420px; }
}

/* Sheet content */
.sheet-eyebrow { margin-bottom: 9.5px; }
.company-block { display: flex; flex-direction: column; gap: 9.5px; padding-bottom: 17.5px; }
.company-block + .company-block { padding-top: 17.5px; border-top: 1px solid var(--color-border); }
.cb-head { display: flex; gap: 9.5px; align-items: flex-start; }
.cb-info { flex: 1; min-width: 0; }
.cb-name { font-family: var(--font-display); font-size: 15.5px; font-weight: 600; line-height: 1.25; letter-spacing: -0.01em; }
.cb-addr { font-size: 13.5px; color: var(--color-text-secondary); margin-top: 4px; line-height: 1.4; }
.cb-id { font-size: 12px; color: var(--color-text-tertiary); margin-top: 2px; }
.cb-quick { display: flex; gap: 6px; }
.quick {
  flex: 1; height: 51px; border-radius: 8px;
  display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 2px;
  background: var(--color-bg-primary); color: var(--color-text-primary);
  font-size: 11.5px; font-weight: 600; text-decoration: none;
}
.quick .material-symbols-rounded { font-size: 18.5px; }
.cb-sub { margin-top: 4px; }
.cb-loading { display: flex; justify-content: center; padding: 13px 0; color: var(--color-text-tertiary); }
.cb-visits { display: flex; flex-direction: column; gap: 8px; }
.cb-visit {
  display: flex; align-items: center; gap: 9.5px;
  padding: 9.5px 9.5px 9.5px 11px; border-radius: 8px;
  background: var(--color-bg-card); border: 1px solid var(--color-border-light);
  text-decoration: none; color: var(--color-text-primary);
}
.cbv-info { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 4px; }
.cbv-title { font-size: 13.5px; font-weight: 600; line-height: 1.3; }
.cbv-meta { display: flex; flex-wrap: wrap; gap: 6px; }
.cbv-stage { font-size: 11px; font-weight: 600; padding: 3px 8px; border-radius: 6px; background: var(--lilac-soft); color: var(--lilac); }
.cbv-date { font-size: 11px; font-weight: 700; padding: 3px 8px; border-radius: 6px; background: var(--lime); color: var(--on-lime); }
.cbv-go { width: 33.5px; height: 33.5px; }
.cb-empty { display: flex; align-items: center; gap: 8px; padding: 11px; border-radius: 8px; border: 1.5px dashed var(--color-border-light); font-size: 13px; color: var(--color-text-secondary); }

.route-builder { display: flex; flex-direction: column; }
.rb-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 9.5px; margin-bottom: 13px; }
.rb-title { font-size: 18.5px; font-weight: 700; }
.rb-sub { font-size: 13px; color: var(--color-text-secondary); margin-top: 2px; }
.rb-list { display: flex; flex-direction: column; gap: 8px; }
.rb-item {
  display: flex; align-items: center; gap: 9.5px;
  padding: 9.5px 11px; border-radius: 8px;
  background: var(--color-bg-primary); border: 2px solid transparent;
  cursor: pointer; transition: all 220ms var(--ease-out);
}
.rb-item.on { background: var(--color-bg-card); border-color: var(--ink); }
.rb-item input { display: none; }
.rb-check { width: 23px; height: 23px; border-radius: 6px; border: 2px solid var(--color-border-light); display: flex; align-items: center; justify-content: center; flex-shrink: 0; color: transparent; transition: all 220ms var(--ease-spring); }
.rb-check .material-symbols-rounded { font-size: 16.5px; font-variation-settings: 'FILL' 0, 'wght' 700, 'GRAD' 0, 'opsz' 24; }
.rb-item.on .rb-check { background: var(--lime); border-color: var(--lime); color: var(--on-lime); }
.rb-info { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px; }
.rb-name { font-size: 14px; font-weight: 600; }
.rb-addr { font-size: 12.5px; color: var(--color-text-tertiary); }
.rb-footer { display: flex; flex-direction: column; gap: 8px; padding: 9.5px 16px 16px; border-top: 1px solid var(--color-border); }

.modal-body { display: flex; flex-direction: column; gap: 11px; }
.modal-row { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
.modal-actions { display: grid; grid-template-columns: 1fr 1.4fr; gap: 8px; margin-top: 6px; }
</style>
