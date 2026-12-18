<template>
  <transition name="push-slide">
    <div v-if="show" class="push-prompt">
      <button class="push-close" @click="later" aria-label="Закрыть">
        <span class="material-symbols-rounded">close</span>
      </button>
      <div class="push-content">
        <span class="material-symbols-rounded push-icon">notifications_active</span>
        <div>
          <h3 class="push-title">Включить уведомления?</h3>
          <p class="push-desc">Новые визиты и напоминания из Битрикс24 придут, даже когда приложение закрыто</p>
        </div>
      </div>
      <button class="push-btn" @click="enable">Включить</button>
    </div>
  </transition>
</template>

<script setup>
// Одноразовое приглашение включить push после входа. Потом — только в «Профиле».
import { ref, onMounted } from 'vue'
import { shouldAskPush, markPushAsked, enablePush } from '../composables/usePush'

const show = ref(false)

// Не поверх приглашения установить приложение: ждём, пока его закроют
function tryShow(attempt = 0) {
  if (!shouldAskPush()) return
  if (document.querySelector('.install-prompt')) {
    if (attempt < 60) setTimeout(() => tryShow(attempt + 1), 5000)
    return
  }
  show.value = true
}

onMounted(() => {
  if (shouldAskPush()) setTimeout(tryShow, 4000)
})

function enable() {
  show.value = false
  enablePush()
}

function later() {
  show.value = false
  markPushAsked()
}
</script>

<style scoped>
.push-prompt {
  position: fixed;
  bottom: calc(var(--bottom-nav-height) + var(--safe-area-bottom) + var(--space-base));
  left: var(--space-base);
  right: var(--space-base);
  max-width: 420px;
  margin: 0 auto;
  padding: var(--space-lg);
  border-radius: var(--radius-xl);
  background: var(--color-bg-card);
  border: 1px solid var(--color-border-light);
  box-shadow: var(--shadow-xl);
  z-index: var(--z-modal);
  display: flex;
  flex-direction: column;
  gap: var(--space-base);
}

@media (min-width: 768px) {
  .push-prompt { bottom: var(--space-xl); left: auto; right: var(--space-xl); max-width: 360px; }
}

.push-close {
  position: absolute;
  top: var(--space-sm);
  right: var(--space-sm);
  width: 32px;
  height: 32px;
  border-radius: var(--radius-full);
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--color-text-tertiary);
}

.push-content { display: flex; align-items: center; gap: var(--space-base); padding-right: 24px; }
.push-icon { font-size: 36px; color: var(--color-accent); flex-shrink: 0; }

.push-title {
  font-size: var(--font-size-md);
  font-weight: var(--font-weight-bold);
  color: var(--color-text-primary);
  margin-bottom: 2px;
}

.push-desc {
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
  line-height: var(--line-height-normal);
}

.push-btn {
  width: 100%;
  height: 44px;
  border-radius: var(--radius-md);
  background: linear-gradient(135deg, var(--color-accent), var(--color-primary));
  color: white;
  font-size: var(--font-size-base);
  font-weight: var(--font-weight-semibold);
}

.push-btn:active { transform: scale(0.97); }

.push-slide-enter-active { transition: opacity .3s, transform .3s; }
.push-slide-leave-active { transition: opacity .2s, transform .2s; }
.push-slide-enter-from, .push-slide-leave-to { opacity: 0; transform: translateY(40px); }
</style>
