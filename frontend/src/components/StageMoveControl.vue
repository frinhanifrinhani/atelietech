<script setup>
import { computed, ref, watch } from 'vue'

const props = defineProps({
  stages: { type: Array, required: true },
  currentStageId: { type: [Number, String], required: true },
  itemName: { type: String, required: true },
  busy: Boolean,
})
const emit = defineEmits(['move'])
const destination = ref('')
const choices = computed(() => props.stages.filter(({ id }) => id !== props.currentStageId))
watch(() => props.currentStageId, () => { destination.value = '' })
</script>

<template>
  <form v-if="choices.length" class="stage-move-control" @submit.prevent="emit('move', destination)">
    <select v-model="destination" class="form-select form-select-sm" :aria-label="'Destino de ' + itemName" :disabled="busy">
      <option value="" disabled>Mover para…</option>
      <option v-for="stage in choices" :key="stage.id" :value="stage.id">{{ stage.name }}</option>
    </select>
    <button type="submit" class="btn btn-outline-primary btn-sm" :aria-label="'Mover ' + itemName" :disabled="busy || destination === ''">Mover</button>
  </form>
</template>
