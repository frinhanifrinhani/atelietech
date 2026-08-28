<script setup>
import { reactive, ref } from 'vue'
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import logoUrl from '@/assets/logo.svg'
import ErrorAlert from '@/components/ErrorAlert.vue'
import { extractErrorMessage, extractValidationErrors } from '@/services/api'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const form = reactive({
  password: '',
  password_confirmation: '',
})

const isFirstAccess = computed(() => route.name === 'first-access')
const errors = ref({})
const message = ref('')

async function submit() {
  errors.value = {}
  message.value = ''

  try {
    if (isFirstAccess.value) {
      await auth.firstAccess({
        email: route.query.email,
        token: route.query.token,
        ...form,
      })
    } else {
      await auth.changePassword(form)
    }

    router.push({ name: 'dashboard' })
  } catch (error) {
    errors.value = extractValidationErrors(error)
    message.value = Object.keys(errors.value).length ? '' : extractErrorMessage(error, 'Nao foi possivel definir a senha.')
  }
}
</script>

<template>
  <section class="auth-panel p-4 p-sm-5">
    <div class="mb-4">
      <div class="d-flex align-items-center gap-2 mb-3">
        <img class="brand-logo brand-logo--lg" :src="logoUrl" alt="" />
        <div class="auth-brand-name">
          <span>Ateliê</span>
          <small>Tech</small>
        </div>
      </div>
      <p class="text-muted-strong mb-0">{{ isFirstAccess ? 'Defina sua senha de acesso' : 'Altere sua senha de acesso' }}</p>
    </div>

    <ErrorAlert :message="message" :errors="errors" />

    <form @submit.prevent="submit">
      <div class="mb-3">
        <label for="password" class="form-label">Nova senha</label>
        <input
          id="password"
          v-model="form.password"
          type="password"
          class="form-control"
          :class="{ 'is-invalid': errors.password }"
          minlength="12"
          required
          autocomplete="new-password"
        />
        <div v-if="errors.password" class="invalid-feedback">{{ errors.password[0] }}</div>
      </div>

      <div class="mb-4">
        <label for="password_confirmation" class="form-label">Confirmar senha</label>
        <input
          id="password_confirmation"
          v-model="form.password_confirmation"
          type="password"
          class="form-control"
          :class="{ 'is-invalid': errors.password_confirmation }"
          minlength="12"
          required
          autocomplete="new-password"
        />
        <div v-if="errors.password_confirmation" class="invalid-feedback">{{ errors.password_confirmation[0] }}</div>
      </div>

      <button type="submit" class="btn btn-accent w-100" :disabled="auth.loading">
        <span v-if="auth.loading" class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
        {{ isFirstAccess ? 'Definir senha' : 'Alterar senha' }}
      </button>
    </form>
  </section>
</template>
