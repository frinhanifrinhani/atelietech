<script setup>
defineProps({
  active: {
    type: Boolean,
    required: true,
  },
  pending: {
    type: Boolean,
    default: false,
  },
  label: {
    type: String,
    default: '',
  },
})
</script>

<template>
  <span class="badge rounded-pill text-bg-light border d-inline-flex align-items-center gap-2">
    <span :class="['status-dot', active ? (pending ? 'status-dot--pending' : 'status-dot--active') : 'status-dot--inactive']"></span>
    {{ label || (active ? (pending ? 'Primeiro acesso pendente' : 'Ativo') : 'Inativo') }}
  </span>
</template>

<style scoped>
.status-dot--pending {
  background-color: var(--app-warning);
}
</style>
