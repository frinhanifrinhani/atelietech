<script setup>
defineProps({
  message: {
    type: String,
    default: '',
  },
  errors: {
    type: Object,
    default: () => ({}),
  },
})
</script>

<template>
  <div v-if="message || Object.keys(errors).length" class="alert alert-danger" role="alert">
    <div v-if="message">{{ message }}</div>
    <ul v-if="Object.keys(errors).length" class="mb-0 mt-2 ps-3">
      <li v-for="(messages, field) in errors" :key="field">
        <strong>{{ field }}:</strong> {{ Array.isArray(messages) ? messages.join(' ') : messages }}
      </li>
    </ul>
  </div>
</template>
