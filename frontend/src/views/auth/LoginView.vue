<script setup>
import { reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import logoUrl from '@/assets/logo.svg'
import ErrorAlert from '@/components/ErrorAlert.vue'
import { extractErrorMessage, extractValidationErrors } from '@/services/api'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const form = reactive({
  email: '',
  password: '',
})

const errors = ref({})
const message = ref('')

async function submit() {
  errors.value = {}
  message.value = ''

  try {
    await auth.login(form)
    router.push(auth.mustChangePassword ? { name: 'change-password' } : route.query.redirect || { name: 'home' })
  } catch (error) {
    errors.value = extractValidationErrors(error)
    message.value = Object.keys(errors.value).length ? '' : extractErrorMessage(error, 'Falha ao autenticar.')
  }
}
</script>

<template>
  <section class="auth-panel p-4 p-sm-5">
    <div class="mb-4">
      <div class="d-flex align-items-center gap-2 mb-3">
        <img class="brand-logo brand-logo--lg" :src="logoUrl" alt="" />
        <div>
          <div class="auth-brand-name">
            <span>Ateliê</span>
            <small>Tech</small>
          </div>
          <div class="small text-muted-strong mt-1">Gestao operacional</div>
        </div>
      </div>
      <p class="text-muted-strong mb-0">Acesse sua area de trabalho</p>
    </div>

    <p v-if="route.query.password_reset === '1'" class="alert alert-success" role="status">
      Senha redefinida. Entre com a nova senha.
    </p>
    <ErrorAlert :message="message" :errors="errors" />

    <form @submit.prevent="submit">
      <div class="mb-3">
        <label for="email" class="form-label">E-mail</label>
        <input
          id="email"
          v-model.trim="form.email"
          type="email"
          class="form-control"
          :class="{ 'is-invalid': errors.email }"
          required
          autocomplete="email"
        />
        <div v-if="errors.email" class="invalid-feedback">{{ errors.email[0] }}</div>
      </div>

      <div class="mb-4">
        <label for="password" class="form-label">Senha</label>
        <input
          id="password"
          v-model="form.password"
          type="password"
          class="form-control"
          :class="{ 'is-invalid': errors.password }"
          required
          autocomplete="current-password"
        />
        <div v-if="errors.password" class="invalid-feedback">{{ errors.password[0] }}</div>
      </div>

      <button type="submit" class="btn btn-accent w-100" :disabled="auth.loading">
        <span v-if="auth.loading" class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
        Entrar
      </button>
    </form>

    <RouterLink class="d-block text-center mt-3" :to="{ name: 'forgot-password' }">
      Esqueci minha senha
    </RouterLink>
  </section>
</template>
