// Run with NODE_PATH pointing to an installed Playwright package and Vite on port 5174.
const { chromium } = require('playwright')
const assert = require('node:assert/strict')
const path = require('node:path')
const os = require('node:os')

async function check(viewport) {
  const browser = await chromium.launch({ channel: 'chrome', headless: true, args: ['--disable-gpu'] })
  let page
  try {
    page = await browser.newPage({ viewport, reducedMotion: 'reduce' })
    const errors = []
    page.on('pageerror', (error) => errors.push(error.message))
    const project = { id: 10, name: 'Projeto QA', iteration_number: 1, status: { slug: 'ATIVO', name: 'Ativo' }, current_process_stage: { id: 1, name: 'Implementacao' } }
    let task = null
    const attachments = []
    const calls = []
    await page.addInitScript(() => localStorage.setItem('atelie_tech_token', 'qa-simulated-session'))
    await page.route(/\/(v1|api)\//, async (route) => {
      const request = route.request()
      const endpoint = new URL(request.url()).pathname.replace(/^\/(v1|api)/, '')
      const method = request.method()
      const json = (data) => route.fulfill({ json: { data } })
      if (endpoint === '/auth/me') return json({ id: 1, name: 'QA', permissions: ['projects.view', 'tasks.view', 'tasks.create', 'tasks.update', 'attachments.view', 'attachments.upload', 'subtasks.view'] })
      if (endpoint === '/projects/10') return json(project)
      if (endpoint === '/projects/10/tasks/kanban') return json({ project, stages: [{ id: 1, name: 'Aberta', tasks: task ? [task] : [] }] })
      if (endpoint === '/tasks' && method === 'POST') {
        calls.push('create')
        task = { ...request.postDataJSON(), id: 99, task_code: 'TASK-000099', project, status: { slug: 'ABERTA', name: 'Aberta' }, workflow_stage: { id: 1, name: 'Aberta' }, collaborators: [] }
        return json(task)
      }
      if (endpoint === '/tasks/99' && method === 'PATCH') {
        task = { ...task, ...request.postDataJSON() }
        return json(task)
      }
      if (endpoint === '/tasks/99/attachments') {
        if (method === 'POST') {
          assert.ok(task, 'Upload must follow task creation')
          calls.push('upload')
          const name = request.postDataBuffer().toString().match(/filename="([^"]+)"/)[1]
          attachments.push({ id: attachments.length + 1, original_name: name, size_formatted: '1 KB', uploaded_by: { name: 'QA' } })
          return json(attachments.at(-1))
        }
        return json(attachments)
      }
      return json([])
    })
    await page.goto('http://127.0.0.1:5174/projects/10')
    await page.getByRole('button', { name: 'Nova Tarefa', exact: true }).first().click()
    await page.locator('#task_title').fill('Tarefa QA')
    await page.locator('#task_description').fill('Descricao inicial')
    const file = (name) => ({ name, mimeType: 'text/plain', buffer: Buffer.from('Conteudo QA') })
    await page.locator('#task_create_attachments').setInputFiles([file('primeiro.txt'), file('segundo.txt')])
    assert.equal(await page.locator('.task-form .attachment-item').count(), 2)
    await page.screenshot({ path: path.join(os.tmpdir(), `atelietech-create-${viewport.width}.png`) })
    await page.getByRole('button', { name: 'Criar tarefa', exact: true }).click()
    await page.locator('.task-form').waitFor({ state: 'hidden' })
    assert.deepEqual(calls, ['create', 'upload', 'upload'])
    await page.getByRole('button', { name: /TASK-000099/ }).click()
    await page.locator('.attachment-item').nth(1).waitFor()
    const save = page.getByRole('button', { name: 'Salvar', exact: true })
    assert.equal(await save.isDisabled(), true)
    assert.equal(await page.locator('.task-detail-modal').getByRole('button', { name: 'Editar', exact: true }).count(), 0)
    await page.locator('#task_detail_title').fill('Titulo persistido')
    await page.locator('#task_detail_description').fill('Descricao persistida')
    await page.locator('#task_attachment_file').setInputFiles(file('terceiro.txt'))
    await page.getByRole('button', { name: 'Enviar', exact: true }).click()
    await page.getByText('Anexo enviado com sucesso.', { exact: true }).waitFor()
    assert.equal(await page.locator('#task_detail_title').inputValue(), 'Titulo persistido')
    assert.equal(await page.locator('#task_detail_description').inputValue(), 'Descricao persistida')
    await save.click()
    await page.getByText('Tarefa atualizada com sucesso.', { exact: true }).waitFor()
    assert.equal(await save.isDisabled(), true)
    await page.getByRole('button', { name: 'Fechar tarefa' }).click()
    await page.getByRole('button', { name: /TASK-000099/ }).click()
    assert.equal(await page.locator('#task_detail_description').inputValue(), 'Descricao persistida')
    await page.locator('#task_detail_description').fill('Nao salvo')
    await page.getByRole('button', { name: 'Fechar tarefa' }).click()
    await page.getByRole('button', { name: 'Continuar editando' }).click()
    assert.equal(await page.locator('#task_detail_description').inputValue(), 'Nao salvo')
    await page.screenshot({ path: path.join(os.tmpdir(), `atelietech-detail-${viewport.width}.png`) })
    const overflow = await page.locator('.task-basic-form').evaluate((element) => element.scrollWidth > element.clientWidth)
    assert.equal(overflow, false)
    await page.getByRole('button', { name: 'Fechar tarefa' }).click()
    await page.getByRole('button', { name: 'Descartar alteracoes' }).click()
    await page.locator('.task-basic-form').waitFor({ state: 'hidden' })
    assert.equal(task.description, 'Descricao persistida')
    assert.deepEqual(errors, [])
    console.log(`PASS ${viewport.width}x${viewport.height}: creation, 2 uploads, edit/save/reopen, dirty upload, continue/discard; no JS errors`)
  } catch (error) {
    await page?.screenshot({ path: path.join(os.tmpdir(), `atelietech-failure-${viewport.width}.png`), fullPage: true })
    throw error
  } finally {
    await browser.close()
  }
}

(async () => {
  await check({ width: 1440, height: 1000 })
  await check({ width: 390, height: 844 })
})().catch((error) => { console.error(error); process.exitCode = 1 })
