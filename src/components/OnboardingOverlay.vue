<template>
  <transition name="onb-fade">
    <div v-if="show" class="onb">
      <div class="onb-card">
        <div class="onb-top">
          <div class="onb-dots">
            <span
              v-for="(_, i) in steps"
              :key="i"
              class="onb-dot"
              :class="{ active: currentStep === i, done: currentStep > i }"
            ></span>
          </div>
          <button class="onb-skip" @click="finish">Пропустить</button>
        </div>

        <transition :name="slideDirection" mode="out-in">
          <div class="onb-step" :key="currentStep">
            <div class="onb-art" :class="`tone-${steps[currentStep].tone}`">
              <img v-if="currentStep === 0" src="/logo.jpeg" alt="RocadaMed" class="onb-logo" />
              <span v-else class="material-symbols-rounded onb-icon">{{ steps[currentStep].icon }}</span>
              <span class="onb-ring r1"></span>
              <span class="onb-ring r2"></span>
            </div>
            <div class="eyebrow onb-eyebrow">Шаг {{ currentStep + 1 }} из {{ steps.length }}</div>
            <h2 class="onb-title display">{{ steps[currentStep].title }}</h2>
            <p class="onb-desc">{{ steps[currentStep].description }}</p>
          </div>
        </transition>

        <div class="onb-actions">
          <button v-if="currentStep > 0" class="icon-btn onb-back" @click="prev" aria-label="Назад">
            <span class="material-symbols-rounded">arrow_back</span>
          </button>
          <button class="btn btn-ink onb-next" @click="next">
            <span>{{ isLastStep ? 'Начать работу' : 'Далее' }}</span>
            <span class="material-symbols-rounded">{{ isLastStep ? 'check' : 'arrow_forward' }}</span>
          </button>
        </div>
      </div>
    </div>
  </transition>
</template>

<script setup>
import { ref, computed } from 'vue'

const show = ref(false)
const currentStep = ref(0)
const slideDirection = ref('slide-left')

const steps = [
  {
    icon: '',
    tone: 'lime',
    title: 'Добро пожаловать',
    description: 'RocadaMed — ваш помощник в выездных визитах: расписание, маршруты и итоги в одном приложении.'
  },
  {
    icon: 'event_note',
    tone: 'sky',
    title: 'Визиты на сегодня',
    description: 'На главной — прогресс дня и ближайший визит с обратным отсчётом. Во вкладке «Визиты» — сегодня, завтра и завершённые, с поиском.'
  },
  {
    icon: 'my_location',
    tone: 'mint',
    title: 'Геолокация и фото',
    description: 'Нажмите «Завершить визит»: приложение проверит, что вы на месте, и попросит фото входной группы, если это нужно.'
  },
  {
    icon: 'task_alt',
    tone: 'lilac',
    title: 'Итог и инфоповоды',
    description: 'Выберите результат визита и оставьте комментарий. При успешном визите отметьте реакцию клиента на инфоповоды.'
  },
  {
    icon: 'route',
    tone: 'peach',
    title: 'Карта и планирование',
    description: 'На карте — все клиенты и маршрут на день в Навигатор. Кнопка «+» в центре меню — запланировать новый визит.'
  }
]

const isLastStep = computed(() => currentStep.value === steps.length - 1)

function next() {
  if (isLastStep.value) {
    finish()
  } else {
    slideDirection.value = 'slide-left'
    currentStep.value++
  }
}

function prev() {
  if (currentStep.value > 0) {
    slideDirection.value = 'slide-right'
    currentStep.value--
  }
}

function finish() {
  localStorage.setItem('rocadamed_onboarding_done', 'true')
  show.value = false
}

function checkAndShow() {
  const done = localStorage.getItem('rocadamed_onboarding_done')
  if (!done) {
    currentStep.value = 0
    setTimeout(() => { show.value = true }, 600)
  }
}

defineExpose({ checkAndShow })
</script>

<style scoped>
.onb {
  position: fixed;
  inset: 0;
  z-index: var(--z-overlay);
  display: flex;
  align-items: flex-end;
  justify-content: center;
  padding: 13px;
  padding-bottom: calc(13px + env(safe-area-inset-bottom));
  background: rgba(30, 30, 30, 0.45);
  backdrop-filter: blur(10px);
  -webkit-backdrop-filter: blur(10px);
}
@media (min-width: 640px) { .onb { align-items: center; } }

.onb-card {
  width: 100%;
  max-width: 420px;
  background: var(--color-bg-card);
  border-radius: 14px;
  padding: 16px 17.5px 17.5px;
  box-shadow: 0 30px 80px rgba(0, 0, 0, 0.25);
  overflow: hidden;
}

.onb-top { display: flex; align-items: center; justify-content: space-between; }
.onb-dots { display: flex; gap: 6px; }
.onb-dot {
  width: 8px; height: 8px; border-radius: 14px;
  background: var(--color-border);
  transition: all 0.35s var(--ease-out);
}
.onb-dot.done { background: var(--ink); }
.onb-dot.active { width: 23px; background: var(--lime); box-shadow: inset 0 0 0 1px rgba(0,0,0,.08); }
.onb-skip {
  background: none; border: 0; cursor: pointer;
  font: 600 14px var(--font-family);
  color: var(--color-text-secondary);
  padding: 8px 4px;
}

.onb-step { padding: 14.5px 0 6px; }
.onb-art {
  position: relative;
  height: 158.5px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  overflow: hidden;
  margin-bottom: 16px;
}
.tone-lime { background: #F50000; color: var(--on-lime) }
.tone-sky { background: var(--sky-soft); }
.tone-mint { background: var(--mint-soft); }
.tone-lilac { background: var(--lilac-soft); }
.tone-peach { background: var(--peach-soft); }
.onb-logo {
  width: 74px; height: 74px; border-radius: 10px; object-fit: cover;
  position: relative; z-index: 1;
  box-shadow: 0 12px 30px rgba(0,0,0,.18);
  animation: float 4s ease-in-out infinite;
}
.onb-icon {
  position: relative; z-index: 1;
  width: 77.5px; height: 77.5px; border-radius: 10px;
  display: grid; place-items: center;
  font-size: 37px;
  background: #1E1E1E; color: #F50000;
  box-shadow: 0 14px 30px rgba(0,0,0,.22);
  animation: float 4s ease-in-out infinite;
}
.onb-ring {
  position: absolute; border-radius: 50%;
  border: 1.5px solid rgba(30, 30, 30,.12);
  animation: ping 3.2s var(--ease-out) infinite;
}
.r1 { width: 132px; height: 132px; }
.r2 { width: 202.5px; height: 202.5px; animation-delay: 1.2s; }

.onb-eyebrow { margin-bottom: 6px; }
.onb-title { font-size: 22px; line-height: 1.1; margin-bottom: 8px; }
.onb-desc { font-size: 14.5px; line-height: 1.55; color: var(--color-text-secondary); min-height: 61.5px; }

.onb-actions { display: flex; gap: 8px; margin-top: 14.5px; }
.onb-back { flex-shrink: 0; width: 47.5px; height: 47.5px; }
.onb-next { flex: 1; height: 47.5px; justify-content: center; }

.onb-fade-enter-active, .onb-fade-leave-active { transition: opacity 0.3s ease; }
.onb-fade-enter-active .onb-card, .onb-fade-leave-active .onb-card { transition: transform 0.45s var(--ease-spring); }
.onb-fade-enter-from, .onb-fade-leave-to { opacity: 0; }
.onb-fade-enter-from .onb-card, .onb-fade-leave-to .onb-card { transform: translateY(40px) scale(.97); }

.slide-left-enter-active, .slide-left-leave-active,
.slide-right-enter-active, .slide-right-leave-active { transition: all 0.28s var(--ease-out); }
.slide-left-enter-from { opacity: 0; transform: translateX(30px); }
.slide-left-leave-to { opacity: 0; transform: translateX(-30px); }
.slide-right-enter-from { opacity: 0; transform: translateX(-30px); }
.slide-right-leave-to { opacity: 0; transform: translateX(30px); }
</style>
