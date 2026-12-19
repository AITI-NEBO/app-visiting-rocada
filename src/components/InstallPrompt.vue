<template>
  <transition name="install-slide">
    <div v-if="showPrompt" class="install-prompt">
      <img src="/logo.jpeg" alt="RocadaMed" class="install-logo" />
      <div class="install-text">
        <h3 class="install-title">Установите приложение</h3>
        <p class="install-desc">Визиты — в один тап с главного экрана</p>
      </div>
      <button class="install-btn" @click="install">Установить</button>
      <button class="install-close" @click="dismiss" aria-label="Закрыть">
        <span class="material-symbols-rounded">close</span>
      </button>
    </div>
  </transition>
</template>


<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue'

const showPrompt = ref(false)
let deferredPrompt = null

function handleBeforeInstall(e) {
  e.preventDefault()
  deferredPrompt = e

  const dismissed = localStorage.getItem('rocadamed_install_dismissed')
  const isStandalone = window.matchMedia('(display-mode: standalone)').matches
    || window.navigator.standalone

  if (!dismissed && !isStandalone) {
    setTimeout(() => {
      showPrompt.value = true
    }, 3000)
  }
}

async function install() {
  if (!deferredPrompt) return
  deferredPrompt.prompt()
  const { outcome } = await deferredPrompt.userChoice
  if (outcome === 'accepted') {
    showPrompt.value = false
  }
  deferredPrompt = null
}

function dismiss() {
  showPrompt.value = false
  localStorage.setItem('rocadamed_install_dismissed', 'true')
}

onMounted(() => {
  window.addEventListener('beforeinstallprompt', handleBeforeInstall)
})

onBeforeUnmount(() => {
  window.removeEventListener('beforeinstallprompt', handleBeforeInstall)
})
</script>

<style scoped>
.install-prompt {
  position: fixed;
  left: 12px; right: 12px;
  bottom: calc(var(--bottom-nav-height) + 14px + env(safe-area-inset-bottom));
  z-index: var(--z-toast);
  display: flex; align-items: center; gap: 9.5px;
  padding: 9.5px 8px 9.5px 9.5px;
  border-radius: 10px;
  background: #1E1E1E; color: #fff;
  box-shadow: 0 20px 50px rgba(0, 0, 0, 0.3);
  max-width: 520px; margin: 0 auto;
}
@media (min-width: 1024px) { .install-prompt { bottom: 24px; left: calc(var(--sidebar-width) + 24px); } }
.install-logo { width: 40.5px; height: 40.5px; border-radius: 6px; object-fit: cover; flex-shrink: 0; box-shadow: 0 0 0 3px #F50000; }
.install-text { flex: 1; min-width: 0; }
.install-title { font: 700 15px var(--font-family); }
.install-desc { font-size: 12.5px; color: rgba(255, 255, 255, 0.6); margin-top: 2px; line-height: 1.35; }
.install-btn {
  flex-shrink: 0; border: 0; cursor: pointer;
  background: #F50000; color: var(--on-lime);
  font: 700 14px var(--font-family);
  height: 35px; padding: 0 13px; border-radius: 14px;
  transition: transform 0.15s ease;
}
.install-btn:active { transform: scale(0.95); }
.install-close {
  flex-shrink: 0; width: 28px; height: 28px; border-radius: 50%; border: 0; cursor: pointer;
  display: grid; place-items: center;
  background: rgba(255, 255, 255, 0.08); color: rgba(255, 255, 255, 0.7);
}
.install-close .material-symbols-rounded { font-size: 16.5px; }
.install-slide-enter-active { transition: all 0.5s cubic-bezier(.34, 1.56, .64, 1); }
.install-slide-leave-active { transition: all 0.25s ease; }
.install-slide-enter-from, .install-slide-leave-to { opacity: 0; transform: translateY(30px) scale(0.96); }
</style>
