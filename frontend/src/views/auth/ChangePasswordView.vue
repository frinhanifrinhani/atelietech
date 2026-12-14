<script setup>
import { computed, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import logoUrl from '@/assets/logo.svg'
import ErrorAlert from '@/components/ErrorAlert.vue'
import PageHeader from '@/components/PageHeader.vue'
import ProfileAvatarForm from '@/components/ProfileAvatarForm.vue'
import { extractErrorMessage, extractValidationErrors } from '@/services/api'
import { resendFirstAccess, resetPassword } from '@/services/authService'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const form = reactive({
  current_password: '',
  password: '',
  password_confirmation: '',
})

const isFirstAccess = computed(() => route.name === 'first-access')
const isProfile = computed(() => route.name === 'profile')
const success = ref(false)
const isRecovery = computed(() => route.name === 'reset-password')
const resetting = ref(false)
const errors = ref({})
const message = ref('')
const linkMissing = computed(() => typeof route.query.email !== 'string' || !route.query.email
  || typeof route.query.token !== 'string' || !route.query.token)
const invalidRecoveryLink = computed(() => isRecovery.value && (linkMissing.value || !!errors.value.token))
const requestingLink = ref(false)
const showResend = computed(() => isFirstAccess.value && (linkMissing.value || requestingLink.value))
const resendEmail = ref(typeof route.query.email === 'string' ? route.query.email : '')
const resendLoading = ref(false)
const resendMessage = ref('')
const resendError = ref('')

function openResend() {
  requestingLink.value = true
  form.password = ''
  form.password_confirmation = ''
}

async function requestLink() {
  if (resendLoading.value) return

  resendLoading.value = true
  resendError.value = ''
  try {
    const response = await resendFirstAccess(resendEmail.value)
    resendMessage.value = response.message
  } catch (error) {
    resendError.value = error.response?.status === 429
      ? 'Muitas solicitações. Aguarde um minuto e tente novamente.'
      : extractValidationErrors(error).email?.[0] || 'Não foi possível solicitar o link. Tente novamente.'
  } finally {
    resendLoading.value = false
  }
}

async function submit() {
  if (resetting.value || auth.loading) return

  success.value = false

  errors.value = {}
  message.value = ''

  try {
    if (isRecovery.value) {
      resetting.value = true
      await resetPassword({ email: route.query.email, token: route.query.token, ...form })
      await router.replace({ name: 'login', query: { password_reset: '1' } })
      return
    }

    if (isFirstAccess.value) {
      await auth.firstAccess({
        email: route.query.email,
        token: route.query.token,
        ...form,
      })
    } else {
      const { current_password, ...passwordFields } = form
      await auth.changePassword(isProfile.value ? { current_password, ...passwordFields } : passwordFields)
      if (isProfile.value) {
        Object.assign(form, { current_password: '', password: '', password_confirmation: '' })
        success.value = true
        return
      }
    }

    router.push({ name: 'home' })
  } catch (error) {
    errors.value = extractValidationErrors(error)
    if (isFirstAccess.value && errors.value.token) openResend()
    if (isRecovery.value && errors.value.token) {
      form.password = ''
      form.password_confirmation = ''
    }
    message.value = Object.keys(errors.value).length ? '' : extractErrorMessage(error, 'Nao foi possivel definir a senha.')
  } finally {
    resetting.value = false
  }
}
</script>

<template>
  <PageHeader v-if="isProfile" title="Meu perfil" subtitle="Atualize sua foto e a senha da sua conta." />
  <ProfileAvatarForm v-if="isProfile" class="profile-password-panel" />
  <section :class="isProfile ? 'panel p-4 profile-password-panel' : 'auth-panel p-4 p-sm-5'">
    <h2 v-if="isProfile" class="h5 mb-3">Alterar senha</h2>
    <div v-else class="mb-4">
      <div class="d-flex align-items-center gap-2 mb-3">
        <img class="brand-logo brand-logo--lg" :src="logoUrl" alt="" />
        <div class="auth-brand-name">
          <span>Ateliê</span>
          <small>Tech</small>
        </div>
      </div>
      <p class="text-muted-strong mb-0">{{ showResend ? 'Solicite um novo link de primeiro acesso' : (isFirstAccess || isRecovery) ? 'Defina sua senha de acesso' : 'Altere sua senha de acesso' }}</p>
    </div>

    <template v-if="invalidRecoveryLink">
      <p class="alert alert-warning" role="alert">O link de recuperação é inválido ou expirou.</p>
      <RouterLink class="btn btn-accent w-100" :to="{ name: 'forgot-password' }">Solicitar novo link</RouterLink>
    </template>

    <template v-else-if="showResend">
      <p v-if="errors.token && !resendMessage" class="alert alert-warning" role="alert">{{ errors.token[0] }}</p>
      <p v-if="resendMessage" class="alert alert-success" role="status">{{ resendMessage }}</p>
      <p v-if="resendError" class="alert alert-danger" role="alert">{{ resendError }}</p>

      <form v-if="!resendMessage" @submit.prevent="requestLink">
        <label for="resend-email" class="form-label">E-mail cadastrado</label>
        <input id="resend-email" v-model.trim="resendEmail" class="form-control mb-3"
          type="email" autocomplete="email" maxlength="255" required />
        <button class="btn btn-accent w-100" type="submit" :disabled="resendLoading">
          {{ resendLoading ? 'Solicitando…' : 'Solicitar novo link' }}
        </button>
      </form>
      <RouterLink class="d-block text-center mt-3" :to="{ name: 'login' }">Voltar ao login</RouterLink>
    </template>

    <form v-else @submit.prevent="submit">
      <p v-if="success" class="alert alert-success" role="status">Senha alterada com sucesso.</p>
      <ErrorAlert :message="message" :errors="errors" />

      <div v-if="isProfile" class="mb-3">
        <label for="current-password" class="form-label">Senha atual</label>
        <input id="current-password" v-model="form.current_password" type="password"
          class="form-control" :class="{ 'is-invalid': errors.current_password }"
          autocomplete="current-password" required />
        <div v-if="errors.current_password" class="invalid-feedback">{{ errors.current_password[0] }}</div>
      </div>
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

      <button type="submit" class="btn btn-accent w-100" :disabled="auth.loading || resetting">
        <span v-if="auth.loading || resetting" class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
        {{ isRecovery ? 'Redefinir senha' : isFirstAccess ? 'Definir senha' : 'Alterar senha' }}
      </button>
      <button v-if="isFirstAccess" class="btn btn-link w-100 mt-2" type="button" :disabled="auth.loading" @click="openResend">
        Solicitar novo link
      </button>
    </form>
  </section>
</template>

<style scoped>
.profile-password-panel {
  max-width: 34rem;
}
</style>
