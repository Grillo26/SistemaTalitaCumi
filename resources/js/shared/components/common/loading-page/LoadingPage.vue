<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = withDefaults(defineProps<{ title?: string; isLoading?: boolean }>(), { title: 'TailAdmin', isLoading: true })
const emit = defineEmits<{}>()
const title = computed(() => props.title)
const isLoading = computed(() => props.isLoading)
const fadeOut = computed(() => !isLoading.value)

</script>

<template>
<div :class="['loading-overlay', { 'loading-overlay--exit': fadeOut }]" role="status" :aria-label="'Loading ' + title">
  <div class="logo-wrapper" aria-hidden="true">
    <div class="arc arc--outer-b"></div>
    <div class="arc arc--outer-a"></div>
    <div class="arc arc--glow"></div>
    <div class="arc arc--a"></div>
    <div class="arc arc--b"></div>
    <div class="logo-container relative z-[1] w-[72px]">
      <img class="logo block h-auto w-full" src="/images/logo/logo-icon.svg" alt="" fetchpriority="high" width="72" height="72" />
    </div>
  </div>

  <span class="brand-label">{{ title }}</span>

  <div class="progress-bar" aria-hidden="true">
    <div class="progress-bar__fill"></div>
  </div>
</div>

</template>

<style lang="scss">

// ---- Paleta ----
$bg:     #080d1f;
$ring-a: #0891b2;
$ring-b: #7c3aed;
$ring-c: #06b6d4;

// ---- Overlay ----
.loading-overlay {
  position:        fixed;
  inset:           0;
  z-index:         999999;
  display:         flex;
  flex-direction:  column;
  align-items:     center;
  justify-content: center;
  gap:             1.75rem;
  background:      radial-gradient(ellipse at center, #0d1535 0%, $bg 70%);
  opacity:         1;
  transition:      opacity 0.5s ease-out;
  pointer-events:  all;

  &--exit {
    opacity:        0;
    pointer-events: none;
  }
}

// ---- Logo + aura ----
.logo-wrapper {
  position:        relative;
  width:           260px;
  height:          260px;
  display:         flex;
  align-items:     center;
  justify-content: center;
}

.arc {
  position:      absolute;
  border-radius: 50%;
  will-change:   transform, border-radius;
}

// Halo difuso exterior — rotacion lenta, blur suave
.arc--glow {
  inset:  34px;
  border: 1px solid rgba($ring-b, 0.22);
  box-shadow:
    0 0 24px  6px rgba($ring-a, 0.12),
    0 0 50px 10px rgba($ring-b, 0.07);
  animation: arc-slow 7s linear infinite, morph-b 6.5s ease-in-out infinite;
  filter:    blur(1.5px);
}

// Arco principal — cyan/blue, gira y se deforma
.arc--a {
  inset:               48px;
  border-top-color:    $ring-c;
  border-right-color:  rgba($ring-a, 0.55);
  border-bottom-color: rgba($ring-a, 0.15);
  border-left-color:   rgba($ring-c, 0.70);
  box-shadow:
    0 0  8px 2px rgba($ring-c, 0.75),
    0 0 22px 4px rgba($ring-c, 0.30),
    0 0 44px 6px rgba($ring-a, 0.14);
  animation: arc-spin-a 2.6s linear infinite, morph-a 4.2s ease-in-out infinite;
}

// Arco secundario — blue/purple, contra-rotacion desfasada
.arc--b {
  inset:               58px;
  border:              1.5px solid transparent;
  border-bottom-color: rgba($ring-a, 0.85);
  border-left-color:   rgba($ring-b, 0.50);
  border-top-color:    rgba($ring-b, 0.10);
  box-shadow:
    0 0 10px 2px rgba($ring-a, 0.55),
    0 0 28px 4px rgba($ring-b, 0.22);
  animation: arc-spin-b 3.6s linear infinite reverse, morph-b 5.1s ease-in-out infinite;
}

// Aura dispersa exterior — capa 1: arco fino cyan muy tenue, gira lento
.arc--outer-a {
  inset:               4px;
  border:              1px solid transparent;
  border-top-color:    rgba($ring-c, 0.28);
  border-right-color:  rgba($ring-a, 0.12);
  border-bottom-color: rgba($ring-c, 0.06);
  border-left-color:   rgba($ring-a, 0.18);
  box-shadow:
    0 0 18px  6px rgba($ring-c, 0.10),
    0 0 48px 14px rgba($ring-a, 0.05),
    inset 0 0 22px 4px rgba($ring-c, 0.05);
  filter:    blur(2px);
  animation: arc-spin-c 9.1s linear infinite, morph-a 8.3s ease-in-out infinite;
}

// Aura dispersa exterior — capa 2: brillo purpura muy difuso, contra-rota
.arc--outer-b {
  inset:               -4px;
  border:              1px solid transparent;
  border-left-color:   rgba($ring-b, 0.20);
  border-bottom-color: rgba($ring-a, 0.10);
  border-right-color:  rgba($ring-b, 0.05);
  box-shadow:
    0 0 30px  8px rgba($ring-b, 0.08),
    0 0 70px 18px rgba($ring-a, 0.04);
  filter:    blur(3.5px);
  animation: arc-spin-d 13.7s linear infinite reverse, morph-b 11.3s ease-in-out infinite;
}

.logo-container {
  position:  relative;
  z-index:   1;
  width:     72px;
  animation: logo-pulse 3s ease-in-out infinite;
}

.logo {
  display: block;
  width:   100%;
  height:  auto;
}

// ---- Marca ----
.brand-label {
  font-family:    'Roboto', Arial, sans-serif;
  font-size:      0.7rem;
  font-weight:    400;
  letter-spacing: 0.5em;
  text-transform: uppercase;
  color:          rgba(255, 255, 255, 0.38);
  user-select:    none;
}

// ---- Barra de progreso ----
.progress-bar {
  position:   absolute;
  bottom:     0;
  left:       0;
  width:      100%;
  height:     2px;
  background: rgba(255, 255, 255, 0.05);
  overflow:   hidden;
}

.progress-bar__fill {
  height:     100%;
  width:      35%;
  background: linear-gradient(
    90deg,
    transparent  0%,
    $ring-a     40%,
    $ring-c     60%,
    transparent 100%
  );
  animation:  shimmer 1.8s ease-in-out infinite;
  will-change: transform;
}

// ---- Keyframes ----
@keyframes arc-spin-a { to { transform: rotate(360deg); } }
@keyframes arc-spin-b { to { transform: rotate(360deg); } }
@keyframes arc-slow   { to { transform: rotate(360deg); } }
@keyframes arc-spin-c { to { transform: rotate(360deg); } }
@keyframes arc-spin-d { to { transform: rotate(360deg); } }

// Deformacion organica asimetrica — arco principal
@keyframes morph-a {
  0%, 100% { border-radius: 50%; }
  20%      { border-radius: 54% 46% 42% 58% / 48% 52% 46% 54%; }
  40%      { border-radius: 46% 54% 58% 42% / 56% 44% 52% 48%; }
  60%      { border-radius: 58% 42% 48% 52% / 42% 58% 54% 46%; }
  80%      { border-radius: 42% 58% 52% 48% / 54% 46% 44% 56%; }
}

// Deformacion desfasada — arco secundario y halo
@keyframes morph-b {
  0%, 100% { border-radius: 50%; }
  25%      { border-radius: 60% 40% 44% 56% / 52% 48% 56% 44%; }
  50%      { border-radius: 44% 56% 60% 40% / 44% 56% 48% 52%; }
  75%      { border-radius: 52% 48% 42% 58% / 60% 40% 52% 48%; }
}

@keyframes logo-pulse {
  0%, 100% {
    transform: scale(1);
    filter:    drop-shadow(0 0 8px rgba($ring-a, 0.25));
  }
  50% {
    transform: scale(1.045);
    filter:    drop-shadow(0 0 20px rgba($ring-a, 0.6));
  }
}

@keyframes shimmer {
  from { transform: translateX(-200%); }
  to   { transform: translateX(450%); }
}

</style>
