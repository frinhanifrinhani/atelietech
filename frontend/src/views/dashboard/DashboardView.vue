<script setup>
import { computed } from 'vue'
import PageHeader from '@/components/PageHeader.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const permissionsCount = computed(() => auth.permissions.length)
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
</template>
