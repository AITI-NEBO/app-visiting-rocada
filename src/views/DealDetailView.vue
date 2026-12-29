<template>
  <div class="page deal-page">
    <AppHeader :title="visit?.id ? `Визит № ${visit.id}` : 'Визит'" :showBack="true" />

    <!-- Loading -->
    <div v-if="!visit" class="page-content">
      <div class="skeleton" style="height: 96px; border-radius: 10px"></div>
      <div class="skeleton" style="height: 118px; border-radius: 10px"></div>
      <div class="skeleton" style="height: 170px; border-radius: 10px"></div>
    </div>

    <div v-if="visit" class="page-content has-bar">
      <!-- Кто и какая стадия -->
      <section class="deal-head animate-fade-in-up">
        <span class="status-pill" :style="{ background: tone.bg, color: tone.fg }">
          <span class="dot"></span>{{ stageLabel(visit.stage_name, visit.stage_id) }}
        </span>
        <h2 class="head-title display">{{ parts.name }}</h2>
        <p v-if="parts.email" class="head-email">{{ parts.email }}</p>
      </section>

      <!-- Когда, сумма, сроки -->
      <section :class="factsCount === 2 ? 'grid-2' : 'cells'" class="animate-fade-in-up" style="animation-delay: 40ms">
        <div class="cell when-cell" :class="{ tall: factsCount === 2 }">
          <span class="cell-label">{{ heroDay || 'Время визита' }}</span>
          <span class="when-time">{{ heroTime || '—' }}</span>
          <span v-if="relative && !closed" class="when-rel">{{ relative }}</span>
        </div>
        <div v-if="visit.opportunity" class="cell">
          <span class="cell-label">Сумма</span>
          <span class="when-time money">{{ money(visit.opportunity) }} {{ currency }}</span>
        </div>
        <div v-if="visit.date_create" class="cell">
          <span class="cell-label">Создан</span>
          <span class="cell-value">{{ fmtDay(visit.date_create, true) }}</span>
        </div>
        <div v-if="visit.close_date" class="cell">
          <span class="cell-label">Завершить до</span>
          <span class="cell-value">{{ fmtDay(visit.close_date, true) }}</span>
        </div>
      </section>

      <!-- Map / location -->
      <section v-if="visit.geo_set || visit.company_address" class="loc-card animate-fade-in-up" style="animation-delay: 80ms">
        <div v-if="staticMap && !mapFailed" class="loc-map">
          <img :src="staticMap" alt="" loading="lazy" @error="mapFailed = true" />
          <svg class="loc-pin" viewBox="0 0 24 32" aria-hidden="true">
            <path d="M12 31 C 4 20, 1 17, 1 12 A 11 11 0 0 1 23 12 C 23 17, 20 20, 12 31 Z" />
            <circle cx="12" cy="12" r="4" />
          </svg>
        </div>
        <div class="loc-body">
          <div class="loc-text">
            <p class="loc-addr">{{ visit.company_address || company?.address || 'Адрес не указан' }}</p>
            <p v-if="hasCoords" class="loc-coords">{{ visit.lat.toFixed(4) }}, {{ visit.lng.toFixed(4) }}</p>
          </div>
          <a v-if="routeLink" :href="routeLink" target="_blank" rel="noopener" class="btn btn-ink btn-sm">
            <Icon name="directions_car" />Маршрут
          </a>
        </div>
      </section>

      <!-- Компания и контакт -->
      <section v-if="company || contact" class="cells animate-fade-in-up" style="animation-delay: 110ms">
        <div v-if="company" class="cell party">
          <router-link :to="company.id ? `/company/${company.id}` : '#'" class="party-head">
            <span class="cell-label cell-row">Компания<Icon name="chevron_right" /></span>
            <span class="cell-value">{{ company.title }}</span>
          </router-link>
          <div v-if="company.phone || company.web" class="party-acts">
            <a v-if="company.phone" :href="'tel:' + company.phone" class="act" :aria-label="`Позвонить: ${company.phone}`"><Icon name="call" /></a>
            <a v-if="company.web" :href="webHref(company.web)" target="_blank" rel="noopener" class="act" aria-label="Открыть сайт"><Icon name="language" /></a>
          </div>
        </div>
        <div v-if="contact" class="cell party">
          <router-link :to="contact.id ? `/contact/${contact.id}` : '#'" class="party-head">
            <span class="cell-label cell-row">{{ contact.position || 'Контакт' }}<Icon name="chevron_right" /></span>
            <span class="cell-value">{{ contact.fullName }}</span>
          </router-link>
          <div v-if="contact.phone || contact.email" class="party-acts">
            <a v-if="contact.phone" :href="'tel:' + contact.phone" class="act" :aria-label="`Позвонить: ${contact.phone}`"><Icon name="call" /></a>
            <a v-if="contact.email" :href="'mailto:' + contact.email" class="act" :aria-label="`Написать: ${contact.email}`"><Icon name="mail" /></a>
          </div>
        </div>
      </section>

      <!-- Comments -->
      <section v-if="visit.comments" class="animate-fade-in-up" style="animation-delay: 140ms">
        <div class="section-head"><h3>Комментарий</h3></div>
        <div class="note card note-text bbcode" v-html="parseBBCode(visit.comments)"></div>
      </section>

      <!-- Products -->
      <section v-if="products.length" class="animate-fade-in-up" style="animation-delay: 160ms">
        <div class="section-head">
          <h3>Товары</h3>
          <span class="count-badge">{{ products.length }}</span>
        </div>
        <div class="list-group">
          <div v-for="p in products" :key="p.id" class="list-row no-icon">
            <div class="row-body">
              <span class="row-value">{{ p.name }}</span>
              <span class="row-label">{{ p.quantity }} шт. × {{ money(p.price) }} ₽</span>
            </div>
            <span class="prod-sum">{{ money(p.sum) }} ₽</span>
          </div>
          <div class="list-row prod-total no-icon">
            <span class="row-body"><span class="row-value">Итого</span></span>
            <span class="prod-sum">{{ money(productsTotal) }} ₽</span>
          </div>
        </div>
      </section>

      <!-- Extra deal fields configured in direction -->
      <section v-if="extraFields.length" class="animate-fade-in-up" style="animation-delay: 170ms">
        <div class="section-head"><h3>Дополнительно</h3></div>
        <div class="cells">
          <div v-for="f in extraFields" :key="f.code" class="cell">
            <span class="cell-label">{{ f.label }}</span>
            <span class="cell-value">{{ f.value }}</span>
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
        <Icon name="task_alt" />
        Завершить визит
      </router-link>
      <div v-else class="bar-done">
        <Icon name="verified" fill />
        Визит завершён
      </div>

      <router-link :to="`/visits/${visit.id}/comment`" class="icon-btn bar-icon" aria-label="Написать комментарий" title="Комментарий">
        <Icon name="edit_note" />
      </router-link>
      <a v-if="contact?.phone" :href="'tel:' + contact.phone" class="icon-btn bar-icon" aria-label="Позвонить контакту" title="Позвонить">
        <Icon name="call" />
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
import { splitTitle, stageTone, stageLabel, isClosedStage, fmtTime, dayLabel, fmtDay, relativeTo, money, mapsLink } from '../data/visitFormat'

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

// Два коротких блока встают столбиком справа от времени, три — сеткой 2×2
const factsCount = computed(() => [visit.value?.opportunity, visit.value?.date_create, visit.value?.close_date].filter(Boolean).length)

const hasCoords = computed(() => Number.isFinite(visit.value?.lat) && Number.isFinite(visit.value?.lng))
const routeLink = computed(() => hasCoords.value ? mapsLink(visit.value.lat, visit.value.lng) : (visit.value?.company_address ? `https://yandex.ru/maps/?text=${encodeURIComponent(visit.value.company_address)}` : ''))
const staticMap = computed(() => hasCoords.value
  ? `https://static-maps.yandex.ru/1.x/?ll=${visit.value.lng},${visit.value.lat}&z=15&size=650,208&scale=2&l=map&lang=ru_RU`
  : '')

function webHref(w) {
  return /^https?:\/\//.test(w) ? w : 'https://' + w
}
</script>

<style scoped>
.deal-page .page-content { gap: 10px; }
.page-content.has-bar { padding-bottom: calc(var(--bottom-nav-height) + var(--safe-area-bottom) + 76px); }
@media (min-width: 768px) {
  .deal-page .page-content { gap: 14px; }
  .page-content.has-bar { padding-bottom: 96px; }
}

.head-title { font-size: 18px; line-height: 1.2; font-weight: 700; margin-top: 8px; overflow-wrap: anywhere; }
.head-email { font-size: 13.5px; color: var(--color-text-secondary); margin-top: 3px; overflow-wrap: anywhere; }

.when-cell { justify-content: center; }
.when-cell.tall { grid-row: span 2; }
.when-time { font-size: 20px; font-weight: 700; line-height: 1.25; font-variant-numeric: tabular-nums; }
.when-time.money { color: var(--mint); }
.when-rel { font-size: 13px; font-weight: 600; color: var(--lime-text); }

/* Location */
.loc-card { border-radius: var(--radius-xl); background: var(--color-bg-card); border: 1px solid var(--color-border); overflow: hidden; }
.loc-map { position: relative; height: 112px; background: var(--map-land); overflow: hidden; }
.loc-map img { width: 100%; height: 100%; object-fit: cover; }
.loc-pin { position: absolute; left: 50%; top: 50%; width: 26px; height: 35px; transform: translate(-50%, -100%); filter: drop-shadow(0 3px 5px rgba(0, 0, 0, 0.3)); }
.loc-pin path { fill: var(--lime); }
.loc-pin circle { fill: #fff; }
.loc-body { display: flex; align-items: center; gap: 10px; padding: 10px 10px 10px 12px; }
.loc-text { flex: 1; min-width: 0; }
.loc-addr { font-size: 14px; font-weight: 600; line-height: 1.35; overflow-wrap: anywhere; }
.loc-coords { font-size: 12px; color: var(--color-text-secondary); margin-top: 1px; font-variant-numeric: tabular-nums; }

/* Компания и контакт */
.party { justify-content: space-between; gap: 9px; }
.party-head { display: flex; flex-direction: column; gap: 2px; color: inherit; text-decoration: none; }
.party-head .icon { font-size: 17px; color: var(--color-text-tertiary); }
.party-acts { display: flex; gap: 6px; }
.act { flex: 1; height: 38px; border-radius: 8px; display: grid; place-items: center; background: var(--color-bg-elevated); color: var(--color-text-primary); }
.act:active { background: var(--color-bg-card-hover); }
.act .icon { font-size: 19px; }

.note-text { padding: 11px 12px; font-size: 14px; line-height: 1.5; color: var(--color-text-primary); overflow-wrap: anywhere; }

/* Products */
.prod-sum { font-size: 14px; font-weight: 600; white-space: nowrap; font-variant-numeric: tabular-nums; }
.prod-total .row-value,
.prod-total .prod-sum { font-weight: 700; }

/* Кнопки стоят вплотную над нижним меню */
.action-bar {
  position: fixed;
  left: 0;
  right: 0;
  bottom: calc(var(--bottom-nav-height) + var(--safe-area-bottom));
  z-index: calc(var(--z-dropdown) - 1);
  display: flex;
  gap: 8px;
  padding: 9px 13px;
  background: var(--color-bg-card);
  border-top: 1px solid var(--color-border);
}
@media (min-width: 768px) {
  .action-bar { left: calc(var(--sidebar-width) + 24px); right: auto; bottom: 24px; width: 460px; padding: 8px; border: 1px solid var(--color-border); border-radius: 10px; box-shadow: var(--shadow-lg); }
}
.bar-main { flex: 1; --btn-h: 44px; }
.bar-done { flex: 1; height: 44px; border-radius: 6px; display: flex; align-items: center; justify-content: center; gap: 8px; font-size: 14.5px; font-weight: 700; color: var(--mint); background: var(--mint-soft); }
.bar-icon { width: 46px; height: 44px; }
</style>
