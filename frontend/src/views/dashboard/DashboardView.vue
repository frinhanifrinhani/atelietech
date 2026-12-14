<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import PageHeader from '@/components/PageHeader.vue'
import { useAuthStore } from '@/stores/auth'

import DashboardBarChart from '@/components/DashboardBarChart.vue'
import DashboardStatusChart from '@/components/DashboardStatusChart.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import { getDashboard } from '@/services/dashboardService'
import { formatDate } from '@/utils/dateUtils'
const auth = useAuthStore()
const summary = ref({})
const loading = ref(true)
const failed = ref(false)
const canViewClients = computed(() => auth.hasPermission('clients.view'))
const clients = computed(() => canViewClients.value ? summary.value.clients : undefined)
const projects = computed(() => auth.hasPermission('projects.view') ? summary.value.projects : undefined)
const tasks = computed(() => auth.hasPermission('tasks.view') ? summary.value.tasks : undefined)

const metrics = computed(() => [
  ...(clients.value ? [{ label: 'Clientes ativos', value: clients.value.active }] : []),
  ...(projects.value ? [
    { label: 'Projetos ativos', value: projects.value.active },
    { label: 'Projetos concluídos', value: projects.value.completed },
  ] : []),
  ...(tasks.value ? [
    { label: 'Tarefas abertas', value: tasks.value.open },
    { label: 'Tarefas em andamento', value: tasks.value.in_progress },
    { label: 'Tarefas concluídas', value: tasks.value.completed },
  ] : []),
])

async function load() {
  loading.value = true
  failed.value = false

  try {
    summary.value = await getDashboard()
  } catch {
    failed.value = true
  } finally {
    loading.value = false
  }
}

onMounted(load)

const moduleCards = computed(() => [
  {
    title: 'Clientes',
    description: 'Consulte e organize os clientes atendidos pelo Atelie Tech.',
    route: '/clients',
    icon: 'C',
    permission: 'clients.view',
  },
  {
    title: 'Projetos',
    description: 'Acompanhe contratos, escopos e evolucao dos projetos ativos.',
    route: '/projects',
    icon: 'P',
    permission: 'projects.view',
  },
  {
    title: 'Kanban',
    description: 'Visualize o fluxo operacional dos projetos por etapa.',
    route: '/projects/kanban',
    icon: 'K',
    permission: 'kanban.view',
    requiresProjects: true,
  },
  {
    title: 'Usuarios',
    description: 'Gerencie acessos, perfis e dados dos usuarios da plataforma.',
    route: '/users',
    icon: 'U',
    permission: 'users.view',
  },
  {
    title: 'Tarefas por projeto',
    description: 'Abra um projeto para gerenciar tarefas em Kanban ou lista.',
    route: '/projects',
    icon: 'T',
    permission: 'tasks.view',
    requiresProjects: true,
  },
  {
    title: 'Etapas',
    description: 'Configure as etapas do processo usadas no acompanhamento.',
    route: '/process-stages',
    icon: 'E',
    permission: 'process_stages.view',
  },
  {
    title: 'Fluxo das Tarefas',
    description: 'Defina as raias e regras do fluxo de tarefas dos projetos.',
    route: '/task-workflow-stages',
    icon: 'F',
    permission: 'task_workflow_stages.view',
  },
].filter((card) => auth.hasPermission(card.permission) && (!card.requiresProjects || auth.hasPermission('projects.view'))))
</script>

<template>
  <PageHeader title="Dashboard" subtitle="Visão operacional de clientes, projetos e tarefas" />

  <div v-if="loading" class="panel p-3 mb-3" role="status">
    <LoadingSpinner label="Carregando dashboard" />
  </div>
  <div v-else-if="failed" class="alert alert-danger d-flex flex-wrap align-items-center justify-content-between gap-2" role="alert">
    <span>Não foi possível carregar o Dashboard.</span>
    <button class="btn btn-outline-danger btn-sm" type="button" @click="load">Tentar novamente</button>
  </div>
  <p v-else-if="!metrics.length" class="panel p-3">Não há informações disponíveis para o seu perfil.</p>
  <template v-else>
    <div class="row row-cols-2 row-cols-md-3 row-cols-xxl-6 g-3 mb-3">
      <div v-for="metric in metrics" :key="metric.label" class="col">
        <section class="panel dashboard-metric h-100">
          <h2 class="metric-label">{{ metric.label }}</h2>
          <div class="metric-value">{{ metric.value }}</div>
        </section>
      </div>
    </div>

    <div v-if="projects || tasks" class="row g-3 mb-3">
      <div v-if="projects" class="col-12 col-xl">
        <DashboardBarChart title="Projetos por Etapa do Processo" :rows="projects.by_stage" empty-label="Nenhuma etapa disponível." />
      </div>
      <div v-if="tasks" class="col-12 col-xl">
        <DashboardStatusChart :rows="tasks.by_status" />
      </div>
    </div>

    <section v-if="projects" class="panel p-3 mb-3">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h2 class="h5 mb-0">Projetos em andamento</h2>
        <RouterLink v-if="projects.has_more" :to="{ name: 'projects.index' }">Ver todos os projetos</RouterLink>
      </div>
      <p v-if="!projects.recent.length" class="text-muted-strong mb-0">Nenhum projeto em andamento.</p>
      <div v-else class="table-responsive">
        <table class="table align-middle mb-0" aria-label="Projetos em andamento">
          <thead>
            <tr>
              <th scope="col">Projeto</th>
              <th v-if="canViewClients" scope="col">Cliente</th>
              <th scope="col">Etapa atual</th>
              <th scope="col">Iteração</th>
              <th scope="col">Atualizado em</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="project in projects.recent" :key="project.id">
              <td><RouterLink :to="{ name: 'projects.show', params: { id: project.id } }">{{ project.name }}</RouterLink></td>
              <td v-if="canViewClients">{{ project.client?.name ?? 'Indisponível' }}</td>
              <td>{{ project.current_process_stage?.name ?? 'Sem etapa' }}</td>
              <td>{{ project.iteration_number }}</td>
              <td>{{ formatDate(project.updated_at, '—') }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </template>

  <section class="panel module-card-panel">
    <div class="module-card-panel-header">
      <div>
        <div class="metric-label">Modulos disponiveis</div>
        <h2>Continue pelo modulo que precisa operar agora.</h2>
      </div>
    </div>

    <div v-if="moduleCards.length" class="module-card-grid">
      <RouterLink
        v-for="card in moduleCards"
        :key="card.title"
        class="module-card"
        :to="card.route"
      >
        <span class="module-card-icon">{{ card.icon }}</span>
        <span class="module-card-content">
          <strong>{{ card.title }}</strong>
          <span>{{ card.description }}</span>
        </span>
      </RouterLink>
    </div>

    <div v-else class="module-card-empty">
      Nenhum modulo liberado para este perfil.
    </div>
  </section>
</template>

<style scoped>
.dashboard-metric {
  padding: 1rem;
  border-top: 3px solid var(--app-accent);
}

.dashboard-metric .metric-value {
  font-variant-numeric: tabular-nums;
}
</style>
