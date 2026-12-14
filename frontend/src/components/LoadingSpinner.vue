<script setup>
defineProps({
  label: {
    type: String,
    default: 'Carregando',
  },
})
</script>

<template>
  <div class="d-inline-flex align-items-center gap-2 text-muted-strong">
    <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
    <span>{{ label }}</span>
  </div>
</template>
