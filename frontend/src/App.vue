<script setup>
const environment = window.location.hostname.match(/^(dev|hmg)\.atelietech\.(?:online|com\.br)$/i)?.[1]?.toLowerCase()
</script>

<template>
  <div :class="{ 'has-environment-banner': environment }">
    <div v-if="environment" class="environment-banner" :class="`environment-banner--${environment}`">{{ environment.toUpperCase() }}</div>
    <RouterView />
  </div>
</template>

<style>
.has-environment-banner { --environment-banner-height: 32px; padding-top: var(--environment-banner-height); }
.environment-banner { position: fixed; inset: 0 0 auto; z-index: 2000; height: 32px; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 14px; font-weight: 700; }
.environment-banner--dev { background: #13802c; }
.environment-banner--hmg { background: #b94c00; }
@media (max-width: 991.98px) { .has-environment-banner .app-sidebar { top: var(--environment-banner-height); } }
</style>
