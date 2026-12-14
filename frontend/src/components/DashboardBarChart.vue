<script setup>
import { computed } from 'vue'

const props = defineProps({
  title: { type: String, required: true },
  rows: { type: Array, required: true },
  emptyLabel: { type: String, required: true },
})

const maximum = computed(() => Math.max(1, ...props.rows.map(({ count }) => count)))
</script>

<template>
  <section class="panel p-4 h-100">
    <h2 class="h5 mb-4">{{ title }}</h2>
    <p v-if="!rows.length" class="text-muted-strong mb-0">{{ emptyLabel }}</p>
    <ul v-else class="list-unstyled mb-0">
      <li v-for="row in rows" :key="row.id ?? row.slug" class="stage-row">
        <div class="stage-label">
          <span>{{ row.name }}</span>
          <strong>{{ row.count }}</strong>
        </div>
        <div class="progress stage-track" aria-hidden="true">
          <div class="progress-bar" :style="{ width: (row.count / maximum) * 100 + '%' }"></div>
        </div>
      </li>
    </ul>
  </section>
</template>

<style scoped>
.stage-row + .stage-row {
  margin-top: 0.75rem;
}

.stage-label {
  display: flex;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 0.25rem;
  font-size: 0.875rem;
}

.stage-track {
  height: 0.5rem;
  background: var(--app-border-soft);
}

.stage-track .progress-bar {
  border-radius: inherit;
  background: var(--app-accent);
}
</style>
