import { describe, expect, it } from 'vitest'
import { formatCnpj, formatCpf, formatDocument, formatPhone, onlyDigits } from '@/utils/documentUtils'

describe('document utils', () => {
  it('remove caracteres nao numericos', () => {
    expect(onlyDigits('12.345.678/0001-90')).toBe('12345678000190')
  })

  it('aplica mascara de CPF', () => {
    expect(formatCpf('52998224725')).toBe('529.982.247-25')
  })

  it('aplica mascara de CNPJ', () => {
    expect(formatCnpj('11222333000181')).toBe('11.222.333/0001-81')
    expect(formatDocument('CNPJ', '11222333000181')).toBe('11.222.333/0001-81')
  })

  it('aplica mascara de telefone', () => {
    expect(formatPhone('11999990000')).toBe('(11) 99999-0000')
  })
})
