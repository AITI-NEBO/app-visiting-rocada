<template>
  <div class="page entity-page">
    <AppHeader :title="company?.TITLE || 'Компания'" :showBack="true" />

    <div class="page-content" v-if="!loading && !error">
      <section class="ent-hero">
        <div class="ent-avatar tile-sky"><span class="material-symbols-rounded">apartment</span></div>
        <div class="eyebrow">Компания</div>
        <h1 class="ent-name display">{{ company?.TITLE }}</h1>
        <p v-if="company?.ADDRESS" class="ent-meta">
          <span class="material-symbols-rounded">location_on</span>{{ company.ADDRESS }}
        </p>
        <div class="ent-actions">
          <a v-if="company?.PHONE?.length" :href="`tel:${company.PHONE[0]?.VALUE}`" class="ent-act">
            <span class="material-symbols-rounded">call</span>Позвонить
          </a>
          <a v-if="company?.EMAIL?.length" :href="`mailto:${company.EMAIL[0]?.VALUE}`" class="ent-act">
            <span class="material-symbols-rounded">mail</span>Написать
          </a>
          <a v-if="company?.ADDRESS" :href="`https://yandex.ru/maps/?text=${encodeURIComponent(company.ADDRESS)}`" target="_blank" class="ent-act">
            <span class="material-symbols-rounded">near_me</span>Маршрут
          </a>
          <a v-if="company?.WEBSITE" :href="company.WEBSITE" target="_blank" class="ent-act">
            <span class="material-symbols-rounded">language</span>Сайт
          </a>
        </div>
      </section>

      <div class="list-group ent-info stagger-children" v-if="hasInfo">
        <a v-for="p in (company?.PHONE || [])" :key="'p'+p.VALUE" :href="`tel:${p.VALUE}`" class="list-row">
          <span class="lr-ico tile-mint"><span class="material-symbols-rounded">call</span></span>
          <span class="lr-body"><span class="lr-label">Телефон</span><span class="lr-val">{{ p.VALUE }}</span></span>
        </a>
        <a v-for="m in (company?.EMAIL || [])" :key="'m'+m.VALUE" :href="`mailto:${m.VALUE}`" class="list-row">
          <span class="lr-ico tile-lilac"><span class="material-symbols-rounded">mail</span></span>
          <span class="lr-body"><span class="lr-label">Email</span><span class="lr-val">{{ m.VALUE }}</span></span>
        </a>
        <a v-if="company?.WEBSITE" :href="company.WEBSITE" target="_blank" class="list-row">
          <span class="lr-ico tile-sky"><span class="material-symbols-rounded">language</span></span>
          <span class="lr-body"><span class="lr-label">Сайт</span><span class="lr-val">{{ company.WEBSITE }}</span></span>
        </a>
        <template v-for="field in extraFields" :key="field.code">
          <div class="list-row" v-if="company?.[field.code]">
            <span class="lr-ico tile-slate"><span class="material-symbols-rounded">info</span></span>
            <span class="lr-body"><span class="lr-label">{{ field.label }}</span><span class="lr-val">{{ company[field.code] }}</span></span>
          </div>
        </template>
      </div>

      <template v-if="contacts?.length">
        <div class="section-head"><h2>Контакты</h2><span class="count-badge">{{ contacts.length }}</span></div>
        <div class="list-group stagger-children">
          <router-link v-for="c in contacts" :key="c.ID" :to="`/contact/${c.ID}`" class="list-row">
            <span class="ent-ini">{{ getInitials(c.NAME, c.LAST_NAME) }}</span>
            <span class="lr-body">
              <span class="lr-val">{{ c.NAME }} {{ c.LAST_NAME }}</span>
              <span class="lr-label" v-if="c.PHONE?.[0]">{{ c.PHONE[0].VALUE }}</span>
            </span>
            <span class="material-symbols-rounded lr-chev">chevron_right</span>
          </router-link>
        </div>
      </template>
    </div>

    <div v-else-if="loading" class="page-content">
      <div class="skeleton" style="height:230px;border-radius: 14px"></div>
      <div class="skeleton" style="height:150px;border-radius: 14px;margin-top:14px"></div>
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

const route   = useRoute()
const api     = useApi()
const company  = ref(null)
const contacts = ref([])
const loading  = ref(true)
const error    = ref('')
const extraFields = ref([])
const hasInfo = computed(() => {
  const c = company.value
  if (!c) return false
  return !!(c.PHONE?.length || c.EMAIL?.length || c.WEBSITE || extraFields.value.some(f => c[f.code]))
})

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
</style>
