<template>
  <router-link :to="`/visits/${visit.id}`" class="visit-card">
    <div class="vc-time">
      <span class="vc-hour">{{ time || '—:—' }}</span>
      <span v-if="day !== period" class="vc-day">{{ day }}</span>
    </div>

    <div class="vc-main">
      <h4 class="vc-title">{{ parts.name }}</h4>
      <p v-if="parts.email" class="vc-line">
        <Icon name="alternate_email" /><span>{{ parts.email }}</span>
      </p>
      <p v-if="visit.company_address" class="vc-line">
        <Icon name="location_on" :fill="!!visit.geo_set" /><span>{{ visit.company_address }}</span>
      </p>
      <p v-if="visit.comments" class="vc-line">
        <Icon name="chat_bubble" /><span class="vc-comment">{{ comment }}</span>
      </p>

      <div v-if="!period || visit.opportunity || (relative && !closed)" class="vc-tags">
        <span v-if="!period" class="vc-tag" :style="{ background: tone.bg, color: tone.fg }">{{ statusLabel }}</span>
        <span v-if="relative && !closed" class="vc-tag" :class="{ now: relative === 'сейчас' }">{{ relative }}</span>
        <span v-if="visit.opportunity" class="vc-tag vc-tag-money">{{ money(visit.opportunity) }} {{ currency }}</span>
      </div>
    </div>

    <Icon name="chevron_right" class="vc-go" />
  </router-link>
</template>

<script setup>
import { computed } from 'vue'
import { splitTitle, stageTone, stageLabel, isClosedStage, fmtTime, dayLabel, relativeTo, money, stripBBCode } from '../data/visitFormat'

const props = defineProps({
  visit: { type: Object, required: true },
  // Вкладка списка («Сегодня», «Завтра»): день и стадию, которые и так в её названии, карточка не повторяет
  period: { type: String, default: '' },
})

const src = computed(() => props.visit.visit_date || props.visit.date)
const parts = computed(() => splitTitle(props.visit.title))
const tone = computed(() => stageTone(props.visit.stage_id, props.visit.stage_name))
const closed = computed(() => isClosedStage(props.visit.stage_id, props.visit.stage_name))
const statusLabel = computed(() => stageLabel(props.visit.stage_name, props.visit.stage_id))
const time = computed(() => fmtTime(src.value))
const day = computed(() => dayLabel(src.value) || props.visit.date || '')
const relative = computed(() => relativeTo(src.value))
const currency = computed(() => (props.visit.currency === 'RUB' || !props.visit.currency) ? '₽' : props.visit.currency)

const comment = computed(() => stripBBCode(props.visit.comments))
</script>

<style scoped>
.visit-card {
  display: flex;
  gap: 10px;
  padding: 11px 8px 11px 12px;
  background: var(--color-bg-card);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-xl);
  box-shadow: var(--shadow-sm);
  text-decoration: none;
  color: var(--color-text-primary);
  transition: transform var(--transition-fast), box-shadow var(--transition-base);
}
.visit-card:active { transform: scale(0.985); }

.vc-time { width: 46px; flex-shrink: 0; display: flex; flex-direction: column; gap: 1px; }
.vc-hour { font-size: 15.5px; font-weight: 700; line-height: 20px; font-variant-numeric: tabular-nums; }
.vc-day { font-size: 11.5px; font-weight: 500; color: var(--color-text-secondary); }

.vc-main { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 3px; }
.vc-title {
  font-size: 14.5px;
  font-weight: 600;
  line-height: 20px;
  letter-spacing: -0.01em;
  word-break: break-word;
}
.vc-line {
  display: flex;
  align-items: flex-start;
  gap: 4px;
  font-size: 13px;
  line-height: 1.35;
  color: var(--color-text-secondary);
  word-break: break-word;
}
.vc-line > span:last-child { min-width: 0; }
.vc-line .icon { font-size: 14px; margin-top: 1.5px; color: var(--color-text-tertiary); }
.vc-comment { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

.vc-tags { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 3px; }
.vc-tag {
  height: 21px;
  padding: 0 7px;
  border-radius: 5px;
  background: var(--color-bg-elevated);
  font-size: 12px;
  font-weight: 600;
  line-height: 21px;
  color: var(--color-text-secondary);
  white-space: nowrap;
}
.vc-tag.now { background: var(--lime); color: var(--on-lime); }
.vc-tag-money { background: var(--mint-soft); color: var(--mint); }

.vc-go { align-self: center; font-size: 18px; color: var(--color-text-tertiary); }
</style>
