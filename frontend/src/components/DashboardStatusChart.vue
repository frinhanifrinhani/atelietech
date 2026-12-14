<script setup>
import { computed } from 'vue'

const props = defineProps({
  rows: { type: Array, required: true },
})

const statusColors = {
  ABERTA: 'var(--app-accent)',
  EM_ANDAMENTO: 'var(--app-warning)',
  CONCLUIDA: 'var(--app-success)',
  CANCELADA: 'var(--app-danger)',
}

const total = computed(() => props.rows.reduce((sum, row) => sum + row.count, 0))
const legend = computed(() => props.rows.map((row) => ({
  ...row,
  color: statusColors[row.slug] ?? 'var(--app-muted)',
  share: total.value ? row.count / total.value : 0,
})))
const ring = computed(() => {
  let end = 0
  const stops = legend.value.filter(({ count }) => count > 0).map(({ color, share }) => {
    const start = end
    end += share * 100
    return `${color} ${start}% ${end}%`
  })

  return stops.length ? `conic-gradient(${stops.join(', ')})` : undefined
})
</script>

<template>
  <section class="panel p-4 h-100">
    <h2 class="h5 mb-4">Tarefas por Status</h2>
    <div class="status-chart">
      <div class="status-ring" :style="{ backgroundImage: ring }">
        <div class="status-ring-center">
          <strong>{{ total }}</strong>
          <span>Total de tarefas</span>
        </div>
      </div>
      <ul v-if="legend.length" class="status-legend list-unstyled mb-0">
        <li v-for="status in legend" :key="status.slug">
          <span class="status-dot" :style="{ backgroundColor: status.color }" aria-hidden="true"></span>
          <span>{{ status.name }}</span>
          <strong>{{ status.count }}</strong>
        </li>
      </ul>
      <p v-else class="text-muted-strong mb-0">Nenhum status disponível.</p>
    </div>
  </section>
</template>

<style scoped>
.status-chart {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: center;
  gap: 1.5rem;
}

.status-ring {
  display: grid;
  place-items: center;
  width: 10.5rem;
  aspect-ratio: 1;
  border-radius: 50%;
  background-color: var(--app-border-soft);
}

.status-ring-center {
  display: grid;
  place-content: center;
  width: 76%;
  aspect-ratio: 1;
  border-radius: 50%;
  background: var(--app-surface);
  text-align: center;
}

.status-ring-center strong {
  font-size: 2rem;
  line-height: 1.1;
}

.status-ring-center span {
  color: var(--app-muted);
  font-size: 0.75rem;
}

.status-legend {
  display: grid;
  flex: 1 1 10rem;
  gap: 0.6rem;
}

.status-legend li {
  display: grid;
  grid-template-columns: 0.65rem 1fr auto;
  align-items: center;
  gap: 0.6rem;
}

.status-dot {
  aspect-ratio: 1;
  border-radius: 50%;
}
</style>
