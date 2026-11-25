<script setup>
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import logoUrl from '@/assets/logo.svg'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()

const userName = computed(() => auth.user?.name || 'Usuario')
const roleName = computed(() => auth.role?.name || 'Perfil nao informado')
const initials = computed(() => userName.value
  .split(' ')
  .filter(Boolean)
  .slice(0, 2)
  .map((part) => part[0])
  .join('')
  .toUpperCase())

async function logout() {
  await auth.logout()
  router.push({ name: 'login' })
}
</script>

<template>
  <div class="app-shell">
    <aside class="app-sidebar">
      <div class="sidebar-brand">
        <RouterLink class="brand-main" to="/" aria-label="Ateliê Tech - Início">
          <img class="brand-logo" :src="logoUrl" alt="" />
          <span class="brand-name">
            <span>Ateliê</span>
            <small>Tech</small>
          </span>
        </RouterLink>
        <div class="brand-subtitle">Workspace</div>
      </div>

      <nav class="sidebar-nav nav flex-column">
        <div class="sidebar-section-label">Operacao</div>
        <RouterLink v-if="auth.hasPermission('dashboard.view')" class="nav-link" to="/dashboard">
          <span class="nav-icon">D</span>
          <span>Dashboard</span>
        </RouterLink>
        <RouterLink v-if="auth.hasPermission('clients.view')" class="nav-link" to="/clients">
          <span class="nav-icon">C</span>
          <span>Clientes</span>
        </RouterLink>
        <RouterLink v-if="auth.hasPermission('projects.view')" class="nav-link" to="/projects">
          <span class="nav-icon">P</span>
          <span>Projetos</span>
        </RouterLink>
        <RouterLink v-if="auth.hasPermission('projects.view') && auth.hasPermission('kanban.view')" class="nav-link" to="/projects/kanban">
          <span class="nav-icon">K</span>
          <span>Kanban</span>
        </RouterLink>
        <RouterLink v-if="auth.hasPermission('tasks.view')" class="nav-link" to="/projects">
          <span class="nav-icon">T</span>
          <span>Tarefas</span>
        </RouterLink>
        <div v-if="auth.hasPermission('users.view') || auth.role?.slug === 'administrador-geral'" class="sidebar-nav-group">
          <div class="sidebar-section-label">Administracao</div>
          <RouterLink v-if="auth.hasPermission('users.view')" class="nav-link" to="/users">
            <span class="nav-icon">U</span>
            <span>Usuarios</span>
          </RouterLink>
          <RouterLink v-if="auth.role?.slug === 'administrador-geral'" class="nav-link" to="/permissions">
            <span class="nav-icon">P</span>
            <span>Permissões</span>
          </RouterLink>
        </div>
        <div v-if="auth.hasPermission('process_stages.view') || auth.hasPermission('task_workflow_stages.view')" class="sidebar-nav-group">
          <div class="sidebar-section-label">Configuracoes</div>
          <RouterLink v-if="auth.hasPermission('process_stages.view')" class="nav-link" to="/process-stages">
            <span class="nav-icon">E</span>
            <span>Etapas</span>
          </RouterLink>
          <RouterLink v-if="auth.hasPermission('task_workflow_stages.view')" class="nav-link" to="/task-workflow-stages">
            <span class="nav-icon">F</span>
            <span>Fluxo das Tarefas</span>
          </RouterLink>
        </div>
      </nav>

      <div class="user-chip">
        <div class="avatar-initials">{{ initials || 'U' }}</div>
        <div class="min-w-0">
          <div class="fw-semibold text-truncate">{{ userName }}</div>
          <div class="small text-muted-strong text-truncate">{{ roleName }}</div>
        </div>
      </div>
    </aside>

    <div class="app-main">
      <header class="app-header">
        <div class="header-context">
          <div class="small text-muted-strong">Sessao atual</div>
          <div class="fw-semibold">{{ roleName }}</div>
        </div>
        <div class="header-search">
          <input class="form-control" type="search" placeholder="Digite para buscar" disabled>
        </div>
        <div class="header-actions">
          <button class="header-icon-button" type="button" aria-label="Notificacoes" disabled>
            <span class="notification-dot"></span>
          </button>
          <div class="dropdown">
            <button class="btn btn-outline-secondary btn-sm dropdown-toggle d-flex align-items-center gap-2"
              type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Meu perfil">
              <span class="avatar-initials avatar-initials--sm" aria-hidden="true">{{ initials || 'U' }}</span>
              <span class="d-none d-md-inline">{{ userName }}</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><RouterLink class="dropdown-item" :to="{ name: 'profile' }">Meu perfil</RouterLink></li>
              <li><hr class="dropdown-divider" /></li>
              <li><button type="button" class="dropdown-item" :disabled="auth.loading" @click="logout">Sair</button></li>
            </ul>
          </div>
        </div>
      </header>

      <main class="content-wrap">
        <div v-if="auth.accessDeniedMessage" class="alert alert-warning alert-dismissible fade show" role="alert">
          {{ auth.accessDeniedMessage }}
          <button type="button" class="btn-close" @click="auth.accessDeniedMessage = ''"></button>
        </div>
        <RouterView />
      </main>
    </div>
  </div>
</template>
