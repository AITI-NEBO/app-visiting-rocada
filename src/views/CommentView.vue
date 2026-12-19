<template>
  <div class="page comment-page">
    <AppHeader title="Комментарий" :showBack="true" />

    <div class="page-content">
      <!-- Deal info -->
      <router-link :to="`/visits/${$route.params.id}`" class="deal-chip animate-fade-in-up">
        <span class="tile tile-lilac"><span class="material-symbols-rounded">event_note</span></span>
        <span class="deal-chip-text">
          <span class="eyebrow">Визит</span>
          <span class="deal-chip-title">{{ visitName || `Сделка #${$route.params.id}` }}</span>
        </span>
        <span class="material-symbols-rounded" style="color: var(--color-text-tertiary)">chevron_right</span>
      </router-link>

      <!-- Composer -->
      <section class="composer animate-fade-in-up" style="animation-delay: 60ms" :class="{ focused: isFocused, sent: isSent }">
        <textarea
          v-model="commentText"
          placeholder="Что важно зафиксировать по визиту? Комментарий попадёт в таймлайн сделки"
          rows="5"
          maxlength="500"
          @focus="isFocused = true"
          @blur="isFocused = false"
          :disabled="isSent"
        ></textarea>
        <div class="composer-foot">
          <span class="char-count" :class="{ warn: commentText.length > 400 }">{{ commentText.length }}/500</span>
          <button
            v-if="!isSent"
            class="btn btn-ink btn-sm send-btn"
            :disabled="!commentText.trim() || isSending"
            @click="sendComment"
          >
            <LogoSpinner v-if="isSending" size="small" />
            <span v-else class="material-symbols-rounded">send</span>
            {{ isSending ? 'Отправка…' : 'Отправить' }}
          </button>
        </div>
      </section>

      <!-- Error -->
      <div v-if="errorMsg" class="banner banner-error">
        <span class="material-symbols-rounded">error</span>
        <span>{{ errorMsg }}</span>
      </div>

      <!-- Success -->
      <div v-if="isSent" class="success-card animate-scale-in">
        <span class="success-icon"><span class="material-symbols-rounded">check</span></span>
        <div>
          <p class="success-title">Комментарий добавлен</p>
          <p class="success-text">Он уже в таймлайне сделки</p>
        </div>
      </div>
      <div v-if="isSent" class="after-actions">
        <router-link :to="`/visits/${$route.params.id}`" class="btn btn-ink btn-block">
          <span class="material-symbols-rounded">arrow_back</span>
          Назад к визиту
        </router-link>
        <button class="btn btn-ghost btn-block" @click="writeAnother">Написать ещё</button>
      </div>

      <!-- History -->
      <section v-if="history.length" class="animate-fade-in-up" style="animation-delay: 120ms">
        <div class="section-head">
          <h3>Ранее</h3>
          <span class="count-badge">{{ history.length }}</span>
        </div>
        <ul class="history">
          <li v-for="c in history" :key="c.id" class="h-item">
            <span class="h-avatar">{{ initials(c.author_name) }}</span>
            <div class="h-bubble">
              <div class="h-meta">
                <span class="h-author">{{ c.author_name || 'Сотрудник' }}</span>
                <span class="h-date">{{ formatCreated(c.created_at) }}</span>
              </div>
              <p class="h-text">{{ c.text }}</p>
            </div>
          </li>
        </ul>
      </section>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import AppHeader from '../components/AppHeader.vue'
import LogoSpinner from '../components/LogoSpinner.vue'
import { useVisits } from '../composables/useVisits'
import { splitTitle, initials } from '../data/visitFormat'

const route = useRoute()
const { findVisit, loadVisits, addComment, loadComments } = useVisits()

const visit = ref(null)
const history = ref([])
const visitName = computed(() => visit.value ? splitTitle(visit.value.title).name : '')

onMounted(async () => {
  // Название визита — необязательное украшение; ошибки загрузки не должны ломать страницу
  try {
    await loadVisits()
    visit.value = findVisit(route.params.id)
  } catch (e) {
    console.warn('[CommentView] Could not load visit info:', e)
  }
  loadHistory()
})

// Прошлые комментарии сделки (GET api/visits/:id/comment) — тоже необязательно
async function loadHistory() {
  try {
    const data = await loadComments(route.params.id)
    history.value = Array.isArray(data) ? data : (data?.items || [])
  } catch (e) {
    console.warn('[CommentView] Could not load comments:', e)
  }
}

const commentText = ref('')
const isFocused = ref(false)
const isSending = ref(false)
const isSent = ref(false)
const errorMsg = ref('')

async function sendComment() {
  if (!commentText.value.trim()) return
  isSending.value = true
  errorMsg.value = ''
  try {
    await addComment(route.params.id, commentText.value.trim())
    isSent.value = true
    loadHistory()
  } catch (e) {
    console.error('[CommentView] Error sending comment:', e)
    errorMsg.value = 'Не удалось отправить комментарий: ' + e.message
  } finally {
    isSending.value = false
  }
}

function writeAnother() {
  commentText.value = ''
  isSent.value = false
}

function formatCreated(s) {
  if (!s) return ''
  const d = new Date(String(s).replace(' ', 'T'))
  if (isNaN(d)) return s
  return d.toLocaleString('ru-RU', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' })
}
</script>

<style scoped>
.deal-chip {
  display: flex;
  align-items: center;
  gap: 9.5px;
  padding: 9.5px 11px;
  border-radius: var(--radius-xl);
  background: var(--color-bg-card);
  border: 1px solid var(--color-border);
  box-shadow: var(--shadow-sm);
  text-decoration: none;
  color: var(--color-text-primary);
}
.deal-chip-text { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px; }
.deal-chip-title { font-size: 14.5px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

.composer {
  border-radius: var(--radius-xl);
  background: var(--color-bg-card);
  border: 2px solid var(--color-border);
  box-shadow: var(--shadow-sm);
  padding: 13px 13px 9.5px;
  transition: border-color var(--transition-base), box-shadow var(--transition-base);
}
.composer.focused { border-color: var(--ink); box-shadow: 0 0 0 5px rgba(201, 242, 77, 0.45); }
.composer.sent { opacity: 0.7; }
.composer textarea {
  width: 100%;
  min-height: 114.5px;
  resize: none;
  background: transparent;
  font-size: 14.5px;
  line-height: 1.55;
}
.composer textarea::placeholder { color: var(--color-text-tertiary); }
.composer-foot { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding-top: 8px; border-top: 1px solid var(--color-border); }
.char-count { font-size: 12px; font-weight: 600; color: var(--color-text-tertiary); font-variant-numeric: tabular-nums; }
.char-count.warn { color: var(--peach); }
.send-btn { --btn-h: 38.5px; }

.success-card {
  display: flex;
  align-items: center;
  gap: 11px;
  padding: 13px;
  border-radius: var(--radius-xl);
  background: var(--lime);
  color: #131417;
}
.success-icon { width: 38.5px; height: 38.5px; border-radius: 12px; background: #131417; color: var(--lime); display: flex; align-items: center; justify-content: center; animation: successBounce 600ms var(--ease-spring) both; }
.success-title { font-weight: 700; font-size: 14.5px; }
.success-text { font-size: 13px; opacity: 0.7; }
.after-actions { display: flex; flex-direction: column; gap: 6px; margin-top: -8px; }

.history { display: flex; flex-direction: column; gap: 9.5px; }
.h-item { display: flex; gap: 8px; align-items: flex-start; }
.h-avatar {
  width: 31.5px; height: 31.5px; border-radius: 10.5px; flex-shrink: 0;
  background: var(--sky-soft); color: var(--sky);
  font-family: var(--font-display); font-size: 11px; font-weight: 700;
  display: flex; align-items: center; justify-content: center;
}
.h-bubble { flex: 1; min-width: 0; padding: 9.5px 11px; border-radius: 6px 17px 17px 17px; background: var(--color-bg-card); border: 1px solid var(--color-border); }
.h-meta { display: flex; justify-content: space-between; gap: 8px; margin-bottom: 4px; }
.h-author { font-size: 13px; font-weight: 700; }
.h-date { font-size: 12px; color: var(--color-text-tertiary); white-space: nowrap; }
.h-text { font-size: 13.5px; line-height: 1.5; color: var(--color-text-primary); word-break: break-word; white-space: pre-line; }
</style>
