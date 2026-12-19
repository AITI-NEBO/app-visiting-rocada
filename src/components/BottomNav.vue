<template>
  <nav class="dock-wrap" aria-label="Основное меню">
    <div class="dock">
      <router-link
        v-for="item in navItems"
        :key="item.to"
        :to="item.to"
        class="dock-item"
        :class="{ active: isActive(item), center: item.center }"
      >
        <span class="dock-icon">
          <span class="material-symbols-rounded" :class="{ fill: isActive(item) }">{{ item.icon }}</span>
          <span v-if="item.badge" class="dock-badge">{{ item.badge }}</span>
        </span>
        <span class="dock-label">{{ item.label }}</span>
      </router-link>
    </div>
  </nav>
</template>

<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { useVisits } from '../composables/useVisits'

const route = useRoute()
const { todayCount } = useVisits()

const navItems = computed(() => [
  { to: '/', icon: 'home', label: 'Главная', exact: true },
  { to: '/visits', icon: 'event_note', label: 'Визиты', badge: todayCount.value || null },
  { to: '/plan', icon: 'add', label: 'План', center: true },
  { to: '/map', icon: 'map', label: 'Карта' },
  { to: '/profile', icon: 'person', label: 'Профиль' },
])

function isActive(item) {
  if (item.exact) return route.path === item.to
  return route.path.startsWith(item.to)
}
</script>

<style scoped>
.dock-wrap {
  position: fixed;
  left: 0;
  right: 0;
  bottom: 0;
  padding: 0 11px calc(9.5px + var(--safe-area-bottom));
  z-index: var(--z-dropdown);
  pointer-events: none;
  background: linear-gradient(to top, var(--color-bg-primary) 30%, transparent);
}

@media (min-width: 768px) {
  .dock-wrap { display: none; }
}

.dock {
  pointer-events: auto;
  max-width: 460px;
  margin: 0 auto;
  height: 61.5px;
  padding: 0 8px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  border-radius: 10px;
  background: var(--color-bg-glass);
  backdrop-filter: saturate(1.8) blur(22px);
  -webkit-backdrop-filter: saturate(1.8) blur(22px);
  border: 1px solid var(--color-border);
  box-shadow: var(--shadow-dock);
}

.dock-item {
  flex: 1;
  min-width: 0;
  height: 100%;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 3px;
  text-decoration: none;
  color: var(--color-text-tertiary);
  -webkit-tap-highlight-color: transparent;
}

.dock-icon {
  position: relative;
  width: 40.5px;
  height: 28px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: background var(--transition-base), color var(--transition-base), transform var(--transition-spring);
}
.dock-icon .material-symbols-rounded { font-size: 20px; }

.dock-item:active .dock-icon { transform: scale(0.88); }

.dock-item.active { color: var(--color-text-primary); }
.dock-item.active .dock-icon {
  background: var(--ink);
  color: var(--on-ink);
  transform: translateY(-1px);
}

.dock-label {
  font-size: 10.5px;
  font-weight: 600;
  letter-spacing: 0.01em;
  transition: color var(--transition-base);
}

/* Центральная кнопка «План» — лаймовая */
.dock-item.center .dock-icon {
  width: 47.5px;
  height: 47.5px;
  border-radius: 8px;
  background: var(--lime);
  color: var(--on-lime);
  box-shadow: 0 8px 20px rgba(245, 0, 0, 0.3);
  transform: translateY(-4px) rotate(0deg);
}
.dock-item.center .dock-icon .material-symbols-rounded { font-size: 23.5px; font-variation-settings: 'FILL' 0, 'wght' 600, 'GRAD' 0, 'opsz' 24; }
.dock-item.center .dock-label { display: none; }
.dock-item.center.active .dock-icon { background: var(--ink); color: var(--lime); transform: translateY(-4px); box-shadow: var(--shadow-glow-primary); }

.dock-badge {
  position: absolute;
  top: -5px;
  right: 2px;
  min-width: 18px;
  height: 18px;
  padding: 0 5px;
  border-radius: 6px;
  background: var(--brand-red);
  color: #fff;
  font-size: 10px;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
  border: 2px solid var(--color-bg-card);
  animation: successBounce 500ms var(--ease-spring) both;
}
</style>
