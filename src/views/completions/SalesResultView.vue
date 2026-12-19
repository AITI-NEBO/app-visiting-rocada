<template>
  <div class="sales-result">
    <!-- Step 1: проверка доступа к геолокации -->
    <GeoAccessStep v-if="step === 1" :point-lat="visitPoint.lat" :point-lng="visitPoint.lng" @ready="step = 2" />

    <!-- Step 2: Result -->
    <div v-if="step === 2" class="step-content animate-fade-in-up">
      <div class="block">
        <h3 class="block-title"><span class="material-symbols-rounded">flag</span>Итог визита <span class="req">*</span></h3>

        <div v-if="loadingStatuses" class="loading-hint">
          <span class="material-symbols-rounded spin">progress_activity</span> Загрузка…
        </div>

        <div v-else-if="!statuses.length" class="banner banner-warn">
          <span class="material-symbols-rounded">warning</span>
          Статусы завершения не настроены. Обратитесь к администратору.
        </div>

        <div v-else class="result-options">
          <button
            v-for="st in statuses"
            :key="st.id"
            class="result-option"
            :class="{ selected: selectedId === st.id, 'is-success-status': st.is_successful }"
            :style="{ '--st': st.color }"
            @click="selectedId = st.id"
          >
            <span class="result-ring"></span>
            <span class="result-option-label">{{ st.name }}</span>
            <span v-if="st.is_successful" class="success-badge" title="После сохранения откроется инфоповод">
              <span class="material-symbols-rounded">playlist_add_check</span>инфоповод
            </span>
          </button>
        </div>

        <!-- Подсказка если выбран успешный статус -->
        <div v-if="selectedIsSuccessful" class="success-hint animate-fade-in-up">
          <span class="material-symbols-rounded">info</span>
          После сохранения откроется форма заполнения инфоповодов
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

      <!-- Comment -->
      <div class="block">
        <h3 class="block-title"><span class="material-symbols-rounded">edit_note</span>Комментарий <span class="opt">необязательно</span></h3>
        <textarea v-model="comment" class="textarea note-textarea" rows="3" placeholder="Комментарий в таймлайн сделки"></textarea>
      </div>

      <p v-if="saveHint" class="save-hint">{{ saveHint }}</p>

      <button class="btn btn-ink btn-block primary-btn" :disabled="!canSave || submitting" @click="submit">
        <span v-if="submitting" class="material-symbols-rounded spin">progress_activity</span>
        <span v-else class="material-symbols-rounded">check</span>
        {{ savingStage === 'geo' ? 'Определяем местоположение…' : submitting ? 'Сохранение…' : 'Сохранить итог' }}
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
        <p class="done-text">Итог сохранён в CRM.</p>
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

    <!-- Error -->
    <div v-if="errorMsg" class="error-banner">
      <span class="material-symbols-rounded">error</span>
      <span>{{ errorMsg }}</span>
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

const router      = useRouter()
const api         = useApi()
const { currentDirection } = useDirections()
const { findVisit, loadVisits, submitResult } = useVisits()

// Точка визита — синяя метка на карте шага геолокации
const visitPoint = computed(() => {
  const v = findVisit(props.visitId)
  const lat = parseFloat(v?.lat ?? v?.geoLat)
  const lng = parseFloat(v?.lng ?? v?.geoLng)
  return Number.isFinite(lat) && Number.isFinite(lng) ? { lat, lng } : { lat: null, lng: null }
})

const step          = ref(1)
// Индикатор шагов в VisitResultView
const resultStep = inject('resultStep', null)
watch(step, v => { if (resultStep) resultStep.value = v }, { immediate: true })

const statuses      = ref([])
const loadingStatuses = ref(true)
const selectedId    = ref(null)
const comment       = ref('')
const entrancePhoto = ref(null)
const submitting    = ref(false)
const savingStage   = ref('') // 'geo' | 'save'
const errorMsg      = ref('')

// Настройки фото из направления (по умолчанию: обязательно, камера и галерея)
// Обязательность фото: есть итоги — по выбранному итогу (пока итог не выбран — null, «ещё неизвестно»),
// итогов нет — общая галочка направления
const photoRequired = computed(() => {
  if (statuses.value.length) {
    const st = statuses.value.find(s => s.id === selectedId.value)
    return st ? !!st.photo_required : null
  }
  return currentDirection.value?.photo_required !== false
})
const allowCamera   = computed(() => currentDirection.value?.photo_allow_camera !== false)
const allowGallery  = computed(() => currentDirection.value?.photo_allow_gallery !== false)

const canSave = computed(() => !!selectedId.value && (!photoRequired.value || !!entrancePhoto.value))

// Что ещё нужно, чтобы кнопка сохранения стала активной
const saveHint = computed(() => {
  const missing = []
  if (!selectedId.value) missing.push('выберите итог визита вверху экрана')
  if (photoRequired.value && !entrancePhoto.value) missing.push('добавьте фото входной группы')
  return missing.length ? 'Чтобы сохранить: ' + missing.join(' и ') + '.' : ''
})

// Вычисляем — выбранный статус успешный?
const selectedIsSuccessful = computed(() => {
  if (!selectedId.value) return false
  const st = statuses.value.find(s => s.id === selectedId.value)
  return !!(st?.is_successful || st?.is_successful === true
    || (st?.name || '').toLowerCase().includes('успеш')
    || (st?.name || '').toLowerCase().includes('состоялся'))
})

// Загружаем статусы из конфига направления
onMounted(async () => {
  try {
    const dir = currentDirection.value
    if (dir?.result_statuses?.length) {
      statuses.value = dir.result_statuses
    } else {
      // fallback: запрос конфига
      const cfg = await api.apiGet('api/config')
      const dirCfg = (cfg.directions || []).find(d => d.id === dir?.id)
      statuses.value = dirCfg?.result_statuses || []
    }
  } catch (e) {
    console.error('[SalesResultView] load statuses error:', e)
  } finally {
    loadingStatuses.value = false
  }
})

async function submit() {
  if (!canSave.value) return
  submitting.value = true
  errorMsg.value   = ''
  try {
    // 1. Местоположение и время — в момент сохранения итога
    savingStage.value = 'geo'
    const loc = await getSaveLocation()

    // 2. Результат + геолокация + фото входной группы
    savingStage.value = 'save'
    await submitResult(props.visitId, {
      status_id:  selectedId.value,
      comment:    comment.value,
      direction:  currentDirection.value?.id,
      lat:        loc.ok ? loc.lat : null,
      lng:        loc.ok ? loc.lng : null,
      accuracy:   loc.ok ? Math.round(loc.accuracy) : null,
      geo_error:  loc.ok ? null : loc.error,
    }, entrancePhoto.value)
    // 3. Обновляем список визитов в фоне (без ожидания)
    loadVisits(true).catch(() => {})

    if (selectedIsSuccessful.value) {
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
