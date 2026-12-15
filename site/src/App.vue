<template>
  <div class="site-shell">
    <header class="topbar">
      <a class="brand" href="#inicio" aria-label="Ateliê Tech - início">
        <img src="/logo.svg" alt="" />
        <span>
          <strong>Ateliê</strong>
          <small>Tech</small>
        </span>
      </a>

      <nav class="nav-links" aria-label="Navegação principal">
        <a href="#solucoes">Soluções</a>
        <a href="#metodo">Método</a>
        <a href="#hub">Ateliê Hub</a>
      </nav>

      <a class="topbar-action" href="#contato">Contato</a>
    </header>

    <main>
      <section id="inicio" class="hero-section">
        <div class="hero-copy">
          <h1>Sistemas sob medida para pequenas e médias empresas</h1>
          <p class="hero-lead">
            Seu negócio não precisa se adaptar ao software. Criamos sistemas para organizar sua operação, reduzir retrabalho e conectar as ferramentas que sua equipe já usa.
          </p>
          <div class="hero-actions">
            <a class="primary-action" href="#contato">Conversar sobre meu projeto</a>
            <a class="secondary-action" href="#solucoes">Ver exemplos de soluções</a>
          </div>
        </div>
      </section>

      <section id="solucoes" class="section-block">
        <div class="section-heading">
          <p class="eyebrow">Soluções</p>
          <h2>O que podemos resolver na sua operação</h2>
        </div>

        <div class="solution-grid">
          <article v-for="solution in solutions" :key="solution.title">
            <h3>{{ solution.title }}</h3>
            <p>{{ solution.text }}</p>
          </article>
        </div>
      </section>

      <section id="metodo" class="section-block">
        <div class="section-heading">
          <p class="eyebrow">Como trabalhamos</p>
          <h2>Do problema real ao sistema em uso.</h2>
        </div>

        <div class="method-grid">
          <article v-for="item in method" :key="item.title" class="method-card">
            <span>{{ item.number }}</span>
            <h3>{{ item.title }}</h3>
            <p>{{ item.text }}</p>
          </article>
        </div>
      </section>

      <section id="hub" class="hub-section">
        <div class="hub-copy">
          <p class="eyebrow">Um exemplo da nossa operação</p>
          <h2>Ateliê Hub</h2>
          <p>
            Criamos e usamos o Ateliê Hub para acompanhar clientes, projetos e tarefas em um só lugar.
            No painel, a equipe vê em que etapa estão os projetos e quais tarefas ainda estão abertas.
          </p>
        </div>

        <figure class="hub-preview">
          <img
            :src="hubDashboard"
            width="1440"
            height="1050"
            loading="lazy"
            alt="Painel do Ateliê Hub com indicadores de clientes, projetos e tarefas e gráficos por etapa e status"
          />
          <figcaption>Painel do Ateliê Hub com dados fictícios de demonstração.</figcaption>
        </figure>
      </section>

      <section class="section-block proof-section">
        <div class="section-heading">
          <p class="eyebrow">Para quem fazemos</p>
          <h2>Empresas que cresceram com planilhas, mensagens e controles improvisados.</h2>
        </div>
        <div class="proof-grid">
          <article>
            <strong>PMEs em organização</strong>
            <p>Operações que já vendem, entregam e atendem, mas precisam reduzir retrabalho.</p>
          </article>
          <article>
            <strong>Processos dependentes de pessoas-chave</strong>
            <p>Conhecimento importante que precisa virar fluxo, dado e rotina confiável.</p>
          </article>
          <article>
            <strong>Negócios prontos para evoluir</strong>
            <p>Quando um sistema pronto limita mais do que ajuda, desenhamos algo sob medida.</p>
          </article>
        </div>
      </section>

      <section id="contato" class="contact-section">
        <div>
          <p class="eyebrow">Vamos começar pelo diagnóstico</p>
          <h2>Vamos conversar sobre seu projeto</h2>
          <p>
            Conte como sua equipe trabalha hoje e o que você gostaria de melhorar. Sua mensagem abre uma conversa com a Ateliê Tech no WhatsApp.
          </p>
        </div>
        <form class="contact-form" @submit.prevent="openWhatsApp">
          <label>
            Nome
            <input type="text" name="name" autocomplete="name" maxlength="120" required placeholder="Seu nome" />
          </label>
          <label>
            Empresa (opcional)
            <input type="text" name="company" autocomplete="organization" maxlength="120" placeholder="Nome da empresa" />
          </label>
          <label>
            O que você gostaria de melhorar?
            <textarea name="problem" rows="4" maxlength="1000" required placeholder="Ex.: controlamos entregas por planilhas e WhatsApp"></textarea>
          </label>
          <div hidden>
            <label>Site <input name="website" autocomplete="off" tabindex="-1" /></label>
          </div>
          <button class="whatsapp-action" type="submit" :disabled="contactPending">
            <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="22" height="22" fill="currentColor">
              <path d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.64.07-.3-.15-1.25-.46-2.38-1.47-.88-.79-1.48-1.77-1.65-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.21-.24-.58-.49-.5-.67-.51l-.57-.01c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.49s1.07 2.89 1.22 3.09c.15.2 2.1 3.21 5.09 4.5.71.31 1.27.49 1.7.63.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.42.25-.7.25-1.3.17-1.42-.07-.13-.27-.2-.57-.35M12.04 21.8a9.75 9.75 0 0 1-4.98-1.37l-.36-.22-3.7.97.99-3.6-.24-.37A9.78 9.78 0 1 1 12.04 21.8m8.32-18.12A11.75 11.75 0 0 0 1.9 17.87L.23 24l6.26-1.64a11.74 11.74 0 0 0 5.55 1.41h.01A11.76 11.76 0 0 0 20.36 3.68"/>
            </svg>
            {{ contactPending ? 'Preparando mensagem…' : 'Continuar no WhatsApp' }}
          </button>
          <small>Revise e envie a mensagem no WhatsApp.</small>
          <small v-if="contactError" role="alert">{{ contactError }}</small>
        </form>
      </section>
    </main>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import hubDashboard from './assets/atelie-hub-dashboard.jpg'

const apiHost = (import.meta.env.VITE_API_HOST ?? '').trim().replace(/\/+$/, '')
const contactUrl = `${apiHost}/api/v1/contact/whatsapp`
const contactError = ref('')
const contactPending = ref(false)

async function openWhatsApp(event) {
  if (contactPending.value) return

  const fields = new FormData(event.currentTarget)
  const contact = Object.fromEntries(fields)
  if (!contact.name.trim() || !contact.problem.trim()) {
    contactError.value = 'Preencha seu nome e descreva o problema.'
    return
  }

  contactError.value = ''
  contactPending.value = true
  try {
    const response = await fetch(contactUrl, {
      method: 'POST',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
      body: JSON.stringify(contact),
    })

    if (response.status === 429) {
      contactError.value = 'Muitas tentativas. Aguarde um minuto e tente novamente.'
      return
    }

    if (!response.ok) throw new Error('Falha ao preparar contato')

    const { url } = await response.json()
    window.location.assign(url)
  } catch {
    contactError.value = 'Não foi possível abrir o WhatsApp. Tente novamente em instantes.'
  } finally {
    contactPending.value = false
  }
}

const method = [
  {
    number: '01',
    title: 'Entender',
    text: 'Conversamos com quem vive o processo e traduzimos o problema em decisão técnica.',
  },
  {
    number: '02',
    title: 'Desenhar',
    text: 'Priorizamos o essencial, evitando sistemas grandes antes de existir clareza.',
  },
  {
    number: '03',
    title: 'Construir',
    text: 'Entregamos incrementos funcionais, testáveis e preparados para evoluir.',
  },
  {
    number: '04',
    title: 'Evoluir',
    text: 'Acompanhamos uso real, ajustamos fluxos e transformamos aprendizado em produto.',
  },
]

const solutions = [
  {
    title: 'Acompanhar entregas',
    text: 'Veja prazos, responsáveis e status em um painel, sem cruzar várias planilhas.',
  },
  {
    title: 'Centralizar pedidos',
    text: 'Reúna os pedidos que chegam pelo WhatsApp e acompanhe o que ainda precisa de resposta.',
  },
  {
    title: 'Dar visibilidade aos clientes',
    text: 'Ofereça um portal para abrir solicitações e acompanhar o andamento de cada atendimento.',
  },
]

</script>

