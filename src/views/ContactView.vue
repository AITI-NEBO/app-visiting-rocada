<template>
  <div class="page entity-page">
    <AppHeader :title="fullName || 'Контакт'" :showBack="true" />

    <div class="page-content" v-if="!loading && !error">
      <section class="ent-hero">
        <div class="ent-avatar ink">{{ initials }}</div>
        <div class="eyebrow">Контакт</div>
        <h1 class="ent-name display">{{ fullName }}</h1>
        <p v-if="contact?.POST" class="ent-meta"><span class="material-symbols-rounded">badge</span>{{ contact.POST }}</p>
        <p v-if="contact?.COMPANY_TITLE" class="ent-meta"><span class="material-symbols-rounded">apartment</span>{{ contact.COMPANY_TITLE }}</p>
        <div class="ent-actions" v-if="contact?.PHONE?.length || contact?.EMAIL?.length">
          <a v-if="contact?.PHONE?.length" :href="`tel:${contact.PHONE[0].VALUE}`" class="ent-act">
            <span class="material-symbols-rounded">call</span>Позвонить
          </a>
          <a v-if="contact?.PHONE?.length" :href="`sms:${contact.PHONE[0].VALUE}`" class="ent-act">
            <span class="material-symbols-rounded">sms</span>SMS
          </a>
          <a v-if="contact?.EMAIL?.length" :href="`mailto:${contact.EMAIL[0].VALUE}`" class="ent-act">
            <span class="material-symbols-rounded">mail</span>Написать
          </a>
        </div>
      </section>

      <div class="list-group ent-info stagger-children" v-if="contact?.PHONE?.length || contact?.EMAIL?.length || extraFields.length">
        <a v-for="phone in (contact?.PHONE || [])" :key="phone.VALUE" :href="`tel:${phone.VALUE}`" class="list-row">
          <span class="lr-ico tile-mint"><span class="material-symbols-rounded">call</span></span>
          <span class="lr-body"><span class="lr-label">{{ phone.VALUE_TYPE === 'WORK' ? 'Рабочий' : 'Телефон' }}</span><span class="lr-val">{{ phone.VALUE }}</span></span>
        </a>
        <a v-for="email in (contact?.EMAIL || [])" :key="email.VALUE" :href="`mailto:${email.VALUE}`" class="list-row">
          <span class="lr-ico tile-lilac"><span class="material-symbols-rounded">mail</span></span>
          <span class="lr-body"><span class="lr-label">Email</span><span class="lr-val">{{ email.VALUE }}</span></span>
        </a>
        <template v-for="field in extraFields" :key="field.code">
          <div class="list-row" v-if="contact?.[field.code]">
            <span class="lr-ico tile-slate"><span class="material-symbols-rounded">info</span></span>
            <span class="lr-body"><span class="lr-label">{{ field.label }}</span><span class="lr-val">{{ contact[field.code] }}</span></span>
          </div>
        </template>
      </div>

      <router-link v-if="contact?.COMPANY_ID" :to="`/company/${contact.COMPANY_ID}`" class="list-group ent-info list-row ent-company">
        <span class="lr-ico tile-sky"><span class="material-symbols-rounded">apartment</span></span>
        <span class="lr-body"><span class="lr-label">Компания</span><span class="lr-val">{{ contact.COMPANY_TITLE || 'Перейти к компании' }}</span></span>
        <span class="material-symbols-rounded lr-chev">chevron_right</span>
      </router-link>
    </div>

    <div v-else-if="loading" class="page-content">
      <div class="skeleton" style="height:230px;border-radius: 14px"></div>
      <div class="skeleton" style="height:120px;border-radius: 14px;margin-top:14px"></div>
    </div>

    <div v-else-if="error" class="page-content">
      <div class="empty-state">
        <div class="empty-art"><span class="material-symbols-rounded">cloud_off</span></div>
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
.ent-hero {
  background: var(--color-bg-card);
  border-radius: 10px;
  padding: 17.5px 16px 14.5px;
  box-shadow: var(--shadow-sm);
  animation: fadeInUp 0.5s var(--ease-out) both;
}
.ent-avatar {
  width: 56.5px; height: 56.5px; border-radius: 8px;
  display: grid; place-items: center; margin-bottom: 13px;
  font: 700 22px var(--font-display);
}
.ent-avatar .material-symbols-rounded { font-size: 27px; }
.ent-avatar.ink { background: var(--ink); color: var(--lime); }
.ent-name { font-size: 20px; line-height: 1.15; margin: 4px 0 8px; word-break: break-word; }
.ent-meta { display: flex; gap: 6px; align-items: flex-start; color: var(--color-text-secondary); font-size: 13.5px; line-height: 1.45; margin-top: 4px; }
.ent-meta .material-symbols-rounded { font-size: 16.5px; margin-top: 1px; flex-shrink: 0; }
.ent-actions { display: grid; grid-template-columns: repeat(auto-fit, minmax(72px, 1fr)); gap: 8px; margin-top: 14.5px; }
.ent-act {
  display: flex; flex-direction: column; align-items: center; gap: 6px;
  padding: 9.5px 4px; border-radius: 8px;
  background: var(--color-bg-secondary); color: var(--color-text-primary);
  font-size: 12.5px; font-weight: 600; text-decoration: none;
  transition: transform 0.15s ease, background 0.2s ease;
}
.ent-act .material-symbols-rounded {
  width: 33.5px; height: 33.5px; border-radius: 50%; display: grid; place-items: center;
  background: var(--ink); color: var(--lime); font-size: 18.5px;
}
.ent-act:active { transform: scale(0.95); }
.ent-info { margin-top: 0; }
.lr-ico { width: 35px; height: 35px; border-radius: 6px; display: grid; place-items: center; flex-shrink: 0; }
.lr-ico .material-symbols-rounded { font-size: 18.5px; }
.lr-body { display: flex; flex-direction: column; min-width: 0; flex: 1; }
.lr-label { font-size: 12.5px; color: var(--color-text-secondary); }
.lr-val { font-size: 14.5px; font-weight: 600; color: var(--color-text-primary); overflow-wrap: anywhere; }
.lr-chev { color: var(--color-text-tertiary); }
.ent-ini {
  width: 35px; height: 35px; border-radius: 50%; flex-shrink: 0;
  display: grid; place-items: center;
  background: var(--lime); color: var(--on-lime); font: 700 14px var(--font-display);
}
.section-head { margin: 6px 0 -6px; }
.ent-company { text-decoration: none; }
</style>
