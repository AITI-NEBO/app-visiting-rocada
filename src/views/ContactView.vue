<template>
  <div class="page entity-page">
    <AppHeader title="Контакт" :showBack="true" />

    <div class="page-content" v-if="!loading && !error">
      <section class="ent-head">
        <div class="ent-avatar ink">{{ initials }}</div>
        <div>
          <h1 class="ent-name display">{{ fullName }}</h1>
          <p v-if="contact?.POST" class="ent-sub">{{ contact.POST }}</p>
        </div>
      </section>

      <div class="cells stagger-children">
        <template v-for="phone in (contact?.PHONE || [])" :key="phone.VALUE">
        <a :href="`tel:${phone.VALUE}`" class="cell">
          <span class="cell-label cell-row">{{ phone.VALUE_TYPE === 'WORK' ? 'Рабочий' : 'Телефон' }}<Icon name="call" style="color: var(--mint)" /></span>
          <span class="cell-value">{{ phone.VALUE }}</span>
        </a>
        <a :href="`sms:${phone.VALUE}`" class="cell">
          <span class="cell-label cell-row">SMS<Icon name="sms" style="color: var(--mint)" /></span>
          <span class="cell-value">Написать</span>
        </a>
        </template>
        <a v-for="email in (contact?.EMAIL || [])" :key="email.VALUE" :href="`mailto:${email.VALUE}`" class="cell">
          <span class="cell-label cell-row">Email<Icon name="mail" style="color: var(--sky)" /></span>
          <span class="cell-value">{{ email.VALUE }}</span>
        </a>
        <router-link v-if="contact?.COMPANY_ID" :to="`/company/${contact.COMPANY_ID}`" class="cell">
          <span class="cell-label cell-row">Компания<Icon name="apartment" style="color: var(--sky)" /></span>
          <span class="cell-value">{{ contact.COMPANY_TITLE || 'Перейти к компании' }}</span>
        </router-link>
        <div v-else-if="contact?.COMPANY_TITLE" class="cell">
          <span class="cell-label">Компания</span>
          <span class="cell-value">{{ contact.COMPANY_TITLE }}</span>
        </div>
        <template v-for="field in extraFields" :key="field.code">
          <div class="cell" v-if="contact?.[field.code]">
            <span class="cell-label">{{ field.label }}</span>
            <span class="cell-value">{{ contact[field.code] }}</span>
          </div>
        </template>
      </div>
    </div>

    <div v-else-if="loading" class="page-content">
      <div class="skeleton" style="height:46px;border-radius: 10px"></div>
      <div class="skeleton" style="height:120px;border-radius: 10px"></div>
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
import { ref, computed, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import AppHeader from '../components/AppHeader.vue'
import { useApi } from '../composables/useApi'

const route    = useRoute()
const api      = useApi()
const contact  = ref(null)
const loading  = ref(true)
const error    = ref('')
const extraFields = ref([])

const fullName = computed(() => {
  if (!contact.value) return ''
  return [contact.value.NAME, contact.value.LAST_NAME].filter(Boolean).join(' ')
})
const initials = computed(() => {
  if (!contact.value) return '?'
  return ((contact.value.NAME?.[0] || '') + (contact.value.LAST_NAME?.[0] || '')).toUpperCase() || '?'
})

onMounted(async () => {
  try {
    const data = await api.apiGet(`api/clients/${route.params.id}`, { type: 'contact' })
    contact.value   = data.contact  ?? data
    extraFields.value = data.extra_fields ?? []
  } catch (e) {
    error.value = e.message || 'Ошибка загрузки'
  } finally {
    loading.value = false
  }
})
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
