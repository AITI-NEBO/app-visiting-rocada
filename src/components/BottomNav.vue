<template>
  <nav class="dock-wrap" aria-label="Основное меню">
    <div class="dock">
      <router-link
        v-for="item in navItems"
        :key="item.to"
        :to="item.to"
        class="dock-item"
        :class="{ active: isActive(item), center: item.center }"
        :aria-label="item.badge ? `${item.label}, ${item.badge}` : item.label"
      >
        <span class="dock-icon">
          <Icon :name="item.icon" :fill="isActive(item)" />
          <span v-if="item.badge" class="dock-badge">{{ item.badge }}</span>
        </span>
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
  { to: '/plan', icon: 'add', label: 'Запланировать визит', center: true },
  { to: '/map', icon: 'map', label: 'Карта' },
  { to: '/profile', icon: 'person', label: 'Профиль' },
])

function isActive(item) {
  if (item.exact) return route.path === item.to
  return route.path.startsWith(item.to)
}
</script>

<style scoped>
/* Панель прижата к нижнему краю: не висит поверх карточек и не просвечивает */
.dock-wrap {
  position: fixed;
  left: 0;
  right: 0;
  bottom: 0;
  padding-bottom: var(--safe-area-bottom);
  z-index: var(--z-dropdown);
  background: var(--color-bg-card);
  border-top: 1px solid var(--color-border);
}

@media (min-width: 768px) {
  .dock-wrap { display: none; }
}

.dock {
  max-width: 520px;
  height: calc(var(--bottom-nav-height) - 1px);
  margin: 0 auto;
  padding: 0 4px;
  display: grid;
  grid-template-columns: repeat(5, 1fr);
}

.dock-item {
  min-width: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  text-decoration: none;
  color: var(--color-text-secondary);
  transition: color var(--transition-fast);
  -webkit-tap-highlight-color: transparent;
}
.dock-item:focus-visible { outline: 2px solid var(--lime-text); outline-offset: -4px; border-radius: 10px; }
.dock-item.active { color: var(--lime-text); }

.dock-icon {
  position: relative;
  display: flex;
  transition: transform var(--transition-fast);
}
.dock-icon .icon { font-size: 27px; }
.dock-item:active .dock-icon { transform: scale(0.9); }

/* Центральная кнопка «Запланировать» */
.dock-item.center .dock-icon {
  width: 48px;
  height: 40px;
  align-items: center;
  justify-content: center;
  border-radius: 12px;
  background: var(--lime);
  color: var(--on-lime);
}
.dock-item.center .dock-icon .icon { font-size: 25px; }
.dock-item.center.active .dock-icon { background: var(--ink); color: var(--on-ink); }

.dock-badge {
  position: absolute;
  top: -4px;
  left: 16px;
  min-width: 16px;
  height: 16px;
  padding: 0 4px;
  border-radius: 8px;
  background: var(--brand-red);
  color: #fff;
  font-size: 10px;
  font-weight: 700;
  line-height: 16px;
  text-align: center;
  box-shadow: 0 0 0 2px var(--color-bg-card);
}
</style>
