<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import ConfirmModal from '@/components/ConfirmModal.vue'
import ErrorAlert from '@/components/ErrorAlert.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import PageHeader from '@/components/PageHeader.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { extractErrorMessage } from '@/services/api'
import { deleteClient, getClient, updateClientStatus } from '@/services/clientService'
import { useAuthStore } from '@/stores/auth'
import { formatDocument } from '@/utils/documentUtils'

const auth = useAuthStore()
const route = useRoute()

const client = ref(null)
const loading = ref(false)
const actionLoading = ref(false)
const message = ref('')
const success = ref('')
const confirmAction = ref(null)

const isActive = computed(() => client.value?.status?.slug === 'ATIVO')

async function loadClient() {
  loading.value = true
  message.value = ''

  try {
    client.value = await getClient(route.params.id)
  } catch (error) {
    message.value = extractErrorMessage(error, 'Nao foi possivel carregar o cliente.')
  } finally {
    loading.value = false
  }
}

async function confirm() {
  if (!client.value) {
    return
  }

  actionLoading.value = true
  message.value = ''
  success.value = ''

  try {
    if (confirmAction.value === 'status') {
      const nextStatus = isActive.value ? 'INATIVO' : 'ATIVO'
      client.value = await updateClientStatus(client.value.id, nextStatus)
      success.value = nextStatus === 'INATIVO' ? 'Cliente inativado com sucesso.' : 'Cliente reativado com sucesso.'
    } else {
      await deleteClient(client.value.id)
      success.value = 'Cliente excluido com sucesso.'
    }

    confirmAction.value = null
  } catch (error) {
    message.value = extractErrorMessage(error, 'Nao foi possivel concluir a operacao.')
  } finally {
    actionLoading.value = false
  }
}

onMounted(async () => {
  if (route.query.created) {
    success.value = 'Cliente cadastrado com sucesso.'
  }
  if (route.query.updated) {
    success.value = 'Cliente atualizado com sucesso.'
  }

  await loadClient()
})
</script>

<template>
  <PageHeader title="Detalhes do cliente" subtitle="Informacoes cadastrais e situacao funcional">
    <template #actions>
      <RouterLink v-if="client && auth.hasPermission('clients.update')" class="btn btn-outline-primary" :to="`/clients/${client.id}/edit`">
        Editar
      </RouterLink>
      <button
        v-if="client && auth.hasPermission('clients.inactivate')"
        type="button"
        class="btn"
        :class="isActive ? 'btn-outline-warning' : 'btn-outline-success'"
        @click="confirmAction = 'status'"
      >
        {{ isActive ? 'Inativar' : 'Reativar' }}
      </button>
      <button
        v-if="client && auth.hasPermission('clients.delete')"
        type="button"
        class="btn btn-outline-danger"
        @click="confirmAction = 'delete'"
      >
        Excluir
      </button>
    </template>
  </PageHeader>

  <div v-if="success" class="alert alert-success">{{ success }}</div>

  <div v-if="loading" class="panel p-4">
    <LoadingSpinner label="Carregando cliente" />
  </div>

  <ErrorAlert v-else-if="message" :message="message" />

  <section v-else-if="client" class="panel entity-detail">
    <div class="entity-summary">
      <div>
        <div class="text-muted-strong small mb-1">Cliente</div>
        <h2 class="fs-4 mb-2">{{ client.company_name }}</h2>
        <div class="d-flex flex-wrap align-items-center gap-2">
          <StatusBadge :active="isActive" />
          <span class="document-type-badge">{{ client.document_type }}</span>
          <span class="font-monospace small">{{ formatDocument(client.document_type, client.document_number) }}</span>
        </div>
      </div>
      <div class="summary-date">
        <div class="text-muted-strong small mb-1">Data de cadastro</div>
        <div class="fw-semibold">{{ client.registered_at || 'Nao informado' }}</div>
      </div>
    </div>

    <div class="detail-grid">
      <div class="detail-item">
        <div class="text-muted-strong small mb-1">E-mail</div>
        <div>{{ client.email }}</div>
      </div>
      <div class="detail-item">
        <div class="text-muted-strong small mb-1">Telefone</div>
        <div>{{ client.phone || 'Nao informado' }}</div>
      </div>
      <div class="detail-item detail-item--wide">
        <div class="text-muted-strong small mb-1">Endereco</div>
        <div>{{ client.address || 'Nao informado' }}</div>
      </div>
      <div class="detail-item">
        <div class="text-muted-strong small mb-1">Ramo de atividade</div>
        <div>{{ client.business_area || 'Nao informado' }}</div>
      </div>
      <div class="detail-item">
        <div class="text-muted-strong small mb-1">Atualizado em</div>
        <div>{{ client.updated_at || 'Nao informado' }}</div>
      </div>
      <div class="detail-item detail-item--wide">
        <div class="text-muted-strong small mb-1">Resumo inicial</div>
        <div>{{ client.initial_project_summary || 'Nao informado' }}</div>
      </div>
    </div>
  </section>

  <ConfirmModal
    :show="Boolean(confirmAction)"
    :busy="actionLoading"
    :title="confirmAction === 'delete' ? 'Excluir cliente' : (isActive ? 'Inativar cliente' : 'Reativar cliente')"
    :message="confirmAction === 'delete'
      ? 'Deseja realmente excluir este cliente? O registro sera removido da operacao normal do sistema, mas permanecera preservado para fins de historico.'
      : (isActive ? 'Deseja realmente inativar este cliente?' : 'Deseja realmente reativar este cliente?')"
    @cancel="confirmAction = null"
    @confirm="confirm"
  />
</template>
