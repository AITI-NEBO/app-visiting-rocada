<template>
  <div class="page entity-page">
    <AppHeader title="Компания" :showBack="true" />

    <div class="page-content" v-if="!loading && !error">
      <section class="ent-head">
        <div class="ent-avatar tile-sky"><Icon name="apartment" /></div>
        <h1 class="ent-name display">{{ company?.TITLE }}</h1>
      </section>

      <div class="cells stagger-children">
        <a v-if="company?.ADDRESS" :href="`https://yandex.ru/maps/?text=${encodeURIComponent(company.ADDRESS)}`" target="_blank" rel="noopener" class="cell wide">
          <span class="cell-label cell-row">Адрес и маршрут<Icon name="near_me" style="color: var(--lime-text)" /></span>
          <span class="cell-value">{{ company.ADDRESS }}</span>
        </a>
        <a v-for="p in (company?.PHONE || [])" :key="'p'+p.VALUE" :href="`tel:${p.VALUE}`" class="cell">
          <span class="cell-label cell-row">Телефон<Icon name="call" style="color: var(--mint)" /></span>
          <span class="cell-value">{{ p.VALUE }}</span>
        </a>
        <a v-for="m in (company?.EMAIL || [])" :key="'m'+m.VALUE" :href="`mailto:${m.VALUE}`" class="cell">
          <span class="cell-label cell-row">Email<Icon name="mail" style="color: var(--sky)" /></span>
          <span class="cell-value">{{ m.VALUE }}</span>
        </a>
        <a v-if="company?.WEBSITE" :href="company.WEBSITE" target="_blank" rel="noopener" class="cell">
          <span class="cell-label cell-row">Сайт<Icon name="language" style="color: var(--sky)" /></span>
          <span class="cell-value">{{ company.WEBSITE.replace(/^https?:\/\/|\/$/g, '') }}</span>
        </a>
        <template v-for="field in extraFields" :key="field.code">
          <div class="cell" v-if="company?.[field.code]">
            <span class="cell-label">{{ field.label }}</span>
            <span class="cell-value">{{ company[field.code] }}</span>
          </div>
        </template>
      </div>

      <template v-if="contacts?.length">
        <div class="section-head"><h3>Контакты</h3><span class="count-badge">{{ contacts.length }}</span></div>
        <div class="list-group stagger-children">
          <router-link v-for="c in contacts" :key="c.ID" :to="`/contact/${c.ID}`" class="list-row">
            <span class="ent-ini">{{ getInitials(c.NAME, c.LAST_NAME) }}</span>
            <span class="lr-body">
              <span class="lr-val">{{ c.NAME }} {{ c.LAST_NAME }}</span>
              <span class="lr-label" v-if="c.PHONE?.[0]">{{ c.PHONE[0].VALUE }}</span>
            </span>
            <Icon name="chevron_right" class="lr-chev" />
          </router-link>
        </div>
      </template>
    </div>

    <div v-else-if="loading" class="page-content">
      <div class="skeleton" style="height:46px;border-radius: 10px"></div>
      <div class="skeleton" style="height:180px;border-radius: 10px"></div>
    </div>

    <div v-else-if="error" class="page-content">
      <div class="empty-state">
        <div class="empty-art"><Icon name="cloud_off" /></div>
        <h3>Не удалось загрузить</h3>
        <p>{{ error }}</p>
      </div>
    </div>
  </div>
</template>


<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import AppHeader from '../components/AppHeader.vue'
import { useApi } from '../composables/useApi'

const route   = useRoute()
const api     = useApi()
const company  = ref(null)
const contacts = ref([])
const loading  = ref(true)
const error    = ref('')
const extraFields = ref([])

onMounted(async () => {
  try {
    const data = await api.apiGet(`api/clients/${route.params.id}`, { type: 'company' })
    company.value   = data.company  ?? data
    contacts.value  = data.contacts ?? []
    extraFields.value = data.extra_fields ?? []
  } catch (e) {
    error.value = e.message || 'Ошибка загрузки'
  } finally {
    loading.value = false
  }
})

function getInitials(name, lastName) {
  return ((name?.[0] || '') + (lastName?.[0] || '')).toUpperCase() || '?'
}
</script>

<style scoped>
.entity-page .page-content { gap: 10px; }
.ent-head { display: flex; align-items: center; gap: 11px; animation: fadeInUp 0.4s var(--ease-out) both; }
.ent-avatar {
  width: 46px; height: 46px; border-radius: 10px; flex-shrink: 0;
  display: grid; place-items: center;
  font: 700 16px var(--font-display);
}
.ent-avatar .icon { font-size: 25px; }
.ent-avatar.ink { background: var(--ink); color: var(--on-ink); }
.ent-name { font-size: 17px; line-height: 1.25; font-weight: 600; overflow-wrap: anywhere; }
.ent-sub { font-size: 13.5px; line-height: 1.35; color: var(--color-text-secondary); margin-top: 2px; }
.lr-body { display: flex; flex-direction: column; min-width: 0; flex: 1; }
.lr-label { font-size: 13px; color: var(--color-text-secondary); }
.lr-val { font-size: 14.5px; font-weight: 600; color: var(--color-text-primary); overflow-wrap: anywhere; }
.lr-chev { color: var(--color-text-tertiary); }
.ent-ini {
  width: 36px; height: 36px; border-radius: 50%; flex-shrink: 0;
  display: grid; place-items: center;
  background: var(--color-bg-elevated); color: var(--color-text-primary); font: 700 13px var(--font-display);
}
.section-head { margin: 8px 0 0; }
</style>
