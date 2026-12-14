<script setup>
import { computed } from 'vue'

const props = defineProps({
  image: { type: String, default: '' },
  name: { type: String, default: '' },
})

const initials = computed(() => props.name.trim().split(/\s+/)
  .slice(0, 2).map((part) => part[0]).join('').toUpperCase() || 'U')
</script>

<template>
  <span class="avatar-initials" aria-hidden="true">
    <img v-if="image" :src="image" alt="" />
    <template v-else>{{ initials }}</template>
  </span>
</template>

<style scoped>
.avatar-initials {
  overflow: hidden;
  flex-shrink: 0;
}

img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
</style>
