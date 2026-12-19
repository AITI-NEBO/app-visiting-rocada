<template>
  <div class="service-result">
    <!-- Step 1: проверка доступа к геолокации -->
    <GeoAccessStep v-if="step === 1" :point-lat="visitPoint.lat" :point-lng="visitPoint.lng" @ready="step = 2" />

    <!-- Step 2: Work result -->
    <div v-if="step === 2" class="step-content animate-fade-in-up">
      <!-- Статус (опционально) -->
      <div v-if="statuses.length" class="block">
        <h3 class="block-title"><span class="material-symbols-rounded">flag</span>Статус <span class="opt">необязательно</span></h3>
        <div class="result-options">
          <button
            v-for="st in statuses"
            :key="st.id"
            class="result-option"
            :class="{ selected: selectedId === st.id }"
            :style="{ '--st': st.color }"
            @click="selectedId = selectedId === st.id ? null : st.id"
          >
            <span class="result-ring"></span>
            <span class="result-option-label">{{ st.name }}</span>
          </button>
        </div>
      </div>

      <!-- Фото входной группы (обязательность и способы — в настройках направления) -->
      <div class="block">
        <VisitPhotoPicker
          v-model="entrancePhoto"
          :required="photoRequired"
          :allow-camera="allowCamera"
          :allow-gallery="allowGallery"
        />
      </div>

      <!-- Фото (обязательно для сервиса) -->
      <div class="block photo-section">
        <h3 class="block-title">
          <span class="material-symbols-rounded">photo_camera</span>
          Фото выполненных работ <span class="req">*</span>
        </h3>
        <div class="photo-grid">
          <div v-for="(p, i) in photos" :key="i" class="photo-thumb animate-scale-in">
            <img :src="p.preview" alt="Фото" />
            <div class="photo-label">{{ p.fieldLabel }}</div>
            <button class="photo-remove" @click="photos.splice(i,1)">
              <span class="material-symbols-rounded">close</span>
            </button>
          </div>
          <!-- Кнопки по полям статуса или общая -->
          <template v-if="selectedStatusPhotoFields.length">
            <label v-for="field in selectedStatusPhotoFields" :key="field.code" class="photo-add">
              <span class="material-symbols-rounded">add_a_photo</span>
              <span>{{ field.label }}</span>
              <input type="file" accept="image/*" capture="environment" @change="e => handlePhoto(e, field)" hidden />
            </label>
          </template>
          <label v-else class="photo-add">
            <span class="material-symbols-rounded">add_a_photo</span>
            <span>Добавить фото</span>
            <input type="file" accept="image/*" capture="environment" @change="e => handlePhoto(e, null)" hidden />
          </label>
        </div>
        <p v-if="!photos.length" class="photo-warning">Необходимо добавить хотя бы одно фото</p>
      </div>

      <!-- Комментарий -->
      <div class="block">
        <h3 class="block-title"><span class="material-symbols-rounded">edit_note</span>Описание выполненных работ</h3>
        <textarea v-model="comment" class="textarea note-textarea" rows="4" placeholder="Комментарий в таймлайн сделки"></textarea>
      </div>

      <div v-if="errorMsg" class="error-banner">
        <span class="material-symbols-rounded">error</span>
        <span>{{ errorMsg }}</span>
      </div>

      <p v-if="saveHint" class="save-hint">{{ saveHint }}</p>

      <button class="btn btn-ink btn-block primary-btn" :disabled="!canSave || submitting" @click="submit">
        <span v-if="submitting" class="material-symbols-rounded spin">progress_activity</span>
        <span v-else class="material-symbols-rounded">task_alt</span>
        {{ savingStage === 'geo' ? 'Определяем местоположение…' : submitting ? 'Сохранение…' : 'Завершить работу' }}
      </button>
    </div>

    <!-- Step 3: Done -->
    <div v-if="step === 3" class="step-content animate-fade-in-up">
      <div class="done-wrap">
        <div class="done-badge">
          <span class="material-symbols-rounded">check</span>
          <span class="confetti" aria-hidden="true">
            <i v-for="n in 14" :key="n" :style="{ '--r': (n * 360 / 14) + 'deg', '--c': ['#C9F24D', '#131417', '#7353F0', '#2F6BFF', '#EE7A1F'][n % 5] }"></i>
          </span>
        </div>
        <h3 class="done-title">Визит завершён!</h3>
        <p class="done-text">Итог и фото сохранены.</p>
      </div>

      <div class="done-actions">
        <router-link :to="`/visits/${visitId}/infopovod`" class="btn btn-lime btn-block">
          <span class="material-symbols-rounded">playlist_add_check</span>
          Заполнить инфоповод
        </router-link>
        <router-link :to="`/visits/${visitId}`" class="btn btn-soft btn-block">
          <span class="material-symbols-rounded">arrow_back</span>
          Вернуться к визиту
        </router-link>
        <router-link to="/" class="btn btn-ghost btn-block">На главную</router-link>
      </div>
    </div>
  </div>
</template>


<script setup>
import { ref, computed, onMounted, inject, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useApi } from '../../composables/useApi'
import { useDirections } from '../../composables/useDirections'
import { useVisits } from '../../composables/useVisits'
import { getSaveLocation } from '../../composables/useGeolocation'
import VisitPhotoPicker from '../../components/VisitPhotoPicker.vue'
import GeoAccessStep from '../../components/GeoAccessStep.vue'

const props = defineProps({ visitId: { type: [String, Number], required: true } })

const router = useRouter()
const api  = useApi()
const { currentDirection } = useDirections()
const { findVisit, loadVisits, submitResult } = useVisits()

// Точка визита — синяя метка на карте шага геолокации
const visitPoint = computed(() => {
  const v = findVisit(props.visitId)
  const lat = parseFloat(v?.lat ?? v?.geoLat)
  const lng = parseFloat(v?.lng ?? v?.geoLng)
  return Number.isFinite(lat) && Number.isFinite(lng) ? { lat, lng } : { lat: null, lng: null }
})

const step       = ref(1)
// Индикатор шагов в VisitResultView
const resultStep = inject('resultStep', null)
watch(step, v => { if (resultStep) resultStep.value = v }, { immediate: true })

const statuses   = ref([])
const selectedId = ref(null)
const comment    = ref('')
const photos     = ref([])
const entrancePhoto = ref(null)
const submitting = ref(false)
const savingStage = ref('') // 'geo' | 'save'
const errorMsg   = ref('')

// Настройки фото из направления (по умолчанию: обязательно, камера и галерея)
// Обязательность фото: выбран итог — по нему; итогов нет или итог не выбран — общая галочка направления
const photoRequired = computed(() => {
  const st = statuses.value.find(s => s.id === selectedId.value)
  if (statuses.value.length && st) return !!st.photo_required
  return currentDirection.value?.photo_required !== false
})
const allowCamera   = computed(() => currentDirection.value?.photo_allow_camera !== false)
const allowGallery  = computed(() => currentDirection.value?.photo_allow_gallery !== false)

const canSave = computed(() => !!photos.value.length && (!photoRequired.value || !!entrancePhoto.value))

// Что ещё нужно, чтобы кнопка завершения стала активной
const saveHint = computed(() => {
  const missing = []
  if (photoRequired.value && !entrancePhoto.value) missing.push('добавьте фото входной группы')
  if (!photos.value.length) missing.push('добавьте фото выполненных работ')
  return missing.length ? 'Чтобы завершить: ' + missing.join(' и ') + '.' : ''
})

onMounted(async () => {
  const dir = currentDirection.value
  const rs  = dir?.result_statuses || []
  statuses.value = rs.filter(s => s.name)
})

// Поля фото для выбранного статуса
const selectedStatusPhotoFields = computed(() => {
  if (!selectedId.value) return []
  const st = statuses.value.find(s => s.id === selectedId.value)
  return (st?.photo_fields || []).map(code => ({ code, label: code }))
})

function handlePhoto(e, field) {
  const file = e.target.files[0]
  if (!file) return
  const reader = new FileReader()
  reader.onload = ev => photos.value.push({ file, preview: ev.target.result, fieldCode: field?.code || '', fieldLabel: field?.label || 'Фото' })
  reader.readAsDataURL(file)
  e.target.value = ''
}

async function submit() {
  if (!canSave.value) return
  submitting.value = true; errorMsg.value = ''
  try {
    savingStage.value = 'save'
    for (const p of photos.value) {
      const fd = new FormData()
      fd.append('files[]', p.file)
      fd.append('type', 'photo')
      if (p.fieldCode) fd.append('field', p.fieldCode)
      fd.append('direction', currentDirection.value?.id || '')
      await api.apiPostForm(`api/visits/${props.visitId}/files`, fd)
    }
    // Местоположение и время — в момент завершения визита
    savingStage.value = 'geo'
    const loc = await getSaveLocation()
    savingStage.value = 'save'
    await submitResult(props.visitId, {
      status_id:  selectedId.value || null,
      comment:    comment.value,
      direction:  currentDirection.value?.id,
      lat:        loc.ok ? loc.lat : null,
      lng:        loc.ok ? loc.lng : null,
      accuracy:   loc.ok ? Math.round(loc.accuracy) : null,
      geo_error:  loc.ok ? null : loc.error,
    }, entrancePhoto.value)
    // Обновляем список визитов в фоне (без ожидания)
    loadVisits(true).catch(() => {})

    const selectedStatus = statuses.value.find(s => s.id === selectedId.value)
    
    const isSuccess = selectedStatus?.is_successful === true 
                   || selectedStatus?.is_successful === 'true' 
                   || selectedStatus?.is_successful === '1' 
                   || selectedStatus?.is_successful === 'Y'
                   || (selectedStatus?.name || '').toLowerCase().includes('успеш')
                   || (selectedStatus?.name || '').toLowerCase().includes('состоялся')
                   
    if (isSuccess) {
      router.push(`/visits/${props.visitId}/infopovod`)
    } else {
      step.value = 3
    }
  } catch (e) {
    errorMsg.value = e.message || 'Ошибка при сохранении'
  } finally {
    submitting.value = false
    savingStage.value = ''
  }
}
</script>

<style scoped>
.step-content { display: flex; flex-direction: column; gap: 14.5px; }
.block {
  padding: 14.5px;
  border-radius: var(--radius-xl);
  background: var(--color-bg-card);
  border: 1px solid var(--color-border);
  box-shadow: var(--shadow-sm);
  display: flex;
  flex-direction: column;
  gap: 9.5px;
}
.block-title {
  font-family: var(--font-display);
  font-size: 14.5px;
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 8px;
}
.block-title .opt { font-family: var(--font-family); font-size: 12px; font-weight: 500; color: var(--color-text-tertiary); }
.block-title .req { font-family: var(--font-family); font-size: 12px; font-weight: 600; color: var(--rose); }
.block-num {
  width: 21px; height: 21px; border-radius: 8px;
  background: var(--ink); color: var(--on-ink);
  font-size: 12px; font-weight: 700;
  display: inline-flex; align-items: center; justify-content: center;
}

.loading-hint, .empty-hint { display: flex; align-items: center; gap: 8px; color: var(--color-text-secondary); font-size: 13.5px; }

.result-options { display: flex; flex-direction: column; gap: 8px; }
.result-option {
  position: relative;
  display: flex;
  align-items: center;
  gap: 9.5px;
  width: 100%;
  min-height: 51px;
  padding: 9.5px 11px;
  border-radius: 15.5px;
  background: var(--color-bg-primary);
  border: 2px solid transparent;
  text-align: left;
  color: var(--color-text-primary);
  transition: all 260ms var(--ease-out);
}
.result-option:active { transform: scale(0.985); }
.result-option.selected {
  background: color-mix(in srgb, var(--st) 10%, var(--color-bg-card));
  border-color: var(--st);
}
.result-ring {
  width: 22px; height: 22px; border-radius: 50%;
  border: 2px solid var(--st);
  display: flex; align-items: center; justify-content: center;
  flex-shrink: 0;
  transition: all 260ms var(--ease-spring);
}
.result-ring::after { content: ''; width: 10px; height: 10px; border-radius: 50%; background: var(--st); transform: scale(0); transition: transform 300ms var(--ease-spring); }
.result-option.selected .result-ring::after { transform: scale(1); }
.result-option-label { flex: 1; font-size: 14.5px; font-weight: 600; }
.success-badge {
  display: inline-flex; align-items: center; gap: 4px;
  font-size: 11px; font-weight: 700;
  padding: 4px 8px; border-radius: 999px;
  background: var(--lime-soft); color: var(--lime-text);
}
.success-badge .material-symbols-rounded { font-size: 13.5px; }
.section-hint { font-size: 13px; color: var(--color-text-tertiary); }

.success-hint {
  display: flex; align-items: center; gap: 8px;
  padding: 9.5px 11px; border-radius: 14px;
  background: var(--lime-soft); color: var(--lime-text);
  font-size: 13px; font-weight: 600;
}



.photo-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
.photo-thumb { position: relative; aspect-ratio: 1; border-radius: 14px; overflow: hidden; background: var(--color-bg-elevated); }
.photo-thumb img { width: 100%; height: 100%; object-fit: cover; }
.photo-label { position: absolute; left: 6px; bottom: 6px; right: 6px; font-size: 10px; font-weight: 600; color: #fff; background: rgba(0,0,0,0.55); padding: 2px 6px; border-radius: 6px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.photo-remove { position: absolute; top: 6px; right: 6px; width: 23px; height: 23px; border-radius: 50%; background: rgba(19,20,23,0.7); color: #fff; display: flex; align-items: center; justify-content: center; }
.photo-remove .material-symbols-rounded { font-size: 14.5px; }
.photo-add {
  aspect-ratio: 1; border-radius: 14px;
  border: 2px dashed var(--color-border-light);
  display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px;
  font-size: 11px; font-weight: 600; color: var(--color-text-secondary); text-align: center; padding: 6px;
  cursor: pointer; transition: all var(--transition-fast);
}
.photo-add:active { transform: scale(0.96); }
.photo-add .material-symbols-rounded { font-size: 22px; color: var(--color-text-primary); }
.photo-warning { font-size: 12.5px; color: var(--rose); }

.save-hint { font-size: 13px; color: var(--color-text-secondary); text-align: center; padding: 0 9.5px; }


/* Done */
.done-wrap { display: flex; flex-direction: column; align-items: center; text-align: center; gap: 8px; padding: 16px 0 4px; }
.done-badge {
  position: relative;
  width: 98.5px; height: 98.5px; border-radius: 32.5px;
  background: var(--lime);
  display: flex; align-items: center; justify-content: center;
  box-shadow: 0 18px 40px rgba(160, 210, 20, 0.45);
  animation: successBounce 700ms var(--ease-spring) both;
  margin-bottom: 8px;
}
.done-badge .material-symbols-rounded { font-size: 48.5px; color: #131417; font-variation-settings: 'FILL' 0, 'wght' 600, 'GRAD' 0, 'opsz' 48; }
.confetti { position: absolute; inset: 0; pointer-events: none; }
.confetti i {
  position: absolute; left: 50%; top: 50%;
  width: 8px; height: 14px; border-radius: 3px;
  background: var(--c);
  animation: burst 1100ms var(--ease-out) both 150ms;
  transform: translate(-50%, -50%) rotate(var(--r)) translateY(0);
  opacity: 0;
}
@keyframes burst {
  0% { opacity: 1; transform: translate(-50%, -50%) rotate(var(--r)) translateY(0) scale(0.6); }
  100% { opacity: 0; transform: translate(-50%, -50%) rotate(var(--r)) translateY(-120px) scale(1); }
}
.done-title { font-family: var(--font-display); font-size: 20px; font-weight: 700; letter-spacing: -0.02em; }
.done-text { font-size: 14.5px; color: var(--color-text-secondary); }
.done-actions { display: flex; flex-direction: column; gap: 8px; width: 100%; margin-top: 14.5px; }

.error-banner { margin-top: 4px; }
</style>
