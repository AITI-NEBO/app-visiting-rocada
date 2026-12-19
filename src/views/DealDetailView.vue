<template>
  <div class="page deal-page">
    <AppHeader :title="parts.name || 'Визит'" :showBack="true" />

    <!-- Loading -->
    <div v-if="!visit" class="page-content">
      <div class="skeleton" style="height: 210px; border-radius: 32px"></div>
      <div class="skeleton" style="height: 150px; border-radius: 26px"></div>
      <div class="skeleton" style="height: 120px; border-radius: 26px"></div>
    </div>

    <div v-if="visit" class="page-content has-bar">
      <!-- Hero -->
      <section class="deal-hero animate-fade-in-up" :style="{ '--tone': tone.color }">
        <div class="hero-top">
          <span class="status-pill" :style="{ background: tone.bg, color: tone.fg }">
            <span class="dot"></span>{{ visit.stage_name || visit.stage_id }}
          </span>
          <span class="hero-id">#{{ visit.id }}</span>
        </div>

        <h2 class="hero-title display">{{ parts.name }}</h2>
        <p v-if="parts.email" class="hero-email">
          <span class="material-symbols-rounded">alternate_email</span>{{ parts.email }}
        </p>

        <div class="hero-when">
          <div class="when-main">
            <span class="when-time num">{{ heroTime || '—' }}</span>
            <span class="when-day">{{ heroDay }}</span>
          </div>
          <span v-if="relative && !closed" class="when-rel" :class="{ now: relative === 'сейчас' }">{{ relative }}</span>
        </div>

        <div class="hero-meta">
          <span v-if="visit.close_date" class="meta-chip">
            <span class="material-symbols-rounded">event_available</span>
            до {{ fmtDay(visit.close_date, true) }}
          </span>
          <span v-if="visit.date_create" class="meta-chip">
            <span class="material-symbols-rounded">edit_calendar</span>
            создана {{ fmtDay(visit.date_create, true) }}
          </span>
          <span v-if="visit.opportunity" class="meta-chip money">
            <span class="material-symbols-rounded">payments</span>
            {{ money(visit.opportunity) }} {{ currency }}
          </span>
        </div>
      </section>

      <!-- Map / location -->
      <section v-if="visit.geo_set || visit.company_address" class="loc-card animate-fade-in-up" style="animation-delay: 60ms">
        <div v-if="staticMap" class="loc-map">
          <img :src="staticMap" alt="" loading="lazy" @error="mapFailed = true" v-show="!mapFailed" />
          <div class="loc-grid" aria-hidden="true"></div>
          <span class="loc-pin" aria-hidden="true"><span class="material-symbols-rounded fill">location_on</span></span>
        </div>
        <div class="loc-body">
          <div class="loc-text">
            <span class="eyebrow">Адрес визита</span>
            <p class="loc-addr">{{ visit.company_address || company?.address || 'Адрес не указан' }}</p>
            <p v-if="visit.geo_set" class="loc-coords num">{{ visit.lat?.toFixed(4) }}, {{ visit.lng?.toFixed(4) }}</p>
          </div>
          <a v-if="routeLink" :href="routeLink" target="_blank" rel="noopener" class="btn btn-ink btn-sm">
            <span class="material-symbols-rounded">directions_car</span>Маршрут
          </a>
        </div>
      </section>

      <!-- Company -->
      <section v-if="company" class="animate-fade-in-up" style="animation-delay: 100ms">
        <div class="section-head"><h3>Компания</h3></div>
        <div class="entity card">
          <router-link :to="company.id ? `/company/${company.id}` : '#'" class="entity-head">
            <span class="tile tile-sky"><span class="material-symbols-rounded">apartment</span></span>
            <div class="entity-info">
              <span class="entity-name">{{ company.title }}</span>
              <span v-if="company.address" class="entity-sub">{{ company.address }}</span>
            </div>
            <span class="material-symbols-rounded row-chevron">chevron_right</span>
          </router-link>
          <div v-if="company.phone || company.web" class="entity-actions">
            <a v-if="company.phone" :href="'tel:' + company.phone" class="act">
              <span class="material-symbols-rounded">call</span>{{ company.phone }}
            </a>
            <a v-if="company.web" :href="webHref(company.web)" target="_blank" rel="noopener" class="act">
              <span class="material-symbols-rounded">language</span>Сайт
            </a>
          </div>
        </div>
      </section>

      <!-- Contact -->
      <section v-if="contact" class="animate-fade-in-up" style="animation-delay: 120ms">
        <div class="section-head"><h3>Контактное лицо</h3></div>
        <div class="entity card">
          <router-link :to="contact.id ? `/contact/${contact.id}` : '#'" class="entity-head">
            <span class="avatar">{{ initials(contact.fullName) }}</span>
            <div class="entity-info">
              <span class="entity-name">{{ contact.fullName }}</span>
              <span v-if="contact.position" class="entity-sub">{{ contact.position }}</span>
            </div>
            <span class="material-symbols-rounded row-chevron">chevron_right</span>
          </router-link>
          <div v-if="contact.phone || contact.email" class="entity-actions">
            <a v-if="contact.phone" :href="'tel:' + contact.phone" class="act act-main">
              <span class="material-symbols-rounded">call</span>Позвонить
            </a>
            <a v-if="contact.email" :href="'mailto:' + contact.email" class="act">
              <span class="material-symbols-rounded">mail</span>Написать
            </a>
          </div>
          <p v-if="contact.phone" class="entity-phone num">{{ contact.phone }}</p>
        </div>
      </section>

      <!-- Comments -->
      <section v-if="visit.comments" class="animate-fade-in-up" style="animation-delay: 140ms">
        <div class="section-head"><h3>Комментарий</h3></div>
        <div class="note card">
          <span class="material-symbols-rounded note-quote">format_quote</span>
          <div class="note-text bbcode" v-html="parseBBCode(visit.comments)"></div>
        </div>
      </section>

      <!-- Products -->
      <section v-if="products.length" class="animate-fade-in-up" style="animation-delay: 160ms">
        <div class="section-head">
          <h3>Товары</h3>
          <span class="count-badge">{{ products.length }}</span>
        </div>
        <div class="list-group">
          <div v-for="p in products" :key="p.id" class="list-row">
            <span class="tile tile-peach"><span class="material-symbols-rounded">package_2</span></span>
            <div class="row-body">
              <span class="row-value">{{ p.name }}</span>
              <span class="row-label">{{ p.quantity }} шт. × {{ money(p.price) }} ₽</span>
            </div>
            <span class="prod-sum num">{{ money(p.sum) }} ₽</span>
          </div>
          <div class="list-row prod-total no-icon">
            <span class="row-body"><span class="row-value">Итого</span></span>
            <span class="prod-sum num">{{ money(productsTotal) }} ₽</span>
          </div>
        </div>
      </section>

      <!-- Extra deal fields configured in direction -->
      <section v-if="extraFields.length" class="animate-fade-in-up" style="animation-delay: 170ms">
        <div class="section-head"><h3>Дополнительно</h3></div>
        <div class="fields-grid">
          <div v-for="f in extraFields" :key="f.code" class="field-tile">
            <span class="ft-label">{{ f.label }}</span>
            <span class="ft-value">{{ f.value || '—' }}</span>
          </div>
        </div>
      </section>
    </div>

    <!-- Sticky action bar -->
    <div v-if="visit" class="action-bar">
      <router-link
        v-if="!visit.stage_id?.includes('WON')"
        :to="`/visits/${visit.id}/result`"
        class="btn btn-lime bar-main"
      >
        <span class="material-symbols-rounded">task_alt</span>
        Завершить визит
      </router-link>
      <div v-else class="bar-done">
        <span class="material-symbols-rounded fill">verified</span>
        Визит завершён
      </div>

      <router-link :to="`/visits/${visit.id}/comment`" class="icon-btn bar-icon" aria-label="Написать комментарий" title="Комментарий">
        <span class="material-symbols-rounded">edit_note</span>
      </router-link>
      <a v-if="contact?.phone" :href="'tel:' + contact.phone" class="icon-btn bar-icon" aria-label="Позвонить контакту" title="Позвонить">
        <span class="material-symbols-rounded">call</span>
      </a>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import AppHeader from '../components/AppHeader.vue'
import { useVisits } from '../composables/useVisits'
import { parseBBCode } from '../data/utils'
import { splitTitle, stageTone, isClosedStage, fmtTime, dayLabel, fmtDay, relativeTo, money, initials, mapsLink } from '../data/visitFormat'

const route = useRoute()
const { findVisit, loadVisits, loadVisitDetail } = useVisits()

const visit = ref(null)
const company = ref(null)
const contact = ref(null)
const products = ref([])
const mapFailed = ref(false)

onMounted(async () => {
  await loadVisits()
  visit.value = findVisit(route.params.id)

  try {
    const detail = await loadVisitDetail(route.params.id)
    if (detail?.deal) {
      visit.value = { ...(visit.value || {}), ...detail.deal }
    }
    company.value = detail?.company || null
    contact.value = detail?.contact || null
    products.value = detail?.products || []
  } catch (e) {
    console.warn('[DealDetail] Could not load details:', e)
  }
})

// Доп. поля из конфига направления (приходят с бэка как [{code, label, value}])
const extraFields = computed(() =>
  (visit.value?.fields || []).filter(f => f.value !== '' && f.value != null)
)

const parts = computed(() => splitTitle(visit.value?.title))
const tone = computed(() => stageTone(visit.value?.stage_id, visit.value?.stage_name))
const closed = computed(() => isClosedStage(visit.value?.stage_id, visit.value?.stage_name))
const src = computed(() => visit.value?.visit_date || visit.value?.date)
const heroTime = computed(() => fmtTime(src.value))
const heroDay = computed(() => {
  const lbl = dayLabel(src.value)
  return /Сегодня|Завтра|Вчера/.test(lbl) ? `${lbl}, ${fmtDay(src.value)}` : fmtDay(src.value, true)
})
const relative = computed(() => relativeTo(src.value))
const currency = computed(() => (!visit.value?.currency || visit.value.currency === 'RUB') ? '₽' : visit.value.currency)
const productsTotal = computed(() => products.value.reduce((s, p) => s + (Number(p.sum) || 0), 0))

const hasCoords = computed(() => Number.isFinite(visit.value?.lat) && Number.isFinite(visit.value?.lng))
const routeLink = computed(() => hasCoords.value ? mapsLink(visit.value.lat, visit.value.lng) : (visit.value?.company_address ? `https://yandex.ru/maps/?text=${encodeURIComponent(visit.value.company_address)}` : ''))
const staticMap = computed(() => hasCoords.value
  ? `https://static-maps.yandex.ru/1.x/?ll=${visit.value.lng},${visit.value.lat}&z=15&size=650,260&scale=2&l=map&lang=ru_RU`
  : '')

function webHref(w) {
  return /^https?:\/\//.test(w) ? w : 'https://' + w
}
</script>

<style scoped>
.page-content.has-bar { padding-bottom: calc(var(--bottom-nav-height) + var(--safe-area-bottom) + 67px); }
@media (min-width: 768px) {
  .page-content.has-bar { padding-bottom: 96px; }
}

/* Hero */
.deal-hero {
  position: relative;
  padding: 16px;
  border-radius: var(--radius-2xl);
  background: var(--color-bg-card);
  border: 1px solid var(--color-border);
  box-shadow: var(--shadow-md);
  overflow: hidden;
}
.deal-hero::before {
  content: '';
  position: absolute;
  top: -80px;
  right: -60px;
  width: 193.5px;
  height: 193.5px;
  border-radius: 50%;
  background: radial-gradient(circle, color-mix(in srgb, var(--tone) 22%, transparent), transparent 70%);
}
.hero-top { position: relative; display: flex; align-items: center; justify-content: space-between; gap: 8px; }
.hero-id { font-size: 12px; font-weight: 600; color: var(--color-text-tertiary); font-variant-numeric: tabular-nums; }
.hero-title { position: relative; font-size: 18.5px; line-height: 1.15; font-weight: 700; margin-top: 11px; word-break: break-word; }
.hero-email { position: relative; display: inline-flex; align-items: center; gap: 4px; margin-top: 8px; font-size: 13px; color: var(--color-text-secondary); background: var(--color-bg-primary); padding: 5px 8px; border-radius: 999px; max-width: 100%; overflow: hidden; text-overflow: ellipsis; }
.hero-email .material-symbols-rounded { font-size: 14.5px; }

.hero-when {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  margin-top: 14.5px;
  padding: 11px 13px;
  border-radius: 17px;
  background: var(--color-bg-primary);
}
.when-main { display: flex; flex-direction: column; }
.when-time { font-size: 23.5px; font-weight: 700; line-height: 1; }
.when-day { font-size: 13px; color: var(--color-text-secondary); margin-top: 4px; }
.when-rel { font-size: 12px; font-weight: 700; padding: 7px 9.5px; border-radius: 999px; background: var(--ink); color: var(--on-ink); white-space: nowrap; }
.when-rel.now { background: var(--lime); color: #131417; }

.hero-meta { position: relative; display: flex; flex-wrap: wrap; gap: 6px; margin-top: 9.5px; }
.meta-chip { display: inline-flex; align-items: center; gap: 5px; height: 26.5px; padding: 0 9px; border-radius: 999px; font-size: 12.5px; font-weight: 500; color: var(--color-text-secondary); border: 1px solid var(--color-border-light); }
.meta-chip .material-symbols-rounded { font-size: 14.5px; }
.meta-chip.money { background: var(--lime-soft); color: var(--lime-text); border-color: transparent; font-weight: 700; }

/* Location */
.loc-card { border-radius: var(--radius-xl); background: var(--color-bg-card); border: 1px solid var(--color-border); box-shadow: var(--shadow-sm); overflow: hidden; }
.loc-map { position: relative; height: 123px; background: var(--color-bg-elevated); overflow: hidden; }
.loc-map img { width: 100%; height: 100%; object-fit: cover; filter: grayscale(1) contrast(1.05) brightness(1.04); }
.loc-grid { position: absolute; inset: 0; background: linear-gradient(to bottom, transparent 55%, var(--color-bg-card)); }
.loc-pin {
  position: absolute; left: 50%; top: 50%; transform: translate(-50%, -80%);
  width: 40.5px; height: 40.5px; border-radius: 50% 50% 50% 4px; rotate: -45deg;
  background: var(--ink); display: flex; align-items: center; justify-content: center;
  box-shadow: 0 10px 22px rgba(19, 20, 23, 0.35);
  animation: successBounce 600ms var(--ease-spring) both 200ms;
}
.loc-pin .material-symbols-rounded { rotate: 45deg; color: var(--lime); font-size: 20px; }
.loc-body { display: flex; align-items: center; gap: 9.5px; padding: 11px 13px 13px; }
.loc-text { flex: 1; min-width: 0; }
.loc-addr { font-size: 14.5px; font-weight: 600; margin-top: 4px; line-height: 1.35; }
.loc-coords { font-size: 12px; color: var(--color-text-tertiary); margin-top: 4px; }

/* Entity cards */
.entity { padding: 6px; }
.entity-head { display: flex; align-items: center; gap: 9.5px; padding: 8px; text-decoration: none; color: var(--color-text-primary); border-radius: 17px; }
.entity-head:active { background: var(--color-bg-card-hover); }
.entity-info { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px; }
.entity-name { font-size: 15px; font-weight: 600; line-height: 1.3; }
.entity-sub { font-size: 13px; color: var(--color-text-secondary); }
.row-chevron { color: var(--color-text-tertiary); }
.avatar {
  width: 37px; height: 37px; border-radius: 12px; flex-shrink: 0;
  display: flex; align-items: center; justify-content: center;
  background: var(--lilac-soft); color: var(--lilac);
  font-family: var(--font-display); font-weight: 700; font-size: 13px;
}
.entity-actions { display: flex; gap: 6px; padding: 4px 6px 6px; flex-wrap: wrap; }
.act {
  flex: 1;
  min-width: 0;
  height: 37px;
  border-radius: 12px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  font-size: 13px;
  font-weight: 600;
  color: var(--color-text-primary);
  background: var(--color-bg-primary);
  text-decoration: none;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  padding: 0 8px;
}
.act .material-symbols-rounded { font-size: 16.5px; }
.act-main { background: var(--ink); color: var(--on-ink); }
.entity-phone { font-size: 12px; color: var(--color-text-tertiary); padding: 2px 11px 8px; }

/* Note */
.note { position: relative; padding: 14.5px 14.5px 14.5px 41.5px; }
.note-quote { position: absolute; left: 16px; top: 16px; color: var(--lime-text); font-size: 22px; }
.note-text { font-size: 14px; line-height: 1.6; color: var(--color-text-primary); word-break: break-word; }

/* Products */
.prod-sum { font-size: 13.5px; font-weight: 600; white-space: nowrap; }
.prod-total { background: var(--color-bg-primary); }
.prod-total .row-value { font-weight: 700; }

/* Extra fields */
.fields-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 8px; }
.field-tile { padding: 11px; border-radius: 15.5px; background: var(--color-bg-card); border: 1px solid var(--color-border); display: flex; flex-direction: column; gap: 4px; min-width: 0; }
.ft-label { font-size: 12px; color: var(--color-text-tertiary); }
.ft-value { font-size: 14.5px; font-weight: 600; word-break: break-word; }

/* Action bar */
.action-bar {
  position: fixed;
  left: 14px;
  right: 14px;
  bottom: calc(var(--bottom-nav-height) + var(--safe-area-bottom) - 10px);
  z-index: calc(var(--z-dropdown) - 1);
  display: flex;
  gap: 8px;
  max-width: 460px;
  margin: 0 auto;
  padding: 8px;
  border-radius: 22.5px;
  background: var(--color-bg-glass);
  backdrop-filter: saturate(1.6) blur(18px);
  -webkit-backdrop-filter: saturate(1.6) blur(18px);
  border: 1px solid var(--color-border);
  box-shadow: var(--shadow-lg);
  animation: fadeInUp 520ms var(--ease-out) both 200ms;
}
@media (min-width: 768px) {
  .action-bar { left: calc(var(--sidebar-width) + 24px); bottom: 24px; }
}
.bar-main { flex: 1; --btn-h: 46px; }
.bar-done { flex: 1; height: 46px; border-radius: 999px; display: flex; align-items: center; justify-content: center; gap: 8px; font-weight: 700; color: var(--mint); background: var(--mint-soft); }
.bar-icon { width: 46px; height: 46px; }
</style>
