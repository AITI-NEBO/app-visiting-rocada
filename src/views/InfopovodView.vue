<template>
  <div class="page infopovod-page">
    <AppHeader title="Инфоповоды" :showBack="false" />

    <div class="page-content">
      <div v-if="loading" class="info-loading">
        <div class="skeleton" style="height: 90px; border-radius: 26px"></div>
        <div class="skeleton" style="height: 260px; border-radius: 26px"></div>
      </div>

      <div v-else-if="errorMsg" class="banner banner-error">
        <span class="material-symbols-rounded">error</span>
        <span>{{ errorMsg }}</span>
      </div>

      <div v-else-if="!items.length" class="empty-state animate-fade-in-up">
        <div class="empty-art"><span class="material-symbols-rounded">lightbulb</span></div>
        <p class="empty-title">Инфоповоды не найдены</p>
        <p class="empty-text">Для данной сделки нет доступных инфоповодов.</p>
        <button class="btn btn-ink btn-sm" style="margin-top: 8px" @click="finish">На главную</button>
      </div>

      <div v-else class="infopovod-container">
        <!-- Progress -->
        <section class="info-hero hero-card animate-fade-in-up">
          <span class="ih-eyebrow">Обратная связь клиента</span>
          <p class="ih-title display">Расскажите, как клиент отнёсся к инфоповодам</p>
          <div class="ih-progress">
            <div class="ih-bar"><span :style="{ width: (filledCount / items.length * 100) + '%' }"></span></div>
            <span class="ih-count num">{{ filledCount }}/{{ items.length }}</span>
          </div>
        </section>

        <form @submit.prevent="submitForm" class="povod-form">
          <div
            v-for="(item, idx) in items"
            :key="item.id"
            class="povod-card animate-fade-in-up"
            :class="{ filled: formData[item.id]?.status_id && formData[item.id].status_id !== '0' }"
            :style="{ animationDelay: (idx * 60 + 80) + 'ms' }"
          >
            <div class="povod-head">
              <span class="povod-idx num">{{ idx + 1 }}</span>
              <h3 class="povod-name">{{ item.name }}</h3>
              <span class="material-symbols-rounded povod-done fill">check_circle</span>
            </div>

            <div v-if="item.products?.length" class="povod-products">
              <span v-for="p in item.products" :key="p.xml_id" class="prod-chip">
                <span class="material-symbols-rounded">package_2</span>{{ p.name }}
              </span>
            </div>

            <div class="field">
              <label class="field-label">Реакция клиента <span class="req">*</span></label>
              <div class="status-groups">
                <template v-for="grp in statusGroups" :key="grp.key">
                  <div v-if="item.statuses[grp.key] && item.statuses[grp.key].length" class="status-group" :class="'g-' + grp.key">
                    <span class="sg-label"><span class="material-symbols-rounded">{{ grp.icon }}</span>{{ grp.label }}</span>
                    <div class="sg-options">
                      <button
                        v-for="st in item.statuses[grp.key]"
                        :key="st.id"
                        type="button"
                        class="st-btn"
                        :class="{ selected: formData[item.id].status_id == st.id }"
                        @click="formData[item.id].status_id = st.id"
                      >
                        {{ st.name }}
                        <span v-if="st.is_comment_required" class="st-req" title="Обязателен комментарий">комментарий</span>
                      </button>
                    </div>
                  </div>
                </template>
              </div>
            </div>

            <div class="field">
              <label class="field-label">
                Комментарий
                <span v-if="isCommentRequired(item.id)" class="req">*</span>
                <span v-else class="hint">важна любая обратная связь</span>
              </label>
              <textarea
                class="textarea form-textarea"
                rows="3"
                v-model="formData[item.id].comment"
                :placeholder="commentPlaceholder(item.id)"
                :required="isCommentRequired(item.id)"
              ></textarea>
            </div>

            <!-- Динамические поля выбранного статуса завершения -->
            <transition name="fade">
              <div v-if="statusFields(item.id)" class="dyn-fields">
                <div v-if="statusFields(item.id).add_date" class="field">
                  <label class="field-label"><span class="material-symbols-rounded">event</span>Дата следующей коммуникации</label>
                  <input type="date" class="input form-input" v-model="formData[item.id].next_comm_date" />
                </div>

                <div v-if="statusFields(item.id).fio" class="field">
                  <label class="field-label"><span class="material-symbols-rounded">badge</span>ФИО <span class="req">*</span></label>
                  <input type="text" class="input form-input" v-model="formData[item.id].fio" required />
                </div>

                <div v-if="statusFields(item.id).phone" class="field">
                  <label class="field-label"><span class="material-symbols-rounded">call</span>Номер телефона <span class="req">*</span></label>
                  <input type="tel" class="input form-input" v-model="formData[item.id].phone" required />
                </div>

                <div v-if="statusFields(item.id).payment_type" class="field">
                  <label class="field-label"><span class="material-symbols-rounded">credit_card</span>Форма оплаты</label>
                  <div v-if="paymentTypes.length" class="pay-chips">
                    <button
                      v-for="pt in paymentTypes"
                      :key="pt.id"
                      type="button"
                      class="chip"
                      :class="{ active: formData[item.id].payment_type === pt.id }"
                      @click="formData[item.id].payment_type = formData[item.id].payment_type === pt.id ? '' : pt.id"
                    >{{ pt.name }}</button>
                  </div>
                  <input v-else type="text" class="input form-input" v-model="formData[item.id].payment_type" />
                </div>

                <div v-if="statusFields(item.id).launch_bp && item.products && item.products.length" class="field">
                  <label class="field-label"><span class="material-symbols-rounded">package_2</span>Продукт</label>
                  <select class="select form-select" v-model="formData[item.id].product">
                    <option value="">Выберите продукт (опц.)</option>
                    <option v-for="p in item.products" :key="p.xml_id" :value="p.xml_id">{{ p.name }}</option>
                  </select>
                </div>
              </div>
            </transition>
          </div>

          <!-- Голосовой ввод — в разработке -->
          <div class="voice-card">
            <span class="tile tile-slate"><span class="material-symbols-rounded">mic</span></span>
            <div class="voice-text">
              <p class="voice-title">Голосовой ввод <span class="dev-badge">скоро</span></p>
              <p class="voice-desc">Продиктуйте итоги — AI сам заполнит поля.</p>
            </div>
          </div>

          <div class="form-actions">
            <button type="submit" class="btn btn-lime btn-block submit-btn" :disabled="submitting">
              <span v-if="submitting" class="material-symbols-rounded spin">progress_activity</span>
              <span v-else class="material-symbols-rounded">send</span>
              {{ submitting ? 'Сохранение…' : 'Отправить результаты' }}
            </button>

            <button type="button" class="btn btn-ghost btn-block no-result-btn" :disabled="submitting" @click="finish">
              <span class="material-symbols-rounded">block</span>
              Без результата
            </button>
          </div>
        </form>
      </div>
    </div>

    <transition name="toast">
      <div class="toast" v-if="toastMsg">
        <span class="material-symbols-rounded">info</span>
        {{ toastMsg }}
      </div>
    </transition>
  </div>
</template>


<script setup>
import { ref, reactive, computed, onMounted, onUnmounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useVisits } from '../composables/useVisits'
import AppHeader from '../components/AppHeader.vue'

const route = useRoute()
const router = useRouter()
const { fetchInfopovods, submitInfopovods } = useVisits()

const visitId = route.params.id
const loading = ref(true)
const items = ref([])
const errorMsg = ref('')
const toastMsg = ref('')

const formData = reactive({})

// Voice Recording state
const isRecording = ref(false)
const isProcessingAudio = ref(false)
const recordSeconds = ref(0)
let mediaRecorder = null
let audioChunks = []
let timerInterval = null

function formatTime(sec) {
  const m = Math.floor(sec / 60).toString().padStart(2, '0')
  const s = (sec % 60).toString().padStart(2, '0')
  return `${m}:${s}`
}

function showToast(msg) {
  toastMsg.value = msg
  setTimeout(() => { toastMsg.value = '' }, 3000)
}

// Варианты «Формы оплаты» из настроек модуля
const paymentTypes = ref([])

// Группы статусов — кнопками вместо выпадающего списка
const statusGroups = [
  { key: 'success', label: 'Положительно', icon: 'thumb_up' },
  { key: 'potential', label: 'Потенциал', icon: 'schedule' },
  { key: 'error', label: 'Отрицательно', icon: 'thumb_down' },
]

// Сколько инфоповодов уже со статусом
const filledCount = computed(() =>
  items.value.filter(i => formData[i.id] && formData[i.id].status_id && formData[i.id].status_id !== '0').length
)

onMounted(async () => {
  try {
    const res = await fetchInfopovods(visitId)
    items.value = res.items || []
    // Бэкенд отдаёт [{id, name}] (в HL уходит id — ID значения списка);
    // на всякий случай поддерживаем и старый формат простых строк
    paymentTypes.value = (res.payment_types || []).map(pt =>
      (pt && typeof pt === 'object') ? pt : { id: String(pt), name: String(pt) }
    )

    // Initialize form data
    items.value.forEach(item => {
      formData[item.id] = {
        status_id: '0',
        comment: '',
        next_comm_date: '',
        fio: '',
        phone: '',
        payment_type: '',
        product: ''
      }
    })
  } catch (err) {
    console.error('[Infopovod] load error:', err)
    errorMsg.value = 'Ошибка загрузки инфоповодов'
  } finally {
    loading.value = false
  }
})

onUnmounted(() => {
  if (timerInterval) clearInterval(timerInterval)
  if (mediaRecorder && mediaRecorder.state === 'recording') {
    mediaRecorder.stop()
  }
})

// Выбранный статус завершения для инфоповода
function selectedStatus(itemId) {
  const stId = formData[itemId]?.status_id
  if (!stId || stId === '0') return null

  const item = items.value.find(i => i.id == itemId)
  if (!item) return null

  const allSt = [
    ...(item.statuses.success || []),
    ...(item.statuses.error || []),
    ...(item.statuses.potential || []),
  ]
  return allSt.find(s => s.id == stId) || null
}

function isCommentRequired(itemId) {
  return selectedStatus(itemId)?.is_comment_required || false
}

// Конфиг динамических полей статуса (флаги ADD_DATE / FIO / PHONE / PAYMENT_TYPE / LAUNCH_BP)
function statusFields(itemId) {
  return selectedStatus(itemId)?.fields || null
}

// Плейсхолдер комментария из свойства PLACEHOLDER_TEXT статуса
function commentPlaceholder(itemId) {
  return selectedStatus(itemId)?.placeholder || 'Нам важна любая обратная связь'
}

// -- Voice Recording --

async function startRecording() {
  try {
    const stream = await navigator.mediaDevices.getUserMedia({ audio: true })
    mediaRecorder = new MediaRecorder(stream)
    audioChunks = []
    
    mediaRecorder.addEventListener('dataavailable', e => audioChunks.push(e.data))
    mediaRecorder.addEventListener('stop', () => {
      stream.getTracks().forEach(track => track.stop())
      if (audioChunks.length > 0) {
        processAudio(new Blob(audioChunks, { type: 'audio/webm' }))
      }
    })
    
    mediaRecorder.start()
    isRecording.value = true
    recordSeconds.value = 0
    timerInterval = setInterval(() => recordSeconds.value++, 1000)
  } catch (err) {
    showToast('Нет доступа к микрофону: ' + err.message)
  }
}

function stopRecording() {
  if (mediaRecorder && mediaRecorder.state === 'recording') {
    mediaRecorder.stop()
  }
  isRecording.value = false
  clearInterval(timerInterval)
}

function cancelRecording() {
  if (mediaRecorder && mediaRecorder.state === 'recording') {
    mediaRecorder.stop()
  }
  audioChunks = []
  isRecording.value = false
  clearInterval(timerInterval)
}

function getFormStructure() {
  return {
    infopovody: items.value.map(item => ({
      id: item.id.toString(),
      name: item.name,
      statuses: [...item.statuses.success, ...item.statuses.error, ...item.statuses.potential].map(s => ({
        id: s.id.toString(),
        name: s.name
      })),
      products: item.products ? item.products.map(p => ({
        id: p.xml_id,
        name: p.name
      })) : []
    }))
  }
}

async function processAudio(blob) {
  isProcessingAudio.value = true
  try {
    const fd = new FormData()
    fd.append('audio', blob, 'recording.webm')
    fd.append('form_structure', JSON.stringify(getFormStructure()))
    
    const res = await fetch('https://proxytestitnebo.fly.dev/process-audio', {
      method: 'POST',
      body: fd
    })
    
    const data = await res.json()
    if (res.ok && data && data.success) {
      applyAiResult(data.result)
      showToast('Поля успешно заполнены голосом!')
    } else {
      throw new Error(data.error || data.message || 'Ошибка обработки AI')
    }
  } catch (e) {
    console.error('[Infopovod] audio process error', e)
    showToast(e.message)
  } finally {
    isProcessingAudio.value = false
  }
}

function applyAiResult(aiData) {
  if (!aiData || typeof aiData !== 'object') return
  
  for (const [id, povodData] of Object.entries(aiData)) {
    if (!formData[id]) continue
    
    let stVal = null
    let commentVal = null
    
    for (const key in povodData) {
      if (key.includes('status') && povodData[key].value) {
        stVal = povodData[key].value
      }
      if (key.includes('comment') && povodData[key].value) {
        commentVal = povodData[key].value
      }
    }
    
    if (stVal) formData[id].status_id = stVal
    if (commentVal) formData[id].comment = commentVal
  }
}

// -- Form Submit --

const submitting = ref(false)

async function submitForm() {
  // Validate
  for (const id in formData) {
    if (formData[id].status_id === '0') {
      showToast('Пожалуйста, выберите статус для всех инфоповодов.')
      return
    }

    const item = items.value.find(i => i.id == id)
    const name = item?.name || id
    const fields = statusFields(id)

    if (isCommentRequired(id) && !formData[id].comment.trim()) {
      showToast(`«${name}»: комментарий обязателен.`)
      return
    }
    if (fields?.fio && !formData[id].fio.trim()) {
      showToast(`«${name}»: заполните поле «ФИО».`)
      return
    }
    if (fields?.phone && !formData[id].phone.trim()) {
      showToast(`«${name}»: заполните поле «Номер телефона».`)
      return
    }
  }

  submitting.value = true
  try {
    const payloadItems = []
    for (const id in formData) {
      payloadItems.push({
        id: id,
        ...formData[id]
      })
    }

    await submitInfopovods(visitId, payloadItems)

    router.replace('/')
  } catch (e) {
    console.error(e)
    showToast('Ошибка при сохранении: ' + e.message)
  } finally {
    submitting.value = false
  }
}

// «Без результата» / выход без сохранения — переход на «Главную»
function finish() {
  router.replace('/')
}
</script>

<style scoped>
.info-loading { display: flex; flex-direction: column; gap: 11px; }
.infopovod-container { display: flex; flex-direction: column; gap: 13px; }

.info-hero { padding: 16px; }
.ih-eyebrow { font-size: 11px; font-weight: 600; letter-spacing: 0.08em; text-transform: uppercase; color: rgba(255, 255, 255, 0.5); }
.ih-title { font-size: 17.5px; line-height: 1.25; font-weight: 600; margin-top: 8px; color: #fff; }
.ih-progress { display: flex; align-items: center; gap: 9.5px; margin-top: 13px; }
.ih-bar { flex: 1; height: 8px; border-radius: 4px; background: rgba(255, 255, 255, 0.1); overflow: hidden; }
.ih-bar span { display: block; height: 100%; background: var(--lime); border-radius: 4px; transition: width 600ms var(--ease-out); }
.ih-count { font-size: 14.5px; font-weight: 600; color: var(--lime); }

.povod-form { display: flex; flex-direction: column; gap: 11px; }
.povod-card {
  display: flex;
  flex-direction: column;
  gap: 13px;
  padding: 14.5px;
  border-radius: var(--radius-xl);
  background: var(--color-bg-card);
  border: 2px solid var(--color-border);
  box-shadow: var(--shadow-sm);
  transition: border-color 300ms;
}
.povod-card.filled { border-color: var(--lime-strong); }
.povod-head { display: flex; align-items: flex-start; gap: 9.5px; }
.povod-idx {
  width: 28px; height: 28px; border-radius: 11px; flex-shrink: 0;
  display: flex; align-items: center; justify-content: center;
  background: var(--ink); color: var(--on-ink); font-size: 13.5px; font-weight: 700;
}
.povod-name { flex: 1; font-size: 14.5px; font-weight: 700; line-height: 1.3; padding-top: 4px; }
.povod-done { color: var(--lime-text); font-size: 22px; opacity: 0; transform: scale(0.4); transition: all 400ms var(--ease-spring); }
.povod-card.filled .povod-done { opacity: 1; transform: scale(1); }

.povod-products { display: flex; flex-wrap: wrap; gap: 6px; margin-top: -6px; }
.prod-chip { display: inline-flex; align-items: center; gap: 4px; font-size: 12px; font-weight: 500; padding: 5px 8px; border-radius: 999px; background: var(--peach-soft); color: var(--peach); }
.prod-chip .material-symbols-rounded { font-size: 14.5px; }

.field-label .hint { font-weight: 500; color: var(--color-text-tertiary); font-size: 12px; }
.field-label .material-symbols-rounded { font-size: 16.5px; }

.status-groups { display: flex; flex-direction: column; gap: 9.5px; }
.status-group { --g: var(--slate); --gs: var(--slate-soft); }
.g-success { --g: var(--mint); --gs: var(--mint-soft); }
.g-potential { --g: var(--peach); --gs: var(--peach-soft); }
.g-error { --g: var(--rose); --gs: var(--rose-soft); }
.sg-label { display: inline-flex; align-items: center; gap: 4px; font-size: 11px; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; color: var(--g); margin-bottom: 6px; }
.sg-label .material-symbols-rounded { font-size: 14.5px; }
.sg-options { display: flex; flex-wrap: wrap; gap: 6px; }
.st-btn {
  display: inline-flex; align-items: center; gap: 6px;
  min-height: 37px; padding: 8px 11px;
  border-radius: 12px;
  background: var(--color-bg-primary);
  border: 2px solid transparent;
  font-size: 13.5px; font-weight: 600; color: var(--color-text-primary);
  text-align: left;
  transition: all 220ms var(--ease-out);
}
.st-btn:active { transform: scale(0.97); }
.st-btn.selected { background: var(--gs); border-color: var(--g); color: var(--g); }
.st-req { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; opacity: 0.6; }

.dyn-fields { display: flex; flex-direction: column; gap: 11px; padding: 11px; border-radius: 15.5px; background: var(--color-bg-primary); }
.dyn-fields .input, .dyn-fields .select { background: var(--color-bg-card); }
.pay-chips { display: flex; flex-wrap: wrap; gap: 6px; }

.voice-card { display: flex; align-items: center; gap: 9.5px; padding: 11px 13px; border-radius: 17px; border: 1.5px dashed var(--color-border-light); opacity: 0.8; }
.voice-text { flex: 1; }
.voice-title { font-size: 13.5px; font-weight: 700; display: flex; align-items: center; gap: 8px; }
.voice-desc { font-size: 12.5px; color: var(--color-text-tertiary); }
.dev-badge { font-size: 10px; font-weight: 700; text-transform: uppercase; padding: 3px 7px; border-radius: 999px; background: var(--lilac-soft); color: var(--lilac); }

.form-actions { display: flex; flex-direction: column; gap: 6px; margin-top: 4px; }
</style>
