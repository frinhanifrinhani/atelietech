<script setup>
import { computed, onMounted, ref } from 'vue'
import PageHeader from '@/components/PageHeader.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import { api, extractErrorMessage } from '@/services/api'

const groupNames = {
  dashboard: 'Dashboard', kanban: 'Kanban', users: 'Usuários', clients: 'Clientes', projects: 'Projetos',
  process_stages: 'Etapas do processo', sprints: 'Sprints', tasks: 'Tarefas', subtasks: 'Subtarefas',
  task_workflow_stages: 'Fluxo das tarefas', attachments: 'Anexos',
}
const actionNames = {
  participants: 'Acessar participantes do projeto', projects: 'Gerenciar projetos do usuário',
  view: 'Visualizar', history: 'Visualizar histórico', create: 'Criar', update: 'Editar', activate: 'Alterar situação',
  inactivate: 'Inativar', delete: 'Excluir', move: 'Mover', start_iteration: 'Iniciar iteração',
  complete: 'Concluir', cancel: 'Cancelar', start: 'Iniciar', finish: 'Finalizar', reorder: 'Reordenar', assign: 'Atribuir', upload: 'Enviar', transfer_sprint: 'Transferir entre sprints',
}

const roles = ref([])
const permissions = ref([])
const roleId = ref(null)
const selected = ref([])
const loading = ref(true)
const saving = ref(false)
const reloadRequired = ref(false)
const error = ref('')
const message = ref('')
const role = computed(() => roles.value.find(({ id }) => id === roleId.value))
const editableIds = computed(() => new Set(permissions.value.filter((item) => !item.reserved).map(({ id }) => id)))
const groups = computed(() => {
  const items = new Map()
  for (const permission of permissions.value) {
    if (permission.slug.startsWith('process_stages.') || ['kanban.view', 'projects.move', 'projects.start_iteration'].includes(permission.slug)) continue
    const [group, action] = permission.slug.split('.')
    if (!items.has(group)) items.set(group, [])
    items.get(group).push({ ...permission, label: actionNames[action] ?? permission.description ?? permission.slug })
  }
  return items
})
const changedIds = computed(() => {
  const previous = new Set(role.value?.permission_ids ?? [])
  const current = new Set(selected.value)
  return new Set([...previous, ...current].filter((id) => previous.has(id) !== current.has(id)))
})
const dirty = computed(() => changedIds.value.size > 0)

function selectRole() {
  selected.value = [...(role.value?.permission_ids ?? [])]
  message.value = ''
  if (!reloadRequired.value) error.value = ''
}

async function load() {
  loading.value = true
  reloadRequired.value = false
  error.value = ''
  try {
    const { data } = await api.get('/role-permissions')
    roles.value = data.roles
    permissions.value = data.permissions
    roleId.value = roles.value.find(({ id }) => id === roleId.value)?.id ?? roles.value[0]?.id
    selectRole()
  } catch (failure) {
    reloadRequired.value = true
    error.value = extractErrorMessage(failure, 'Não foi possível carregar as permissões.')
  } finally {
    loading.value = false
  }
}

async function save() {
  const profile = role.value
  if (!profile?.editable || !dirty.value || saving.value || reloadRequired.value) return

  saving.value = true
  message.value = ''
  error.value = ''
  try {
    const { data } = await api.put('/role-permissions/' + profile.id, {
      permission_ids: selected.value.filter((id) => editableIds.value.has(id)),
      previous_permission_ids: profile.permission_ids.filter((id) => editableIds.value.has(id)),
    })
    profile.permission_ids = data.permission_ids
    selected.value = [...data.permission_ids]
    message.value = 'Permissões salvas.'
  } catch (failure) {
    error.value = extractErrorMessage(failure, 'Não foi possível salvar as permissões.')
    reloadRequired.value = failure.response?.status === 409
  } finally {
    saving.value = false
  }
}

onMounted(load)
</script>

<template>
  <PageHeader title="Permissões" subtitle="Defina o que os usuários de cada perfil podem acessar e fazer." />

  <div v-if="loading" class="panel p-4"><LoadingSpinner label="Carregando permissões" /></div>
  <template v-else>
    <div v-if="error" class="alert alert-danger" role="alert">
      {{ error }}
      <button v-if="reloadRequired" type="button" class="btn btn-outline-danger btn-sm ms-2" @click="load">Recarregar</button>
    </div>
    <div v-if="message" class="alert alert-success" role="status">{{ message }}</div>
    <form v-if="role" class="panel entity-form permissions-form" @submit.prevent="save">
      <div class="permissions-profile">
        <label for="permission-role" class="form-label">Perfil</label>
        <select id="permission-role" v-model="roleId" class="form-select role-select" :disabled="saving" @change="selectRole">
          <option v-for="profile in roles" :key="profile.id" :value="profile.id">{{ profile.name }}</option>
        </select>
        <p v-if="!role.editable" class="form-text mb-0">Perfil somente leitura.</p>
      </div>

      <div class="permission-grid">
        <fieldset v-for="[group, items] in groups" :key="group" class="permission-group" :disabled="!role.editable || saving || reloadRequired">
          <legend class="section-heading">{{ groupNames[group] ?? group }}</legend>
          <div v-for="item in items" :key="item.id" class="form-check">
            <input :id="'permission-' + item.id" v-model="selected" class="form-check-input" type="checkbox" :value="item.id" :disabled="item.reserved">
            <label class="form-check-label" :for="'permission-' + item.id">
              {{ item.label }}
              <small v-if="changedIds.has(item.id)" class="badge text-bg-warning ms-1">Alterada</small>
              <small v-if="item.reserved && role.editable" class="text-muted-strong">(administrativo)</small>
            </label>
          </div>
        </fieldset>
      </div>

      <div v-if="role.editable" class="entity-form-actions">
        <span class="me-auto align-self-center" role="status" aria-atomic="true">{{ dirty ? changedIds.size + (changedIds.size === 1 ? ' alteração pendente' : ' alterações pendentes') : '' }}</span>
        <button type="button" class="btn btn-outline-secondary" :disabled="!dirty || saving" @click="selectRole">Descartar alterações</button>
        <button type="submit" class="btn btn-accent" :disabled="!dirty || saving || reloadRequired">
          {{ saving ? 'Salvando…' : 'Salvar permissões' }}
        </button>
      </div>
    </form>
    <p v-else-if="!error" class="panel p-4">Nenhum perfil cadastrado.</p>
  </template>
</template>

<style scoped>
.permissions-form {
  --permissions-inset: clamp(1rem, 2.5vw, 1.375rem);

}

.permissions-profile {
  padding: var(--permissions-inset);
  border-bottom: 1px solid var(--app-border-soft);
}

.role-select {
  max-width: 24rem;
}

.permission-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, max(14rem, (100% - 3rem) / 4)), 1fr));
  align-items: start;
  gap: 1rem;
  padding: var(--permissions-inset);
}

.permission-group {
  min-width: 0;
  padding: 1rem;
  border: 1px solid var(--app-border);
  border-radius: 0.625rem;
  background: var(--app-surface-muted);
}

.permission-group .section-heading {
  float: none;
  width: auto;
  margin: 0;
  padding: 0 0.375rem;
  background: var(--app-surface);
}

.permission-group .form-check + .form-check {
  margin-top: 0.35rem;
}

.permissions-form .entity-form-actions {
  position: sticky;
  bottom: 0;
  z-index: 1;
  flex-wrap: wrap;
  margin-top: 0;
  padding: 1rem var(--permissions-inset);
}
</style>
