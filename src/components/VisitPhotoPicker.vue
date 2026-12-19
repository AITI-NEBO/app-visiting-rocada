<template>
  <div class="visit-photo">
    <h4 class="vp-title">
      <span class="material-symbols-rounded" style="font-size:18px">storefront</span>
      Фото входной группы клиники
      <span v-if="required === true" class="vp-required">*обязательно</span>
      <span v-else-if="required === false" class="vp-optional">(необязательно для этого итога)</span>
    </h4>
    <p class="vp-hint">Название клиники на фото должно читаться.</p>

    <div v-if="modelValue" class="vp-preview">
      <img :src="modelValue.preview" alt="Фото входной группы" />
      <button class="vp-remove" type="button" @click="clear">
        <span class="material-symbols-rounded">close</span>
      </button>
    </div>

    <div v-else-if="reading" class="vp-reading">
      <span class="material-symbols-rounded spin">progress_activity</span>
      Определяем дату и место съёмки…
    </div>

    <div v-else class="vp-buttons" :class="{ 'vp-buttons-single': !(allowCamera && allowGallery) }">
      <label v-if="allowCamera" class="vp-btn vp-btn-main" @click="warmUpGeo">
        <span class="material-symbols-rounded">photo_camera</span>
        Сделать фото
        <input type="file" accept="image/*" capture="environment" hidden @change="e => onPick(e, 'camera')" />
      </label>
      <label v-if="allowGallery" class="vp-btn" :class="{ 'vp-btn-main': !allowCamera }">
        <span class="material-symbols-rounded">photo_library</span>
        Из галереи
        <input type="file" accept="image/*" hidden @change="e => onPick(e, 'gallery')" />
      </label>
    </div>

    <!-- Что удалось определить по фото — менеджер видит это до отправки -->
    <div v-if="modelValue" class="vp-meta">
      <div class="vp-meta-row" :class="modelValue.meta.taken_at ? 'ok' : 'bad'">
        <span class="material-symbols-rounded">{{ modelValue.meta.taken_at ? 'event_available' : 'event_busy' }}</span>
        <span v-if="modelValue.meta.taken_at">Дата съёмки: {{ formatDate(modelValue.meta.taken_at) }}</span>
        <span v-else>Дата съёмки не определена</span>
      </div>
      <div class="vp-meta-row" :class="hasGeo ? 'ok' : 'bad'">
        <span class="material-symbols-rounded">{{ hasGeo ? 'location_on' : 'location_off' }}</span>
        <span v-if="hasGeo">
          Место съёмки определено
          <template v-if="modelValue.meta.geo_source === 'exif'">по метаданным фото</template>
          <template v-else-if="modelValue.meta.geo_source === 'device'">по телефону<template v-if="modelValue.meta.accuracy"> (±{{ Math.round(modelValue.meta.accuracy) }} м)</template></template>
        </span>
        <span v-else>Место съёмки не определено{{ geoError ? ': ' + geoError : '' }}</span>
      </div>
      <GeoHelp v-if="!hasGeo && canRetryGeo" />
      <button
        v-if="!hasGeo && canRetryGeo"
        class="vp-retry"
        type="button"
        :disabled="locating"
        @click="retryGeo"
      >
        <span class="material-symbols-rounded" :class="{ spin: locating }">{{ locating ? 'progress_activity' : 'my_location' }}</span>
        {{ locating ? 'Определяем местоположение…' : 'Определить местоположение ещё раз' }}
      </button>
      <p v-if="!hasGeo && !canRetryGeo && allowCamera" class="vp-warn">
        Чтобы определить место съёмки, удалите фото крестиком и нажмите «Сделать фото».
      </p>
      <p v-if="!modelValue.meta.taken_at || !hasGeo" class="vp-warn">
        Визит можно сохранить и так, но в сделке будет отметка «Неверная геолокация».
      </p>
    </div>

    <template v-else>
      <!-- Доступа к геолокации нет — объясняем это до съёмки, а не после -->
      <div v-if="geoDenied" class="vp-meta">
        <div class="vp-meta-row bad">
          <span class="material-symbols-rounded">location_off</span>
          <span>Нет доступа к геолокации, место съёмки не определится</span>
        </div>
        <GeoHelp />
        <button class="vp-retry" type="button" :disabled="locating" @click="checkGeo">
          <span class="material-symbols-rounded" :class="{ spin: locating }">{{ locating ? 'progress_activity' : 'my_location' }}</span>
          {{ locating ? 'Определяем местоположение…' : 'Проверить геолокацию ещё раз' }}
        </button>
      </div>
      <p class="vp-note">
        Фото без даты и места съёмки не мешает сохранить визит, но в сделке будет отметка «Неверная геолокация».
        <template v-if="allowCamera && allowGallery"> Надёжнее снимать через «Сделать фото».</template>
      </p>
    </template>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import GeoHelp from './GeoHelp.vue'

const props = defineProps({
  // { file, preview, meta: { source, picked, taken_at, lat, lng, accuracy, geo_source, exif_* } } | null
  modelValue: { type: Object, default: null },
  // Обязательность фото: true / false / null — ещё неизвестно (итог не выбран)
  required:     { type: Boolean, default: null },
  allowCamera:  { type: Boolean, default: true },
  allowGallery: { type: Boolean, default: true },
})
const emit = defineEmits(['update:modelValue'])

const reading  = ref(false)
const locating = ref(false)
const geoError = ref('')

// Снимок камерой считаем свежим, если файл создан не раньше этого срока
const CAMERA_FRESH_MS = 10 * 60 * 1000
// Позиция телефона годится для фото, если получена не раньше этого срока до/после съёмки
const POSITION_MAX_AGE_MS = 2 * 60 * 1000

const hasGeo = computed(() => {
  const m = props.modelValue?.meta
  return m && Number.isFinite(m.lat) && Number.isFinite(m.lng)
})

const geoDenied = computed(() => geoError.value.startsWith('нет доступа'))

// Повторно запросить геолокацию можно только для свежего снимка камерой
const canRetryGeo = computed(() => {
  const v = props.modelValue
  return v?.meta?.source === 'camera' && Date.now() - v.file.lastModified < CAMERA_FRESH_MS
})

// ── Геолокация: следим за позицией заранее, пока открыт блок фото ──
// Так к моменту съёмки координаты уже есть, и не надо ждать GPS после неё.
let watchId = null
let lastPos = null // { lat, lng, accuracy, ts }

function savePos(pos) {
  const p = {
    lat: pos.coords.latitude,
    lng: pos.coords.longitude,
    accuracy: pos.coords.accuracy,
    ts: pos.timestamp || Date.now(),
  }
  // Берём более свежую, а при равной свежести — более точную
  if (!lastPos || p.ts - lastPos.ts > 30000 || p.accuracy <= lastPos.accuracy) {
    lastPos = p
  }
  geoError.value = ''
}

function geoErrorText(err) {
  if (!navigator.geolocation) return 'телефон не поддерживает геолокацию'
  if (err?.code === 1) return 'нет доступа к геолокации, разрешите его в настройках браузера'
  if (err?.code === 3) return 'телефон не успел определить местоположение'
  return 'не удалось получить местоположение'
}

function warmUpGeo() {
  if (!navigator.geolocation || watchId !== null) return
  watchId = navigator.geolocation.watchPosition(
    savePos,
    err => { geoError.value = geoErrorText(err) },
    { enableHighAccuracy: true, maximumAge: 30000, timeout: 30000 }
  )
}

function stopWatch() {
  if (watchId !== null && navigator.geolocation) {
    navigator.geolocation.clearWatch(watchId)
  }
  watchId = null
}

function getPosition(options) {
  return new Promise(resolve => {
    if (!navigator.geolocation) {
      geoError.value = geoErrorText(null)
      return resolve(null)
    }
    navigator.geolocation.getCurrentPosition(
      pos => { savePos(pos); resolve(lastPos) },
      err => { geoError.value = geoErrorText(err); resolve(null) },
      options
    )
  })
}

// Позиция на момент съёмки: сохранённая из слежения → точный запрос → грубый запрос
async function positionForShot(shotTs) {
  if (lastPos && Math.abs(lastPos.ts - shotTs) < POSITION_MAX_AGE_MS) return lastPos
  const precise = await getPosition({ enableHighAccuracy: true, timeout: 10000, maximumAge: 0 })
  if (precise) return precise
  if (geoError.value && geoError.value.startsWith('нет доступа')) return null
  return getPosition({ enableHighAccuracy: false, timeout: 10000, maximumAge: POSITION_MAX_AGE_MS })
}

async function readExif(file) {
  try {
    const exifr = (await import('exifr')).default
    const data = await exifr.parse(file, { gps: true })
    if (!data) return {}
    const date = data.DateTimeOriginal || data.CreateDate || data.DateTimeDigitized
    const hasGps = Number.isFinite(data.latitude) && Number.isFinite(data.longitude)
      && !(data.latitude === 0 && data.longitude === 0)
    return {
      takenAt: date instanceof Date && !isNaN(date) ? date : null,
      lat: hasGps ? data.latitude : null,
      lng: hasGps ? data.longitude : null,
    }
  } catch {
    return {}
  }
}

async function onPick(e, picked) {
  const file = e.target.files?.[0]
  e.target.value = ''
  if (!file) return

  reading.value = true
  geoError.value = ''
  try {
    const exif = await readExif(file)

    // Кнопка «Сделать фото» на компьютере открывает обычный выбор файла,
    // поэтому снимком камеры считаем только что созданный файл
    const fresh  = file.lastModified && Date.now() - file.lastModified < CAMERA_FRESH_MS
    const source = picked === 'camera' && fresh ? 'camera' : 'gallery'

    const meta = {
      source,
      // Какой кнопкой добавлено фото — сервер проверит, что способ разрешён в настройках
      picked,
      taken_at: exif.takenAt ? exif.takenAt.toISOString() : null,
      lat: exif.lat ?? null,
      lng: exif.lng ?? null,
      accuracy: null,
      geo_source: exif.lat != null ? 'exif' : null,
      // Метаданные фото отдельно — сервер сверит их с данными телефона
      exif_taken_at: exif.takenAt ? exif.takenAt.toISOString() : null,
      exif_lat: exif.lat ?? null,
      exif_lng: exif.lng ?? null,
      device_taken_at: null,
      device_lat: null,
      device_lng: null,
    }

    // Снимок камерой: время создания файла и геолокация телефона в момент съёмки
    if (source === 'camera') {
      meta.device_taken_at = new Date(file.lastModified).toISOString()
      if (!meta.taken_at) meta.taken_at = meta.device_taken_at
      const pos = await positionForShot(file.lastModified)
      if (pos) {
        meta.device_lat = pos.lat
        meta.device_lng = pos.lng
        meta.accuracy   = pos.accuracy
      }
      if (meta.lat === null && pos) {
        meta.lat = pos.lat; meta.lng = pos.lng; meta.geo_source = 'device'
      }
    }

    if (meta.lat === null && geoError.value) meta.geo_error = geoError.value

    // Фото с камеры весит 3–10 МБ — уменьшаем перед отправкой, чтобы завершение
    // визита не упиралось в медленный мобильный интернет. Дата и место съёмки
    // уже прочитаны выше и уходят на сервер в meta.
    // Снимок камерой — ещё и дата, время, координаты, точность на кадре.
    // На фото из галереи не ставим: подписали бы старый снимок текущим местом.
    let upload
    if (source === 'camera') {
      rawShot = file
      upload = await stampPhoto(file, meta)
      meta.stamped = upload !== file
    } else {
      rawShot = null
      upload = await compressPhoto(file)
    }

    emit('update:modelValue', { file: upload, preview: URL.createObjectURL(upload), meta })
  } finally {
    reading.value = false
  }
}

// Исходный кадр камеры — чтобы перерисовать подпись, когда координаты найдутся позже
let rawShot = null

async function stampPhoto(file, meta) {
  try {
    const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' })
    const scale  = Math.min(1, MAX_SIDE / Math.max(bitmap.width, bitmap.height))
    const w = Math.round(bitmap.width * scale)
    const h = Math.round(bitmap.height * scale)
    const canvas = document.createElement('canvas')
    canvas.width = w
    canvas.height = h
    const ctx = canvas.getContext('2d')
    ctx.drawImage(bitmap, 0, 0, w, h)
    bitmap.close?.()

    const when = new Date(meta.device_taken_at || meta.taken_at || Date.now())
    const pad = n => String(n).padStart(2, '0')
    const line1 = `${pad(when.getDate())}.${pad(when.getMonth() + 1)}.${when.getFullYear()} ${pad(when.getHours())}:${pad(when.getMinutes())}:${pad(when.getSeconds())}`
    const line2 = meta.lat != null && meta.lng != null
      ? `${Number(meta.lat).toFixed(6)}, ${Number(meta.lng).toFixed(6)}${meta.accuracy ? ` · точность ±${Math.round(meta.accuracy)} м` : ''}`
      : 'координаты не определены'

    const fs = Math.max(14, Math.round(Math.min(w, h) * 0.032))
    const padY = Math.round(fs * 0.5)
    const band = fs * 2 + padY * 3
    ctx.fillStyle = 'rgba(0,0,0,0.55)'
    ctx.fillRect(0, h - band, w, band)
    ctx.fillStyle = '#fff'
    ctx.textBaseline = 'top'
    ctx.font = `600 ${fs}px sans-serif`
    ctx.fillText(line1, padY * 2, h - band + padY)
    ctx.font = `${fs}px sans-serif`
    ctx.fillText(line2, padY * 2, h - band + padY * 2 + fs)

    const blob = await new Promise(r => canvas.toBlob(r, 'image/jpeg', JPEG_QUALITY))
    if (!blob) return file
    const name = file.name.replace(/\.[^.]+$/, '') + '.jpg'
    return new File([blob], name, { type: 'image/jpeg', lastModified: file.lastModified })
  } catch {
    return file
  }
}

const MAX_SIDE = 1920
const JPEG_QUALITY = 0.85

// Уменьшает фото до MAX_SIDE по большей стороне и пережимает в JPEG.
// Если браузер не может открыть файл (например HEIC на Android) — отправляем как есть.
async function compressPhoto(file) {
  if (file.size < 1024 * 1024) return file
  try {
    const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' })
    const scale  = Math.min(1, MAX_SIDE / Math.max(bitmap.width, bitmap.height))
    const canvas = document.createElement('canvas')
    canvas.width  = Math.round(bitmap.width * scale)
    canvas.height = Math.round(bitmap.height * scale)
    canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height)
    bitmap.close?.()
    const blob = await new Promise(r => canvas.toBlob(r, 'image/jpeg', JPEG_QUALITY))
    if (!blob || blob.size >= file.size) return file
    const name = file.name.replace(/\.[^.]+$/, '') + '.jpg'
    return new File([blob], name, { type: 'image/jpeg', lastModified: file.lastModified })
  } catch {
    return file
  }
}

// Проверка после того, как сотрудник включил геолокацию в настройках
async function checkGeo() {
  if (locating.value) return
  locating.value = true
  try {
    await getPosition({ enableHighAccuracy: false, timeout: 15000, maximumAge: 0 })
  } finally {
    locating.value = false
  }
}

async function retryGeo() {
  const v = props.modelValue
  if (!v || locating.value) return
  locating.value = true
  try {
    const pos = await getPosition({ enableHighAccuracy: true, timeout: 15000, maximumAge: 0 })
      || await getPosition({ enableHighAccuracy: false, timeout: 15000, maximumAge: 0 })
    if (pos) {
      const { geo_error, ...rest } = v.meta
      const meta = {
        ...rest,
        lat: pos.lat, lng: pos.lng, accuracy: pos.accuracy, geo_source: 'device',
        device_lat: pos.lat, device_lng: pos.lng,
      }
      // Снимок камерой — перерисовать подпись с найденными координатами
      let file = v.file
      if (v.meta.source === 'camera' && rawShot) {
        file = await stampPhoto(rawShot, meta)
        meta.stamped = file !== rawShot
      }
      emit('update:modelValue', { ...v, file, preview: file === v.file ? v.preview : URL.createObjectURL(file), meta })
    }
  } finally {
    locating.value = false
  }
}

function formatDate(iso) {
  const d = new Date(iso)
  return isNaN(d) ? '' : d.toLocaleString('ru-RU', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' })
}

function clear() {
  if (props.modelValue?.preview) URL.revokeObjectURL(props.modelValue.preview)
  emit('update:modelValue', null)
}

onMounted(warmUpGeo)

onBeforeUnmount(() => {
  stopWatch()
  if (props.modelValue?.preview) URL.revokeObjectURL(props.modelValue.preview)
})
</script>

<style scoped>
.visit-photo { display: flex; flex-direction: column; gap: 9.5px; }
.vp-title { font-family: var(--font-display); font-size: 14.5px; font-weight: 600; line-height: 1.35; }
.vp-title > .material-symbols-rounded { font-size: 18.5px !important; margin-right: 6px; vertical-align: -4px; }
.vp-required, .vp-optional { display: inline-block; margin-left: 6px; }
.vp-required { font-family: var(--font-family); font-size: 12px; font-weight: 600; color: var(--rose); }
.vp-optional { font-family: var(--font-family); font-size: 12px; font-weight: 500; color: var(--color-text-tertiary); }
.vp-hint { font-size: 13px; color: var(--color-text-secondary); margin-top: -6px; }

.vp-preview {
  position: relative;
  border-radius: 17px;
  overflow: hidden;
  background: var(--color-bg-elevated);
  animation: scaleIn 360ms var(--ease-out) both;
}
.vp-preview img { width: 100%; max-height: 300px; object-fit: cover; }
.vp-remove {
  position: absolute; top: 10px; right: 10px;
  width: 31.5px; height: 31.5px; border-radius: 50%;
  background: rgba(19, 20, 23, 0.72); color: #fff;
  display: flex; align-items: center; justify-content: center;
  backdrop-filter: blur(6px);
}

.vp-reading {
  display: flex; align-items: center; justify-content: center; gap: 8px;
  height: 105.5px; border-radius: 17px;
  background: var(--color-bg-primary); color: var(--color-text-secondary); font-size: 13.5px;
}

.vp-buttons { display: grid; grid-template-columns: 1.4fr 1fr; gap: 8px; }
.vp-buttons-single { grid-template-columns: 1fr; }
.vp-btn {
  height: 98.5px;
  border-radius: 17px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 8px;
  font-size: 13.5px;
  font-weight: 600;
  color: var(--color-text-primary);
  background: var(--color-bg-primary);
  border: 2px dashed var(--color-border-light);
  cursor: pointer;
  transition: transform var(--transition-fast);
}
.vp-btn:active { transform: scale(0.97); }
.vp-btn .material-symbols-rounded { font-size: 25px; }
.vp-btn-main {
  background: var(--ink);
  color: var(--on-ink);
  border: none;
  box-shadow: var(--shadow-glow-primary);
}
.vp-btn-main .material-symbols-rounded { color: var(--lime); }

.vp-meta { display: flex; flex-direction: column; gap: 8px; }
.vp-meta-row {
  display: flex; align-items: flex-start; gap: 8px;
  padding: 8px 9.5px; border-radius: 12px;
  font-size: 13px; font-weight: 500; line-height: 1.4;
}
.vp-meta-row .material-symbols-rounded { font-size: 16.5px; }
.vp-meta-row.ok { background: var(--mint-soft); color: var(--mint); }
.vp-meta-row.bad { background: var(--peach-soft); color: var(--peach); }
.vp-meta-row span:last-child { color: var(--color-text-primary); }

.vp-retry {
  height: 40.5px; border-radius: 999px;
  display: flex; align-items: center; justify-content: center; gap: 8px;
  background: var(--color-bg-card); border: 1px solid var(--color-border-light);
  font-size: 13.5px; font-weight: 600; color: var(--color-text-primary);
}
.vp-retry:disabled { opacity: 0.5; }
.vp-warn { font-size: 12.5px; color: var(--peach); line-height: 1.45; }
.vp-note { font-size: 12px; color: var(--color-text-tertiary); line-height: 1.5; }
</style>
