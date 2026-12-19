<template>
  <div class="page result-page">
    <AppHeader title="Завершение визита" :showBack="true" />

    <div class="page-content">
      <!-- Visit + steps -->
      <section class="result-head animate-fade-in-up">
        <p v-if="visitName" class="rh-visit">
          <span class="material-symbols-rounded">person</span>{{ visitName }}
        </p>
        <div class="stepper" :style="{ '--p': (currentStep - 1) / 2 }">
          <div class="stepper-track"><span class="stepper-fill"></span></div>
          <div
            v-for="(s, i) in stepsList"
            :key="s"
            class="stp"
            :class="{ active: currentStep >= i + 1, done: currentStep > i + 1 }"
          >
            <span class="stp-dot">
              <span v-if="currentStep > i + 1" class="material-symbols-rounded">check</span>
              <template v-else>{{ i + 1 }}</template>
            </span>
            <span class="stp-label">{{ s }}</span>
          </div>
        </div>
      </section>

      <!-- Диспетчер: загружаем нужный completion-компонент -->
      <Suspense>
        <component
          :is="completionComponent"
          v-if="completionComponent"
          :visitId="$route.params.id"
        />
        <template #fallback>
          <div class="loading-hint">
            <span class="material-symbols-rounded spin">progress_activity</span>
            Загрузка формы завершения…
          </div>
        </template>
      </Suspense>
    </div>
  </div>
</template>

<script setup>
import { ref, shallowRef, computed, onMounted, provide } from 'vue'
import { useRoute } from 'vue-router'
import AppHeader from '../components/AppHeader.vue'
import { useDirections } from '../composables/useDirections'
import { useVisits } from '../composables/useVisits'
import { splitTitle } from '../data/visitFormat'
import { getCompletionComponent } from './completions/registry'

const route = useRoute()
const { currentDirection, loadDirections } = useDirections()
const { findVisit } = useVisits()
const completionComponent = shallowRef(null)

const stepsList = ['Геолокация', 'Итог', 'Готово']

// Текущий шаг: completion-компонент сообщает его через inject('resultStep')
const currentStep = ref(1)
provide('resultStep', currentStep)

const visitName = computed(() => {
  const v = findVisit(route.params.id)
  return v ? splitTitle(v.title).name : ''
})

onMounted(async () => {
  // Убеждаемся что направления загружены
  if (!currentDirection.value) {
    await loadDirections()
  }
  const type = currentDirection.value?.completion_type || 'sales'
  try {
    const mod = await getCompletionComponent(type)
    completionComponent.value = mod.default
  } catch (e) {
    console.error('[VisitResultView] cannot load completion component:', e)
    // fallback to sales
    const mod = await import('./completions/SalesResultView.vue')
    completionComponent.value = mod.default
  }
})
</script>

<style scoped>
.result-head {
  padding: 13px 14.5px 14.5px;
  border-radius: var(--radius-xl);
  background: var(--color-bg-card);
  border: 1px solid var(--color-border);
  box-shadow: var(--shadow-sm);
}
.rh-visit {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 13px;
  font-weight: 600;
  color: var(--color-text-secondary);
  margin-bottom: 11px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.rh-visit .material-symbols-rounded { font-size: 15.5px; }

.stepper { position: relative; display: flex; justify-content: space-between; }
.stepper-track {
  position: absolute;
  left: 18px;
  right: 18px;
  top: 17px;
  height: 4px;
  border-radius: 2px;
  background: var(--color-bg-elevated);
  overflow: hidden;
}
.stepper-fill {
  display: block;
  height: 100%;
  width: calc(var(--p) * 100%);
  background: var(--ink);
  border-radius: 2px;
  transition: width 600ms var(--ease-out);
}
.stp { position: relative; display: flex; flex-direction: column; align-items: center; gap: 6px; width: 63.5px; }
.stp:first-of-type { align-items: flex-start; }
.stp:last-of-type { align-items: flex-end; }
.stp-dot {
  width: 33.5px;
  height: 33.5px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-family: var(--font-display);
  font-size: 13px;
  font-weight: 700;
  background: var(--color-bg-card);
  border: 2px solid var(--color-bg-elevated);
  color: var(--color-text-tertiary);
  transition: all 400ms var(--ease-spring);
}
.stp.active .stp-dot { background: var(--lime); border-color: var(--lime); color: var(--on-lime); transform: scale(1.06); box-shadow: 0 6px 16px rgba(245, 0, 0, 0.25); }
.stp.done .stp-dot { background: var(--ink); border-color: var(--ink); color: var(--lime); transform: none; box-shadow: none; }
.stp-dot .material-symbols-rounded { font-size: 18.5px; font-variation-settings: 'FILL' 0, 'wght' 700, 'GRAD' 0, 'opsz' 24; }
.stp-label { font-size: 12px; font-weight: 600; color: var(--color-text-tertiary); }
.stp.active .stp-label { color: var(--color-text-primary); }

.loading-hint { display: flex; align-items: center; justify-content: center; gap: 8px; padding: 32px 0; color: var(--color-text-secondary); font-size: var(--font-size-sm); }
</style>
