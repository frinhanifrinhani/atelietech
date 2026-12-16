import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import AuthLayout from '@/layouts/AuthLayout.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import ChangePasswordView from '@/views/auth/ChangePasswordView.vue'
import LoginView from '@/views/auth/LoginView.vue'
import ClientCreateView from '@/views/clients/ClientCreateView.vue'
import ClientDetailView from '@/views/clients/ClientDetailView.vue'
import ClientEditView from '@/views/clients/ClientEditView.vue'
import ClientListView from '@/views/clients/ClientListView.vue'
import DashboardView from '@/views/dashboard/DashboardView.vue'
import ProjectCreateView from '@/views/projects/ProjectCreateView.vue'
import ProjectDetailView from '@/views/projects/ProjectDetailView.vue'
import ProjectKanbanView from '@/views/projects/ProjectKanbanView.vue'
import ProjectEditView from '@/views/projects/ProjectEditView.vue'
import ProjectListView from '@/views/projects/ProjectListView.vue'
import ProcessStageListView from '@/views/processStages/ProcessStageListView.vue'
import TaskWorkflowStageListView from '@/views/taskWorkflowStages/TaskWorkflowStageListView.vue'
import UserListView from '@/views/users/UserListView.vue'
import UserCreateView from '@/views/users/UserCreateView.vue'
import UserEditView from '@/views/users/UserEditView.vue'
import UserDetailView from '@/views/users/UserDetailView.vue'
import ForbiddenView from '@/views/errors/ForbiddenView.vue'
import NotFoundView from '@/views/errors/NotFoundView.vue'

export const routes = [
  {
    path: '/login',
    component: AuthLayout,
    children: [
      {
        path: '',
        name: 'login',
        component: LoginView,
        meta: { guestOnly: true },
      },
    ],
  },
  {
    path: '/forgot-password',
    component: AuthLayout,
    children: [
      {
        path: '',
        name: 'forgot-password',
        component: () => import('@/views/auth/ForgotPasswordView.vue'),
        meta: { guestOnly: true },
      },
    ],
  },
  {
    path: '/reset-password',
    component: AuthLayout,
    children: [
      {
        path: '',
        name: 'reset-password',
        component: ChangePasswordView,
        meta: { guestOnly: true },
      },
    ],
  },
  {
    path: '/change-password',
    component: AuthLayout,
    children: [
      {
        path: '',
        name: 'change-password',
        component: ChangePasswordView,
        meta: { requiresAuth: true, allowsPasswordChange: true },
      },
    ],
  },
  {
    path: '/first-access',
    component: AuthLayout,
    children: [
      {
        path: '',
        name: 'first-access',
        component: ChangePasswordView,
        meta: { guestOnly: true },
      },
    ],
  },
  {
    path: '/',
    component: AppLayout,
    meta: { requiresAuth: true },
    children: [
      {
        path: '',
        name: 'home',
      },
      {
        path: 'profile',
        name: 'profile',
        component: ChangePasswordView,
      },
      {
        path: 'dashboard',
        name: 'dashboard',
        component: DashboardView,
        meta: { requiredPermission: 'dashboard.view' },
      },
      {
        path: 'clients',
        name: 'clients.index',
        component: ClientListView,
        meta: { requiredPermission: 'clients.view' },
      },
      {
        path: 'clients/create',
        name: 'clients.create',
        component: ClientCreateView,
        meta: { requiredPermission: 'clients.create' },
      },
      {
        path: 'clients/:id',
        name: 'clients.show',
        component: ClientDetailView,
        meta: { requiredPermission: 'clients.view' },
      },
      {
        path: 'clients/:id/edit',
        name: 'clients.edit',
        component: ClientEditView,
        meta: { requiredPermission: 'clients.update' },
      },
      {
        path: 'projects',
        name: 'projects.index',
        component: ProjectListView,
        meta: { requiredPermission: 'projects.view' },
      },
      {
        path: 'projects/kanban',
        name: 'projects.kanban',
        component: ProjectKanbanView,
        meta: { requiredPermission: 'kanban.view', additionalPermissions: ['projects.view'] },
      },
      {
        path: 'projects/create',
        name: 'projects.create',
        component: ProjectCreateView,
        meta: { requiredPermission: 'projects.create' },
      },
      {
        path: 'projects/:id',
        name: 'projects.show',
        component: ProjectDetailView,
        meta: { requiredPermission: 'projects.view' },
      },
      {
        path: 'projects/:id/edit',
        name: 'projects.edit',
        component: ProjectEditView,
        meta: { requiredPermission: 'projects.update' },
      },
      {
        path: 'permissions',
        name: 'permissions.index',
        component: () => import('@/views/users/RolePermissionsView.vue'),
        meta: { administratorOnly: true },
      },
      {
        path: 'users',
        name: 'users.index',
        component: UserListView,
        meta: { requiredPermission: 'users.view' },
      },
      {
        path: 'users/create',
        name: 'users.create',
        component: UserCreateView,
        meta: { requiredPermission: 'users.create' },
      },
      {
        path: 'users/:id',
        name: 'users.show',
        component: UserDetailView,
        meta: { requiredPermission: 'users.view' },
      },
      {
        path: 'users/:id/edit',
        name: 'users.edit',
        component: UserEditView,
        meta: { requiredPermission: 'users.update' },
      },
      {
        path: 'process-stages',
        name: 'process-stages.index',
        component: ProcessStageListView,
        meta: { requiredPermission: 'process_stages.view' },
      },
      {
        path: 'task-workflow-stages',
        name: 'task-workflow-stages.index',
        component: TaskWorkflowStageListView,
        meta: { requiredPermission: 'task_workflow_stages.view' },
      },
    ],
  },
  {
    path: '/403',
    name: 'forbidden',
    component: ForbiddenView,
  },
  {
    path: '/:pathMatch(.*)*',
    name: 'not-found',
    component: NotFoundView,
  },
]

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes,
  scrollBehavior(to) {
    if (to.hash) {
      return { el: to.hash, top: 12 }
    }

    return { top: 0 }
  },
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()

  if (!auth.initialized) {
    try {
      await auth.initialize()
    } catch {
      if (to.meta.requiresAuth) {
        return { name: 'login', query: { redirect: to.fullPath } }
      }
    }
  }

  if (to.meta.guestOnly && auth.authenticated) {
    return { name: auth.mustChangePassword ? 'change-password' : 'home' }
  }

  if (to.meta.requiresAuth && !auth.authenticated) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  if (auth.authenticated && auth.mustChangePassword && !to.meta.allowsPasswordChange) {
    return { name: 'change-password' }
  }

  if (to.name === 'change-password' && auth.authenticated && !auth.mustChangePassword) {
    return { name: 'home' }
  }

  if (to.meta.administratorOnly && auth.role?.slug !== 'administrador-geral') {
    return { name: 'forbidden' }
  }

  if (to.name === 'home') {
    const destinations = [
      ['dashboard.view', 'dashboard'],
      ['projects.view', 'projects.index'],
      ['clients.view', 'clients.index'],
      ['users.view', 'users.index'],
      ['process_stages.view', 'process-stages.index'],
      ['task_workflow_stages.view', 'task-workflow-stages.index'],
    ]
    const destination = destinations.find(([permission]) => auth.hasPermission(permission))
    return { name: destination?.[1] ?? (auth.role?.slug === 'administrador-geral' ? 'permissions.index' : 'forbidden') }
  }

  const requiredPermissions = [to.meta.requiredPermission, ...(to.meta.additionalPermissions ?? [])].filter(Boolean)

  if (requiredPermissions.some((permission) => !auth.hasPermission(permission))) {
    return { name: 'forbidden' }
  }

  return true
})

export default router
