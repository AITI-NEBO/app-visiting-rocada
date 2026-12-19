<template>
  <header class="app-header" :class="{ scrolled, 'is-sub': showBack }">
    <div class="header-left">
      <button v-if="showBack" class="hdr-btn" aria-label="Назад" @click="goBack">
        <span class="material-symbols-rounded">arrow_back</span>
      </button>
      <div v-else class="header-logo">
        <img src="/logo.jpeg" alt="RocadaMed" class="logo-img" />
      </div>
    </div>

    <h1 class="header-title" :class="{ 'title-left': !showBack }">{{ title }}</h1>

    <div class="header-right">
      <slot name="right" />
      <router-link to="/profile" class="header-avatar" aria-label="Профиль">
        <span class="avatar-initials">{{ userInitials }}</span>
        <span class="avatar-status"></span>
      </router-link>
    </div>
  </header>
</template>

<script setup>
import { computed, ref, onMounted, onBeforeUnmount } from 'vue'
import { useRouter } from 'vue-router'
import { useAuth } from '../composables/useAuth'

defineProps({
  title: { type: String, default: 'RocadaMed' },
  showBack: { type: Boolean, default: false }
})

const router = useRouter()
const auth = useAuth()

const userInitials = computed(() => {
  const u = auth.user.value || {}
  const initials = (u.firstName?.[0] || '') + (u.lastName?.[0] || '')
  return initials.toUpperCase() || 'U'
})

// Если открыли страницу напрямую (истории нет) — назад ведёт на главную
function goBack() {
  if (window.history.length > 1) router.back()
  else router.push('/')
}

const scrolled = ref(false)
function onScroll() { scrolled.value = window.scrollY > 4 }
onMounted(() => { onScroll(); window.addEventListener('scroll', onScroll, { passive: true }) })
onBeforeUnmount(() => window.removeEventListener('scroll', onScroll))
</script>

<style scoped>
.app-header {
  display: flex;
  align-items: center;
  gap: 9.5px;
  height: calc(var(--header-height) + var(--safe-area-top));
  padding: var(--safe-area-top) var(--space-base) 0;
  position: sticky;
  top: 0;
  z-index: var(--z-dropdown);
  background: color-mix(in srgb, var(--color-bg-primary) 82%, transparent);
  backdrop-filter: saturate(1.6) blur(18px);
  -webkit-backdrop-filter: saturate(1.6) blur(18px);
  border-bottom: 1px solid transparent;
  transition: border-color var(--transition-base), box-shadow var(--transition-base);
}
.app-header.scrolled {
  border-bottom-color: var(--color-border);
  box-shadow: 0 6px 20px rgba(30, 30, 30, 0.04);
}

@media (min-width: 768px) {
  .app-header { padding: 0 var(--space-xl); }
}

.header-left { display: flex; align-items: center; flex-shrink: 0; }

.hdr-btn {
  width: 37px;
  height: 37px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--color-bg-card);
  border: 1px solid var(--color-border);
  color: var(--color-text-primary);
  box-shadow: var(--shadow-sm);
  transition: transform var(--transition-fast);
}
.hdr-btn:active { transform: scale(0.9); }

.logo-img {
  width: 33.5px;
  height: 33.5px;
  border-radius: 6px;
  object-fit: cover;
  box-shadow: 0 4px 12px rgba(193, 18, 31, 0.25);
}

@media (min-width: 768px) {
  .header-logo { display: none; }
}

.header-title {
  flex: 1;
  min-width: 0;
  font-family: var(--font-display);
  font-size: 14.5px;
  font-weight: 600;
  letter-spacing: -0.01em;
  color: var(--color-text-primary);
  text-align: center;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.header-title.title-left { text-align: left; font-size: 16.5px; }

.header-right {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-shrink: 0;
}

.header-avatar {
  position: relative;
  width: 37px;
  height: 37px;
  border-radius: 50%;
  background: var(--lime);
  display: flex;
  align-items: center;
  justify-content: center;
  text-decoration: none;
  box-shadow: inset 0 0 0 2px rgba(30, 30, 30, 0.06); color: var(--on-lime)
}

@media (min-width: 768px) {
  .header-avatar { display: none; }
}

.avatar-initials {
  font-family: var(--font-display);
  font-size: 12px;
  font-weight: 700;
  color: var(--on-lime);
}

.avatar-status {
  position: absolute;
  bottom: 1px;
  right: 1px;
  width: 11px;
  height: 11px;
  border-radius: 50%;
  background: var(--color-success);
  border: 2px solid var(--color-bg-primary);
}
</style>
