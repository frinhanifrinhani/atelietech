<script setup>
const fieldLabels = {
  name: 'Nome', title: 'Título', description: 'Descrição', email: 'E-mail', password: 'Senha',
  current_password: 'Senha atual', password_confirmation: 'Confirmação de senha', token: 'Link',
  role_id: 'Perfil', client_id: 'Cliente', project_id: 'Projeto', status_id: 'Status',
  company_name: 'Nome do cliente', document_type: 'Tipo de documento', document_number: 'Documento',
  phone: 'Telefone', address: 'Endereço', postal_code: 'CEP', street: 'Rua', city: 'Cidade',
  state: 'Estado', business_area: 'Área de atuação', initial_project_summary: 'Resumo do projeto',
  to_process_stage_id: 'Etapa de destino', task_workflow_stage_id: 'Raia de destino',
  justification: 'Justificativa', responsible_user_id: 'Responsável', collaborator_user_ids: 'Colaboradores',
  due_date: 'Prazo', file: 'Arquivo', attachments: 'Anexos', sort_order: 'Ordem',
}

function labelFor(field) {
  return fieldLabels[field.split('.')[0]]
}

defineProps({
  message: {
    type: String,
    default: '',
  },
  errors: {
    type: Object,
    default: () => ({}),
  },
})
</script>

<template>
  <div v-if="message || Object.keys(errors).length" class="alert alert-danger" role="alert">
    <div v-if="message">{{ message }}</div>
    <ul v-if="Object.keys(errors).length" class="mb-0 mt-2 ps-3">
      <li v-for="(messages, field) in errors" :key="field">
        <strong v-if="labelFor(field)">{{ labelFor(field) }}:</strong> {{ Array.isArray(messages) ? messages.join(' ') : messages }}
      </li>
    </ul>
  </div>
</template>
