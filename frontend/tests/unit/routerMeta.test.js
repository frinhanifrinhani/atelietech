import { describe, expect, it } from 'vitest'
import { routes } from '@/router'

function flattenRoutes(items, parentMeta = {}) {
  return items.flatMap((route) => {
    const meta = { ...parentMeta, ...(route.meta || {}) }
    const current = [{ path: route.path, name: route.name, meta }]
    const children = route.children ? flattenRoutes(route.children, meta) : []
    return [...current, ...children]
  })
}

describe('router permissions', () => {
  it('protege rotas internas com autenticacao', () => {
    const allRoutes = flattenRoutes(routes)

    expect(allRoutes.find((route) => route.name === 'dashboard').meta.requiresAuth).toBe(true)
    expect(allRoutes.find((route) => route.name === 'clients.index').meta.requiresAuth).toBe(true)
    expect(allRoutes.find((route) => route.name === 'projects.index').meta.requiresAuth).toBe(true)
    expect(allRoutes.find((route) => route.name === 'projects.kanban').meta.requiresAuth).toBe(true)
    expect(allRoutes.find((route) => route.name === 'process-stages.index').meta.requiresAuth).toBe(true)
    expect(allRoutes.find((route) => route.name === 'task-workflow-stages.index').meta.requiresAuth).toBe(true)
    expect(allRoutes.find((route) => route.name === 'users.index').meta.requiresAuth).toBe(true)
    expect(allRoutes.find((route) => route.name === 'change-password').meta.requiresAuth).toBe(true)
    expect(allRoutes.find((route) => route.name === 'change-password').meta.allowsPasswordChange).toBe(true)
  })

  it('declara permissoes necessarias nas rotas de usuarios', () => {
    const allRoutes = flattenRoutes(routes)

    expect(allRoutes.find((route) => route.name === 'users.index').meta.requiredPermission).toBe('users.view')
    expect(allRoutes.find((route) => route.name === 'users.create').meta.requiredPermission).toBe('users.create')
    expect(allRoutes.find((route) => route.name === 'users.edit').meta.requiredPermission).toBe('users.update')
  })

  it('declara permissoes necessarias nas rotas de clientes', () => {
    const allRoutes = flattenRoutes(routes)

    expect(allRoutes.find((route) => route.name === 'clients.index').meta.requiredPermission).toBe('clients.view')
    expect(allRoutes.find((route) => route.name === 'clients.create').meta.requiredPermission).toBe('clients.create')
    expect(allRoutes.find((route) => route.name === 'clients.show').meta.requiredPermission).toBe('clients.view')
    expect(allRoutes.find((route) => route.name === 'clients.edit').meta.requiredPermission).toBe('clients.update')
  })

  it('declara permissoes necessarias nas rotas de projetos', () => {
    const allRoutes = flattenRoutes(routes)

    expect(allRoutes.find((route) => route.name === 'projects.index').meta.requiredPermission).toBe('projects.view')
    expect(allRoutes.find((route) => route.name === 'projects.kanban').meta).toMatchObject({
      requiredPermission: 'kanban.view',
      additionalPermissions: ['projects.view'],
    })
    expect(allRoutes.find((route) => route.name === 'projects.create').meta.requiredPermission).toBe('projects.create')
    expect(allRoutes.find((route) => route.name === 'projects.show').meta.requiredPermission).toBe('projects.view')
    expect(allRoutes.find((route) => route.name === 'projects.edit').meta.requiredPermission).toBe('projects.update')
  })

  it('declara permissoes necessarias nas rotas de etapas do processo', () => {
    const allRoutes = flattenRoutes(routes)

    expect(allRoutes.find((route) => route.name === 'process-stages.index').meta.requiredPermission).toBe('process_stages.view')
  })

  it('declara permissoes necessarias nas rotas de fluxo das tarefas', () => {
    const allRoutes = flattenRoutes(routes)

    expect(allRoutes.find((route) => route.name === 'task-workflow-stages.index').meta.requiredPermission).toBe('task_workflow_stages.view')
  })
})
