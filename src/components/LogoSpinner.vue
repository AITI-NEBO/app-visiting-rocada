<template>
  <div class="logo-spinner" :class="[size]">
    <div class="spinner-ring"></div>
    <img src="/logo.jpeg" alt="" class="spinner-logo" />
  </div>
</template>

<script setup>
defineProps({
  size: {
    type: String,
    default: 'medium',
    validator: v => ['small', 'medium', 'large'].includes(v)
  }
})
</script>

<style scoped>
.logo-spinner { position: relative; display: grid; place-items: center; }
.logo-spinner.small { width: 28px; height: 28px; }
.logo-spinner.medium { width: 49.5px; height: 49.5px; }
.logo-spinner.large { width: 74px; height: 74px; }
.spinner-ring {
  position: absolute; inset: -5px; border-radius: 50%;
  border: 3px solid var(--color-border);
  border-top-color: var(--ink);
  border-right-color: var(--lime-strong);
  animation: lsSpin 0.9s linear infinite;
}
.spinner-logo { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; }
@keyframes lsSpin { to { transform: rotate(360deg); } }
</style>
