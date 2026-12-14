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
        <a href="#metodo">Método</a>
        <a href="#solucoes">Soluções</a>
        <a href="#hub">Ateliê Hub</a>
        <a href="#contato">Contato</a>
      </nav>

      <a class="topbar-action" href="#contato">Conte seu problema</a>
    </header>

    <main>
      <section id="inicio" class="hero-section">
        <div class="hero-copy">
          <p class="eyebrow">Software sob medida para pequenas e médias empresas</p>
          <h1>Seu negócio não precisa se adaptar ao software.</h1>
          <p class="hero-lead">
            O software é que deve se adaptar ao seu negócio. A Ateliê Tech entende sua operação,
            identifica oportunidades e constrói soluções digitais junto com você.
          </p>
          <div class="hero-actions">
            <a class="primary-action" href="#contato">Conte-nos o seu problema</a>
            <a class="secondary-action" href="#metodo">Ver como trabalhamos</a>
          </div>
        </div>

        <div class="hero-panel" aria-label="Fluxo de atendimento da Ateliê Tech">
          <div class="panel-header">
            <span>Ateliê Tech</span>
            <strong>Diagnóstico ativo</strong>
          </div>
          <div class="workflow">
            <article v-for="step in workflow" :key="step.title" class="workflow-item">
              <span>{{ step.number }}</span>
              <div>
                <strong>{{ step.title }}</strong>
                <p>{{ step.text }}</p>
              </div>
            </article>
          </div>
        </div>
      </section>

      <section class="intro-band">
        <div>
          <strong>Software pensado para o seu negócio.</strong>
          <p>
            Não somos uma fábrica de requisitos. Somos um ateliê: antes de construir, entendemos
            contexto, pessoas, rotina, gargalos e objetivos.
          </p>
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

      <section id="solucoes" class="section-block split-section">
        <div class="section-heading">
          <p class="eyebrow">Soluções</p>
          <h2>Construímos o que melhora a operação.</h2>
          <p>
            Cada projeto começa pequeno o bastante para validar valor e sério o bastante para virar
            base de crescimento.
          </p>
        </div>

        <div class="solution-list">
          <article v-for="solution in solutions" :key="solution">
            <span></span>
            <p>{{ solution }}</p>
          </article>
        </div>
      </section>

      <section id="hub" class="hub-section">
        <div class="hub-content">
          <div class="hub-copy">
            <p class="eyebrow">Nosso primeiro cliente somos nós</p>
            <h2>Ateliê Hub</h2>
            <p>
              O próprio Ateliê usa um sistema interno para organizar contatos, oportunidades,
              diagnósticos, propostas, contratos, tarefas e evolução dos projetos.
            </p>
            <p>
              Ele nasce como MVP e evolui com problemas reais, exatamente como faremos com os
              clientes.
            </p>
          </div>

          <div class="hub-board" aria-label="Pipeline resumido do Ateliê Hub">
            <article v-for="column in hubColumns" :key="column.title">
              <strong>{{ column.title }}</strong>
              <span>{{ column.count }}</span>
            </article>
          </div>
        </div>

        <div class="cycle-flow" aria-label="Ciclo de evolução contínua do Ateliê Hub">
          <div class="cycle-heading">
            <strong>Ciclo Ateliê Tech</strong>
            <span>Da primeira conversa à evolução contínua</span>
          </div>
          <div class="cycle-map">
            <div class="cycle-wheel">
              <div class="cycle-center">
                <strong>aprender, ajustar e evoluir continuamente</strong>
              </div>
              <ol>
                <li
                  v-for="stage in lifecycleStages"
                  :key="stage.title"
                  :style="{ '--angle': stage.angle, '--reverse-angle': stage.reverseAngle }"
                >
                  <span class="cycle-segment">
                    <component :is="stage.icon" :size="26" stroke-width="2.2" aria-hidden="true" />
                    <strong>{{ stage.number }}</strong>
                    <span>{{ stage.title }}</span>
                  </span>
                </li>
              </ol>
            </div>
          </div>
          <div class="cycle-mobile">
            <ol>
              <li v-for="(stage, index) in lifecycleStages" :key="stage.title">
                <span class="cycle-step">{{ stage.title }}</span>
                <span class="cycle-arrow" aria-hidden="true">{{ index === lifecycleStages.length - 1 ? '↻' : '↓' }}</span>
              </li>
            </ol>
            <div class="cycle-center">
              <strong>aprender, ajustar e evoluir continuamente</strong>
            </div>
          </div>
        </div>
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
          <h2>Conte-nos o problema que sua empresa precisa resolver.</h2>
          <p>
            Você não precisa chegar com uma especificação pronta. Traga o contexto, os sintomas e
            os objetivos. O primeiro trabalho é descobrir a solução certa.
          </p>
        </div>
        <form class="contact-form">
          <label>
            Nome
            <input type="text" name="name" placeholder="Seu nome" />
          </label>
          <label>
            Empresa
            <input type="text" name="company" placeholder="Nome da empresa" />
          </label>
          <label>
            Problema principal
            <textarea name="problem" rows="4" placeholder="Ex.: controlamos entregas por planilhas e WhatsApp"></textarea>
          </label>
          <button type="button">Enviar diagnóstico</button>
        </form>
      </section>
    </main>
  </div>
</template>

<script setup>
import {
  ClipboardList,
  Code2,
  LayoutPanelTop,
  Rocket,
  SearchCheck,
  RefreshCw,
  Wrench,
} from '@lucide/vue'

const workflow = [
  {
    number: '01',
    title: 'Escuta',
    text: 'Entendemos rotina, gargalos e objetivos antes de propor tecnologia.',
  },
  {
    number: '02',
    title: 'Diagnóstico',
    text: 'Mapeamos prioridades e desenhamos um MVP com valor prático.',
  },
  {
    number: '03',
    title: 'Construção',
    text: 'Desenvolvemos, validamos e evoluímos junto com a operação.',
  },
]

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
  'Sistemas internos de gestão e operação',
  'Automação de processos manuais',
  'Portais para clientes, equipes e parceiros',
  'Integrações entre ferramentas já utilizadas',
  'Dashboards e indicadores de negócio',
  'MVPs para validar novas ideias digitais',
]

const hubColumns = [
  { title: 'Primeiro contato', count: 'Entrada pelo site' },
  { title: 'Diagnóstico', count: 'Problema mapeado' },
  { title: 'Proposta', count: 'Escopo priorizado' },
  { title: 'Projeto', count: 'MVP em construção' },
]

const lifecycleStages = [
  { number: '1', title: 'Planejamento', icon: ClipboardList, angle: '0deg', reverseAngle: '0deg' },
  { number: '2', title: 'Diagnóstico', icon: SearchCheck, angle: '51.4deg', reverseAngle: '-51.4deg' },
  { number: '3', title: 'Design', icon: LayoutPanelTop, angle: '102.8deg', reverseAngle: '-102.8deg' },
  { number: '4', title: 'Implementação', icon: Code2, angle: '154.2deg', reverseAngle: '-154.2deg' },
  { number: '5', title: 'Implantação', icon: Rocket, angle: '205.6deg', reverseAngle: '-205.6deg' },
  { number: '6', title: 'Evolução', icon: RefreshCw, angle: '257deg', reverseAngle: '-257deg' },
  { number: '7', title: 'Manutenção', icon: Wrench, angle: '308.4deg', reverseAngle: '-308.4deg' },
]
</script>

