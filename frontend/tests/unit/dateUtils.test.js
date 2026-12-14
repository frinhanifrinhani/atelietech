import { describe, expect, it } from 'vitest'
import { formatDate } from '@/utils/dateUtils'

describe('date utils', () => {
  it('formata datas ISO no padrao dd/mm/yyyy', () => {
    expect(formatDate('2026-08-25T02:20:42.000000Z')).toBe('25/08/2026')
  })

  it('formata datas simples no padrao dd/mm/yyyy', () => {
    expect(formatDate('2026-08-25')).toBe('25/08/2026')
  })

  it('retorna fallback quando a data nao existe ou e invalida', () => {
    expect(formatDate(null)).toBe('Nao informado')
    expect(formatDate('valor-invalido', '-')).toBe('-')
  })
})
