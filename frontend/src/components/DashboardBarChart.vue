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
  <section class="panel p-3 h-100">
    <h2 class="h5 mb-3">{{ title }}</h2>
    <p v-if="!rows.length" class="text-muted-strong mb-0">{{ emptyLabel }}</p>
    <ul v-else class="list-unstyled mb-0">
      <li v-for="row in rows" :key="row.id ?? row.slug" class="mb-3">
        <div class="d-flex justify-content-between gap-3 mb-1">
          <span>{{ row.name }}</span>
          <strong>{{ row.count }}</strong>
        </div>
        <div class="progress" aria-hidden="true">
          <div class="progress-bar" :style="{ width: (row.count / maximum) * 100 + '%' }"></div>
        </div>
      </li>
    </ul>
  </section>
</template>
