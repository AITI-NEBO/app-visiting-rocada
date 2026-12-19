<template>
  <transition name="splash-fade">
    <div v-if="visible" class="splash">
      <div class="splash-grid"></div>
      <div class="splash-content">
        <div class="splash-logo-wrap">
          <span class="splash-ring"></span>
          <span class="splash-ring r2"></span>
          <img src="/logo.jpeg" alt="RocadaMed" class="splash-logo" />
        </div>
        <h1 class="splash-brand display">Rocada<span>Med</span></h1>
        <p class="splash-sub">Визиты · Маршруты · Итоги</p>
        <div class="splash-bar"><span></span></div>
      </div>
    </div>
  </transition>
</template>


<script setup>
import { ref, onMounted } from 'vue'

const visible = ref(true)

onMounted(() => {
  setTimeout(() => {
    visible.value = false
  }, 1800)
})
</script>

<style scoped>
.splash {
  position: fixed; inset: 0; z-index: 9999;
  display: grid; place-items: center;
  background: #131417; color: #fff; overflow: hidden;
}
.splash-grid {
  position: absolute; inset: -50%;
  background-image: radial-gradient(rgba(201, 242, 77, 0.16) 1px, transparent 1.5px);
  background-size: 22px 22px;
  mask-image: radial-gradient(circle at center, #000 0, transparent 45%);
  -webkit-mask-image: radial-gradient(circle at center, #000 0, transparent 45%);
  animation: splashDrift 6s linear infinite;
}
@keyframes splashDrift { to { transform: translate(22px, 22px); } }
.splash-content { position: relative; display: flex; flex-direction: column; align-items: center; text-align: center; }
.splash-logo-wrap { position: relative; width: 84.5px; height: 84.5px; display: grid; place-items: center; margin-bottom: 21px; }
.splash-logo {
  width: 84.5px; height: 84.5px; border-radius: 24px; object-fit: cover; position: relative; z-index: 1;
  box-shadow: 0 0 0 6px rgba(201, 242, 77, 0.9), 0 20px 50px rgba(0, 0, 0, 0.5);
  animation: splashPop 0.7s cubic-bezier(.34, 1.56, .64, 1) both;
}
.splash-ring {
  position: absolute; inset: -14px; border-radius: 34.5px;
  border: 1.5px solid rgba(201, 242, 77, 0.5);
  animation: ping 2.2s cubic-bezier(.22, 1, .36, 1) infinite;
}
.splash-ring.r2 { animation-delay: 0.8s; }
.splash-brand { font-size: 27px; letter-spacing: -0.02em; animation: fadeInUp 0.6s 0.15s both; }
.splash-brand span { color: #C9F24D; }
.splash-sub { margin-top: 8px; font-size: 13.5px; color: rgba(255, 255, 255, 0.55); letter-spacing: 0.04em; animation: fadeInUp 0.6s 0.25s both; }
.splash-bar { margin-top: 22.5px; width: 123px; height: 4px; border-radius: 85px; background: rgba(255, 255, 255, 0.12); overflow: hidden; }
.splash-bar span { display: block; height: 100%; width: 40%; border-radius: inherit; background: #C9F24D; animation: splashLoad 1.1s ease-in-out infinite; }
@keyframes splashLoad { 0% { transform: translateX(-110%); } 100% { transform: translateX(260%); } }
@keyframes splashPop { from { transform: scale(0.6); opacity: 0; } to { transform: scale(1); opacity: 1; } }
.splash-fade-leave-active { transition: opacity 0.5s ease, transform 0.5s ease; }
.splash-fade-leave-to { opacity: 0; transform: scale(1.04); }
</style>
