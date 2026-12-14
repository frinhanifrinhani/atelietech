import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it } from 'vitest'
import { useAuthStore } from '@/stores/auth'

describe('auth store', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
  })

  it('detecta permissao usando permissoes efetivas do usuario', () => {
    const auth = useAuthStore()

    auth.user = {
      id: 1,
      name: 'Usuario Teste',
      permissions: ['users.view', 'users.create'],
      role: { id: 1, name: 'Nome Alterado' },
    }

    expect(auth.hasPermission('users.view')).toBe(true)
    expect(auth.hasPermission('users.update')).toBe(false)
  })

  it('limpa token e usuario ao encerrar sessao local', () => {
    const auth = useAuthStore()

    auth.user = { id: 1, permissions: [] }
    auth.token = 'token-local'
    localStorage.setItem('atelie_tech_token', 'token-local')

    auth.clearSession()

    expect(auth.user).toBeNull()
    expect(auth.token).toBeNull()
    expect(localStorage.getItem('atelie_tech_token')).toBeNull()
  })

  it('identifica quando o usuario precisa alterar a senha', () => {
    const auth = useAuthStore()

    auth.user = {
      id: 1,
      permissions: [],
      must_change_password: true,
    }

    expect(auth.mustChangePassword).toBe(true)
  })
})
