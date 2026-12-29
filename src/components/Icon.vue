<template>
  <span class="icon" aria-hidden="true"><svg viewBox="0 -960 960 960"><path :d="path" /></svg></span>
</template>

<script>
// Иконки лежат в проекте: src/assets/icons/*.svg (Material Symbols Rounded, Apache 2.0, толщина 500).
// Они попадают в сборку вместе с кодом: отдельной загрузки нет, поэтому вместо иконки не бывает текста.
// Новая иконка: положить файл <имя>.svg (закрашенная — <имя>-fill.svg) из пакета @material-symbols/svg-500.
const files = import.meta.glob('../assets/icons/*.svg', { query: '?raw', import: 'default', eager: true })
const paths = Object.fromEntries(
  Object.entries(files).map(([file, svg]) => [file.split('/').pop().replace('.svg', ''), svg.match(/ d="([^"]+)"/)[1]])
)
</script>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  name: { type: String, required: true },
  fill: { type: Boolean, default: false }, // закрашенный вариант
})

const path = computed(() => {
  const found = (props.fill && paths[props.name + '-fill']) || paths[props.name]
  if (!found && import.meta.env.DEV) console.warn(`[Icon] нет файла assets/icons/${props.name}.svg`)
  return found || paths.help
})
</script>
