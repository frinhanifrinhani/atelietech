<script setup>
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import ErrorAlert from '@/components/ErrorAlert.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import PageHeader from '@/components/PageHeader.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { api, extractErrorMessage } from '@/services/api'
import { getUser } from '@/services/userService'
import { useAuthStore } from '@/stores/auth'
import { formatDate } from '@/utils/dateUtils'

const auth = useAuthStore()
const route = useRoute()

const user = ref(null)
const loading = ref(false)
const message = ref('')
const projects = ref([])
const projectQuery = ref('')
const projectSelection = ref([])
const projectError = ref('')
const projectBusy = ref(false)
async function loadProjects() {
  if (!auth.hasPermission('users.projects')) return
  try { projects.value = (await api.get(`/users/${route.params.id}/projects`)).data.data }
  catch (error) { projectError.value = extractErrorMessage(error, 'Não foi possível carregar os projetos.') }
}
function selectProject() {
  const item = projects.value.find(p => !p.linked && (p.name + ' — ' + (p.client || 'Sem cliente')) === projectQuery.value)
  if (item && !projectSelection.value.includes(item.id)) projectSelection.value.push(item.id)
  if (item) projectQuery.value = ''
}
async function addProjects() {
  selectProject()
  if (!projectSelection.value.length) return
  projectBusy.value = true; projectError.value = ''
  try { projects.value = (await api.post(`/users/${user.value.id}/projects`, { project_ids: projectSelection.value })).data.data; projectSelection.value = []; projectQuery.value = '' }
  catch (error) { projectError.value = extractErrorMessage(error, 'Não foi possível vincular os projetos.') }
  finally { projectBusy.value = false }
}
async function removeProject(id) {
  projectBusy.value = true; projectError.value = ''
  try { projects.value = (await api.delete(`/users/${user.value.id}/projects/${id}`)).data.data }
  catch (error) { projectError.value = extractErrorMessage(error, 'Não foi possível desvincular o projeto.') }
  finally { projectBusy.value = false }
}

async function loadUser() {
  loading.value = true
  message.value = ''

  try {
    user.value = await getUser(route.params.id)
  } catch (error) {
    message.value = extractErrorMessage(error, 'Nao foi possivel carregar o usuario.')
  } finally {
    loading.value = false
  }
}

onMounted(async () => { await loadUser(); if (user.value) await loadProjects() })
</script>

<template>
  <PageHeader title="Detalhes do usuario" subtitle="Informacoes retornadas pela API">
    <template #actions>
      <RouterLink v-if="user && auth.hasPermission('users.update')" class="btn btn-outline-primary" :to="`/users/${user.id}/edit`">
        Editar
      </RouterLink>
    </template>
  </PageHeader>

  <div v-if="loading" class="panel p-4">
    <LoadingSpinner label="Carregando usuario" />
  </div>

  <ErrorAlert v-else-if="message" :message="message" />

  <section v-else-if="user" class="panel p-4">
    <div class="row g-4">
      <div class="col-12 col-lg-6">
        <div class="text-muted-strong small mb-1">Nome</div>
        <div class="fw-semibold">{{ user.name }}</div>
      </div>
      <div class="col-12 col-lg-6">
        <div class="text-muted-strong small mb-1">E-mail</div>
        <div class="fw-semibold">{{ user.email }}</div>
      </div>
      <div class="col-12 col-lg-6">
        <div class="text-muted-strong small mb-1">Perfil</div>
        <div class="fw-semibold">{{ user.role?.name || 'Nao informado' }}</div>
      </div>
      <div class="col-12 col-lg-6">
        <div class="text-muted-strong small mb-1">Situacao</div>
        <StatusBadge :active="user.is_active" :pending="user.must_change_password" />
      </div>
      <div class="col-12 col-lg-6">
        <div class="text-muted-strong small mb-1">Criado em</div>
        <div>{{ formatDate(user.created_at) }}</div>
      </div>
      <div class="col-12 col-lg-6">
        <div class="text-muted-strong small mb-1">Atualizado em</div>
        <div>{{ formatDate(user.updated_at) }}</div>
      </div>
    </div>
  </section>
  <section v-if="user && auth.hasPermission('users.projects')" class="panel p-4 mt-3">
    <h2 class="fs-5">Projetos vinculados</h2>
    <ErrorAlert v-if="projectError" :message="projectError" />
    <ul v-if="projects.some(p => p.linked)" class="list-group mb-3">
      <li v-for="project in projects.filter(p => p.linked)" :key="project.id" class="list-group-item d-flex justify-content-between align-items-center gap-2">
        <span>{{ project.name }} <small class="text-muted">{{ project.client }}</small></span>
        <button type="button" class="btn btn-outline-danger btn-sm" :disabled="projectBusy" @click="removeProject(project.id)">Desvincular</button>
      </li>
    </ul>
    <p v-else>Nenhum projeto vinculado.</p>
    <form class="d-flex flex-wrap gap-2" @submit.prevent="addProjects">
      <div class="task-assignment-field">
        <label for="user-project-search" class="form-label">Buscar projetos</label>
        <div class="assignee-autocomplete">
          <span v-for="project in projects.filter(p => projectSelection.includes(p.id))" :key="project.id" class="rule-badge">{{ project.name }} <button type="button" class="btn btn-sm btn-link p-0 ms-2" @click="projectSelection = projectSelection.filter(id => id !== project.id)">Remover</button></span>
          <input id="user-project-search" v-model="projectQuery" type="text" list="user-project-options" placeholder="Informe um ou mais projetos" @input="selectProject" @change="selectProject" @blur="selectProject" @keydown.enter.prevent="selectProject" />
        </div>
        <datalist id="user-project-options"><option v-for="project in projects.filter(p => !p.linked && !projectSelection.includes(p.id))" :key="project.id" :value="project.name + ' — ' + (project.client || 'Sem cliente')" /></datalist>
      </div>
      <button class="btn btn-accent align-self-end" :disabled="projectBusy || !projectSelection.length">Vincular projetos</button>
    </form>
  </section>
</template>
