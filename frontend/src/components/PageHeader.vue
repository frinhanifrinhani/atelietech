<script setup>
import { computed } from 'vue'

const props = defineProps({
  title: {
    type: String,
    required: true,
  },
  subtitle: {
    type: String,
    default: '',
  },
})

const iconLetter = computed(() => props.title.charAt(0).toUpperCase())
</script>

<template>
  <div class="page-header">
    <div class="page-header-main">
      <div class="page-icon">{{ iconLetter }}</div>
      <div>
        <h1 class="page-title mb-1">{{ title }}</h1>
        <p v-if="subtitle" class="text-muted-strong mb-0">{{ subtitle }}</p>
      </div>
    </div>
    <div v-if="$slots.actions" class="page-actions">
      <slot name="actions" />
    </div>
  </div>
</template>
