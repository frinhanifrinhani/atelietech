import 'bootstrap/dist/css/bootstrap.min.css'
import 'bootstrap'
import './assets/main.css'

import { createPinia } from 'pinia'
import { createApp } from 'vue'
import App from './App.vue'
import router from './router'

window.addEventListener('atelie-session-expired', () => {
  if (router.currentRoute.value.meta.requiresAuth) router.replace({ name: 'login' })
})
createApp(App).use(createPinia()).use(router).mount('#app')
