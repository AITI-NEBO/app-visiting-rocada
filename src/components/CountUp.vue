<template>
  <span class="num">{{ shown }}</span>
</template>

<script setup>
// Число, которое «досчитывает» до значения при появлении и изменении
import { ref, watch, onMounted } from 'vue'

const props = defineProps({
  value: { type: Number, default: 0 },
  duration: { type: Number, default: 900 },
})

const shown = ref(0)
let raf = null

function animate(from, to) {
  cancelAnimationFrame(raf)
  const start = performance.now()
  const step = now => {
    const t = Math.min(1, (now - start) / props.duration)
    const eased = 1 - Math.pow(1 - t, 3)
    shown.value = Math.round(from + (to - from) * eased)
    if (t < 1) raf = requestAnimationFrame(step)
  }
  raf = requestAnimationFrame(step)
}

onMounted(() => animate(0, props.value || 0))
watch(() => props.value, (v, old) => animate(old || 0, v || 0))
</script>
