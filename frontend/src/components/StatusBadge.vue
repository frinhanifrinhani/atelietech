<script setup>
defineProps({
  active: {
    type: Boolean,
    required: true,
  },
})
</script>

<template>
  <span class="badge rounded-pill text-bg-light border d-inline-flex align-items-center gap-2">
    <span :class="['status-dot', active ? 'status-dot--active' : 'status-dot--inactive']"></span>
    {{ active ? 'Ativo' : 'Inativo' }}
  </span>
</template>
