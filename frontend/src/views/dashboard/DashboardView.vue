<script setup>
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import PageHeader from '@/components/PageHeader.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const permissionsCount = computed(() => auth.permissions.length)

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
    permission: 'projects.view',
  },
  {
    title: 'Usuarios',
    description: 'Gerencie acessos, perfis e dados dos usuarios da plataforma.',
    route: '/users',
    icon: 'U',
    permission: 'users.view',
  },
  {
    title: 'Tarefas',
    description: 'Abra um projeto para gerenciar tarefas em Kanban ou lista.',
    route: '/projects',
    icon: 'T',
    permission: 'tasks.view',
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
].filter((card) => auth.hasPermission(card.permission)))
</script>

<template>
  <PageHeader title="Dashboard" subtitle="Resumo da area de trabalho e acessos disponiveis" />

  <div class="dashboard-grid">
    <section class="panel metric-panel metric-panel--wide">
      <div class="metric-label">Bem-vindo</div>
      <h2>{{ auth.user?.name }}</h2>
      <p class="text-muted-strong mb-0">
        Acompanhe os modulos liberados para o seu perfil e continue o trabalho pelo menu lateral.
      </p>
    </section>

    <section class="panel metric-panel">
      <div class="metric-label">Perfil</div>
      <div class="metric-value metric-value--text">{{ auth.role?.name || 'Nao informado' }}</div>
    </section>

    <section class="panel metric-panel">
      <div class="metric-label">Permissoes</div>
      <div class="metric-value">{{ permissionsCount }}</div>
    </section>
  </div>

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
        :key="card.route"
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
