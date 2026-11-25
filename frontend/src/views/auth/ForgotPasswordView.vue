<script setup>
import { ref } from 'vue'
import logoUrl from '@/assets/logo.svg'
import { requestPasswordReset } from '@/services/authService'

const email = ref('')
const loading = ref(false)
const message = ref('')
const error = ref('')

async function submit() {
  if (loading.value) return

  loading.value = true
  error.value = ''
  try {
    message.value = (await requestPasswordReset(email.value)).message
  } catch (failure) {
    error.value = failure.response?.status === 429
      ? 'Muitas solicitações. Aguarde um minuto e tente novamente.'
      : 'Não foi possível solicitar a recuperação. Confira o e-mail e tente novamente.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <section class="auth-panel p-4 p-sm-5">
    <img class="brand-logo brand-logo--lg mb-3" :src="logoUrl" alt="" />
    <h1 class="h4 mb-3">Recuperar senha</h1>
    <p v-if="message" class="alert alert-success" role="status">{{ message }}</p>
    <form v-else @submit.prevent="submit">
      <p class="text-muted-strong">Informe seu e-mail para receber um link de recuperação.</p>
      <p v-if="error" class="alert alert-danger" role="alert">{{ error }}</p>
      <label for="recovery-email" class="form-label">E-mail cadastrado</label>
      <input id="recovery-email" v-model.trim="email" type="email" class="form-control mb-3"
        maxlength="255" autocomplete="email" required />
      <button type="submit" class="btn btn-accent w-100" :disabled="loading">
        {{ loading ? 'Solicitando…' : 'Enviar link de recuperação' }}
      </button>
    </form>
    <RouterLink class="d-block text-center mt-3" :to="{ name: 'first-access' }">Ainda não defini minha primeira senha</RouterLink>
    <RouterLink class="d-block text-center mt-2" :to="{ name: 'login' }">Voltar ao login</RouterLink>
  </section>
</template>
