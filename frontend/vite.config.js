import { fileURLToPath, URL } from 'node:url'
import { execFileSync } from 'node:child_process'
import vue from '@vitejs/plugin-vue'
import { defineConfig, loadEnv } from 'vite'

function git(...args) {
  try {
    return execFileSync('git', args, { cwd: fileURLToPath(new URL('.', import.meta.url)), stdio: ['ignore', 'pipe', 'ignore'] }).toString().trim()
  } catch {
    return ''
  }
}

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), 'VITE_')
  const version = env.VITE_APP_VERSION || process.env.CI_COMMIT_TAG || (process.env.GITHUB_REF_TYPE === 'tag' ? process.env.GITHUB_REF_NAME : '') || git('describe', '--tags', '--exact-match', 'HEAD') || process.env.CI_COMMIT_REF_NAME || process.env.GITHUB_HEAD_REF || process.env.GITHUB_REF_NAME || process.env.BRANCH_NAME || git('rev-parse', '--abbrev-ref', 'HEAD') || 'local'
  const timestamp = env.VITE_APP_UPDATED_AT || process.env.CI_COMMIT_TIMESTAMP || process.env.GITHUB_EVENT_HEAD_COMMIT_TIMESTAMP || git('show', '-s', '--format=%cI', 'HEAD')
  const date = timestamp ? new Date(timestamp) : null
  const updatedAt = date && !Number.isNaN(date.getTime()) ? new Intl.DateTimeFormat('pt-BR', { timeZone: 'America/Sao_Paulo' }).format(date) : ''

  return {
    base: env.VITE_BASE_PATH || '/',
    plugins: [vue()],
    define: {
      __APP_VERSION__: JSON.stringify(version === 'HEAD' ? 'local' : version),
      __APP_UPDATED_AT__: JSON.stringify(updatedAt),
    },
    resolve: {
      alias: {
        '@': fileURLToPath(new URL('./src', import.meta.url)),
      },
    },
    test: {
      environment: 'jsdom',
      globals: true,
      setupFiles: ['./src/test/setup.js'],
    },
  }
})
