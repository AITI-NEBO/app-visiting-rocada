<template>
  <aside class="sidebar-nav">
    <div class="sidebar-logo">
      <img src="/logo.jpeg" alt="RocadaMed" class="sidebar-logo-img" />
      <div class="sidebar-brand-wrap">
        <span class="sidebar-brand">RocadaMed</span>
        <span class="sidebar-sub">Выездные визиты</span>
      </div>
    </div>

    <router-link to="/plan" class="sidebar-cta">
      <span class="material-symbols-rounded">add</span>
      Запланировать визит
    </router-link>

    <nav class="sidebar-menu">
      <router-link
        v-for="item in navItems"
        :key="item.to"
        :to="item.to"
        class="sidebar-item"
        :class="{ active: isActive(item) }"
      >
        <span class="material-symbols-rounded sidebar-icon" :class="{ fill: isActive(item) }">{{ item.icon }}</span>
        <span class="sidebar-label">{{ item.label }}</span>
        <span v-if="item.badge" class="sidebar-badge">{{ item.badge }}</span>
      </router-link>
    </nav>

    <router-link to="/profile" class="sidebar-user">
      <div class="sidebar-user-avatar">
        <span class="sidebar-user-initials">{{ userInitials }}</span>
        <span class="sidebar-user-status"></span>
      </div>
      <div class="sidebar-user-info">
        <span class="sidebar-user-name">{{ userName }}</span>
        <span class="sidebar-user-role">{{ userRole }}</span>
      </div>
    </router-link>
  </aside>
</template>

<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { useVisits } from '../composables/useVisits'
import { useAuth } from '../composables/useAuth'

const route = useRoute()
const { todayCount } = useVisits()
const auth = useAuth()

const userName = computed(() => auth.user.value?.fullName || 'Пользователь')
const userInitials = computed(() => {
  const u = auth.user.value || {}
  return ((u.firstName?.[0] || '') + (u.lastName?.[0] || '')).toUpperCase() || 'U'
})
const userRole = computed(() => auth.user.value?.position || '')

const navItems = computed(() => [
  { to: '/', icon: 'home', label: 'Главная', exact: true },
  { to: '/visits', icon: 'event_note', label: 'Визиты', badge: todayCount.value || null },
  { to: '/map', icon: 'map', label: 'Карта' },
  { to: '/profile', icon: 'person', label: 'Профиль' }
])

function isActive(item) {
  if (item.exact) return route.path === item.to
  return route.path.startsWith(item.to)
}
</script>

<style scoped>
.sidebar-nav {
  display: none;
  width: var(--sidebar-width);
  height: 100dvh;
  position: fixed;
  left: 0;
  top: 0;
  flex-direction: column;
  gap: 14.5px;
  background: var(--color-bg-card);
  border-right: 1px solid var(--color-border);
  z-index: var(--z-dropdown);
  padding: 19px 13px;
  overflow-y: auto;
}

@media (min-width: 768px) {
  .sidebar-nav { display: flex; }
}

.sidebar-logo { display: flex; align-items: center; gap: 9.5px; padding: 0 8px; }
.sidebar-logo-img { width: 38.5px; height: 38.5px; border-radius: 6px; object-fit: cover; box-shadow: 0 6px 16px rgba(193, 18, 31, 0.25); }
.sidebar-brand-wrap { display: flex; flex-direction: column; }
.sidebar-brand { font-family: var(--font-display); font-size: 15.5px; font-weight: 700; letter-spacing: -0.02em; color: var(--color-text-primary); }
.sidebar-sub { font-size: 12px; color: var(--color-text-tertiary); }

.sidebar-cta {
  height: 44px;
  border-radius: 8px;
  background: var(--lime);
  color: var(--on-lime);
  font-weight: 700;
  font-size: 13.5px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  text-decoration: none;
  box-shadow: 0 8px 22px rgba(245, 0, 0, 0.25);
  transition: transform var(--transition-fast);
}
.sidebar-cta:hover { transform: translateY(-1px); background: var(--lime-strong); color: var(--on-lime); }

.sidebar-menu { flex: 1; display: flex; flex-direction: column; gap: 4px; }

.sidebar-item {
  display: flex;
  align-items: center;
  gap: 9.5px;
  height: 42px;
  padding: 0 11px;
  border-radius: 8px;
  text-decoration: none;
  color: var(--color-text-secondary);
  font-weight: 600;
  font-size: 13.5px;
  transition: background var(--transition-fast), color var(--transition-fast);
}
.sidebar-item:hover { background: var(--color-bg-card-hover); color: var(--color-text-primary); }
.sidebar-item.active { background: var(--ink); color: var(--on-ink); }
.sidebar-label { flex: 1; }
.sidebar-badge {
  min-width: 22px;
  height: 22px;
  padding: 0 7px;
  border-radius: 6px;
  background: var(--lime);
  color: var(--on-lime);
  font-size: 11px;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
}

.sidebar-user {
  display: flex;
  align-items: center;
  gap: 9.5px;
  padding: 9.5px;
  border-radius: 8px;
  background: var(--color-bg-primary);
  text-decoration: none;
}
.sidebar-user-avatar {
  position: relative;
  width: 37px;
  height: 37px;
  border-radius: 50%;
  background: var(--lime);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.sidebar-user-initials { font-family: var(--font-display); font-size: 12px; font-weight: 700; color: var(--on-lime); }
.sidebar-user-status { position: absolute; bottom: 0; right: 0; width: 11px; height: 11px; border-radius: 50%; background: var(--color-success); border: 2px solid var(--color-bg-primary); }
.sidebar-user-info { display: flex; flex-direction: column; min-width: 0; }
.sidebar-user-name { font-size: 13.5px; font-weight: 600; color: var(--color-text-primary); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.sidebar-user-role { font-size: 12px; color: var(--color-text-tertiary); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
</style>
