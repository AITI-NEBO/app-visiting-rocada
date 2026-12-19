<template>
  <router-link :to="`/visits/${visit.id}`" class="visit-card" :style="{ '--tone': tone.color }">
    <div class="vc-time">
      <span class="vc-hour num">{{ time || '—:—' }}</span>
      <span class="vc-day">{{ day }}</span>
      <span class="vc-rail"></span>
    </div>

    <div class="vc-main">
      <div class="vc-top">
        <span class="status-pill" :style="{ background: tone.bg, color: tone.fg }">
          <span class="dot"></span>{{ statusLabel }}
        </span>
        <span v-if="relative && !closed" class="vc-rel" :class="{ now: relative === 'сейчас' }">{{ relative }}</span>
      </div>

      <h4 class="vc-title">{{ parts.name }}</h4>
      <p v-if="parts.email" class="vc-email">
        <span class="material-symbols-rounded">alternate_email</span>{{ parts.email }}
      </p>

      <p v-if="visit.company_address" class="vc-addr">
        <span class="material-symbols-rounded">location_on</span>
        <span>{{ visit.company_address }}</span>
      </p>

      <div v-if="visit.opportunity || visit.comments || visit.geo_set" class="vc-tags">
        <span v-if="visit.opportunity" class="vc-tag vc-tag-money">
          <span class="material-symbols-rounded">payments</span>{{ money(visit.opportunity) }} {{ currency }}
        </span>
        <span v-if="visit.geo_set" class="vc-tag" title="Точка визита на карте">
          <span class="material-symbols-rounded">near_me</span>На карте
        </span>
        <span v-if="visit.comments" class="vc-tag vc-tag-comment">
          <span class="material-symbols-rounded">chat_bubble</span>{{ truncate(visit.comments, 46) }}
        </span>
      </div>
    </div>

    <span class="vc-go"><span class="material-symbols-rounded">arrow_outward</span></span>
  </router-link>
</template>

<script setup>
import { computed } from 'vue'
import { splitTitle, stageTone, isClosedStage, fmtTime, dayLabel, relativeTo, money, stripBBCode } from '../data/visitFormat'

const props = defineProps({
  visit: { type: Object, required: true }
})

const src = computed(() => props.visit.visit_date || props.visit.date)
const parts = computed(() => splitTitle(props.visit.title))
const tone = computed(() => stageTone(props.visit.stage_id, props.visit.stage_name))
const closed = computed(() => isClosedStage(props.visit.stage_id, props.visit.stage_name))
const statusLabel = computed(() => props.visit.stage_name || props.visit.stage_id || '—')
const time = computed(() => fmtTime(src.value))
const day = computed(() => dayLabel(src.value) || props.visit.date || '')
const relative = computed(() => relativeTo(src.value))
const currency = computed(() => (props.visit.currency === 'RUB' || !props.visit.currency) ? '₽' : props.visit.currency)

function truncate(str, len) {
  const clean = stripBBCode(str)
  return clean.length > len ? clean.slice(0, len) + '…' : clean
}
</script>

<style scoped>
.visit-card {
  position: relative;
  display: flex;
  gap: 11px;
  padding: 13px 13px 13px 11px;
  background: var(--color-bg-card);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-xl);
  box-shadow: var(--shadow-sm);
  text-decoration: none;
  color: var(--color-text-primary);
  overflow: hidden;
  transition: transform var(--transition-fast), box-shadow var(--transition-base);
}
.visit-card:active { transform: scale(0.985); }

.vc-time {
  position: relative;
  width: 51px;
  flex-shrink: 0;
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 2px;
  padding-top: 2px;
}
.vc-hour { font-size: 17.5px; font-weight: 600; line-height: 1.1; }
.vc-day { font-size: 11.5px; font-weight: 600; color: var(--color-text-tertiary); }
.vc-rail {
  position: absolute;
  left: 0;
  top: 52px;
  bottom: 0;
  width: 4px;
  border-radius: 2px;
  background: var(--tone);
  opacity: 0.85;
}

.vc-main { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 6px; }
.vc-top { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; padding-right: 24px; }
.vc-rel {
  font-size: 11.5px;
  font-weight: 600;
  color: var(--color-text-secondary);
  background: var(--color-bg-primary);
  padding: 4px 8px;
  border-radius: 6px;
}
.vc-rel.now { background: var(--lime); color: var(--on-lime); }

.vc-title {
  font-size: 14.5px;
  font-weight: 650;
  font-weight: 600;
  line-height: 1.3;
  letter-spacing: -0.01em;
  word-break: break-word;
}
.vc-email,
.vc-addr {
  display: flex;
  align-items: flex-start;
  gap: 5px;
  font-size: 13px;
  color: var(--color-text-secondary);
  line-height: 1.4;
  word-break: break-word;
}
.vc-email { color: var(--color-text-tertiary); font-size: 12.5px; }
.vc-email .material-symbols-rounded,
.vc-addr .material-symbols-rounded { font-size: 14.5px; margin-top: 1px; color: var(--color-text-tertiary); }

.vc-tags { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 4px; }
.vc-tag {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  max-width: 100%;
  height: 23px;
  padding: 0 9px;
  border-radius: 6px;
  background: var(--color-bg-primary);
  font-size: 12px;
  font-weight: 500;
  color: var(--color-text-secondary);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.vc-tag .material-symbols-rounded { font-size: 14.5px; }
.vc-tag-money { background: var(--mint-soft); color: var(--mint); font-weight: 700; }
.vc-tag-comment { font-style: italic; }

.vc-go {
  position: absolute;
  top: 12px;
  right: 12px;
  width: 28px;
  height: 28px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--color-bg-primary);
  color: var(--color-text-secondary);
  transition: background var(--transition-fast), color var(--transition-fast), transform var(--transition-base);
}
.vc-go .material-symbols-rounded { font-size: 16.5px; }
.visit-card:hover .vc-go { background: var(--ink); color: var(--on-ink); transform: rotate(45deg); }
</style>
